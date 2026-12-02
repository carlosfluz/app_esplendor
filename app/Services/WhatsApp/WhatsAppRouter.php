<?php

namespace App\Services\WhatsApp;

use App\Enums\Perfil;
use App\Models\Colaborador;
use App\Models\Veiculo;
use App\Models\WhatsappMensagem;
use App\Services\Checklist\ChecklistWhatsAppService;
use App\Services\Operacao\AderenciaMensagem;
use App\Services\Operacao\AderenciaService;
use App\Services\Quilometragem\QuilometragemWhatsAppService;
use App\Services\Quilometragem\RegrasKm;
use Illuminate\Support\Carbon;

/**
 * Porta de entrada de toda mensagem recebida:
 *  1. ignora webhook repetido
 *  2. identifica o colaborador pelo número
 *  3. encaminha conforme o perfil: vistoriador → checklist; motorista → quilometragem;
 *     administrador → aderência do dia ("hoje", "ontem", "19/11")
 *
 * Quem tem os dois perfis, ao mandar a placa, escolhe: [Checklist] [Quilometragem].
 */
class WhatsAppRouter
{
    public function __construct(
        private readonly WhatsAppClient $whatsapp,
        private readonly ChecklistWhatsAppService $checklist,
        private readonly QuilometragemWhatsAppService $km,
        private readonly AderenciaService $aderencia,
    ) {}

    public function tratarMensagem(array $mensagem): void
    {
        if (! WhatsappMensagem::registrarEntrada($mensagem)) {
            return; // webhook repetido
        }

        try {
            $this->processar($mensagem);
        } catch (\Throwable $e) {
            // Libera a mensagem para uma nova tentativa.
            WhatsappMensagem::where('wa_message_id', $mensagem['id'])->delete();
            throw $e;
        }
    }

    private function processar(array $mensagem): void
    {
        $colaborador = Colaborador::porWaId($mensagem['from']);

        if (! $colaborador || empty($colaborador->perfis)) {
            $this->whatsapp->enviarTexto($mensagem['from'], 'Este número não está cadastrado. Fale com a administração da Esplendor.');

            return;
        }

        match ($mensagem['type']) {
            'text' => $this->texto($colaborador, trim($mensagem['text']['body'] ?? '')),
            'interactive' => $this->interativo($colaborador, $mensagem),
            'image', 'video', 'document' => $this->whatsapp->enviarTexto(
                $colaborador->whatsapp,
                'Não recebo arquivos por aqui. As fotos do checklist são tiradas dentro do formulário.',
            ),
            default => $this->ajuda($colaborador),
        };
    }

    private function texto(Colaborador $c, string $texto): void
    {
        if ($c->tem(Perfil::Administrador)
            && ($data = AderenciaMensagem::interpretarComando($texto, today()->toDateTimeImmutable())) !== null) {
            $this->enviarAderencia($c, $data);

            return;
        }

        if (Veiculo::parecePlaca($texto)) {
            $placa = Veiculo::normalizarPlaca($texto);
            $veiculo = Veiculo::where('placa', $placa)->where('ativo', true)->first();

            if (! $veiculo) {
                $this->whatsapp->enviarTexto($c->whatsapp, "Não encontrei a placa {$placa}. Confira e envie de novo.");

                return;
            }

            $this->porPerfil(
                $c,
                vistoriador: fn () => $this->checklist->iniciar($c, $veiculo),
                motorista: fn () => $this->km->iniciar($c, $veiculo),
                ambos: fn () => $this->whatsapp->enviarBotoes(
                    $c->whatsapp,
                    "*{$veiculo->placa}* · {$veiculo->modelo}\nO que você vai registrar?",
                    [
                        "acao:checklist:{$veiculo->id}" => 'Checklist',
                        "acao:km:{$veiculo->id}" => 'Quilometragem',
                    ],
                ),
            );

            return;
        }

        if ($c->tem(Perfil::Motorista) && ($km = RegrasKm::interpretar($texto)) !== null) {
            $this->km->receberKm($c, $km);

            return;
        }

        $this->ajuda($c);
    }

    private function interativo(Colaborador $c, array $mensagem): void
    {
        $i = $mensagem['interactive'];
        $id = match ($i['type']) {
            'button_reply' => $i['button_reply']['id'] ?? '',
            'list_reply' => $i['list_reply']['id'] ?? '',
            default => '',
        };

        if ($i['type'] === 'nfm_reply') {
            $c->tem(Perfil::Vistoriador)
                ? $this->checklist->receberFormulario($c, $mensagem)
                : $this->ajuda($c);

            return;
        }

        if (preg_match('/^acao:(checklist|km):(\d+)$/', $id, $m)) {
            $veiculo = Veiculo::find((int) $m[2]);
            if ($veiculo && $m[1] === 'checklist' && $c->tem(Perfil::Vistoriador)) {
                $this->checklist->iniciar($c, $veiculo);
            } elseif ($veiculo && $m[1] === 'km' && $c->tem(Perfil::Motorista)) {
                $this->km->iniciar($c, $veiculo);
            }

            return;
        }

        $tratado = ($c->tem(Perfil::Vistoriador) && $this->checklist->tratarBotao($c, $id))
            || ($c->tem(Perfil::Motorista) && ($this->km->tratarBotao($c, $id) || $this->km->escolherServico($c, $id)));

        if (! $tratado) {
            $this->ajuda($c);
        }
    }

    private function enviarAderencia(Colaborador $c, \DateTimeImmutable $data): void
    {
        $hoje = today()->toDateTimeImmutable();

        if ($data > $hoje) {
            $this->whatsapp->enviarTexto($c->whatsapp, 'Essa data ainda não chegou. Envie *hoje*, *ontem* ou uma data passada (ex.: 19/11).');

            return;
        }

        $relatorio = $this->aderencia->relatorioDoDia(Carbon::instance($data));

        $this->whatsapp->enviarTexto(
            $c->whatsapp,
            AderenciaMensagem::formatar($relatorio, $data, $data->format('Y-m-d') === $hoje->format('Y-m-d')),
        );
    }

    private function porPerfil(Colaborador $c, \Closure $vistoriador, \Closure $motorista, \Closure $ambos): void
    {
        $v = $c->tem(Perfil::Vistoriador);
        $m = $c->tem(Perfil::Motorista);

        match (true) {
            $v && $m => $ambos(),
            $v => $vistoriador(),
            $m => $motorista(),
            default => $this->ajuda($c),
        };
    }

    private function ajuda(Colaborador $c): void
    {
        $linhas = ["Olá, {$c->nome}!"];

        if ($c->tem(Perfil::Motorista) && ($p = $c->partidaEmAndamento())) {
            $p->load('veiculo');
            $linhas[] = $p->km_inicial
                ? "Você tem uma partida aberta no {$p->veiculo->placa} desde {$p->iniciada_em->format('H:i')}. Envie o *KM final* para encerrar."
                : "Falta o *KM inicial* da partida no {$p->veiculo->placa}. Digite o número do painel.";
        } elseif ($c->tem(Perfil::Vistoriador) || $c->tem(Perfil::Motorista)) {
            $linhas[] = 'Envie a *placa* do veículo (ex.: ABC1D23) para começar.';
        }

        if ($c->tem(Perfil::Administrador)) {
            $linhas[] = 'Envie *hoje* para receber a aderência do dia (ou *ontem*, ou uma data como 19/11).';
        }

        $this->whatsapp->enviarTexto($c->whatsapp, implode("\n", $linhas));
    }
}

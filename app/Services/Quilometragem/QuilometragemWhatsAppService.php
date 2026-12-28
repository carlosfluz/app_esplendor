<?php

namespace App\Services\Quilometragem;

use App\Enums\StatusPartida;
use App\Models\Colaborador;
use App\Models\Partida;
use App\Models\TipoServico;
use App\Models\Veiculo;
use App\Services\WhatsApp\WhatsAppClient;
use Illuminate\Support\Facades\DB;

/**
 * Controle de quilometragem individual pelo WhatsApp (abre e fecha):
 *
 *   motorista: "RRF0F70"
 *   bot:       lista de serviços (Entrada, Rota interna, Saída, Rota turno...)
 *   motorista: escolhe "Entrada"
 *   bot:       "Informe o KM inicial" + botão [Usar 456.198] (último km do veículo)
 *   motorista: toca no botão ou digita o km
 *   bot:       "Partida aberta às 04:41. Ao terminar, envie o KM final."
 *   ...
 *   motorista: "456238"
 *   bot:       "Partida encerrada: 40 km, 04:41–06:52."
 *
 * O estado fica na própria partida (aguardando_km_inicial → aberta → fechada).
 */
class QuilometragemWhatsAppService
{
    /** Partida esperando o km inicial expira depois disto (minutos). */
    public const EXPIRA_AGUARDANDO_KM = 30;

    public function __construct(private readonly WhatsAppClient $whatsapp) {}

    /** O motorista enviou a placa. */
    public function iniciar(Colaborador $motorista, Veiculo $veiculo): void
    {
        $andamento = $motorista->partidaEmAndamento();

        if ($andamento?->status === StatusPartida::Aberta) {
            $andamento->load(['veiculo', 'tipoServico']);
            $this->whatsapp->enviarBotoes(
                $motorista->whatsapp,
                "Você tem uma partida aberta: *{$andamento->veiculo->placa}* · {$andamento->tipoServico->nome} desde {$andamento->iniciada_em->format('H:i')}.\n\nEnvie o *KM final* dela antes de abrir outra.",
                ["km:cancelar:{$andamento->id}" => 'Cancelar partida'],
            );

            return;
        }
        $andamento?->update(['status' => StatusPartida::Cancelada]); // escolha anterior sem km

        if ($ocupado = $this->partidaDeOutro($motorista->id, $veiculo->id)) {
            $this->avisarOcupado($motorista, $veiculo, $ocupado);

            return;
        }

        $servicos = TipoServico::where('ativo', true)->orderBy('ordem')->get();
        $linhas = [];
        foreach ($servicos as $s) {
            $linhas["servico:{$veiculo->id}:{$s->id}"] = [$s->nome, $s->turno ? 'Conta na aderência: '.$s->turno->rotulo() : ''];
        }

        $this->whatsapp->enviarLista(
            $motorista->whatsapp,
            "*{$veiculo->placa}* · {$veiculo->modelo}\nQual serviço você vai iniciar?",
            'Escolher serviço',
            $linhas,
            'Serviços',
        );
    }

    /** Resposta da lista: "servico:VEICULO:TIPO". Retorna false se não for deste fluxo. */
    public function escolherServico(Colaborador $motorista, string $id): bool
    {
        if (! preg_match('/^servico:(\d+):(\d+)$/', $id, $m)) {
            return false;
        }

        $veiculo = Veiculo::findOrFail((int) $m[1]);
        $servico = TipoServico::findOrFail((int) $m[2]);

        // Lista antiga tocada com uma partida aberta: não abre outra.
        if ($motorista->partidaEmAndamento()?->status === StatusPartida::Aberta) {
            $this->iniciar($motorista, $veiculo);

            return true;
        }

        // Outro motorista pode ter aberto o veículo depois que a lista foi enviada.
        if ($ocupado = $this->partidaDeOutro($motorista->id, $veiculo->id)) {
            $this->avisarOcupado($motorista, $veiculo, $ocupado);

            return true;
        }

        Partida::where('colaborador_id', $motorista->id)
            ->where('status', StatusPartida::AguardandoKmInicial)
            ->update(['status' => StatusPartida::Cancelada]);

        $partida = Partida::create([
            'colaborador_id' => $motorista->id,
            'veiculo_id' => $veiculo->id,
            'contrato_id' => $motorista->contrato_id ?? $veiculo->contratoAtivo()?->id,
            'tipo_servico_id' => $servico->id,
            'turno' => $servico->turno,
            'status' => StatusPartida::AguardandoKmInicial,
        ]);

        $ultimo = Partida::ultimoKmDoVeiculo($veiculo->id, exceto: $partida->id);
        $texto = "*{$veiculo->placa}* · {$servico->nome}\nDigite o *KM inicial* que está no painel.";

        if ($ultimo !== null) {
            $this->whatsapp->enviarBotoes(
                $motorista->whatsapp,
                $texto."\n\nÚltimo registrado para este veículo: ".RegrasKm::formatar($ultimo).'.',
                ["km:usar:{$partida->id}:{$ultimo}" => 'Usar '.RegrasKm::formatar($ultimo)],
            );
        } else {
            $this->whatsapp->enviarTexto($motorista->whatsapp, $texto);
        }

        return true;
    }

    /** O motorista digitou um número: é o km inicial ou o km final, conforme a partida em andamento. */
    public function receberKm(Colaborador $motorista, int $km): void
    {
        $partida = $motorista->partidaEmAndamento();

        if (! $partida) {
            $this->whatsapp->enviarTexto($motorista->whatsapp, 'Não há partida em andamento. Envie a *placa* do veículo para começar.');

            return;
        }

        if ($partida->status === StatusPartida::AguardandoKmInicial) {
            if ($partida->created_at->lt(now()->subMinutes(self::EXPIRA_AGUARDANDO_KM))) {
                $partida->update(['status' => StatusPartida::Cancelada]);
                $this->whatsapp->enviarTexto($motorista->whatsapp, 'Essa abertura expirou. Envie a *placa* de novo para começar.');

                return;
            }
            $this->abrir($motorista, $partida, $km);

            return;
        }

        $this->fechar($motorista, $partida, $km);
    }

    /** Botões "km:usar:PARTIDA:KM" e "km:cancelar:PARTIDA". Retorna false se não for deste fluxo. */
    public function tratarBotao(Colaborador $motorista, string $id): bool
    {
        if (preg_match('/^km:usar:(\d+):(\d+)$/', $id, $m)) {
            $partida = Partida::where('colaborador_id', $motorista->id)->find((int) $m[1]);
            if ($partida?->status === StatusPartida::AguardandoKmInicial) {
                $this->abrir($motorista, $partida, (int) $m[2]);
            } else {
                $this->whatsapp->enviarTexto($motorista->whatsapp, 'Esse botão não vale mais. Envie a *placa* para começar.');
            }

            return true;
        }

        if (preg_match('/^km:cancelar:(\d+)$/', $id, $m)) {
            $partida = Partida::where('colaborador_id', $motorista->id)->find((int) $m[1]);
            if ($partida && in_array($partida->status, [StatusPartida::AguardandoKmInicial, StatusPartida::Aberta], true)) {
                $partida->update(['status' => StatusPartida::Cancelada]);
                $this->whatsapp->enviarTexto($motorista->whatsapp, "Partida do {$partida->veiculo->placa} cancelada. Envie a placa para começar outra.");
            }

            return true;
        }

        return false;
    }

    // ------------------------------------------------------------------------

    /** Partida aberta neste veículo por outro motorista, se houver. */
    private function partidaDeOutro(int $motoristaId, int $veiculoId): ?Partida
    {
        return Partida::where('veiculo_id', $veiculoId)
            ->where('status', StatusPartida::Aberta)
            ->where('colaborador_id', '!=', $motoristaId)
            ->with('colaborador')
            ->first();
    }

    private function avisarOcupado(Colaborador $motorista, Veiculo $veiculo, Partida $ocupado): void
    {
        $this->whatsapp->enviarTexto(
            $motorista->whatsapp,
            "O {$veiculo->placa} está com partida aberta por {$ocupado->colaborador->nome} desde {$ocupado->iniciada_em->format('d/m H:i')}. Ela precisa ser encerrada antes, ou a administração pode fechar pelo painel. Depois, envie a *placa* de novo.",
        );
    }

    private function abrir(Colaborador $motorista, Partida $partida, int $km): void
    {
        $resultado = DB::transaction(function () use ($partida, $km) {
            Veiculo::whereKey($partida->veiculo_id)->lockForUpdate()->first();

            // Conferência que vale: com o veículo travado, só o primeiro consegue abrir.
            if ($ocupado = $this->partidaDeOutro($partida->colaborador_id, $partida->veiculo_id)) {
                $partida->update(['status' => StatusPartida::Cancelada]);

                return ['erro' => null, 'alertas' => [], 'ocupado' => $ocupado];
            }

            $validacao = RegrasKm::validarInicial($km, Partida::ultimoKmDoVeiculo($partida->veiculo_id, exceto: $partida->id));
            if ($validacao['erro']) {
                return $validacao;
            }

            $agora = now();
            $partida->update([
                'status' => StatusPartida::Aberta,
                'km_inicial' => $km,
                'iniciada_em' => $agora,
                'data_operacao' => $agora->toDateString(),
                'alertas' => $validacao['alertas'] ?: null,
            ]);

            return $validacao;
        });

        if (isset($resultado['ocupado'])) {
            $this->avisarOcupado($motorista, $partida->veiculo, $resultado['ocupado']);

            return;
        }

        if ($resultado['erro']) {
            $this->whatsapp->enviarTexto($motorista->whatsapp, $resultado['erro']);

            return;
        }

        $partida->refresh()->load(['veiculo', 'tipoServico', 'contrato.cliente']);
        $contrato = $partida->contrato?->rotulo();

        $this->whatsapp->enviarBotoes(
            $motorista->whatsapp,
            "🟢 *Partida aberta* · #{$partida->id}\n"
            ."{$partida->veiculo->placa} · {$partida->tipoServico->nome}".($contrato ? " · {$contrato}" : '')."\n"
            .'KM inicial: '.RegrasKm::formatar($km).' às '.$partida->iniciada_em->format('H:i')."\n\n"
            .'Ao terminar, envie o *KM final*.',
            ["km:cancelar:{$partida->id}" => 'Cancelar partida'],
        );
    }

    private function fechar(Colaborador $motorista, Partida $partida, int $km): void
    {
        $validacao = RegrasKm::validarFinal($km, $partida->km_inicial);
        if ($validacao['erro']) {
            $this->whatsapp->enviarTexto($motorista->whatsapp, $validacao['erro']);

            return;
        }

        $partida->update([
            'status' => StatusPartida::Fechada,
            'km_final' => $km,
            'km_rodados' => $km - $partida->km_inicial,
            'encerrada_em' => now(),
        ]);
        $partida->load(['veiculo', 'tipoServico']);

        $this->whatsapp->enviarTexto(
            $motorista->whatsapp,
            "✅ *Partida encerrada* · #{$partida->id}\n"
            ."{$partida->veiculo->placa} · {$partida->tipoServico->nome}\n"
            .RegrasKm::formatar($partida->km_inicial).' → '.RegrasKm::formatar($km).' = *'.RegrasKm::formatar($partida->km_rodados).' km*'."\n"
            .$partida->iniciada_em->format('H:i').' às '.$partida->encerrada_em->format('H:i'),
        );
    }

    /** Agendar: cancela partidas que ficaram esperando o km inicial. */
    public static function expirarAguardando(): int
    {
        return Partida::where('status', StatusPartida::AguardandoKmInicial)
            ->where('created_at', '<', now()->subMinutes(self::EXPIRA_AGUARDANDO_KM))
            ->update(['status' => StatusPartida::Cancelada]);
    }
}

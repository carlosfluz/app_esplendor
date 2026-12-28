<?php

namespace Database\Seeders\Simulacao;

use App\Services\WhatsApp\WhatsAppClient;
use RuntimeException;

/** Substitui o cliente da Meta: nada sai para a internet. Guarda a última resposta do bot a cada número. */
class WhatsAppSimulado extends WhatsAppClient
{
    /** @var array<string, array{texto: string, ids: string[]}> */
    private array $ultima = [];

    public function enviarTexto(string $para, string $texto): ?string
    {
        return $this->guardar($para, $texto);
    }

    public function enviarBotoes(string $para, string $corpo, array $botoes): ?string
    {
        return $this->guardar($para, $corpo, array_keys($botoes));
    }

    public function enviarLista(string $para, string $corpo, string $textoBotao, array $linhas, string $tituloSecao = 'Opções'): ?string
    {
        return $this->guardar($para, $corpo, array_keys($linhas));
    }

    public function enviarFlow(string $para, string $flowId, string $flowToken, string $corpo, string $textoBotao, string $telaInicial, array $dadosTela, ?string $cabecalho = null, bool $rascunho = false): ?string
    {
        throw new RuntimeException('Flow não faz parte da simulação de quilometragem.');
    }

    public function texto(string $para): string
    {
        return $this->ultima[$para]['texto'] ?? '';
    }

    /** Id do botão ou da linha que o motorista tocaria. */
    public function opcao(string $para, string $regex): ?string
    {
        foreach ($this->ultima[$para]['ids'] ?? [] as $id) {
            if (preg_match($regex, $id)) {
                return $id;
            }
        }

        return null;
    }

    private function guardar(string $para, string $texto, array $ids = []): string
    {
        $this->ultima[$para] = ['texto' => $texto, 'ids' => array_map('strval', $ids)];

        return 'SIM';
    }
}

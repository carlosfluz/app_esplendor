<?php

namespace Tests\Feature;

use App\Enums\StatusPartida;
use App\Models\Colaborador;
use App\Models\Partida;
use App\Models\TipoServico;
use App\Models\Veiculo;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppRouter;
use Database\Factories\ColaboradorFactory;
use Database\Factories\VeiculoFactory;
use Database\Seeders\EmpresasSeeder;
use Database\Seeders\OperacaoSeeder;
use Database\Seeders\Simulacao\WhatsAppSimulado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Um veículo só pode ter uma partida aberta, mesmo que dois motoristas comecem a conversa juntos. */
class VeiculoOcupadoTest extends TestCase
{
    use RefreshDatabase;

    private WhatsAppSimulado $bot;

    private Colaborador $ana;

    private Colaborador $beto;

    private Veiculo $veiculo;

    private int $mensagens = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EmpresasSeeder::class, OperacaoSeeder::class]);

        $this->bot = new WhatsAppSimulado;
        $this->app->instance(WhatsAppClient::class, $this->bot);
        [$this->ana, $this->beto] = ColaboradorFactory::new()->count(2)->create()->all();
        $this->veiculo = VeiculoFactory::new()->create();
    }

    public function test_segundo_motorista_e_recusado_ao_informar_o_km(): void
    {
        foreach ([$this->ana, $this->beto] as $m) {
            $this->escrever($m, $this->veiculo->placa);
        }
        foreach ([$this->ana, $this->beto] as $m) {
            $this->escolherEntrada($m);
        }
        $this->escrever($this->ana, '1000');
        $this->escrever($this->beto, '1000');

        $this->assertRecusado();
        $this->assertSame(StatusPartida::Cancelada, Partida::where('colaborador_id', $this->beto->id)->sole()->status);

        // Depois que a primeira encerra, o segundo consegue usar o veículo.
        $this->escrever($this->ana, '1040');
        $this->escrever($this->beto, $this->veiculo->placa);
        $this->escolherEntrada($this->beto);
        $this->tocar($this->beto, $this->bot->opcao($this->beto->whatsapp, '/^km:usar:/'));

        $aberta = Partida::where('status', StatusPartida::Aberta)->sole();
        $this->assertSame($this->beto->id, $aberta->colaborador_id);
        $this->assertSame(1040, $aberta->km_inicial);
    }

    public function test_botao_do_ultimo_km_tambem_e_recusado(): void
    {
        $this->abrirEFechar($this->ana);

        foreach ([$this->ana, $this->beto] as $m) {
            $this->escrever($m, $this->veiculo->placa);
            $this->escolherEntrada($m);
        }
        foreach ([$this->ana, $this->beto] as $m) {
            $this->tocar($m, $this->bot->opcao($m->whatsapp, '/^km:usar:/'));
        }

        $this->assertRecusado();
    }

    public function test_segundo_motorista_e_recusado_ao_escolher_o_servico(): void
    {
        foreach ([$this->ana, $this->beto] as $m) {
            $this->escrever($m, $this->veiculo->placa);
        }
        $this->escolherEntrada($this->ana);
        $this->escrever($this->ana, '1000');
        $this->escolherEntrada($this->beto);

        $this->assertRecusado();
        $this->assertSame(0, Partida::where('colaborador_id', $this->beto->id)->count());
    }

    private function assertRecusado(): void
    {
        $this->assertStringContainsString("aberta por {$this->ana->nome}", $this->bot->texto($this->beto->whatsapp));
        $this->assertSame($this->ana->id, Partida::where('status', StatusPartida::Aberta)->sole()->colaborador_id);
    }

    private function abrirEFechar(Colaborador $m): void
    {
        $this->escrever($m, $this->veiculo->placa);
        $this->escolherEntrada($m);
        $this->escrever($m, '1000');
        $this->escrever($m, '1040');
    }

    private function escolherEntrada(Colaborador $m): void
    {
        $this->tocar($m, "servico:{$this->veiculo->id}:".TipoServico::where('codigo', 'entrada')->value('id'), 'list_reply');
    }

    private function escrever(Colaborador $m, string $texto): void
    {
        $this->receber($m, ['type' => 'text', 'text' => ['body' => $texto]]);
    }

    private function tocar(Colaborador $m, string $id, string $tipo = 'button_reply'): void
    {
        $this->receber($m, ['type' => 'interactive', 'interactive' => ['type' => $tipo, $tipo => ['id' => $id]]]);
    }

    private function receber(Colaborador $m, array $conteudo): void
    {
        $this->app->make(WhatsAppRouter::class)->tratarMensagem(['id' => 'wamid.T'.(++$this->mensagens), 'from' => $m->whatsapp, ...$conteudo]);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\StatusPartida;
use App\Filament\Admin\Resources\Partidas\Pages\CreatePartida;
use App\Filament\Admin\Resources\Partidas\Pages\EditPartida;
use App\Models\Partida;
use App\Models\TipoServico;
use App\Models\User;
use Database\Factories\ColaboradorFactory;
use Database\Factories\PartidaFactory;
use Database\Factories\VeiculoFactory;
use Database\Seeders\EmpresasSeeder;
use Database\Seeders\OperacaoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** O painel segue a mesma regra do WhatsApp: uma partida aberta por veículo. */
class PartidaPainelTest extends TestCase
{
    use RefreshDatabase;

    private Partida $aberta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EmpresasSeeder::class, OperacaoSeeder::class]);
        $this->actingAs(User::factory()->create(['perfil' => 'administrador', 'ativo' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->aberta = PartidaFactory::new()->create();
    }

    public function test_nao_cria_segunda_partida_aberta_no_veiculo(): void
    {
        $this->criar(['status' => StatusPartida::Aberta->value])->assertHasFormErrors(['veiculo_id']);

        $this->assertSame(1, Partida::count());
    }

    public function test_cria_partida_fechada_no_veiculo_em_uso(): void
    {
        $this->criar(['status' => StatusPartida::Fechada->value])->assertHasNoFormErrors();

        $this->assertSame(2, Partida::count());
    }

    public function test_cria_partida_aberta_em_veiculo_livre(): void
    {
        $this->criar([
            'status' => StatusPartida::Aberta->value,
            'veiculo_id' => VeiculoFactory::new()->create()->id,
        ])->assertHasNoFormErrors();

        $this->assertSame(2, Partida::count());
    }

    public function test_nao_reabre_partida_de_veiculo_em_uso(): void
    {
        $fechada = PartidaFactory::new()->fechada()->create(['veiculo_id' => $this->aberta->veiculo_id]);

        Livewire::test(EditPartida::class, ['record' => $fechada->id])
            ->fillForm(['status' => StatusPartida::Aberta->value])
            ->call('save')
            ->assertHasFormErrors(['veiculo_id']);

        $this->assertSame(StatusPartida::Fechada, $fechada->fresh()->status);
    }

    public function test_edita_e_encerra_a_propria_partida_aberta(): void
    {
        Livewire::test(EditPartida::class, ['record' => $this->aberta->id])
            ->fillForm(['observacao' => 'conferida'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->fillForm(['status' => StatusPartida::Fechada->value, 'km_final' => $this->aberta->km_inicial + 40])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(StatusPartida::Fechada, $this->aberta->fresh()->status);
    }

    private function criar(array $dados)
    {
        return Livewire::test(CreatePartida::class)->fillForm([
            'colaborador_id' => ColaboradorFactory::new()->create()->id,
            'veiculo_id' => $this->aberta->veiculo_id,
            'tipo_servico_id' => TipoServico::where('codigo', 'entrada')->value('id'),
            'data_operacao' => today()->toDateString(),
            ...$dados,
        ])->call('create');
    }
}

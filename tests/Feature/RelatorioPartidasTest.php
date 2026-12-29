<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Partidas\Pages\ListPartidas;
use App\Models\Colaborador;
use App\Models\Contrato;
use App\Models\User;
use App\Services\Quilometragem\RelatorioPartidas;
use Database\Factories\ColaboradorFactory;
use Database\Factories\PartidaFactory;
use Database\Seeders\EmpresasSeeder;
use Database\Seeders\OperacaoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class RelatorioPartidasTest extends TestCase
{
    use RefreshDatabase;

    private Contrato $contrato;

    private Colaborador $motorista;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EmpresasSeeder::class, OperacaoSeeder::class]);
        $this->actingAs(User::factory()->create(['perfil' => 'administrador', 'ativo' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->contrato = Contrato::where('nome', 'MAKRO')->sole();
        $this->motorista = ColaboradorFactory::new()->create(['nome' => '=1+1 José']);

        // Entram: primeiro e último dia do período, e uma em aberto
        $this->partida('2026-11-01 05:00')->fechada(40)->create();
        $this->partida('2026-11-30 22:00')->fechada(25)->create();
        $this->partida('2026-11-15 05:00')->create();
        // Ficam fora: outro mês, cancelada e outro contrato
        $this->partida('2026-10-31 23:00')->fechada(500)->create();
        $this->partida('2026-12-01 05:00')->fechada(500)->create();
        $this->partida('2026-11-10 05:00')->cancelada()->create();
        $this->partida('2026-11-10 05:00', Contrato::where('nome', 'PPL')->value('id'))->fechada(500)->create();
    }

    public function test_so_entram_partidas_realizadas_do_contrato_no_periodo(): void
    {
        $r = $this->relatorio();

        $this->assertCount(3, $r->partidas);
        $this->assertSame(65, $r->totalKm());
        $this->assertStringStartsWith('%PDF', $r->pdf());
    }

    public function test_excel_tem_os_dados_o_total_e_nenhuma_formula(): void
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'teste');
        file_put_contents($arquivo, $this->relatorio()->excel());

        $leitor = new Reader;
        $leitor->open($arquivo);
        $linhas = [];
        foreach ($leitor->getSheetIterator() as $aba) {
            foreach ($aba->getRowIterator() as $linha) {
                $linhas[] = $linha->toArray();
            }
        }
        $leitor->close();

        // Direto no XML: o leitor transforma em fórmula qualquer texto começado por "=".
        $zip = new \ZipArchive;
        $zip->open($arquivo);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($arquivo);
        $this->assertStringContainsString('<sheetData', $xml);
        $this->assertStringNotContainsString('<f>', $xml);

        $dados = array_values(array_filter($linhas, fn ($l) => ($l[1] ?? null) === '=1+1 José'));
        $this->assertCount(3, $dados);
        $this->assertSame('2026-11-01', $dados[0][0]->format('Y-m-d'));
        $this->assertSame('05:00', $dados[0][5]->format('H:i'));
        $this->assertSame(40, $dados[0][8]);
        $this->assertSame('Em aberto', $dados[1][9]);
        $this->assertSame(65, end($linhas)[8]);
    }

    public function test_baixa_nos_dois_formatos_pela_pagina(): void
    {
        foreach (['pdf' => 'pdf', 'excel' => 'xlsx'] as $formato => $extensao) {
            Livewire::test(ListPartidas::class)
                ->callAction('relatorio', $this->dados($formato))
                ->assertHasNoActionErrors()
                ->assertFileDownloaded("partidas-makro-2026-11-01-a-2026-11-30.{$extensao}");
        }
    }

    public function test_avisa_quando_nao_ha_partidas(): void
    {
        Livewire::test(ListPartidas::class)
            ->callAction('relatorio', ['de' => '2026-01-01', 'ate' => '2026-01-31'] + $this->dados('pdf'))
            ->assertNotified('Nenhuma partida deste contrato no período.')
            ->assertNoFileDownloaded();
    }

    public function test_exige_contrato_e_periodo_valido(): void
    {
        Livewire::test(ListPartidas::class)
            ->callAction('relatorio', ['contrato_id' => null, 'ate' => '2026-10-01'] + $this->dados('pdf'))
            ->assertHasActionErrors(['contrato_id', 'ate']);
    }

    private function dados(string $formato): array
    {
        return ['contrato_id' => $this->contrato->id, 'de' => '2026-11-01', 'ate' => '2026-11-30', 'formato' => $formato];
    }

    private function relatorio(): RelatorioPartidas
    {
        return new RelatorioPartidas($this->contrato, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));
    }

    private function partida(string $inicio, ?int $contratoId = null): PartidaFactory
    {
        return PartidaFactory::new()->state([
            'colaborador_id' => $this->motorista->id,
            'contrato_id' => $contratoId ?? $this->contrato->id,
            'iniciada_em' => Carbon::parse($inicio),
            'data_operacao' => Carbon::parse($inicio)->toDateString(),
        ]);
    }
}

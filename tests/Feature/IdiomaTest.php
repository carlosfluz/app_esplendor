<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\Clientes\Pages\CreateCliente;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Empresa;
use App\Models\TipoServico;
use App\Models\User;
use Database\Factories\PartidaFactory;
use Database\Seeders\EmpresasSeeder;
use Database\Seeders\OperacaoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;
use Tests\TestCase;

/** O painel aparece todo em português. */
class IdiomaTest extends TestCase
{
    use RefreshDatabase;

    private const INGLES = '/\b(Dashboard|Search|Create|Edit|Save|Delete|Cancel|Filters?|Reset|Sign (in|out)|Welcome|Showing|results?|Per page|Actions|View|Select|Password|Email address|Remember me|New|Yes|No|All|Loading|Toggle|Open|Close|Apply|Columns|Sort|Not Found|Forbidden|the|of|to|your|and)\b/';

    public function test_paginas_do_painel_nao_tem_texto_em_ingles(): void
    {
        $this->semIngles('/admin/login', $this->get('/admin/login')->assertOk()->getContent());

        $this->seed([EmpresasSeeder::class, OperacaoSeeder::class]);
        $admin = User::factory()->create(['name' => 'Administrador', 'perfil' => 'administrador', 'ativo' => true]);
        $partida = PartidaFactory::new()->fechada()->create();
        $this->actingAs($admin);

        $paginas = ['/admin', '/admin/aderencia', '/admin/controle-quilometragem?motorista='.$partida->colaborador_id, '/admin/checklists'];
        foreach ([
            'clientes' => Cliente::first(), 'contratos' => Contrato::first(), 'empresas' => Empresa::first(),
            'partidas' => $partida, 'veiculos' => $partida->veiculo, 'usuarios' => $admin,
            'colaboradores/colaboradors' => $partida->colaborador, 'tipos-servico/tipo-servicos' => TipoServico::first(),
        ] as $rota => $registro) {
            array_push($paginas, "/admin/{$rota}", "/admin/{$rota}/create", "/admin/{$rota}/{$registro->id}/edit");
        }

        foreach ($paginas as $pagina) {
            $this->semIngles($pagina, $this->get($pagina)->assertOk()->getContent());
        }

        $this->semIngles('404', $this->get('/nao-existe')->assertNotFound()->getContent());
    }

    public function test_mensagem_de_validacao_em_portugues(): void
    {
        $this->actingAs(User::factory()->create(['perfil' => 'administrador', 'ativo' => true]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CreateCliente::class)->call('create')->assertSee('O campo nome é obrigatório.');
    }

    public function test_todas_as_mensagens_do_laravel_estao_traduzidas(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $arquivo) {
            $original = Arr::dot(require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$arquivo}.php"));
            $traduzido = Arr::dot(require lang_path("pt_BR/{$arquivo}.php"));
            unset($original['custom.attribute-name.rule-name']);

            $this->assertSame([], array_keys(array_diff_key($original, $traduzido)), $arquivo);
            foreach ($original as $chave => $texto) {
                if (is_string($texto)) {
                    preg_match_all('/:[a-z]+/', $texto, $a);
                    preg_match_all('/:[a-z]+/', $traduzido[$chave], $b);
                    $this->assertEqualsCanonicalizing(array_unique($a[0]), array_unique($b[0]), "{$arquivo}.{$chave}");
                }
            }
        }
    }

    /** Confere os textos visíveis e também dicas, títulos e rótulos de acessibilidade. */
    private function semIngles(string $pagina, string $html): void
    {
        $html = preg_replace('#<(script|style|svg)\b.*?</\1>#si', ' ', $html);
        preg_match_all('/\s(?:title|placeholder|aria-label|alt)="([^"]*)"/', $html, $atributos);
        $textos = [...preg_split('/<[^>]*>/', $html), ...$atributos[1]];
        $textos = array_unique(array_filter(array_map(fn ($t) => trim(html_entity_decode($t, ENT_QUOTES)), $textos)));

        if ($destino = getenv('DUMP_TEXTOS')) {
            file_put_contents($destino, implode("\n", $textos)."\n", FILE_APPEND);
        }

        $this->assertSame([], array_values(preg_grep(self::INGLES, $textos)), "Texto em inglês em {$pagina}");
    }
}

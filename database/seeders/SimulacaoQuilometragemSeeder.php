<?php

namespace Database\Seeders;

use App\Enums\StatusPartida;
use App\Enums\Turno;
use App\Models\Colaborador;
use App\Models\Contrato;
use App\Models\ContratoProgramacao;
use App\Models\Partida;
use App\Models\TipoServico;
use App\Models\Veiculo;
use App\Services\Quilometragem\QuilometragemWhatsAppService;
use App\Services\Quilometragem\RegrasKm;
use App\Services\WhatsApp\WhatsAppClient;
use App\Services\WhatsApp\WhatsAppRouter;
use Database\Factories\ColaboradorFactory;
use Database\Factories\PartidaFactory;
use Database\Factories\VeiculoFactory;
use Database\Seeders\Simulacao\WhatsAppSimulado;
use Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SplPriorityQueue;

/**
 * Simula o controle de quilometragem de 01/08/2026 até agora.
 *
 * Cada motorista conversa com o bot de verdade (WhatsAppRouter), com o relógio ajustado
 * para a hora de cada mensagem. Só o envio à Meta é falso. Assim, o que aparece no banco
 * é o que o sistema realmente gravaria, inclusive os erros.
 *
 *   php artisan db:seed --class=SimulacaoQuilometragemSeeder
 *
 * Com Xdebug ligado fica bem mais lento: use XDEBUG_MODE=off.
 * Pode rodar de novo: apaga a simulação anterior e refaz. Não mexe em outros cadastros.
 */
class SimulacaoQuilometragemSeeder extends Seeder
{
    private const INICIO = '2026-08-01';

    /** Dias sem operação normal (rodam como domingo). */
    private const FERIADOS = ['2026-09-07', '2026-10-12', '2026-11-02', '2026-11-15', '2026-11-20', '2026-12-25'];

    /** Dois motoristas pedem o mesmo veículo antes de qualquer um abrir a partida. */
    private const DISPUTAS = ['2026-08-19', '2026-09-23', '2026-10-21', '2026-12-09'];

    /** Dígito a mais no km inicial e no final. O último caso fica sem correção, para ser visto no painel. */
    private const DIGITO_A_MAIS = ['2026-08-26', '2026-10-07', '2026-12-21'];

    private WhatsAppSimulado $bot;

    private WhatsAppRouter $router;

    /** @var Colaborador[] */
    private array $motoristas = [];

    /** @var array<int, Veiculo> veículo de cada motorista */
    private array $veiculos = [];

    /** @var array<int, int> km real do painel de cada veículo */
    private array $painel = [];

    /** @var array<int, bool> motoristas que esqueceram de encerrar a última partida */
    private array $esquecidas = [];

    /** @var array<string, int> */
    private array $ocorrencias = [];

    /** @var array<int, string> partida com dígito a mais => dia em que o administrador corrige */
    private array $correcoes = [];

    private int $mensagens = 0;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Simulação só roda em ambiente local ou de teste.');
        }

        $this->call(LimparSimulacaoSeeder::class);

        Http::preventStrayRequests();
        $this->bot = new WhatsAppSimulado;
        app()->instance(WhatsAppClient::class, $this->bot);
        $this->router = app(WhatsAppRouter::class);

        mt_srand(20260801); // mesma simulação a cada execução
        fake()->seed(20260801);
        fake('pt_BR')->seed(20260801);

        $agora = now();
        try {
            Carbon::setTestNow(Carbon::parse(self::INICIO)->startOfDay());
            DB::transaction(fn () => $this->criarFrota());

            for ($dia = Carbon::parse(self::INICIO); $dia <= $agora; $dia = $dia->copy()->addDay()) {
                DB::transaction(fn () => $this->simularDia($dia, $agora));
            }
        } finally {
            Carbon::setTestNow();
            app()->forgetInstance(WhatsAppClient::class);
        }

        $this->relatorio();
    }

    /** Um motorista e um veículo por partida programada de manhã em cada contrato (mínimo um). */
    private function criarFrota(): void
    {
        $contratos = Contrato::where('ativo', true)->whereNotNull('nome')->orderBy('id')->get();
        if ($contratos->isEmpty() || TipoServico::whereIn('codigo', ['entrada', 'rota_interna', 'saida', 'rota_turno'])->count() < 4) {
            throw new RuntimeException('Rode antes: php artisan db:seed --class=OperacaoSeeder');
        }

        foreach ($contratos as $contrato) {
            $programadas = (int) ContratoProgramacao::where('contrato_id', $contrato->id)->where('turno', Turno::Manha)->value('partidas');

            foreach (range(1, max(1, $programadas)) as $_) {
                $motorista = ColaboradorFactory::new()->create(['contrato_id' => $contrato->id, 'empresa_id' => $contrato->empresa_id]);
                $veiculo = VeiculoFactory::new()->create(['empresa_id' => $contrato->empresa_id]);
                $contrato->veiculos()->attach($veiculo);

                $this->motoristas[] = $motorista;
                $this->veiculos[$motorista->id] = $veiculo;
                $this->painel[$veiculo->id] = mt_rand(20_000, 480_000);
            }
        }
    }

    // ------------------------------------------------------------------ relógio

    /**
     * Cada roteiro é um generator que devolve a hora da próxima ação.
     * As ações de todos os motoristas são executadas em ordem cronológica.
     */
    private function simularDia(Carbon $dia, Carbon $agora): void
    {
        $this->corrigirPeloPainel($dia);

        $fila = new SplPriorityQueue;
        $ordem = 0;
        foreach ($this->roteirosDoDia($dia) as $roteiro) {
            if ($roteiro->valid()) {
                $fila->insert($roteiro, [-$roteiro->current()->getTimestamp(), -$ordem++]);
            }
        }

        $proximoCron = $dia->copy()->startOfDay();
        while (! $fila->isEmpty()) {
            /** @var Generator $roteiro */
            $roteiro = $fila->extract();
            $hora = $roteiro->current();
            if ($hora > $agora) {
                return; // o resto do dia ainda não aconteceu
            }

            if ($hora >= $proximoCron) { // schedule:run, a cada 15 minutos
                Carbon::setTestNow($hora);
                $this->rodarCron();
                $proximoCron = $hora->copy()->addMinutes(15);
            }

            Carbon::setTestNow($hora);
            $roteiro->next();
            if ($roteiro->valid()) {
                $fila->insert($roteiro, [-$roteiro->current()->getTimestamp(), -$ordem++]);
            }
        }

        $fim = $dia->copy()->setTime(23, 45);
        if ($fim <= $agora) {
            Carbon::setTestNow($fim);
            $this->rodarCron();
        }
    }

    /**
     * A expiração varre a tabela inteira (partidas não tem índice só por status). Chamá-la
     * milhares de vezes levava minutos, então só roda quando há algo da simulação a expirar.
     */
    private function rodarCron(): void
    {
        $ha = Partida::whereIn('colaborador_id', array_map(fn ($m) => $m->id, $this->motoristas))
            ->where('status', StatusPartida::AguardandoKmInicial)
            ->exists();

        if ($ha) {
            QuilometragemWhatsAppService::expirarAguardando();
        }
    }

    /** @return Generator[] */
    private function roteirosDoDia(Carbon $dia): array
    {
        $data = $dia->toDateString();
        $presenca = match (true) {
            $dia->isSunday(), in_array($data, self::FERIADOS, true) => 10,
            $dia->isSaturday() => 40,
            default => 95,
        };

        $ocupados = [];
        $roteiros = [];

        if (in_array($data, self::DISPUTAS, true)) {
            $livres = array_values(array_filter($this->motoristas, fn ($m) => empty($this->esquecidas[$m->id])));
            $i = array_search($data, self::DISPUTAS, true) * 2;
            [$a, $b] = [$livres[$i], $livres[$i + 1]];
            $ocupados = [$a->id, $b->id];
            $roteiros[] = $this->disputa($a, $b, $dia->copy()->setTime(5, 0));
        }

        $n = array_search($data, self::DIGITO_A_MAIS, true);
        $vitima = $n === false ? null : $this->motoristas[10 + $n * 4];

        foreach ($this->motoristas as $m) {
            if (in_array($m->id, $ocupados, true)) {
                continue;
            }
            if ($vitima?->id === $m->id) {
                $roteiros[] = $this->digitoAMais($m, $dia->copy()->setTime(4, 40), corrigir: $n < count(self::DIGITO_A_MAIS) - 1);
            } elseif ($this->chance($presenca)) {
                $roteiros[] = $this->jornada($m, $dia->copy()->setTime(4, 20)->addMinutes(mt_rand(0, 100)));
            }
        }

        return $roteiros;
    }

    // ----------------------------------------------------------------- roteiros

    private function jornada(Colaborador $m, Carbon $t): Generator
    {
        if (! empty($this->esquecidas[$m->id])) {
            yield $t->copy();
            $this->escrever($m, $this->veiculos[$m->id]->placa); // o bot avisa que há partida aberta
            yield $t->addMinute()->copy();
            $this->escrever($m, $this->formatos($this->painel[$this->veiculos[$m->id]->id]));
            $this->esquecidas[$m->id] = false;
            $t->addMinutes(2);
        }

        $roteiro = [['entrada', 0]];
        if ($this->chance(45)) {
            $roteiro[] = ['rota_interna', mt_rand(60, 150)];
        }
        if ($this->chance(25)) {
            $roteiro[] = ['rota_turno', mt_rand(30, 90)];
        }
        $roteiro[] = ['saida', null];

        foreach ($roteiro as [$servico, $espera]) {
            if ($espera === null) {
                $saida = $t->copy()->setTime(16, 30)->addMinutes(mt_rand(0, 110));
                $t = $saida->max($t->copy()->addMinutes(10));
            } else {
                $t->addMinutes($espera);
            }

            if (! yield from $this->partida($m, $servico, $t)) {
                return; // não conseguiu lançar: desiste no dia
            }
        }
    }

    /** Uma partida completa, com os tropeços comuns do dia a dia. Altera $t. */
    private function partida(Colaborador $m, string $servico, Carbon $t): Generator
    {
        $veiculo = $this->veiculos[$m->id];
        $rodados = mt_rand(8, 60);
        $duracao = mt_rand(25, 110);

        if ($this->chance(1)) {
            return yield from $this->lancadaNoPainel($m, $servico, $t, $rodados, $duracao);
        }

        yield $t->copy();

        if ($this->chance(2)) {
            $this->marcar('placa inexistente ou texto solto');
            $this->escrever($m, $this->chance(50) ? 'SIM9X99' : 'bom dia');
            yield $t->addMinute()->copy();
        }
        if ($this->chance(2) && ($ocupado = $this->veiculoEmUsoPorOutro($m))) {
            $this->marcar('placa de veículo em uso por outro motorista');
            $this->escrever($m, $ocupado->placa);
            $this->esperado($m, 'está com partida aberta por');
            yield $t->addMinute()->copy();
        }

        $this->escrever($m, $this->chance(30) ? strtolower(substr($veiculo->placa, 0, 3).'-'.substr($veiculo->placa, 3)) : $veiculo->placa);
        yield $t->addMinute()->copy();
        $this->tocar($m, $this->opcaoServico($servico));

        // Km entre uma partida e outra: quase sempre zero, às vezes uso sem registro.
        if ($this->chance(3)) {
            $this->marcar('mais de 30 km rodados sem registro');
            $this->painel[$veiculo->id] += mt_rand(35, 140);
        } elseif ($this->chance(25)) {
            $this->painel[$veiculo->id] += mt_rand(1, 6);
        }
        $km = $this->painel[$veiculo->id];

        if ($this->chance(1)) {
            $this->marcar('abertura abandonada sem km inicial');
            yield $t->addMinutes(45)->copy();
            $this->escrever($m, $veiculo->placa);
            yield $t->addMinute()->copy();
            $this->tocar($m, $this->opcaoServico($servico));
        }

        yield $t->addMinute()->copy();
        // Sem histórico o bot não tem com o que comparar: só simula a partir da segunda partida.
        if ($this->chance(2) && $this->bot->opcao($m->whatsapp, '/^km:usar:/')) {
            $this->marcar('km inicial menor que o último');
            $this->escrever($m, (string) ($km - mt_rand(100, 900)));
            $this->esperado($m, 'é menor que o último registrado');
            yield $t->addMinute()->copy();
        }

        $usar = $this->bot->opcao($m->whatsapp, "/^km:usar:\d+:{$km}$/");
        $id = $usar && $this->chance(80) ? $this->tocar($m, $usar) : $this->escrever($m, $this->formatos($km));

        if (! str_contains($this->bot->texto($m->whatsapp), 'Partida aberta')) {
            $this->marcar('motorista impedido de abrir a partida');

            return false;
        }

        if ($this->chance(2)) {
            $this->marcar('webhook repetido pela Meta');
            $antes = $this->bot->texto($m->whatsapp);
            $this->escrever($m, (string) $km, $id);
            $this->esperado($m, $antes);
        }

        if ($this->chance(1)) {
            yield $t->addMinutes(3)->copy();
            $this->marcar('partida cancelada pelo motorista');
            $this->tocar($m, $this->bot->opcao($m->whatsapp, '/^km:cancelar:/'));

            return true;
        }

        if ($this->chance(2)) {
            yield $t->addMinutes(10)->copy();
            $this->marcar('tentou abrir outra com uma aberta');
            $this->escrever($m, $veiculo->placa);
            $this->esperado($m, 'Você tem uma partida aberta');
        }

        if ($this->chance(1)) {
            $this->marcar('partida encerrada com 0 km');
            $rodados = 0;
        }
        $this->painel[$veiculo->id] += $rodados;

        if ($servico === 'saida' && $this->chance(2)) {
            $this->marcar('esqueceu de encerrar no fim do dia');
            $this->esquecidas[$m->id] = true;

            return true;
        }

        yield $t->addMinutes($duracao)->copy();
        $final = $this->painel[$veiculo->id];
        if ($this->chance(2)) {
            $this->marcar('km final menor que o inicial');
            $this->escrever($m, (string) ($km - mt_rand(1, 500)));
            $this->esperado($m, 'é menor que o inicial');
            yield $t->addMinute()->copy();
        }
        if ($this->chance(2)) {
            $this->marcar('km final com dígito a mais');
            $this->escrever($m, $final.mt_rand(0, 9));
            $this->esperado($m, 'km rodados nesta partida');
            yield $t->addMinute()->copy();
        }
        $this->escrever($m, $this->formatos($final));
        $this->esperado($m, 'Partida encerrada');

        return true;
    }

    /** Motorista sem celular: o administrador lança a partida já encerrada. */
    private function lancadaNoPainel(Colaborador $m, string $servico, Carbon $t, int $rodados, int $duracao): Generator
    {
        $inicio = $t->copy();
        yield $t->addMinutes($duracao)->copy();
        $this->marcar('partida lançada pelo painel');

        $veiculo = $this->veiculos[$m->id];
        $tipo = TipoServico::where('codigo', $servico)->first();
        PartidaFactory::new()->state([
            'colaborador_id' => $m->id,
            'veiculo_id' => $veiculo->id,
            'contrato_id' => $m->contrato_id,
            'tipo_servico_id' => $tipo->id,
            'turno' => $tipo->turno,
            'km_inicial' => $this->painel[$veiculo->id],
            'iniciada_em' => $inicio,
            'data_operacao' => $inicio->toDateString(),
            'observacao' => '[SIM] lançada pelo painel',
        ])->fechada($rodados, $duracao)->create();
        $this->painel[$veiculo->id] += $rodados;

        return true;
    }

    /** Os dois mandam a placa enquanto o veículo está livre e só depois escolhem o serviço. */
    private function disputa(Colaborador $a, Colaborador $b, Carbon $t): Generator
    {
        $this->marcar('dois motoristas disputam o mesmo veículo');
        $veiculo = $this->veiculos[$a->id];
        $km = $this->painel[$veiculo->id];

        foreach ([
            fn ($m) => $this->escrever($m, $veiculo->placa),
            fn ($m) => $this->tocar($m, $this->opcaoServico('entrada')),
            fn ($m) => $this->escrever($m, (string) $km),
        ] as $passo) {
            foreach ([$a, $b] as $m) {
                yield $t->addSeconds(20)->copy();
                $passo($m);
            }
        }

        $this->painel[$veiculo->id] += 40;
        foreach ([$a, $b] as $m) {
            yield $t->addMinutes(35)->copy();
            $this->escrever($m, (string) $this->painel[$veiculo->id]);
        }
    }

    /** Digita um zero a mais no km inicial e no final: as duas validações deixam passar. */
    private function digitoAMais(Colaborador $m, Carbon $t, bool $corrigir): Generator
    {
        $veiculo = $this->veiculos[$m->id];
        if (! empty($this->esquecidas[$m->id])) {
            yield $t->copy();
            $this->escrever($m, (string) $this->painel[$veiculo->id]);
            $this->esquecidas[$m->id] = false;
        }

        $this->marcar('dígito a mais no km inicial e no final');
        yield $t->addMinute()->copy();
        $this->escrever($m, $veiculo->placa);
        yield $t->addMinute()->copy();
        $this->tocar($m, $this->opcaoServico('entrada'));
        yield $t->addMinute()->copy();
        $this->escrever($m, $this->painel[$veiculo->id].'0');
        $this->painel[$veiculo->id] += 40;
        yield $t->addMinutes(50)->copy();
        $this->escrever($m, $this->painel[$veiculo->id].'0');

        if ($corrigir && ($p = Partida::where('colaborador_id', $m->id)->latest('id')->first())) {
            $this->correcoes[$p->id] = $t->copy()->addDays(2)->toDateString();
        }
    }

    /** O administrador edita a partida no painel dois dias depois. */
    private function corrigirPeloPainel(Carbon $dia): void
    {
        foreach ($this->correcoes as $id => $data) {
            if ($data !== $dia->toDateString()) {
                continue;
            }
            Carbon::setTestNow($dia->copy()->setTime(0, 30));
            $p = Partida::findOrFail($id);
            $inicial = intdiv((int) $p->km_inicial, 10);
            $final = intdiv((int) $p->km_final, 10);
            $p->update(['km_inicial' => $inicial, 'km_final' => $final, 'km_rodados' => $final - $inicial, 'observacao' => '[SIM] km corrigido pelo painel']);
        }
    }

    // ---------------------------------------------------------------- mensagens

    private function escrever(Colaborador $m, string $texto, ?string $id = null): string
    {
        return $this->receber($m, ['type' => 'text', 'text' => ['body' => $texto]], $id);
    }

    /** Toca em um botão ou linha de lista. $opcao é o id, ou uma regex procurada na última resposta do bot. */
    private function tocar(Colaborador $m, ?string $opcao): string
    {
        $id = $opcao !== null && str_starts_with($opcao, '/') ? $this->bot->opcao($m->whatsapp, $opcao) : $opcao;
        if ($id === null) {
            throw new RuntimeException("Opção {$opcao} não oferecida. Bot respondeu: ".$this->bot->texto($m->whatsapp));
        }
        $tipo = str_starts_with($id, 'servico:') ? 'list_reply' : 'button_reply';

        return $this->receber($m, ['type' => 'interactive', 'interactive' => ['type' => $tipo, $tipo => ['id' => $id, 'title' => '']]]);
    }

    private function receber(Colaborador $m, array $conteudo, ?string $id = null): string
    {
        $id ??= 'wamid.SIM.'.(++$this->mensagens);
        $this->router->tratarMensagem(['id' => $id, 'from' => $m->whatsapp, 'timestamp' => (string) now()->timestamp, ...$conteudo]);

        return $id;
    }

    /** Resposta diferente da esperada entra no relatório como erro. */
    private function esperado(Colaborador $m, string $trecho): void
    {
        if (! str_contains($this->bot->texto($m->whatsapp), $trecho)) {
            $this->marcar('!! resposta inesperada: "'.mb_substr(strtok($this->bot->texto($m->whatsapp), "\n"), 0, 70).'"');
        }
    }

    // --------------------------------------------------------------- utilidades

    private function opcaoServico(string $codigo): string
    {
        static $ids = [];
        $ids[$codigo] ??= TipoServico::where('codigo', $codigo)->value('id');

        return "/^servico:\d+:{$ids[$codigo]}$/";
    }

    private function veiculoEmUsoPorOutro(Colaborador $m): ?Veiculo
    {
        return Partida::with('veiculo')
            ->where('status', StatusPartida::Aberta)
            ->where('colaborador_id', '!=', $m->id)
            ->whereIn('veiculo_id', array_keys($this->painel))
            ->first()?->veiculo;
    }

    /** O mesmo km, do jeito que cada um digita. */
    private function formatos(int $km): string
    {
        return match (mt_rand(1, 4)) {
            1 => RegrasKm::formatar($km),
            2 => $km.' km',
            3 => number_format($km, 0, '', ' '),
            default => (string) $km,
        };
    }

    private function chance(int $porcento): bool
    {
        return mt_rand(1, 100) <= $porcento;
    }

    private function marcar(string $ocorrencia): void
    {
        $this->ocorrencias[$ocorrencia] = ($this->ocorrencias[$ocorrencia] ?? 0) + 1;
    }

    // ---------------------------------------------------------------- relatório

    private function relatorio(): void
    {
        $partidas = Partida::with(['colaborador', 'veiculo'])
            ->whereIn('veiculo_id', array_keys($this->painel))
            ->orderBy('iniciada_em')->orderBy('id')->get();
        $realizadas = $partidas->whereIn('status', StatusPartida::realizadas());

        $this->command?->info("Mensagens: {$this->mensagens} · Partidas: {$partidas->count()} · Km rodados: ".RegrasKm::formatar((int) $realizadas->sum('km_rodados')));
        $this->command?->table(['Status', 'Partidas'], $partidas->countBy(fn ($p) => $p->status->getLabel())->map(fn ($n, $s) => [$s, $n])->values()->all());
        ksort($this->ocorrencias);
        $this->command?->table(['Situação simulada', 'Vezes'], collect($this->ocorrencias)->map(fn ($n, $s) => [$s, $n])->values()->all());

        $achados = [];
        foreach ($realizadas->groupBy('veiculo_id') as $doVeiculo) {
            $anterior = null;
            foreach ($doVeiculo as $p) {
                if ($anterior && ($anterior->encerrada_em === null || $p->iniciada_em < $anterior->encerrada_em)) {
                    $achados['Mesmo veículo com duas partidas ao mesmo tempo'][] = $p;
                } elseif ($anterior && $p->km_inicial < $anterior->km_final) {
                    $achados['Km inicial menor que o final da partida anterior'][] = $p;
                }
                $anterior = $p;
            }
        }
        foreach ($realizadas as $p) {
            if ($p->km_inicial > 1_000_000) {
                $achados['Km acima de 1 milhão aceito'][] = $p;
            }
            if ($p->status === StatusPartida::Fechada && $p->km_rodados === 0) {
                $achados['Partida encerrada com 0 km'][] = $p;
            }
            if ($p->status === StatusPartida::Fechada && $p->km_rodados !== $p->km_final - $p->km_inicial) {
                $achados['Km rodados não bate com inicial e final'][] = $p;
            }
            if ($p->iniciada_em->diffInHours($p->encerrada_em ?? now()) > 12) {
                $achados['Partida com mais de 12 horas, sem alerta'][] = $p;
            }
        }

        $this->command?->table(['Achado no banco', 'Partidas', 'Exemplos (#id placa data)'], collect($achados)->map(fn ($l, $nome) => [
            $nome, count($l),
            collect($l)->take(-3)->map(fn ($p) => "#{$p->id} {$p->veiculo->placa} {$p->iniciada_em->format('d/m')}")->implode(', '),
        ])->values()->all());
    }
}

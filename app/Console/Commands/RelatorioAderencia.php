<?php

namespace App\Console\Commands;

use App\Enums\Turno;
use App\Models\OperacaoTurno;
use App\Models\User;
use App\Services\Operacao\Aderencia;
use App\Services\Operacao\AderenciaService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Aderência do dia no terminal (o mesmo cálculo que o painel vai usar).
 *
 *   php artisan operacao:aderencia                      (hoje)
 *   php artisan operacao:aderencia 2026-11-19
 *   php artisan operacao:aderencia 2026-11-19 --confirmar=manha --admin=admin@esplendor.com.br
 */
class RelatorioAderencia extends Command
{
    protected $signature = 'operacao:aderencia
        {data? : AAAA-MM-DD (padrão: hoje)}
        {--confirmar= : manha ou tarde — fecha o turno}
        {--admin= : e-mail do administrador que confirma}';

    protected $description = 'Mostra a aderência (programadas x realizadas) por contrato e turno';

    public function handle(AderenciaService $servico): int
    {
        $data = $this->argument('data') ? Carbon::parse($this->argument('data')) : today();

        if ($turnoConfirmar = $this->option('confirmar')) {
            $admin = User::where('email', $this->option('admin'))->first();
            if (! $admin) {
                $this->error('Informe --admin com o e-mail de um usuário administrador.');

                return self::FAILURE;
            }
            $operacao = $servico->gerar($data, Turno::from($turnoConfirmar));
            $servico->confirmar($operacao, $admin);
            $this->info("Turno {$operacao->turno->rotulo()} de {$data->format('d/m/Y')} confirmado.");
        }

        $r = $servico->relatorioDoDia($data);

        foreach (Turno::cases() as $turno) {
            $t = $r['turnos'][$turno->value];
            $this->newLine();
            $this->line("<options=bold>{$data->format('d/m/Y')} · ".mb_strtoupper($turno->rotulo())."</> ({$t['status']})");

            $this->table(
                ['Contrato', 'Prog.', 'Real.', 'Aderência', 'Veículos'],
                [
                    ...array_map(fn ($l) => [
                        $l['contrato'],
                        $l['programadas'],
                        $l['realizadas'].($l['ajustado'] ? '*' : ''),
                        Aderencia::formatar($l['percentual']),
                        implode(', ', array_map(fn ($v) => "{$v['placa']} ({$v['motorista']})", $l['veiculos'])),
                    ], $t['linhas']),
                    ['<options=bold>TOTAL</>', $t['total']['programadas'], $t['total']['realizadas'], Aderencia::formatar($t['total']['percentual']), ''],
                ],
            );
        }

        $f = $r['frota'];
        $this->newLine();
        $this->line('<options=bold>Aderência do dia: '.Aderencia::formatar($r['dia']['percentual']).'</>'
            ." ({$r['dia']['realizadas']} de {$r['dia']['programadas']} partidas)");
        $this->line("Frota ativa: {$f['ativa']} · alocada em contratos: {$f['alocada']} (".Aderencia::formatar($f['percentual_alocada']).')'
            ." · em operação hoje: {$f['em_operacao']} (".Aderencia::formatar($f['percentual_em_operacao']).')');
        $this->line('<fg=gray>* número ajustado pelo administrador</>');

        return self::SUCCESS;
    }
}

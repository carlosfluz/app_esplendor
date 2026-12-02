<?php

namespace App\Services\Operacao;

use App\Enums\Turno;
use App\Models\Contrato;
use App\Models\ContratoProgramacao;
use App\Models\OperacaoTurno;
use App\Models\OperacaoTurnoContrato;
use App\Models\Partida;
use App\Models\User;
use App\Models\Veiculo;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Aderência diária (partidas programadas x realizadas), por contrato e turno.
 *
 * Fluxo:
 *   gerar()     → monta/atualiza o turno com as partidas lançadas pelos motoristas
 *   ajustar()   → o administrador corrige o número de um contrato (fica marcado como ajustado)
 *   confirmar() → o administrador fecha o turno; depois disso nada muda sozinho
 */
class AderenciaService
{
    public function gerar(CarbonInterface $data, Turno $turno): OperacaoTurno
    {
        return DB::transaction(function () use ($data, $turno) {
            $operacao = OperacaoTurno::firstOrCreate(['data' => $data->toDateString(), 'turno' => $turno]);

            if ($operacao->confirmado()) {
                return $operacao->load('contratos.contrato');
            }

            $programadas = ContratoProgramacao::where('turno', $turno)->pluck('partidas', 'contrato_id');

            $realizadas = Partida::realizadas()
                ->whereDate('data_operacao', $data)
                ->where('turno', $turno)
                ->whereNotNull('contrato_id')
                ->selectRaw('contrato_id, count(*) as qtd')
                ->groupBy('contrato_id')
                ->pluck('qtd', 'contrato_id');

            // Contratos com programação OU com partida lançada (partida em contrato sem programação aparece também)
            $contratoIds = $programadas->keys()->merge($realizadas->keys())->unique();

            foreach ($contratoIds as $contratoId) {
                $linha = OperacaoTurnoContrato::firstOrNew([
                    'operacao_turno_id' => $operacao->id,
                    'contrato_id' => $contratoId,
                ]);
                $linha->programadas = (int) ($programadas[$contratoId] ?? 0);
                $linha->realizadas_calculadas = (int) ($realizadas[$contratoId] ?? 0);
                if (! $linha->ajustado) {
                    $linha->realizadas = $linha->realizadas_calculadas;
                }
                $linha->save();
            }

            return $operacao->load('contratos.contrato');
        });
    }

    public function ajustar(OperacaoTurnoContrato $linha, int $realizadas, ?string $observacao, User $admin): void
    {
        if ($linha->turno->confirmado()) {
            throw new RuntimeException('Turno já confirmado. Reabra antes de ajustar.');
        }

        $linha->update([
            'realizadas' => $realizadas,
            'ajustado' => $realizadas !== $linha->realizadas_calculadas,
            'observacao' => trim(($observacao ?? '').' (ajustado por '.$admin->name.')'),
        ]);
    }

    public function confirmar(OperacaoTurno $operacao, User $admin): void
    {
        $this->gerar($operacao->data, $operacao->turno); // garante números atualizados antes de fechar
        $operacao->update(['status' => 'confirmado', 'confirmado_por' => $admin->id, 'confirmado_em' => now()]);
    }

    public function reabrir(OperacaoTurno $operacao): void
    {
        $operacao->update(['status' => 'aberto', 'confirmado_por' => null, 'confirmado_em' => null]);
    }

    /**
     * Tudo que o relatório do dia precisa, nos dois turnos.
     *
     * @return array{
     *   data: string,
     *   turnos: array<string, array{status: string, linhas: array, total: array}>,
     *   dia: array{programadas: int, realizadas: int, percentual: ?float},
     *   frota: array{ativa: int, alocada: int, em_operacao: int, percentual_alocada: ?float, percentual_em_operacao: ?float}
     * }
     */
    public function relatorioDoDia(CarbonInterface $data): array
    {
        $turnos = [];
        $todasLinhas = [];

        foreach (Turno::cases() as $turno) {
            $operacao = $this->gerar($data, $turno)->load('confirmadoPor');

            $partidas = Partida::realizadas()
                ->with(['veiculo', 'colaborador'])
                ->whereDate('data_operacao', $data)
                ->where('turno', $turno)
                ->orderBy('iniciada_em')
                ->get()
                ->groupBy('contrato_id');

            $linhas = $operacao->contratos
                ->sortBy(fn ($l) => [$l->contrato->ordem_relatorio, $l->contrato->rotulo()])
                ->map(fn (OperacaoTurnoContrato $l) => [
                    'id' => $l->id,
                    'contrato' => $l->contrato->rotulo(),
                    'calculadas' => $l->realizadas_calculadas,
                    'observacao' => $l->observacao,
                    'programadas' => $l->programadas,
                    'realizadas' => $l->realizadas,
                    'percentual' => $l->percentual(),
                    'ajustado' => $l->ajustado,
                    'veiculos' => ($partidas[$l->contrato_id] ?? collect())
                        ->map(fn (Partida $p) => ['placa' => $p->veiculo->placa, 'motorista' => $p->colaborador->nome])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all();

            $todasLinhas = [...$todasLinhas, ...$linhas];
            $turnos[$turno->value] = [
                'id' => $operacao->id,
                'rotulo' => $turno->rotulo(),
                'status' => $operacao->status,
                'confirmado_em' => $operacao->confirmado_em?->format('d/m H:i'),
                'confirmado_por' => $operacao->confirmadoPor?->name,
                'linhas' => $linhas,
                'total' => Aderencia::total($linhas),
            ];
        }

        $ativa = Veiculo::where('ativo', true)->count();
        $alocada = Veiculo::where('ativo', true)
            ->whereHas('contratos', fn ($q) => $q->where('ativo', true)
                ->where(fn ($q) => $q->whereNull('data_fim')->orWhere('data_fim', '>=', $data->toDateString())))
            ->count();
        $emOperacao = Partida::realizadas()->whereDate('data_operacao', $data)->distinct('veiculo_id')->count('veiculo_id');

        return [
            'data' => $data->toDateString(),
            'turnos' => $turnos,
            'dia' => Aderencia::total($todasLinhas),
            'frota' => [
                'ativa' => $ativa,
                'alocada' => $alocada,
                'em_operacao' => $emOperacao,
                'percentual_alocada' => Aderencia::percentual($alocada, $ativa),
                'percentual_em_operacao' => Aderencia::percentual($emOperacao, $ativa),
            ],
        ];
    }
}

<?php

namespace App\Services\Operacao;

/** Cálculos da aderência (sem dependência do Laravel). */
class Aderencia
{
    /** Realizadas / programadas em %. Null quando não há programação (no Excel aparecia #DIV/0!). */
    public static function percentual(int $realizadas, int $programadas): ?float
    {
        if ($programadas <= 0) {
            return null;
        }

        return round($realizadas / $programadas * 100, 1);
    }

    /**
     * Soma várias linhas [programadas, realizadas] e devolve o percentual geral.
     *
     * @param  iterable<array{programadas: int, realizadas: int}>  $linhas
     * @return array{programadas: int, realizadas: int, percentual: ?float}
     */
    public static function total(iterable $linhas): array
    {
        $programadas = 0;
        $realizadas = 0;
        foreach ($linhas as $l) {
            $programadas += (int) $l['programadas'];
            $realizadas += (int) $l['realizadas'];
        }

        return [
            'programadas' => $programadas,
            'realizadas' => $realizadas,
            'percentual' => self::percentual($realizadas, $programadas),
        ];
    }

    public static function formatar(?float $percentual): string
    {
        return $percentual === null ? '—' : str_replace('.', ',', rtrim(rtrim(number_format($percentual, 1, '.', ''), '0'), '.')).'%';
    }
}

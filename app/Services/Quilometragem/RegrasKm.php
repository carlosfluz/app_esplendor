<?php

namespace App\Services\Quilometragem;

/**
 * Regras de validação do km digitado pelo motorista.
 * Sem dependência do Laravel, para poder testar isoladamente.
 */
class RegrasKm
{
    /** Acima disto numa única partida, provavelmente é erro de digitação. */
    public const MAX_KM_POR_PARTIDA = 800;

    /** Diferença entre o último km conhecido e o km inicial que gera alerta (km rodado sem registro). */
    public const SALTO_ALERTA = 30;

    /** "456.198", "456198", "456 198 km" → 456198. Retorna null se não for número. */
    public static function interpretar(string $texto): ?int
    {
        $texto = trim(mb_strtolower($texto));
        $texto = preg_replace('/\s*km$/', '', $texto);

        if (! preg_match('/^\d{1,3}([.\s]?\d{3})*$|^\d+$/', $texto)) {
            return null;
        }

        $km = (int) preg_replace('/\D/', '', $texto);

        return $km > 0 && $km < 10_000_000 ? $km : null;
    }

    /**
     * @return array{erro: ?string, alertas: string[]}
     */
    public static function validarInicial(int $km, ?int $ultimoKmVeiculo): array
    {
        if ($ultimoKmVeiculo === null) {
            return ['erro' => null, 'alertas' => []];
        }

        if ($km < $ultimoKmVeiculo) {
            return [
                'erro' => 'O KM inicial ('.self::formatar($km).') é menor que o último registrado para este veículo ('.self::formatar($ultimoKmVeiculo).'). Confira o painel e envie de novo.',
                'alertas' => [],
            ];
        }

        $alertas = [];
        if ($km - $ultimoKmVeiculo > self::SALTO_ALERTA) {
            $alertas[] = ($km - $ultimoKmVeiculo).' km desde o último registro ('.self::formatar($ultimoKmVeiculo).') sem partida lançada.';
        }

        return ['erro' => null, 'alertas' => $alertas];
    }

    /**
     * @return array{erro: ?string}
     */
    public static function validarFinal(int $kmFinal, int $kmInicial): array
    {
        if ($kmFinal < $kmInicial) {
            return ['erro' => 'O KM final ('.self::formatar($kmFinal).') é menor que o inicial ('.self::formatar($kmInicial).'). Confira e envie de novo.'];
        }

        if ($kmFinal - $kmInicial > self::MAX_KM_POR_PARTIDA) {
            return ['erro' => 'Isso daria '.self::formatar($kmFinal - $kmInicial).' km rodados nesta partida. Confira o número e envie de novo.'];
        }

        return ['erro' => null];
    }

    public static function formatar(int $km): string
    {
        return number_format($km, 0, ',', '.');
    }
}

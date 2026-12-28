<?php

namespace Database\Factories;

use App\Models\Empresa;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Veículo fictício, reconhecido pelo grupo "SIMULACAO".
 *
 * @extends Factory<Veiculo>
 */
class VeiculoFactory extends Factory
{
    public const GRUPO = 'SIMULACAO';

    protected $model = Veiculo::class;

    public function definition(): array
    {
        [$tipo, $modelo] = fake()->randomElement([
            ['micro_onibus', 'MICRO-ONIBUS'],
            ['onibus', 'ONIBUS'],
            ['van', 'VAN'],
        ]);

        return [
            'empresa_id' => fn () => Empresa::query()->orderBy('id')->value('id'),
            'placa' => fake()->unique()->numerify('SIM#Z##'),
            'tipo' => $tipo,
            'modelo' => $modelo,
            'grupo' => self::GRUPO,
            'ativo' => true,
        ];
    }
}

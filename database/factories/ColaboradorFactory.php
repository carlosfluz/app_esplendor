<?php

namespace Database\Factories;

use App\Enums\Perfil;
use App\Models\Colaborador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Motorista fictício. O DDD 00 não existe: o número nunca pertence a uma pessoa real.
 *
 * @extends Factory<Colaborador>
 */
class ColaboradorFactory extends Factory
{
    public const PREFIXO_WHATSAPP = '55009';

    protected $model = Colaborador::class;

    public function definition(): array
    {
        return [
            'nome' => '[SIM] '.fake('pt_BR')->firstName().' '.fake('pt_BR')->lastName(),
            'funcao' => 'Motorista',
            'whatsapp' => self::PREFIXO_WHATSAPP.fake()->unique()->numerify('########'),
            'perfis' => [Perfil::Motorista->value],
            'ativo' => true,
        ];
    }
}

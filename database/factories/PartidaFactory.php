<?php

namespace Database\Factories;

use App\Enums\StatusPartida;
use App\Models\Partida;
use App\Models\TipoServico;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * Partida gravada direto no banco, como a lançada pelo administrador no painel.
 * As partidas do WhatsApp são geradas pelo SimulacaoQuilometragemSeeder, que passa pelo bot.
 *
 * @extends Factory<Partida>
 */
class PartidaFactory extends Factory
{
    protected $model = Partida::class;

    public function definition(): array
    {
        $inicio = Carbon::instance(fake()->dateTimeBetween('-30 days', '-1 day'));
        $km = fake()->numberBetween(20_000, 400_000);

        return [
            'colaborador_id' => ColaboradorFactory::new(),
            'veiculo_id' => VeiculoFactory::new(),
            'tipo_servico_id' => fn () => TipoServico::where('ativo', true)->orderBy('ordem')->value('id'),
            'turno' => fn (array $a) => TipoServico::find($a['tipo_servico_id'])?->turno,
            'status' => StatusPartida::Aberta,
            'data_operacao' => $inicio->toDateString(),
            'km_inicial' => $km,
            'iniciada_em' => $inicio,
        ];
    }

    public function fechada(int $kmRodados = 40, int $minutos = 60): static
    {
        return $this->state(fn (array $a) => [
            'status' => StatusPartida::Fechada,
            'km_final' => $a['km_inicial'] + $kmRodados,
            'km_rodados' => $kmRodados,
            'encerrada_em' => Carbon::parse($a['iniciada_em'])->addMinutes($minutos),
        ]);
    }

    public function cancelada(): static
    {
        return $this->state(['status' => StatusPartida::Cancelada]);
    }
}

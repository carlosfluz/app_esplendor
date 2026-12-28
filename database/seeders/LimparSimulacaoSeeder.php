<?php

namespace Database\Seeders;

use App\Models\Colaborador;
use App\Models\Partida;
use App\Models\Veiculo;
use Database\Factories\ColaboradorFactory;
use Database\Factories\VeiculoFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Apaga só o que a simulação criou (motoristas com DDD 00 e veículos do grupo SIMULACAO).
 *   php artisan db:seed --class=LimparSimulacaoSeeder
 */
class LimparSimulacaoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403, 'Simulação só roda em ambiente local ou de teste.');

        DB::transaction(function () {
            $numeros = ColaboradorFactory::PREFIXO_WHATSAPP.'%';
            $motoristas = Colaborador::where('whatsapp', 'like', $numeros)->pluck('id');
            $veiculos = Veiculo::where('grupo', VeiculoFactory::GRUPO)->pluck('id');

            Partida::whereIn('colaborador_id', $motoristas)->whereIn('veiculo_id', $veiculos)->delete();
            DB::table('whatsapp_mensagens')->where('wa_id', 'like', $numeros)->delete();
            Colaborador::whereKey($motoristas)->delete();
            // Explícito: em tabelas MyISAM não há chave estrangeira nem cascade.
            DB::table('contrato_veiculo')->whereIn('veiculo_id', $veiculos)->delete();
            Veiculo::whereKey($veiculos)->delete();
        });
    }
}

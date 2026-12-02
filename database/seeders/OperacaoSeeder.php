<?php

namespace Database\Seeders;

use App\Enums\Turno;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\ContratoProgramacao;
use App\Models\Empresa;
use App\Models\TipoServico;
use Illuminate\Database\Seeder;

/**
 * Tipos de serviço do controle de quilometragem e contratos com a programação
 * tirada da planilha de aderência de 19/11/2026. Ajuste pelo painel depois.
 * Pode rodar de novo: localiza pelo código/nome e só atualiza.
 */
class OperacaoSeeder extends Seeder
{
    public function run(): void
    {
        $servicos = [
            // codigo, nome (máx. 24), turno que conta na aderência
            ['entrada', 'Entrada', Turno::Manha],
            ['rota_interna', 'Rota interna', null],
            ['saida', 'Saída', Turno::Tarde],
            ['rota_turno', 'Rota turno', null],
            ['outro', 'Outro', null],
        ];
        foreach ($servicos as $ordem => [$codigo, $nome, $turno]) {
            TipoServico::updateOrCreate(['codigo' => $codigo], ['nome' => $nome, 'turno' => $turno, 'ordem' => $ordem + 1]);
        }

        // nome no relatório => [manhã, tarde]
        $programacao = [
            'CMPC' => [1, 1],
            'ILLUMINAR' => [2, 2],
            'MAKRO' => [7, 7],
            'MANANCIAL' => [2, 2],
            'MOVO' => [5, 5],
            'NACIONAL GÁS' => [1, 1],
            'PARAGUAÇU' => [1, 1],
            'PPL' => [5, 5],
            'SUPERUS' => [1, 1],
            'ESCOLAR' => [4, 4],
            'ESPECIAL' => [0, 0],
        ];

        $empresa = Empresa::where('cnpj', '39.283.959/0001-17')->firstOrFail();

        $ordem = 0;
        foreach ($programacao as $nome => [$manha, $tarde]) {
            $cliente = Cliente::firstOrCreate(['nome' => $nome]);
            $contrato = Contrato::firstOrCreate(
                ['nome' => $nome],
                ['empresa_id' => $empresa->id, 'cliente_id' => $cliente->id, 'ativo' => true],
            );
            $contrato->update(['ordem_relatorio' => ++$ordem]);

            ContratoProgramacao::updateOrCreate(['contrato_id' => $contrato->id, 'turno' => Turno::Manha], ['partidas' => $manha]);
            ContratoProgramacao::updateOrCreate(['contrato_id' => $contrato->id, 'turno' => Turno::Tarde], ['partidas' => $tarde]);
        }
    }
}

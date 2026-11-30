<?php

namespace App\Console\Commands;

use App\Models\Checklist;
use App\Models\Veiculo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Apaga checklists já registrados, com respostas, avarias, fotos (banco e arquivos).
 * NÃO mexe em modelos de checklist, veículos, vistoriadores, empresas, contratos nem nos Flows.
 *
 *   php artisan checklist:limpar                     (todos, pede confirmação)
 *   php artisan checklist:limpar --placa=TST1A11     (só de um veículo)
 *   php artisan checklist:limpar --mensagens         (também apaga o log de mensagens do WhatsApp)
 *   php artisan checklist:limpar --force             (sem perguntar)
 */
class LimparChecklists extends Command
{
    protected $signature = 'checklist:limpar
        {--placa= : apaga só os checklists deste veículo}
        {--mensagens : também limpa a tabela whatsapp_mensagens}
        {--force : não pede confirmação}';

    protected $description = 'Apaga os checklists registrados (respostas, avarias e fotos), mantendo os cadastros';

    public function handle(): int
    {
        $consulta = Checklist::query();

        if ($placa = $this->option('placa')) {
            $veiculo = Veiculo::where('placa', Veiculo::normalizarPlaca($placa))->first();
            if (! $veiculo) {
                $this->error("Placa {$placa} não encontrada.");

                return self::FAILURE;
            }
            $consulta->where('veiculo_id', $veiculo->id);
        }

        $total = (clone $consulta)->count();
        if ($total === 0) {
            $this->info('Nenhum checklist para apagar.');

            return self::SUCCESS;
        }

        $this->table(['Status', 'Quantidade'], (clone $consulta)
            ->selectRaw('status, count(*) as qtd')
            ->groupBy('status')
            ->get()
            ->map(fn ($l) => [$l->status->value ?? $l->status, $l->qtd])
            ->all());

        $aviso = app()->isProduction() ? ' (AMBIENTE DE PRODUÇÃO)' : '';
        if (! $this->option('force')
            && ! $this->confirm("Apagar {$total} checklist(s) com respostas, avarias e fotos{$aviso}? Não tem volta.")) {
            $this->line('Cancelado.');

            return self::SUCCESS;
        }

        $arquivos = 0;
        $pastas = [];

        $consulta->with('fotos')->chunkById(100, function ($checklists) use (&$arquivos, &$pastas) {
            foreach ($checklists as $checklist) {
                foreach ($checklist->fotos as $foto) {
                    if ($foto->caminho && $foto->disco) {
                        Storage::disk($foto->disco)->delete($foto->caminho);
                        $pastas[$foto->disco][dirname($foto->caminho)] = true;
                        $arquivos++;
                    }
                }
                // respostas, avarias e fotos saem junto (cascadeOnDelete)
                DB::transaction(fn () => $checklist->delete());
            }
        });

        foreach ($pastas as $disco => $lista) {
            foreach (array_keys($lista) as $pasta) {
                if (empty(Storage::disk($disco)->allFiles($pasta))) {
                    Storage::disk($disco)->deleteDirectory($pasta);
                }
            }
        }

        $this->info("Apagados {$total} checklist(s) e {$arquivos} arquivo(s) de foto.");

        if ($this->option('mensagens') && $this->option('placa')) {
            $this->warn('--mensagens ignorado: o log de mensagens só é limpo por inteiro, sem --placa.');
        } elseif ($this->option('mensagens')) {
            $qtd = DB::table('whatsapp_mensagens')->delete();
            $this->info("Apagadas {$qtd} mensagem(ns) do log do WhatsApp.");
        }

        return self::SUCCESS;
    }
}

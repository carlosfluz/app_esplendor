<?php

namespace App\Filament\Admin\Pages;

use App\Enums\StatusPartida;
use App\Models\Colaborador;
use App\Models\Partida;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use UnitEnum;

/**
 * "Controle de quilometragem individual" do papel, montado a partir das partidas
 * lançadas pelo motorista no WhatsApp. Escolhe motorista e mês; dá para imprimir.
 */
class ControleQuilometragem extends Page
{
    protected string $view = 'filament.pages.controle-quilometragem';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Operação';

    protected static ?string $navigationLabel = 'Controle de quilometragem';

    protected static ?string $title = 'Controle de quilometragem individual';

    protected static ?string $slug = 'controle-quilometragem';

    protected static ?int $navigationSort = 2;

    public ?string $colaboradorId = null;

    public string $mes = '';

    public function mount(): void
    {
        $this->mes = (string) request()->query('mes', today()->format('Y-m'));
        $this->colaboradorId = request()->query('motorista');
    }

    protected function getViewData(): array
    {
        $motoristas = Colaborador::whereJsonContains('perfis', 'motorista')->orderBy('nome')->get();
        $motorista = $this->colaboradorId ? $motoristas->firstWhere('id', (int) $this->colaboradorId) : null;

        try {
            $inicio = Carbon::createFromFormat('Y-m', $this->mes)->startOfMonth();
        } catch (\Throwable) {
            $inicio = today()->startOfMonth();
        }

        $partidas = collect();
        if ($motorista) {
            $partidas = Partida::with(['veiculo', 'tipoServico', 'contrato.cliente'])
                ->where('colaborador_id', $motorista->id)
                ->whereIn('status', [StatusPartida::Aberta, StatusPartida::Fechada])
                ->whereBetween('data_operacao', [$inicio->toDateString(), $inicio->copy()->endOfMonth()->toDateString()])
                ->orderBy('iniciada_em')
                ->get();
        }

        return [
            'motoristas' => $motoristas,
            'motorista' => $motorista?->load('contrato.cliente'),
            'inicio' => $inicio,
            'partidas' => $partidas,
            'totalKm' => $partidas->sum('km_rodados'),
            'placas' => $partidas->pluck('veiculo.placa')->unique()->values(),
            'abertas' => $partidas->where('status', StatusPartida::Aberta)->count(),
            'comAlerta' => $partidas->filter(fn ($p) => ! empty($p->alertas))->count(),
        ];
    }
}

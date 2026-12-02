<?php

namespace App\Filament\Admin\Pages;

use App\Models\OperacaoTurno;
use App\Models\OperacaoTurnoContrato;
use App\Services\Operacao\AderenciaService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use RuntimeException;
use UnitEnum;

/**
 * Aderência do dia no formato da planilha: manhã e tarde por contrato,
 * com placas/motoristas, ajuste das realizadas e confirmação do turno.
 */
class AderenciaDiaria extends Page
{
    protected string $view = 'filament.pages.aderencia-diaria';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Operação';

    protected static ?string $navigationLabel = 'Aderência do dia';

    protected static ?string $title = 'Aderência do dia';

    protected static ?string $slug = 'aderencia';

    protected static ?int $navigationSort = 1;

    public string $data = '';

    public function mount(): void
    {
        $this->data = (string) request()->query('data', today()->toDateString());
    }

    protected function getViewData(): array
    {
        $data = $this->dataSelecionada();

        return [
            'dia' => $data,
            'relatorio' => app(AderenciaService::class)->relatorioDoDia($data),
        ];
    }

    public function diaAnterior(): void
    {
        $this->data = $this->dataSelecionada()->subDay()->toDateString();
    }

    public function proximoDia(): void
    {
        $this->data = $this->dataSelecionada()->addDay()->toDateString();
    }

    public function hoje(): void
    {
        $this->data = today()->toDateString();
    }

    public function ajustar(int $linhaId, mixed $valor): void
    {
        $linha = OperacaoTurnoContrato::with('turno')->findOrFail($linhaId);

        try {
            app(AderenciaService::class)->ajustar($linha, max(0, (int) $valor), null, auth()->user());
            Notification::make()->title('Ajuste salvo')->success()->send();
        } catch (RuntimeException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function confirmar(int $turnoId): void
    {
        $turno = OperacaoTurno::findOrFail($turnoId);
        app(AderenciaService::class)->confirmar($turno, auth()->user());

        Notification::make()
            ->title("Turno {$turno->turno->rotulo()} de {$turno->data->format('d/m/Y')} confirmado")
            ->success()
            ->send();
    }

    public function reabrir(int $turnoId): void
    {
        $turno = OperacaoTurno::findOrFail($turnoId);
        app(AderenciaService::class)->reabrir($turno);

        Notification::make()->title("Turno {$turno->turno->rotulo()} reaberto")->warning()->send();
    }

    private function dataSelecionada(): Carbon
    {
        try {
            return Carbon::parse($this->data ?: today())->startOfDay();
        } catch (\Throwable) {
            return today();
        }
    }
}

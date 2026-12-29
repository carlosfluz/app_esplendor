<?php

namespace App\Filament\Admin\Resources\Partidas\Pages;

use App\Filament\Admin\Resources\Partidas\PartidaResource;
use App\Models\Contrato;
use App\Services\Quilometragem\RelatorioPartidas;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListPartidas extends ListRecords
{
    protected static string $resource = PartidaResource::class;

    /** Usa toda a largura da tela: a tabela tem muitas informações. */
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            $this->relatorioAction(),
            CreateAction::make(),
        ];
    }

    public function getFooter(): ?View
    {
        return view('filament.pages.partials.partidas-compacta');
    }

    private function relatorioAction(): Action
    {
        return Action::make('relatorio')
            ->label('Relatório por contrato')
            ->icon('heroicon-o-document-arrow-down')
            ->color('gray')
            ->modalDescription('Partidas abertas e encerradas do contrato no período. Canceladas não entram.')
            ->modalSubmitActionLabel('Gerar relatório')
            ->modalWidth('lg')
            ->schema([
                Select::make('contrato_id')
                    ->label('Contrato')
                    ->options(fn () => Contrato::with('cliente')->get()
                        ->mapWithKeys(fn (Contrato $c) => [$c->id => $c->rotulo()])
                        ->sort())
                    ->searchable()
                    ->required(),
                DatePicker::make('de')->label('De')->default(fn () => today()->startOfMonth())->required(),
                DatePicker::make('ate')->label('Até')->default(fn () => today())->afterOrEqual('de')->required(),
                ToggleButtons::make('formato')
                    ->label('Formato')
                    ->options(['pdf' => 'PDF', 'excel' => 'Excel'])
                    ->icons(['pdf' => 'heroicon-o-document-text', 'excel' => 'heroicon-o-table-cells'])
                    ->default('pdf')
                    ->inline()
                    ->required(),
            ])
            ->action(fn (array $data, Action $action) => $this->gerarRelatorio($data, $action));
    }

    private function gerarRelatorio(array $data, Action $action): StreamedResponse
    {
        $relatorio = new RelatorioPartidas(
            Contrato::findOrFail($data['contrato_id']),
            Carbon::parse($data['de']),
            Carbon::parse($data['ate']),
        );
        $quantidade = $relatorio->partidas->count();
        $pdf = $data['formato'] === 'pdf';

        $aviso = match (true) {
            $quantidade === 0 => 'Nenhuma partida deste contrato no período.',
            $pdf && $quantidade > RelatorioPartidas::MAX_PDF => "São {$quantidade} partidas, e o PDF aceita até ".RelatorioPartidas::MAX_PDF.'. Escolha um período menor ou use o Excel.',
            default => null,
        };
        if ($aviso) {
            Notification::make()->title($aviso)->warning()->send();
            $action->halt(); // mantém a janela aberta para ajustar
        }

        $conteudo = $pdf ? $relatorio->pdf() : $relatorio->excel();

        return response()->streamDownload(
            fn () => print $conteudo,
            $relatorio->nomeArquivo($pdf ? 'pdf' : 'xlsx'),
            ['Content-Type' => $pdf ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}

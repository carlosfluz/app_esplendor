<?php

namespace App\Filament\Admin\Resources\Checklists;

use App\Enums\StatusChecklist;
use App\Enums\TipoChecklist;
use App\Filament\Admin\Resources\Checklists\Pages\ListChecklists;
use App\Filament\Admin\Resources\Checklists\Pages\ViewChecklist;
use App\Models\Checklist;
use App\Models\ChecklistAvaria;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Checklists recebidos pelo WhatsApp: só consulta (não se edita uma vistoria). */
class ChecklistResource extends Resource
{
    protected static ?string $model = Checklist::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Operação';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'checklist';

    protected static ?string $pluralModelLabel = 'checklists';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Vistoria')
                ->schema([
                    TextEntry::make('id')->label('Protocolo')->prefix('#'),
                    TextEntry::make('tipo')->badge(),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('veiculo.placa')->label('Placa'),
                    TextEntry::make('modelo.nome')->label('Formulário'),
                    TextEntry::make('vistoriador.nome')->label('Vistoriador'),
                    TextEntry::make('contrato.nome')->label('Contrato')->placeholder('—'),
                    TextEntry::make('concluido_em')->label('Enviado em')->dateTime('d/m/Y H:i')->placeholder('—'),
                    TextEntry::make('km')->label('KM')->numeric(thousandsSeparator: '.')->placeholder('—'),
                    TextEntry::make('horimetro')->label('Horímetro')->placeholder('—'),
                    TextEntry::make('combustivel_oitavos')->label('Combustível')->suffix('/8')->placeholder('—'),
                    TextEntry::make('total_nao_conformes')->label('Itens com problema'),
                ])
                ->columns(4),

            Section::make('Itens')
                ->schema([
                    RepeatableEntry::make('respostas')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('item.descricao')->hiddenLabel()->columnSpan(2),
                            TextEntry::make('valor_rotulo')
                                ->hiddenLabel()
                                ->badge()
                                ->color(fn ($record) => $record->nao_conforme ? 'danger' : ($record->valor === 'nao_aplicavel' ? 'gray' : 'success')),
                        ])
                        ->columns(3)
                        ->contained(false),
                ])
                ->collapsible(),

            Section::make('Avarias')
                ->schema([
                    RepeatableEntry::make('avarias')
                        ->hiddenLabel()
                        ->schema([
                            TextEntry::make('area')->hiddenLabel()->formatStateUsing(fn ($state) => ChecklistAvaria::AREAS[$state] ?? $state),
                            TextEntry::make('tipo')->hiddenLabel()->badge()->color('warning')
                                ->formatStateUsing(fn ($state) => ChecklistAvaria::TIPOS[$state] ?? $state),
                        ])
                        ->columns(2)
                        ->contained(false),
                    TextEntry::make('observacoes_avarias')->label('Detalhe das avarias')->placeholder('—'),
                ])
                ->collapsible(),

            Section::make('Fotos')
                ->schema([
                    RepeatableEntry::make('fotos')
                        ->hiddenLabel()
                        ->schema([
                            ImageEntry::make('url')->hiddenLabel()->imageHeight(180)
                                ->url(fn ($record) => $record->url, shouldOpenInNewTab: true),
                            TextEntry::make('categoria')->hiddenLabel()->badge()
                                ->formatStateUsing(fn ($state) => $state === 'avaria' ? 'Avaria' : 'Veículo'),
                        ])
                        ->grid(3),
                ])
                ->collapsible(),

            Section::make('Observações')
                ->schema([
                    TextEntry::make('observacoes')->hiddenLabel()->placeholder('Sem observações'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['veiculo', 'vistoriador', 'contrato']))
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('concluido_em')->label('Data')->dateTime('d/m/Y H:i')->sortable()->placeholder('—'),
                TextColumn::make('veiculo.placa')->label('Placa')->searchable(),
                TextColumn::make('tipo')->badge(),
                TextColumn::make('vistoriador.nome')->label('Vistoriador')->searchable(),
                TextColumn::make('contrato.nome')->label('Contrato')->placeholder('—'),
                TextColumn::make('km')->label('KM')->numeric(thousandsSeparator: '.')->placeholder('—'),
                TextColumn::make('total_nao_conformes')->label('Problemas')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'danger' : 'success'),
                TextColumn::make('status')->badge(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filter::make('periodo')
                    ->label('Período')
                    ->schema([
                        DatePicker::make('de')->label('De'),
                        DatePicker::make('ate')->label('Até'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['de'] ?? null, fn ($q, $d) => $q->whereDate('concluido_em', '>=', $d))
                        ->when($data['ate'] ?? null, fn ($q, $d) => $q->whereDate('concluido_em', '<=', $d))),
                SelectFilter::make('tipo')->options(TipoChecklist::class),
                SelectFilter::make('status')->options(StatusChecklist::class)->default(StatusChecklist::Concluido->value),
                SelectFilter::make('veiculo_id')->label('Veículo')->relationship('veiculo', 'placa')->searchable()->preload(),
                TernaryFilter::make('com_problema')
                    ->label('Com itens com problema')
                    ->queries(
                        true: fn (Builder $query) => $query->where('total_nao_conformes', '>', 0),
                        false: fn (Builder $query) => $query->where('total_nao_conformes', 0),
                    ),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChecklists::route('/'),
            'view' => ViewChecklist::route('/{record}'),
        ];
    }
}

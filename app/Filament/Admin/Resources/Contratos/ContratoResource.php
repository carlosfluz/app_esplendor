<?php

namespace App\Filament\Admin\Resources\Contratos;

use App\Enums\Turno;
use App\Filament\Admin\Resources\Contratos\Pages\CreateContrato;
use App\Filament\Admin\Resources\Contratos\Pages\EditContrato;
use App\Filament\Admin\Resources\Contratos\Pages\ListContratos;
use App\Models\Contrato;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ContratoResource extends Resource
{
    protected static ?string $model = Contrato::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'contrato';

    protected static ?string $pluralModelLabel = 'contratos';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contrato')
                ->schema([
                    TextInput::make('nome')
                        ->label('Nome no relatório')
                        ->required()
                        ->maxLength(60)
                        ->helperText('Como aparece na aderência: MOVO, PPL, MAKRO...'),
                    TextInput::make('numero')->label('Número')->maxLength(255),
                    Select::make('cliente_id')
                        ->label('Cliente')
                        ->relationship('cliente', 'nome')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->createOptionForm([TextInput::make('nome')->required()]),
                    Select::make('empresa_id')
                        ->label('Empresa')
                        ->relationship('empresa', 'razao_social')
                        ->required(),
                    DatePicker::make('data_inicio')->label('Início'),
                    DatePicker::make('data_fim')->label('Fim'),
                    TextInput::make('ordem_relatorio')->label('Ordem no relatório')->numeric()->default(0),
                    Toggle::make('ativo')->default(true)->inline(false),
                ])
                ->columns(2),

            Section::make('Partidas programadas')
                ->description('Quantas partidas o contrato tem em cada turno. É a base da aderência.')
                ->schema([
                    Repeater::make('programacoes')
                        ->label('Programações')
                        ->hiddenLabel()
                        ->relationship()
                        ->schema([
                            Select::make('turno')->options(Turno::class)->required()->distinct(),
                            TextInput::make('partidas')->numeric()->minValue(0)->required(),
                        ])
                        ->columns(2)
                        ->maxItems(2)
                        ->defaultItems(0)
                        ->addActionLabel('Adicionar turno'),
                ]),

            Section::make('Veículos alocados')
                ->schema([
                    Select::make('veiculos')
                        ->label('Veículos')
                        ->hiddenLabel()
                        ->relationship('veiculos', 'placa')
                        ->multiple()
                        ->searchable()
                        ->preload(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['cliente', 'programacoes'])->withCount('veiculos'))
            ->columns([
                TextColumn::make('nome')->label('Contrato')->searchable()->sortable(),
                TextColumn::make('cliente.nome')->label('Cliente')->searchable(),
                TextColumn::make('programacao')
                    ->label('Programadas')
                    ->state(fn (Contrato $record) => $record->programacoes
                        ->sortBy(fn ($p) => $p->turno->value === 'manha' ? 0 : 1)
                        ->map(fn ($p) => $p->turno->rotulo().': '.$p->partidas)
                        ->implode(' · ') ?: '—'),
                TextColumn::make('veiculos_count')->label('Veículos'),
                IconColumn::make('ativo')->boolean(),
            ])
            ->defaultSort('ordem_relatorio')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContratos::route('/'),
            'create' => CreateContrato::route('/create'),
            'edit' => EditContrato::route('/{record}/edit'),
        ];
    }
}

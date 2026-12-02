<?php

namespace App\Filament\Admin\Resources\Veiculos;

use App\Enums\TipoChecklist;
use App\Filament\Admin\Resources\Veiculos\Pages\CreateVeiculo;
use App\Filament\Admin\Resources\Veiculos\Pages\EditVeiculo;
use App\Filament\Admin\Resources\Veiculos\Pages\ListVeiculos;
use App\Models\Veiculo;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class VeiculoResource extends Resource
{
    protected static ?string $model = Veiculo::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'veículo';

    protected static ?string $pluralModelLabel = 'veículos';

    protected static ?string $recordTitleAttribute = 'placa';

    public const TIPOS = [
        'carro' => 'Carro',
        'caminhonete' => 'Caminhonete',
        'van' => 'Van',
        'micro_onibus' => 'Micro-ônibus',
        'onibus' => 'Ônibus',
        'caminhao_pipa' => 'Caminhão pipa',
        'caminhao_munk' => 'Caminhão munck',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('placa')
                ->required()
                ->maxLength(8)
                ->unique(ignoreRecord: true)
                ->helperText('Com ou sem hífen; é gravada como ABC1D23'),
            Select::make('tipo')->options(self::TIPOS)->required(),
            TextInput::make('modelo')->maxLength(255)->placeholder('Ex.: MICRO-ONIBUS, Mercedes-Benz'),
            TextInput::make('grupo')->maxLength(255),
            Select::make('empresa_id')->label('Empresa')->relationship('empresa', 'razao_social')->required(),
            Select::make('checklist_modelo_id')
                ->label('Modelo de checklist')
                ->relationship('modeloChecklist', 'nome')
                ->helperText('Define qual formulário o vistoriador recebe no WhatsApp'),
            Toggle::make('ativo')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('placa')->searchable()->sortable()->weight('bold'),
                TextColumn::make('tipo')->formatStateUsing(fn (?string $state) => self::TIPOS[$state] ?? $state)->sortable(),
                TextColumn::make('modelo')->searchable(),
                TextColumn::make('modeloChecklist.nome')->label('Checklist')->toggleable(),
                TextColumn::make('situacao')
                    ->label('Situação')
                    ->badge()
                    ->state(fn (Veiculo $record) => $record->ultimoChecklistConcluido()?->tipo === TipoChecklist::Entrega ? 'Com cliente' : 'Disponível')
                    ->color(fn (string $state) => $state === 'Com cliente' ? 'warning' : 'success'),
                TextColumn::make('empresa.razao_social')->label('Empresa')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('ativo')->boolean(),
            ])
            ->defaultSort('placa')
            ->filters([
                SelectFilter::make('tipo')->options(self::TIPOS),
                SelectFilter::make('empresa_id')->label('Empresa')->relationship('empresa', 'razao_social'),
                TernaryFilter::make('ativo'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVeiculos::route('/'),
            'create' => CreateVeiculo::route('/create'),
            'edit' => EditVeiculo::route('/{record}/edit'),
        ];
    }
}

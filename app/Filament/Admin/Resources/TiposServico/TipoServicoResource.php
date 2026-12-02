<?php

namespace App\Filament\Admin\Resources\TiposServico;

use App\Enums\Turno;
use App\Filament\Admin\Resources\TiposServico\Pages\CreateTipoServico;
use App\Filament\Admin\Resources\TiposServico\Pages\EditTipoServico;
use App\Filament\Admin\Resources\TiposServico\Pages\ListTiposServico;
use App\Models\TipoServico;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Entrada, Rota interna, Saída... (lista que o motorista vê no WhatsApp). */
class TipoServicoResource extends Resource
{
    protected static ?string $model = TipoServico::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static string|UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 50;

    protected static ?string $modelLabel = 'tipo de serviço';

    protected static ?string $pluralModelLabel = 'tipos de serviço';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nome')
                ->required()
                ->maxLength(24)
                ->helperText('Máximo 24 caracteres (limite da lista do WhatsApp)'),
            TextInput::make('codigo')->label('Código')->required()->unique(ignoreRecord: true)->maxLength(30)->alphaDash(),
            Select::make('turno')
                ->label('Conta na aderência do turno')
                ->options(Turno::class)
                ->placeholder('Não conta'),
            TextInput::make('ordem')->label('Ordem na lista')->numeric()->default(0),
            Toggle::make('ativo')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ordem')->sortable(),
                TextColumn::make('nome'),
                TextColumn::make('turno')->label('Conta na aderência')->badge()->placeholder('Não conta'),
                IconColumn::make('ativo')->boolean(),
            ])
            ->defaultSort('ordem')
            ->reorderable('ordem')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTiposServico::route('/'),
            'create' => CreateTipoServico::route('/create'),
            'edit' => EditTipoServico::route('/{record}/edit'),
        ];
    }
}

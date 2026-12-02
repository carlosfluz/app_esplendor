<?php

namespace App\Filament\Admin\Resources\Empresas;

use App\Filament\Admin\Resources\Empresas\Pages\CreateEmpresa;
use App\Filament\Admin\Resources\Empresas\Pages\EditEmpresa;
use App\Filament\Admin\Resources\Empresas\Pages\ListEmpresas;
use App\Models\Empresa;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EmpresaResource extends Resource
{
    protected static ?string $model = Empresa::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static string|UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 90;

    protected static ?string $modelLabel = 'empresa';

    protected static ?string $pluralModelLabel = 'empresas';

    protected static ?string $recordTitleAttribute = 'razao_social';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('razao_social')->label('Razão social')->required()->maxLength(255),
            TextInput::make('nome_fantasia')->label('Nome fantasia')->maxLength(255),
            TextInput::make('cnpj')->label('CNPJ')->required()->unique(ignoreRecord: true)->maxLength(18),
            TextInput::make('telefone')->tel()->maxLength(20),
            TextInput::make('endereco')->label('Endereço')->maxLength(255)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('razao_social')->label('Razão social')->searchable()->sortable(),
                TextColumn::make('cnpj')->label('CNPJ')->searchable(),
                TextColumn::make('telefone'),
                TextColumn::make('veiculos_count')->label('Veículos')->counts('veiculos'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmpresas::route('/'),
            'create' => CreateEmpresa::route('/create'),
            'edit' => EditEmpresa::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources\Veiculos;

use App\Filament\Admin\Resources\Veiculos\Pages\CreateVeiculo;
use App\Filament\Admin\Resources\Veiculos\Pages\EditVeiculo;
use App\Filament\Admin\Resources\Veiculos\Pages\ListVeiculos;
use App\Filament\Admin\Resources\Veiculos\Pages\ViewVeiculo;
use App\Filament\Admin\Resources\Veiculos\Schemas\VeiculoForm;
use App\Filament\Admin\Resources\Veiculos\Schemas\VeiculoInfolist;
use App\Filament\Admin\Resources\Veiculos\Tables\VeiculosTable;
use App\Models\Veiculo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class VeiculoResource extends Resource
{
    protected static ?string $model = Veiculo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Veículo';

    public static function form(Schema $schema): Schema
    {
        return VeiculoForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return VeiculoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VeiculosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVeiculos::route('/'),
            'create' => CreateVeiculo::route('/create'),
            'view' => ViewVeiculo::route('/{record}'),
            'edit' => EditVeiculo::route('/{record}/edit'),
        ];
    }
}

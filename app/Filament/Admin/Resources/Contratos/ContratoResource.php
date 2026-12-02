<?php

namespace App\Filament\Admin\Resources\Contratos;

use App\Filament\Admin\Resources\Contratos\Pages\CreateContrato;
use App\Filament\Admin\Resources\Contratos\Pages\EditContrato;
use App\Filament\Admin\Resources\Contratos\Pages\ListContratos;
use App\Filament\Admin\Resources\Contratos\Pages\ViewContrato;
use App\Filament\Admin\Resources\Contratos\Schemas\ContratoForm;
use App\Filament\Admin\Resources\Contratos\Schemas\ContratoInfolist;
use App\Filament\Admin\Resources\Contratos\Tables\ContratosTable;
use App\Models\Contrato;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ContratoResource extends Resource
{
    protected static ?string $model = Contrato::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Contrato';

    public static function form(Schema $schema): Schema
    {
        return ContratoForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ContratoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContratosTable::configure($table);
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
            'index' => ListContratos::route('/'),
            'create' => CreateContrato::route('/create'),
            'view' => ViewContrato::route('/{record}'),
            'edit' => EditContrato::route('/{record}/edit'),
        ];
    }
}

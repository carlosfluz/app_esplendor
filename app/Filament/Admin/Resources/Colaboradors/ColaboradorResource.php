<?php

namespace App\Filament\Admin\Resources\Colaboradors;

use App\Filament\Admin\Resources\Colaboradors\Pages\CreateColaborador;
use App\Filament\Admin\Resources\Colaboradors\Pages\EditColaborador;
use App\Filament\Admin\Resources\Colaboradors\Pages\ListColaboradors;
use App\Filament\Admin\Resources\Colaboradors\Pages\ViewColaborador;
use App\Filament\Admin\Resources\Colaboradors\Schemas\ColaboradorForm;
use App\Filament\Admin\Resources\Colaboradors\Schemas\ColaboradorInfolist;
use App\Filament\Admin\Resources\Colaboradors\Tables\ColaboradorsTable;
use App\Models\Colaborador;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ColaboradorResource extends Resource
{
    protected static ?string $model = Colaborador::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Colaborador';

    public static function form(Schema $schema): Schema
    {
        return ColaboradorForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ColaboradorInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ColaboradorsTable::configure($table);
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
            'index' => ListColaboradors::route('/'),
            'create' => CreateColaborador::route('/create'),
            'view' => ViewColaborador::route('/{record}'),
            'edit' => EditColaborador::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources\TipoServicos;

use App\Filament\Admin\Resources\TipoServicos\Pages\CreateTipoServico;
use App\Filament\Admin\Resources\TipoServicos\Pages\EditTipoServico;
use App\Filament\Admin\Resources\TipoServicos\Pages\ListTipoServicos;
use App\Filament\Admin\Resources\TipoServicos\Pages\ViewTipoServico;
use App\Filament\Admin\Resources\TipoServicos\Schemas\TipoServicoForm;
use App\Filament\Admin\Resources\TipoServicos\Schemas\TipoServicoInfolist;
use App\Filament\Admin\Resources\TipoServicos\Tables\TipoServicosTable;
use App\Models\TipoServico;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TipoServicoResource extends Resource
{
    protected static ?string $model = TipoServico::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Tipo Serviço';

    public static function form(Schema $schema): Schema
    {
        return TipoServicoForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TipoServicoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TipoServicosTable::configure($table);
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
            'index' => ListTipoServicos::route('/'),
            'create' => CreateTipoServico::route('/create'),
            'view' => ViewTipoServico::route('/{record}'),
            'edit' => EditTipoServico::route('/{record}/edit'),
        ];
    }
}

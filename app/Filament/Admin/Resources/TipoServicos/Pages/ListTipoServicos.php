<?php

namespace App\Filament\Admin\Resources\TipoServicos\Pages;

use App\Filament\Admin\Resources\TipoServicos\TipoServicoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTipoServicos extends ListRecords
{
    protected static string $resource = TipoServicoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

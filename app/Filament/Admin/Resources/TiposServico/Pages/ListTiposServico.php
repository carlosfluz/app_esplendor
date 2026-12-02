<?php

namespace App\Filament\Admin\Resources\TiposServico\Pages;

use App\Filament\Admin\Resources\TiposServico\TipoServicoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTiposServico extends ListRecords
{
    protected static string $resource = TipoServicoResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

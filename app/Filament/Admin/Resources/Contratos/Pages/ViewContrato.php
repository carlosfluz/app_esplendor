<?php

namespace App\Filament\Admin\Resources\Contratos\Pages;

use App\Filament\Admin\Resources\Contratos\ContratoResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewContrato extends ViewRecord
{
    protected static string $resource = ContratoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}

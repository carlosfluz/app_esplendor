<?php

namespace App\Filament\Admin\Resources\Veiculos\Pages;

use App\Filament\Admin\Resources\Veiculos\VeiculoResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewVeiculo extends ViewRecord
{
    protected static string $resource = VeiculoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources\TipoServicos\Pages;

use App\Filament\Admin\Resources\TipoServicos\TipoServicoResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTipoServico extends ViewRecord
{
    protected static string $resource = TipoServicoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}

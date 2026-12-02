<?php

namespace App\Filament\Admin\Resources\TiposServico\Pages;

use App\Filament\Admin\Resources\TiposServico\TipoServicoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTipoServico extends EditRecord
{
    protected static string $resource = TipoServicoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

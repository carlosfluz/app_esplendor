<?php

namespace App\Filament\Admin\Resources\TipoServicos\Pages;

use App\Filament\Admin\Resources\TipoServicos\TipoServicoResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditTipoServico extends EditRecord
{
    protected static string $resource = TipoServicoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}

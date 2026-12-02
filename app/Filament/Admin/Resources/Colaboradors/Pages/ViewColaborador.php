<?php

namespace App\Filament\Admin\Resources\Colaboradors\Pages;

use App\Filament\Admin\Resources\Colaboradors\ColaboradorResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewColaborador extends ViewRecord
{
    protected static string $resource = ColaboradorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources\Partidas\Pages;

use App\Filament\Admin\Resources\Partidas\PartidaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPartida extends EditRecord
{
    protected static string $resource = PartidaResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /** Registra quem ajustou e recalcula os km rodados. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['ajustado_por'] = auth()->id();

        $data['km_rodados'] = (isset($data['km_inicial'], $data['km_final']) && $data['km_final'] !== null)
            ? max(0, (int) $data['km_final'] - (int) $data['km_inicial'])
            : null;

        return $data;
    }
}

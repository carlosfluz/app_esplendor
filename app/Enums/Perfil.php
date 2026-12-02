<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Perfis de quem usa o WhatsApp. Administradores usam o painel web (tabela users). */
enum Perfil: string implements HasLabel
{
    case Vistoriador = 'vistoriador';
    case Motorista = 'motorista';

    public function getLabel(): string
    {
        return match ($this) {
            self::Vistoriador => 'Vistoriador (checklists)',
            self::Motorista => 'Motorista (quilometragem)',
        };
    }
}

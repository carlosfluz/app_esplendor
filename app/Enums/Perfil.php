<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Perfis de quem usa o WhatsApp. O painel web usa a tabela users. */
enum Perfil: string implements HasLabel
{
    case Vistoriador = 'vistoriador';
    case Motorista = 'motorista';
    /** Recebe a aderência do dia pelo WhatsApp (comando "hoje"). */
    case Administrador = 'administrador';

    public function getLabel(): string
    {
        return match ($this) {
            self::Vistoriador => 'Vistoriador (checklists)',
            self::Motorista => 'Motorista (quilometragem)',
            self::Administrador => 'Administrador (aderência)',
        };
    }
}

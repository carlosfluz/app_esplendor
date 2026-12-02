<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TipoChecklist: string implements HasColor, HasLabel
{
    case Entrega = 'entrega';
    case Devolucao = 'devolucao';

    public function rotulo(): string
    {
        return match ($this) {
            self::Entrega => 'Entrega',
            self::Devolucao => 'Devolução',
        };
    }

    public function getLabel(): string
    {
        return $this->rotulo();
    }

    public function getColor(): string
    {
        return $this === self::Entrega ? 'warning' : 'success';
    }
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Turno: string implements HasLabel
{
    case Manha = 'manha';
    case Tarde = 'tarde';

    public function rotulo(): string
    {
        return match ($this) {
            self::Manha => 'Manhã',
            self::Tarde => 'Tarde',
        };
    }

    public function getLabel(): string
    {
        return $this->rotulo();
    }
}

<?php

namespace App\Enums;

enum Turno: string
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
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusPartida: string implements HasColor, HasLabel
{
    /** Motorista escolheu placa e serviço; falta o km inicial. */
    case AguardandoKmInicial = 'aguardando_km_inicial';
    case Aberta = 'aberta';
    case Fechada = 'fechada';
    case Cancelada = 'cancelada';

    /** Partidas que contam como realizadas na aderência. */
    public static function realizadas(): array
    {
        return [self::Aberta, self::Fechada];
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::AguardandoKmInicial => 'Aguardando km',
            self::Aberta => 'Aberta',
            self::Fechada => 'Fechada',
            self::Cancelada => 'Cancelada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::AguardandoKmInicial => 'gray',
            self::Aberta => 'info',
            self::Fechada => 'success',
            self::Cancelada => 'danger',
        };
    }
}

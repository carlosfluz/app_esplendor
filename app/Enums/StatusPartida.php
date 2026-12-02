<?php

namespace App\Enums;

enum StatusPartida: string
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
}

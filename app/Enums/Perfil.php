<?php

namespace App\Enums;

/** Perfis de quem usa o WhatsApp. Administradores usam o painel web (tabela users). */
enum Perfil: string
{
    case Vistoriador = 'vistoriador';
    case Motorista = 'motorista';
}

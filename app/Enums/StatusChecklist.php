<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusChecklist: string implements HasColor, HasLabel
{
    case AguardandoFormulario = 'aguardando_formulario';
    case Concluido = 'concluido';
    case Cancelado = 'cancelado';
    case Expirado = 'expirado';
    /** Enviado, mas conflitava com a situação do veículo (ex.: entrega em duplicidade). Dados em resposta_bruta. */
    case Recusado = 'recusado';
    /** O formulário não pôde ser enviado ao WhatsApp (ver laravel.log). */
    case FalhaEnvio = 'falha_envio';

    public function getLabel(): string
    {
        return match ($this) {
            self::AguardandoFormulario => 'Aguardando',
            self::Concluido => 'Concluído',
            self::Cancelado => 'Cancelado',
            self::Expirado => 'Expirado',
            self::Recusado => 'Recusado',
            self::FalhaEnvio => 'Falha no envio',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Concluido => 'success',
            self::AguardandoFormulario => 'info',
            self::Recusado, self::FalhaEnvio => 'danger',
            default => 'gray',
        };
    }
}

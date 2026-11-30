<?php

namespace App\Enums;

enum StatusChecklist: string
{
    case AguardandoFormulario = 'aguardando_formulario';
    case Concluido = 'concluido';
    case Cancelado = 'cancelado';
    case Expirado = 'expirado';
    /** Enviado, mas conflitava com a situação do veículo (ex.: entrega em duplicidade). Dados em resposta_bruta. */
    case Recusado = 'recusado';
}

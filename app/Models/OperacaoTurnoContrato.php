<?php

namespace App\Models;

use App\Services\Operacao\Aderencia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperacaoTurnoContrato extends Model
{
    protected $table = 'operacao_turno_contratos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ajustado' => 'boolean'];
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(OperacaoTurno::class, 'operacao_turno_id');
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    /** Percentual de aderência (null quando não há partidas programadas, em vez de #DIV/0!). */
    public function percentual(): ?float
    {
        return Aderencia::percentual($this->realizadas, $this->programadas);
    }
}

<?php

namespace App\Models;

use App\Enums\Turno;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Partidas programadas de um contrato em um turno (fixas; o admin ajusta quando o contrato muda). */
class ContratoProgramacao extends Model
{
    protected $table = 'contrato_programacoes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['turno' => Turno::class];
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }
}

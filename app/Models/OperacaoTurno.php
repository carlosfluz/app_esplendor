<?php

namespace App\Models;

use App\Enums\Turno;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fechamento de um turno (dia + manhã/tarde). Fica "aberto" até o administrador confirmar. */
class OperacaoTurno extends Model
{
    protected $table = 'operacao_turnos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'turno' => Turno::class,
            'confirmado_em' => 'datetime',
        ];
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(OperacaoTurnoContrato::class);
    }

    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmado_por');
    }

    public function confirmado(): bool
    {
        return $this->status === 'confirmado';
    }
}

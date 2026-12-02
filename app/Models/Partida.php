<?php

namespace App\Models;

use App\Enums\StatusPartida;
use App\Enums\Turno;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uma linha do "Controle de quilometragem individual". */
class Partida extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => StatusPartida::class,
            'turno' => Turno::class,
            'data_operacao' => 'date',
            'iniciada_em' => 'datetime',
            'encerrada_em' => 'datetime',
            'alertas' => 'array',
        ];
    }

    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(Colaborador::class);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class);
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function tipoServico(): BelongsTo
    {
        return $this->belongsTo(TipoServico::class);
    }

    public function ajustadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ajustado_por');
    }

    public function scopeRealizadas(Builder $q): Builder
    {
        return $q->whereIn('status', StatusPartida::realizadas());
    }

    /** Último km conhecido do veículo (de partidas, fechadas ou abertas). */
    public static function ultimoKmDoVeiculo(int $veiculoId, ?int $exceto = null): ?int
    {
        $ultima = static::where('veiculo_id', $veiculoId)
            ->whereIn('status', StatusPartida::realizadas())
            ->when($exceto, fn ($q) => $q->whereKeyNot($exceto))
            ->latest('iniciada_em')
            ->latest('id')
            ->first();

        return $ultima?->km_final ?? $ultima?->km_inicial;
    }
}

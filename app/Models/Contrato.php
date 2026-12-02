<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contrato extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'data_fim' => 'date',
            'ativo' => 'boolean',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function veiculos(): BelongsToMany
    {
        return $this->belongsToMany(Veiculo::class, 'contrato_veiculo');
    }

    public function programacoes(): HasMany
    {
        return $this->hasMany(ContratoProgramacao::class);
    }

    public function motoristas(): HasMany
    {
        return $this->hasMany(Colaborador::class);
    }

    /** Nome curto do relatório (MOVO, PPL...), ou o cliente se não tiver. */
    public function rotulo(): string
    {
        return $this->nome ?: ($this->cliente?->nome ?? "Contrato #{$this->id}");
    }
}

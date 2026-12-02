<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistResposta extends Model
{
    protected $table = 'checklist_respostas';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['nao_conforme' => 'boolean'];
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class, 'checklist_item_id');
    }

    /** Texto da resposta: o título da opção (status) ou Conforme / Não conforme / Não se aplica. */
    protected function valorRotulo(): Attribute
    {
        return Attribute::get(function () {
            $opcao = collect($this->item?->opcoes ?? [])->firstWhere('id', $this->valor);

            return $opcao['titulo'] ?? match ($this->valor) {
                'conforme' => 'Conforme',
                'nao_conforme' => 'Não conforme',
                'nao_aplicavel' => 'Não se aplica',
                default => $this->valor,
            };
        });
    }
}

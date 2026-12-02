<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistFoto extends Model
{
    protected $table = 'checklist_fotos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['baixado_em' => 'datetime'];
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    /** Endereço para ver a foto no painel (só administradores). Null enquanto não foi baixada. */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => $this->caminho ? route('checklist.foto', $this->id) : null);
    }
}

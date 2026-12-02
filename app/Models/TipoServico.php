<?php

namespace App\Models;

use App\Enums\Turno;
use Illuminate\Database\Eloquent\Model;

class TipoServico extends Model
{
    protected $table = 'tipos_servico';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'turno' => Turno::class,
            'ativo' => 'boolean',
        ];
    }
}

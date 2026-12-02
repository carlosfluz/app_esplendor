<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Enums\StatusPartida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Quem usa o WhatsApp: vistoriadores e motoristas (pode ter os dois perfis).
 * O número do WhatsApp é a identidade.
 */
class Colaborador extends Model
{
    protected $table = 'colaboradores';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'perfis' => 'array',
            'ativo' => 'boolean',
        ];
    }

    /** Guarda só dígitos, no formato do wa_id (55 + DDD + número). */
    public function setWhatsappAttribute(string $valor): void
    {
        $this->attributes['whatsapp'] = preg_replace('/\D/', '', $valor);
    }

    /** Localiza pelo wa_id, aceitando celular brasileiro com ou sem o nono dígito. */
    public static function porWaId(string $waId): ?self
    {
        $numero = preg_replace('/\D/', '', $waId);
        $variantes = [$numero];

        if (str_starts_with($numero, '55')) {
            if (strlen($numero) === 12) {
                $variantes[] = substr($numero, 0, 4).'9'.substr($numero, 4);
            } elseif (strlen($numero) === 13 && $numero[4] === '9') {
                $variantes[] = substr($numero, 0, 4).substr($numero, 5);
            }
        }

        return static::whereIn('whatsapp', $variantes)->where('ativo', true)->first();
    }

    public function tem(Perfil $perfil): bool
    {
        return in_array($perfil->value, $this->perfis ?? [], true);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /** Rota/contrato padrão do motorista. */
    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class, 'vistoriador_id');
    }

    public function partidas(): HasMany
    {
        return $this->hasMany(Partida::class);
    }

    public function partidaEmAndamento(): ?Partida
    {
        return $this->partidas()
            ->whereIn('status', [StatusPartida::AguardandoKmInicial, StatusPartida::Aberta])
            ->latest('id')
            ->first();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ChecklistFoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Mostra a foto de um checklist. As fotos ficam fora da pasta pública: só administradores logados veem. */
class ChecklistFotoController extends Controller
{
    public function __invoke(ChecklistFoto $foto): Response
    {
        $usuario = auth()->user();
        abort_unless($usuario && $usuario->ativo && $usuario->perfil === 'administrador', 403);
        abort_unless($foto->caminho && Storage::disk($foto->disco)->exists($foto->caminho), 404);

        return Storage::disk($foto->disco)->response($foto->caminho, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}

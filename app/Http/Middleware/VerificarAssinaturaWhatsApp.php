<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garante que o POST do webhook veio da Meta:
 * X-Hub-Signature-256 = "sha256=" + HMAC-SHA256(corpo bruto, app secret).
 */
class VerificarAssinaturaWhatsApp
{
    public function handle(Request $request, Closure $next): Response
    {
        $segredo = config('whatsapp.app_secret');
        $assinatura = (string) $request->header('X-Hub-Signature-256');
        $esperada = 'sha256=' . hash_hmac('sha256', $request->getContent(), (string) $segredo);

        if (! $segredo || ! hash_equals($esperada, $assinatura)) {
            \Log::warning('Webhook WhatsApp recusado', [
                'tem_segredo' => (bool) $segredo,
                'tem_assinatura' => $assinatura !== '',
            ]);
            abort(401);
        }

        \Log::info('Webhook WhatsApp recebido');

        return $next($request);
    }
}

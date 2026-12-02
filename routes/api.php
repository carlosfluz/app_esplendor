<?php

use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\VerificarAssinaturaWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Webhook do WhatsApp — URL no painel da Meta: https://app.esplendortransportes.com.br/api/whatsapp/webhook
Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verificar']);

Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'receber'])
    ->middleware(VerificarAssinaturaWhatsApp::class);

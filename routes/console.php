<?php

use App\Services\Checklist\ChecklistWhatsAppService;
use App\Services\Quilometragem\QuilometragemWhatsAppService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Tarefas agendadas. No cPanel, crie um cron a cada minuto:
|   * * * * * cd ~/app_esplendor && php artisan schedule:run >/dev/null 2>&1
*/

// Checklist aberto e nunca enviado vira "expirado"
Schedule::call(fn () => ChecklistWhatsAppService::expirarPendentes())
    ->everyFifteenMinutes()
    ->name('checklist:expirar-pendentes')
    ->withoutOverlapping();

// Partida que ficou esperando o km inicial é cancelada
Schedule::call(fn () => QuilometragemWhatsAppService::expirarAguardando())
    ->everyFifteenMinutes()
    ->name('km:expirar-aguardando')
    ->withoutOverlapping();

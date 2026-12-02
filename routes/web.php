<?php

use App\Http\Controllers\ChecklistFotoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

// Fotos dos checklists (visíveis só para administradores logados no painel)
Route::get('/checklist-fotos/{foto}', ChecklistFotoController::class)->name('checklist.foto');

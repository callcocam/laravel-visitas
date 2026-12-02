<?php

use Callcocam\Visitas\Http\Controllers\CancelarRelatorioController;
use Illuminate\Support\Facades\Route;

// Fora do grupo "web" de propósito: sem sessão, sem cookie, sem CSRF. A
// proteção é a assinatura da URL (e o token do destinatário dentro dela).
Route::match(['get', 'post'], 'visitas/relatorio/cancelar/{token}', CancelarRelatorioController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('visitas.relatorio.cancelar');

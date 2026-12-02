<?php

use Callcocam\Visitas\Http\Controllers\Api\PainelApiController;
use Illuminate\Support\Facades\Route;

// API de leitura (modo coletor), assinada. Prefixo, nome e middleware vêm de
// config/visitas.php (visitas.api). O limite de requisições roda ANTES da
// assinatura, para também frear tentativas de adivinhar o segredo.

if (config('visitas.api.ativa', false)) {
    Route::middleware([
        'throttle:visitas-api',
        ...(array) config('visitas.api.middleware', []),
        'visitas.assinatura',
    ])
        ->prefix((string) config('visitas.api.prefixo', 'visitas/api/v1'))
        ->name((string) config('visitas.api.nome', 'visitas.api.v1.'))
        ->group(function (): void {
            Route::get('painel', PainelApiController::class)->name('painel');
        });
}

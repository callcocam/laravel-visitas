<?php

use Callcocam\Visitas\Http\Controllers\DadosController;
use Callcocam\Visitas\Http\Controllers\PainelController;
use Callcocam\Visitas\Http\Middleware\AutorizarPainel;
use Illuminate\Support\Facades\Route;

// Prefixo, nome e middleware vêm de config/visitas.php (painel.api e painel.pagina).
// O gate (AutorizarPainel) sempre roda depois dos middlewares configurados.

if (config('visitas.painel.ativo', true) && config('visitas.painel.api.ativa', true)) {
    Route::middleware([...(array) config('visitas.painel.api.middleware', ['web', 'auth']), AutorizarPainel::class])
        ->prefix((string) config('visitas.painel.api.prefixo', 'visitas/api'))
        ->name((string) config('visitas.painel.api.nome', 'visitas.api.'))
        ->group(function (): void {
            Route::get('dados', DadosController::class)->name('dados');
        });
}

if (config('visitas.painel.ativo', true) && config('visitas.painel.pagina.ativa', true)) {
    Route::middleware([...(array) config('visitas.painel.pagina.middleware', ['web', 'auth']), AutorizarPainel::class])
        ->get((string) config('visitas.painel.pagina.prefixo', 'visitas'), PainelController::class)
        ->name((string) config('visitas.painel.pagina.nome', 'visitas.painel'));
}

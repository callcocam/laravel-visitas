<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Controllers;

use Callcocam\Visitas\Painel\PainelDados;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as Views;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A página do painel completo, na interface escolhida em `visitas.painel.interface`.
 */
final class PainelController
{
    public function __construct(private readonly Repository $config) {}

    public function __invoke(Request $request, PainelDados $painel): View|Responsable|Response
    {
        $interface = (string) $this->config->get('visitas.painel.interface', 'vue');

        return match ($interface) {
            'vue', 'react' => $this->inertia($painel),
            'blade' => Views::make('visitas::paginas.blade', ['layout' => $this->config->get('visitas.painel.layout')]),
            'livewire' => Views::make('visitas::paginas.livewire', ['layout' => $this->config->get('visitas.painel.layout')]),
            default => throw new RuntimeException("Interface do painel desconhecida: \"{$interface}\". Use vue, react, blade ou livewire."),
        };
    }

    private function inertia(PainelDados $painel): Response
    {
        if (! class_exists(Inertia::class)) {
            throw new RuntimeException('A interface vue/react exige inertiajs/inertia-laravel (composer require inertiajs/inertia-laravel).');
        }

        $segundos = $this->config->get('visitas.painel.atualizacao_segundos');

        return Inertia::render((string) $this->config->get('visitas.painel.inertia.componente', 'visitas/Painel'), [
            'periodoPadrao' => $painel->periodoPadrao(),
            'atualizarACada' => is_numeric($segundos) && (int) $segundos > 0 ? (int) $segundos : null,
            'grafico' => $this->config->get('visitas.painel.grafico', 'linha') === 'barras' ? 'barras' : 'linha',
            'limite' => $painel->limite(),
        ])->toResponse(request());
    }
}

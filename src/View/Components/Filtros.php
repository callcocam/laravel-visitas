<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Callcocam\Visitas\Painel\Filtros as FiltrosDoPainel;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Seletor de período e de site (formulário GET, funciona sem JavaScript).
 * `<x-visitas::filtros :sites="$sites" periodo="30" />`
 */
final class Filtros extends Component
{
    /**
     * @param  list<string>  $sites
     */
    public function __construct(
        public string $periodo = '7',
        public ?string $inicio = null,
        public ?string $fim = null,
        public ?string $site = null,
        public array $sites = [],
        public ?string $action = null,
    ) {}

    /**
     * @return list<string>
     */
    public function periodos(): array
    {
        return FiltrosDoPainel::PERIODOS;
    }

    public function render(): View
    {
        return view('visitas::components.filtros');
    }
}

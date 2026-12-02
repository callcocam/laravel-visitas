<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Illuminate\Contracts\View\View;

final class Grafico extends Bloco
{
    public string $tipo = 'linha';

    /**
     * @param  array<string, mixed>|null  $dados
     */
    public function __construct(
        ?string $periodo = null,
        ?string $inicio = null,
        ?string $fim = null,
        ?string $site = null,
        ?int $limite = null,
        ?array $dados = null,
        ?string $tipo = null,
    ) {
        parent::__construct($periodo, $inicio, $fim, $site, $limite, $dados);

        $tipo ??= (string) config('visitas.painel.grafico', 'linha');
        $this->tipo = $tipo === 'barras' ? 'barras' : 'linha';
    }

    protected function blocos(): array
    {
        return ['por_dia'];
    }

    public function render(): View
    {
        return view('visitas::components.grafico');
    }
}

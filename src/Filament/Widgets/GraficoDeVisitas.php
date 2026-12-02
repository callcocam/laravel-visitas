<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

use Callcocam\Visitas\Support\Formato;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Visitas por dia (Chart.js que já vem com o Filament). Linha ou barras.
 */
class GraficoDeVisitas extends ChartWidget
{
    use LeFiltrosDaPagina;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    public function getHeading(): string|Htmlable|null
    {
        return __('visitas::painel.grafico.titulo');
    }

    protected function getType(): string
    {
        return config('visitas.painel.grafico') === 'barras' ? 'bar' : 'line';
    }

    protected function getData(): array
    {
        $dias = $this->dadosDoPainel(['por_dia'])['por_dia'] ?? [];

        return [
            'datasets' => [
                [
                    'label' => __('visitas::painel.visualizacoes'),
                    'data' => array_column($dias, 'visualizacoes'),
                    'tension' => 0.3,
                ],
                [
                    'label' => __('visitas::painel.visitantes'),
                    'data' => array_column($dias, 'visitantes'),
                    'borderDash' => [4, 3],
                    'tension' => 0.3,
                ],
            ],
            'labels' => array_map(fn (array $d): string => Formato::dataCurta($d['dia']), $dias),
        ];
    }
}

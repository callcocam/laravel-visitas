<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

use Callcocam\Visitas\Support\Formato;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Cartões de visitas e visitantes com a variação sobre o período anterior.
 */
class ResumoDeVisitas extends StatsOverviewWidget
{
    use LeFiltrosDaPagina;

    protected ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 2;
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $resumo = $this->dadosDoPainel(['resumo'])['resumo'] ?? null;

        if ($resumo === null) {
            return [];
        }

        $stat = function (string $rotulo, int $valor, ?float $variacao): Stat {
            $v = Formato::variacao($variacao);
            $stat = Stat::make($rotulo, Formato::numero($valor));

            if ($v['sentido'] === 'indefinido') {
                return $stat->description(__('visitas::painel.resumo.sem_comparacao'));
            }

            return $stat
                ->description($v['seta'].' '.$v['texto'].' '.__('visitas::painel.resumo.comparacao'))
                ->descriptionIcon($v['sentido'] === 'caiu' ? Heroicon::ArrowTrendingDown : Heroicon::ArrowTrendingUp)
                ->color(match ($v['sentido']) {
                    'subiu' => 'success',
                    'caiu' => 'danger',
                    default => 'gray',
                });
        };

        return [
            $stat(__('visitas::painel.resumo.visitas'), $resumo['visualizacoes'], $resumo['variacao']['visualizacoes']),
            $stat(__('visitas::painel.resumo.visitantes'), $resumo['visitantes'], $resumo['variacao']['visitantes']),
        ];
    }
}

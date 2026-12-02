<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

class OrigensDoTrafego extends RankingDeVisitas
{
    protected function bloco(): string
    {
        return 'origens';
    }

    protected function titulo(): string
    {
        return __('visitas::painel.origens.titulo');
    }

    protected function coluna(): string
    {
        return __('visitas::painel.origens.coluna');
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

class PaginasMaisVistas extends RankingDeVisitas
{
    protected function bloco(): string
    {
        return 'paginas';
    }

    protected function titulo(): string
    {
        return __('visitas::painel.paginas.titulo');
    }

    protected function coluna(): string
    {
        return __('visitas::painel.paginas.coluna');
    }
}

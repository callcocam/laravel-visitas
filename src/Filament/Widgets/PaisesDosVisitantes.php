<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

class PaisesDosVisitantes extends RankingDeVisitas
{
    protected function bloco(): string
    {
        return 'paises';
    }

    protected function titulo(): string
    {
        return __('visitas::painel.localizacao.paises');
    }

    protected function coluna(): string
    {
        return __('visitas::painel.localizacao.pais');
    }
}

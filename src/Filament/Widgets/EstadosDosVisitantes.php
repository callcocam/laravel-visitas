<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

class EstadosDosVisitantes extends RankingDeVisitas
{
    protected function bloco(): string
    {
        return 'estados';
    }

    protected function titulo(): string
    {
        return __('visitas::painel.localizacao.estados');
    }

    protected function coluna(): string
    {
        return __('visitas::painel.localizacao.estado');
    }
}

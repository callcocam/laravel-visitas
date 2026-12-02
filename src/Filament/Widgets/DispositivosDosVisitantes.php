<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

class DispositivosDosVisitantes extends RankingDeVisitas
{
    protected function bloco(): string
    {
        return 'dispositivos';
    }

    protected function titulo(): string
    {
        return __('visitas::painel.dispositivos.titulo');
    }

    protected function coluna(): string
    {
        return __('visitas::painel.dispositivos.coluna');
    }
}

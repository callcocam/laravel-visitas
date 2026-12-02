<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Illuminate\Contracts\View\View;

final class Origens extends Bloco
{
    protected function blocos(): array
    {
        return ['origens'];
    }

    public function render(): View
    {
        return view('visitas::components.origens');
    }
}

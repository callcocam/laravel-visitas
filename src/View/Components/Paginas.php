<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Illuminate\Contracts\View\View;

final class Paginas extends Bloco
{
    protected function blocos(): array
    {
        return ['paginas'];
    }

    public function render(): View
    {
        return view('visitas::components.paginas');
    }
}

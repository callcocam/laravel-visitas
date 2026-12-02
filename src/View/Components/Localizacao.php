<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Illuminate\Contracts\View\View;

final class Localizacao extends Bloco
{
    protected function blocos(): array
    {
        return ['paises', 'estados'];
    }

    public function render(): View
    {
        return view('visitas::components.localizacao');
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Illuminate\Contracts\View\View;

final class Dispositivos extends Bloco
{
    protected function blocos(): array
    {
        return ['dispositivos'];
    }

    public function render(): View
    {
        return view('visitas::components.dispositivos');
    }
}

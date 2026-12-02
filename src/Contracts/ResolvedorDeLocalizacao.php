<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Contracts;

use Callcocam\Visitas\Localizacao;
use Illuminate\Http\Request;

/**
 * Uma fonte de localização. Liste as suas em `visitas.geo.fontes` (ordem de
 * prioridade). Devolva null quando não souber; nunca grave nem envie o IP.
 */
interface ResolvedorDeLocalizacao
{
    /**
     * @param  string  $ip  IP real do visitante (já normalizado, respeitando os proxies confiáveis do Laravel)
     */
    public function resolver(Request $request, string $ip): ?Localizacao;
}

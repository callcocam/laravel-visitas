<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Contracts;

use Illuminate\Http\Request;

interface ResolvedorDeSite
{
    /**
     * Devolve o `site_key` da requisição (por empresa, subdomínio etc.) ou null
     * para usar a chave fixa de `visitas.site.chave`.
     */
    public function resolver(Request $request): ?string;
}

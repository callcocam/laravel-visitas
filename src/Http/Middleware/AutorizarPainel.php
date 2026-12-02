<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Middleware;

use Callcocam\Visitas\Painel\Acesso;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige o gate do painel (`visitas.painel.gate`). Sempre roda por último nas
 * rotas do pacote, depois dos middlewares que você configurou (auth etc.).
 */
final class AutorizarPainel
{
    public function __construct(private readonly Acesso $acesso) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->acesso->autorizar($this->acesso->usuario());

        return $next($request);
    }
}

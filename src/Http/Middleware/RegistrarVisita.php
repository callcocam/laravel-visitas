<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Middleware;

use Callcocam\Visitas\Support\Filtro;
use Callcocam\Visitas\Support\Registrador;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Registra a visita depois que a resposta foi enviada (terminate), para não
 * atrasar o usuário. Não escreve cookie, sessão nem cabeçalho nenhum na
 * resposta. Qualquer erro da contagem é reportado e engolido: a análise nunca
 * derruba uma página.
 */
final class RegistrarVisita
{
    public function __construct(
        private readonly Filtro $filtro,
        private readonly Registrador $registrador,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($this->filtro->motivoParaIgnorar($request, $response) === null) {
                $this->registrador->registrar($request);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}

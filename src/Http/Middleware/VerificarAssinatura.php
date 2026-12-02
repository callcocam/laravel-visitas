<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Middleware;

use Callcocam\Visitas\Api\Assinatura;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege a API de leitura (`visitas.api`): confere a assinatura v2 do padrão
 * do SigaSmart. Recusa com 401 e corpo genérico; o motivo vai só para o log.
 */
final class VerificarAssinatura
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $segredo = (string) config('visitas.api.segredo');

        $valida = Assinatura::conferir(
            $segredo,
            $request->header(Assinatura::CABECALHO_HORARIO),
            $request->header(Assinatura::CABECALHO_ASSINATURA),
            $request->header(Assinatura::CABECALHO_VERSAO),
            $request->getMethod(),
            $request->getPathInfo(),
            (string) $request->server->get('QUERY_STRING', ''),
        );

        if (! $valida) {
            // Só o fato fica no log (nunca o segredo nem a assinatura recebida).
            Log::info('visitas.api: chamada recusada.', ['caminho' => $request->getPathInfo(), 'ip' => $request->ip()]);

            return response()->json(['message' => 'Não autorizado.'], 401);
        }

        return $next($request);
    }
}

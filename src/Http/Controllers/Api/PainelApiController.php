<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Controllers\Api;

use Callcocam\Visitas\Fontes\FonteLocal;
use Callcocam\Visitas\Http\Requests\PainelApiRequest;
use Callcocam\Visitas\Http\Resources\PainelApiResource;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\JsonResponse;

/**
 * GET {visitas.api.prefixo}/painel — números agregados deste projeto, para o hub.
 * Protegida pela assinatura (middleware `VerificarAssinatura`), com cache curto.
 */
final class PainelApiController
{
    public function __construct(
        private readonly FonteLocal $fonte,
        private readonly Cache $cache,
        private readonly Repository $config,
    ) {}

    public function __invoke(PainelApiRequest $request): JsonResponse
    {
        $filtros = $request->filtros();
        $ttl = max(0, (int) $this->config->get('visitas.api.cache_segundos', 300));
        $chave = 'visitas:api:v1:'.now()->format('Y-m-d').':'.sha1(json_encode([
            $filtros->periodo, $filtros->inicio, $filtros->fim, $filtros->site, $filtros->blocos,
        ], JSON_THROW_ON_ERROR));

        $emCache = $ttl > 0 && $this->cache->has($chave);
        $dados = $ttl > 0
            ? $this->cache->remember($chave, $ttl, fn (): array => $this->fonte->painel($filtros))
            : $this->fonte->painel($filtros);

        return (new PainelApiResource($dados))
            ->additional(['meta' => ['versao' => 'v1', 'em_cache' => $emCache]])
            ->toResponse($request)
            ->header('Cache-Control', $ttl > 0 ? "private, max-age={$ttl}" : 'no-store');
    }
}

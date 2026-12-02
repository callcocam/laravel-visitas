<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Resolvedores;

use Callcocam\Visitas\Contracts\ResolvedorDeSite;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;

/**
 * Usa o subdomínio como site: com `visitas.site.dominio_base` = "rastro.support",
 * "acme.rastro.support" vira "acme". O domínio base em si (ou qualquer host
 * fora dele) cai na chave fixa.
 */
final class SubdominioResolvedor implements ResolvedorDeSite
{
    public function __construct(private readonly Repository $config) {}

    public function resolver(Request $request): ?string
    {
        $base = strtolower((string) $this->config->get('visitas.site.dominio_base'));
        $host = strtolower($request->getHost());

        if ($base === '' || ! str_ends_with($host, '.'.$base)) {
            return null;
        }

        $subdominio = substr($host, 0, -strlen($base) - 1);

        return $subdominio === '' || $subdominio === 'www' ? null : $subdominio;
    }
}

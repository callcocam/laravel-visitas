<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Geo;

use Callcocam\Visitas\Contracts\LeitorDeBase;
use Callcocam\Visitas\Contracts\ResolvedorDeLocalizacao;
use Callcocam\Visitas\Localizacao;
use Callcocam\Visitas\Support\Ip;
use Illuminate\Http\Request;

/**
 * Consulta a base local (DB-IP Lite ou GeoLite2), sem rede. IPs privados,
 * reservados e de loopback nem chegam à base.
 */
final class ResolvedorPorBaseLocal implements ResolvedorDeLocalizacao
{
    public function __construct(private readonly LeitorDeBase $leitor) {}

    public function resolver(Request $request, string $ip): ?Localizacao
    {
        if (! Ip::ehPublico($ip)) {
            return null;
        }

        $registro = $this->leitor->consultar($ip);

        if ($registro === null) {
            return null;
        }

        $pais = $registro['country']['iso_code'] ?? $registro['registered_country']['iso_code'] ?? null;

        if (! is_string($pais) || $pais === '') {
            return null;
        }

        $subdivisao = $registro['subdivisions'][0] ?? [];
        // GeoLite2 traz iso_code ("SC"); DB-IP só o nome em inglês ("Santa Catarina").
        $regiao = $subdivisao['iso_code'] ?? $subdivisao['names']['en'] ?? null;
        $cidade = $registro['city']['names']['en'] ?? null;

        return new Localizacao(
            strtoupper($pais),
            is_string($regiao) ? $regiao : null,
            is_string($cidade) ? $cidade : null,
            'base-local',
        );
    }
}

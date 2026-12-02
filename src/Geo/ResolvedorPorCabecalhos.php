<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Geo;

use Callcocam\Visitas\Contracts\ResolvedorDeLocalizacao;
use Callcocam\Visitas\Localizacao;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;

/**
 * Lê país, região e cidade dos cabeçalhos que a CDN/proxy acrescenta
 * (Cloudflare, CloudFront, Vercel...). Por padrão só confia neles quando a
 * requisição veio de um proxy confiável (TrustProxies): do contrário qualquer
 * um poderia mandar `CF-IPCountry: BR` direto ao servidor.
 */
final class ResolvedorPorCabecalhos implements ResolvedorDeLocalizacao
{
    public function __construct(private readonly Repository $config) {}

    public function resolver(Request $request, string $ip): ?Localizacao
    {
        if ($this->config->get('visitas.geo.cabecalhos.exigir_proxy_confiavel', true) && ! $request->isFromTrustedProxy()) {
            return null;
        }

        $pais = $this->valor($request, 'pais', '/^[A-Z]{2}$/');

        // XX = desconhecido; T1 = Tor (Cloudflare): não são países.
        if ($pais === null || in_array($pais, ['XX', 'T1'], true)) {
            return null;
        }

        return new Localizacao(
            $pais,
            $this->valor($request, 'regiao', '/^[A-Z0-9-]{1,50}$/', maiusculas: true),
            $this->valor($request, 'cidade', '/^[^\x00-\x1F]{1,100}$/u', maiusculas: false),
            'cabecalho',
        );
    }

    private function valor(Request $request, string $campo, string $padrao, bool $maiusculas = true): ?string
    {
        /** @var list<string> $cabecalhos */
        $cabecalhos = (array) $this->config->get("visitas.geo.cabecalhos.{$campo}", []);

        foreach ($cabecalhos as $cabecalho) {
            $valor = trim((string) $request->headers->get($cabecalho));
            $valor = $maiusculas ? strtoupper($valor) : $valor;

            if ($valor !== '' && preg_match($padrao, $valor) === 1) {
                return $valor;
            }
        }

        return null;
    }
}

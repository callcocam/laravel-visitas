<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Callcocam\Visitas\Jobs\GravarVisita;
use Callcocam\Visitas\Models\Visita;
use Callcocam\Visitas\Visitas;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;

/**
 * Monta os dados da visita (sem IP e sem User-Agent) e grava, direto ou na fila.
 *
 * @phpstan-type DadosVisita array{
 *     site_key: string,
 *     dia: string,
 *     visitado_em: string,
 *     caminho: string,
 *     origem: string|null,
 *     referrer_dominio: string|null,
 *     utm_source: string|null,
 *     utm_medium: string|null,
 *     utm_campaign: string|null,
 *     dispositivo: string,
 *     pais: string|null,
 *     visitante: string,
 * }
 */
final class Registrador
{
    public function __construct(
        private readonly Repository $config,
        private readonly Visitante $visitante,
        private readonly Visitas $visitas,
    ) {}

    public function registrar(Request $request): void
    {
        $dados = $this->montar($request);

        if ($this->config->get('visitas.fila.ativa')) {
            $job = new GravarVisita($dados);

            if ($conexao = $this->config->get('visitas.fila.conexao')) {
                $job->onConnection((string) $conexao);
            }

            if ($fila = $this->config->get('visitas.fila.nome')) {
                $job->onQueue((string) $fila);
            }

            dispatch($job);

            return;
        }

        Visita::query()->create($dados);
    }

    /**
     * @return DadosVisita
     */
    public function montar(Request $request): array
    {
        $agora = now();
        $site = $this->visitas->resolverSite($request);
        $referrer = $this->dominioDoReferrer($request);
        $utmSource = $this->utm($request, 'utm_source');

        return [
            'site_key' => $site,
            'dia' => $agora->format('Y-m-d'),
            'visitado_em' => $agora->format('Y-m-d H:i:s'),
            // Só o caminho: a query string pode carregar tokens e e-mails.
            'caminho' => $this->caminho($request),
            'origem' => $utmSource ?? $referrer,
            'referrer_dominio' => $referrer,
            'utm_source' => $utmSource,
            'utm_medium' => $this->utm($request, 'utm_medium'),
            'utm_campaign' => $this->utm($request, 'utm_campaign'),
            'dispositivo' => Dispositivo::detectar((string) $request->userAgent()),
            'pais' => $this->pais($request),
            // O IP só existe aqui, em memória, e vira hash na hora.
            'visitante' => $this->visitante->hash((string) $request->ip(), (string) $request->userAgent(), $site, $agora),
        ];
    }

    private function caminho(Request $request): string
    {
        $caminho = '/'.ltrim($request->path(), '/');

        return mb_substr($caminho, 0, 255);
    }

    private function utm(Request $request, string $parametro): ?string
    {
        $valor = $request->query($parametro);

        if (! is_string($valor)) {
            return null;
        }

        // Só letras, números e . _ - ~ + espaço: mantém o agrupamento limpo
        // e impede colisão com o rótulo "(direto)" das tabelas agregadas.
        $valor = preg_replace('/[^a-z0-9._\-~+ ]/u', '', mb_strtolower(trim($valor))) ?? '';
        $valor = mb_substr($valor, 0, 100);

        return $valor === '' ? null : $valor;
    }

    private function dominioDoReferrer(Request $request): ?string
    {
        $referrer = (string) $request->headers->get('referer');
        $host = $referrer === '' ? null : parse_url($referrer, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = $this->semWww(strtolower($host));

        if ($host === $this->semWww(strtolower($request->getHost()))) {
            return null;
        }

        /** @var list<string> $proprios */
        $proprios = (array) $this->config->get('visitas.ignorar.referrers', []);

        foreach ($proprios as $proprio) {
            $proprio = $this->semWww(strtolower($proprio));

            if ($proprio !== '' && ($host === $proprio || str_ends_with($host, '.'.$proprio))) {
                return null;
            }
        }

        return mb_substr($host, 0, 100);
    }

    private function semWww(string $host): string
    {
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private function pais(Request $request): ?string
    {
        /** @var list<string> $cabecalhos */
        $cabecalhos = (array) $this->config->get('visitas.cabecalhos_pais', []);

        foreach ($cabecalhos as $cabecalho) {
            $valor = strtoupper(trim((string) $request->headers->get($cabecalho)));

            // XX = desconhecido, T1 = Tor (Cloudflare): não são países.
            if (preg_match('/^[A-Z]{2}$/', $valor) === 1 && $valor !== 'XX') {
                return $valor;
            }
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decide se uma requisição/resposta vira visita. Devolve o motivo de ignorar
 * (útil em testes e depuração) ou null quando deve registrar.
 */
final class Filtro
{
    public function __construct(private readonly Repository $config) {}

    public function motivoParaIgnorar(Request $request, Response $response): ?string
    {
        if (! $this->config->get('visitas.ativo', true)) {
            return 'desligado';
        }

        if (! $request->isMethod('GET')) {
            return 'metodo';
        }

        if ($response->getStatusCode() !== 200) {
            return 'status';
        }

        if ($this->naoRastrear($request)) {
            return 'dnt';
        }

        if ($this->ehPrefetch($request)) {
            return 'prefetch';
        }

        if ($request->headers->has('X-Inertia')) {
            if ($request->headers->has('X-Inertia-Partial-Component')) {
                return 'inertia-parcial';
            }

            if (! $response->headers->has('X-Inertia')) {
                return 'nao-html';
            }
        } else {
            if ($request->ajax()) {
                return 'ajax';
            }

            if (! str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html')) {
                return 'nao-html';
            }
        }

        if ($this->caminhoIgnorado($request)) {
            return 'caminho';
        }

        if ($this->config->get('visitas.privacidade.ignorar_autenticados') && $request->user() !== null) {
            return 'autenticado';
        }

        if ($this->ehRobo((string) $request->userAgent())) {
            return 'robo';
        }

        return null;
    }

    public function ehRobo(string $userAgent): bool
    {
        $userAgent = strtolower(trim($userAgent));

        if ($userAgent === '') {
            return true;
        }

        /** @var list<string> $robos */
        $robos = (array) $this->config->get('visitas.robos', []);

        foreach ($robos as $trecho) {
            if ($trecho !== '' && str_contains($userAgent, strtolower($trecho))) {
                return true;
            }
        }

        return false;
    }

    private function naoRastrear(Request $request): bool
    {
        if ($this->config->get('visitas.privacidade.respeitar_dnt', true) && $request->headers->get('DNT') === '1') {
            return true;
        }

        return (bool) $this->config->get('visitas.privacidade.respeitar_gpc', true)
            && $request->headers->get('Sec-GPC') === '1';
    }

    private function ehPrefetch(Request $request): bool
    {
        foreach (['Purpose', 'Sec-Purpose', 'X-Moz', 'X-Purpose'] as $cabecalho) {
            if (str_contains(strtolower((string) $request->headers->get($cabecalho)), 'prefetch')) {
                return true;
            }
        }

        return false;
    }

    private function caminhoIgnorado(Request $request): bool
    {
        /** @var list<string> $padroes */
        $padroes = (array) $this->config->get('visitas.ignorar.caminhos', []);

        if ($padroes !== [] && $request->is(...$padroes)) {
            return true;
        }

        /** @var list<string> $extensoes */
        $extensoes = (array) $this->config->get('visitas.ignorar.extensoes', []);
        $extensao = strtolower(pathinfo($request->path(), PATHINFO_EXTENSION));

        return $extensao !== '' && in_array($extensao, $extensoes, true);
    }
}

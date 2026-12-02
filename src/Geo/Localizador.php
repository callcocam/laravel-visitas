<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Geo;

use Callcocam\Visitas\Contracts\ResolvedorDeLocalizacao;
use Callcocam\Visitas\Localizacao;
use Callcocam\Visitas\Support\EstadosBr;
use Callcocam\Visitas\Support\Ip;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Throwable;

/**
 * Descobre a localização da visita percorrendo `visitas.geo.fontes` em ordem.
 *
 * O IP vem de $request->ip(), que já obedece aos proxies confiáveis do Laravel
 * (nenhum cabeçalho X-Forwarded-For é lido aqui). Ele existe só em memória
 * durante esta chamada: só o resultado (Localizacao) sai daqui.
 */
final class Localizador
{
    public function __construct(
        private readonly Repository $config,
        private readonly Container $container,
    ) {}

    public function localizar(Request $request): Localizacao
    {
        if (! $this->config->get('visitas.geo.ativo', true)) {
            return Localizacao::desconhecida();
        }

        $ip = Ip::normalizar((string) $request->ip());

        if ($ip === null) {
            return Localizacao::desconhecida();
        }

        $completar = (bool) $this->config->get('visitas.geo.completar', true);
        $comCidade = (bool) $this->config->get('visitas.geo.cidade', false);
        $resultado = null;

        foreach ($this->fontes() as $fonte) {
            try {
                $localizacao = $fonte->resolver($request, $ip);
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            if ($localizacao === null || ! $localizacao->ehPaisReal()) {
                continue;
            }

            $localizacao = $this->normalizar($localizacao);

            if ($resultado === null) {
                $resultado = $localizacao;
            } elseif ($resultado->pais === $localizacao->pais) {
                $resultado = $resultado->completarCom($localizacao);
            }

            // Já tem o que precisa (ou não é para completar com as próximas fontes).
            if (! $completar || ($resultado->regiao !== null && (! $comCidade || $resultado->cidade !== null))) {
                break;
            }
        }

        if ($resultado === null) {
            return Ip::ehPublico($ip) ? Localizacao::desconhecida() : Localizacao::local();
        }

        return $comCidade ? $resultado : $resultado->semCidade();
    }

    /**
     * @return list<ResolvedorDeLocalizacao>
     */
    private function fontes(): array
    {
        $fontes = [];

        foreach ((array) $this->config->get('visitas.geo.fontes', []) as $classe) {
            $fonte = is_string($classe) ? $this->container->make($classe) : $classe;

            if ($fonte instanceof ResolvedorDeLocalizacao) {
                $fontes[] = $fonte;
            }
        }

        return $fontes;
    }

    private function normalizar(Localizacao $l): Localizacao
    {
        $regiao = $l->regiao;

        if ($l->pais === 'BR') {
            // No Brasil a região é sempre a sigla do estado; se não der para
            // reconhecer, melhor "sem região" do que um nome solto.
            $regiao = EstadosBr::uf($regiao);
        } elseif ($regiao !== null) {
            $regiao = mb_substr($regiao, 0, 50);
        }

        $cidade = $l->cidade !== null ? mb_substr($l->cidade, 0, 100) : null;

        return new Localizacao($l->pais, $regiao, $cidade === '' ? null : $cidade, $l->fonte);
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas;

use Callcocam\Visitas\Contracts\ResolvedorDeSite;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;

/**
 * Ponto de entrada (facade `Visitas`): resolução do site e consultas.
 *
 * @mixin Estatisticas
 */
final class Visitas
{
    private ?Closure $resolvedorDeSite = null;

    public function __construct(
        private readonly Container $container,
        private readonly Repository $config,
    ) {}

    /**
     * Define como descobrir o site da requisição. Chame num service provider:
     * Visitas::resolverSiteUsando(fn (Request $r) => $r->route('empresa'));
     * Se devolver null/vazio, vale a chave fixa de `visitas.site.chave`.
     *
     * @param  Closure(Request): (string|null)  $resolvedor
     */
    public function resolverSiteUsando(Closure $resolvedor): void
    {
        $this->resolvedorDeSite = $resolvedor;
    }

    /**
     * Define quais sites cada pessoa pode ver no painel: fn (?Authenticatable $u): ?array (null = todos).
     *
     * @param  Closure(?Authenticatable): (list<string>|null)  $resolvedor
     */
    public function sitesPermitidosUsando(Closure $resolvedor): void
    {
        $this->container->make(Painel\Acesso::class)->sitesPermitidosUsando($resolvedor);
    }

    public function resolverSite(Request $request): string
    {
        $chave = null;

        if ($this->resolvedorDeSite !== null) {
            $chave = ($this->resolvedorDeSite)($request);
        } elseif (is_string($classe = $this->config->get('visitas.site.resolvedor')) && $classe !== '') {
            $resolvedor = $this->container->make($classe);

            if ($resolvedor instanceof ResolvedorDeSite) {
                $chave = $resolvedor->resolver($request);
            }
        }

        $chave = trim((string) $chave);

        if ($chave === '') {
            $chave = (string) $this->config->get('visitas.site.chave', 'padrao');
        }

        return mb_substr($chave, 0, 100);
    }

    /** Consultas de todos os sites ou de um só. */
    public function site(?string $site): Estatisticas
    {
        return $this->estatisticas()->doSite($site);
    }

    public function estatisticas(): Estatisticas
    {
        return $this->container->make(Estatisticas::class);
    }

    /**
     * @param  array<int, mixed>  $argumentos
     */
    public function __call(string $metodo, array $argumentos): mixed
    {
        return $this->estatisticas()->{$metodo}(...$argumentos);
    }
}

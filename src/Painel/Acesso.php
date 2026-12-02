<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Painel;

use Callcocam\Visitas\Contracts\ResolvedorDeSitesPermitidos;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;

/**
 * Quem pode ver os números (gate) e de quais sites. É o ponto único de
 * autorização: a API, o Blade, o Livewire, o Filament e o Vue/React passam por
 * `PainelDados`, que passa por aqui.
 */
final class Acesso
{
    private ?Closure $sitesUsando = null;

    public function __construct(
        private readonly Repository $config,
        private readonly Gate $gate,
        private readonly Auth $auth,
        private readonly Container $container,
    ) {}

    public function habilidade(): string
    {
        return (string) ($this->config->get('visitas.painel.gate') ?: 'ver-visitas');
    }

    /** Define, em runtime, os sites permitidos: fn (?Authenticatable $u): ?array. */
    public function sitesPermitidosUsando(Closure $resolvedor): void
    {
        $this->sitesUsando = $resolvedor;
    }

    public function usuario(): ?Authenticatable
    {
        $guard = $this->config->get('visitas.painel.guard');

        return $this->auth->guard(is_string($guard) && $guard !== '' ? $guard : null)->user();
    }

    public function permitido(?Authenticatable $usuario = null): bool
    {
        $usuario ??= $this->usuario();

        return $usuario !== null && $this->gate->forUser($usuario)->allows($this->habilidade());
    }

    /**
     * @throws AuthorizationException
     */
    public function autorizar(?Authenticatable $usuario = null): void
    {
        if (! $this->permitido($usuario)) {
            throw new AuthorizationException(
                app()->isLocal()
                    ? 'Sem acesso às visitas. Defina o gate: Gate::define(\''.$this->habilidade().'\', fn ($user) => ...).'
                    : 'Sem acesso às visitas.',
            );
        }
    }

    /**
     * @return list<string>|null null = todos os sites
     */
    public function sitesPermitidos(?Authenticatable $usuario = null): ?array
    {
        $usuario ??= $this->usuario();

        if ($this->sitesUsando !== null) {
            $sites = ($this->sitesUsando)($usuario);
        } elseif (is_string($classe = $this->config->get('visitas.painel.sites_permitidos')) && $classe !== '') {
            $resolvedor = $this->container->make($classe);
            $sites = $resolvedor instanceof ResolvedorDeSitesPermitidos ? $resolvedor->sitesPermitidos($usuario) : null;
        } else {
            return null;
        }

        return $sites === null ? null : array_values(array_unique(array_map('strval', $sites)));
    }
}

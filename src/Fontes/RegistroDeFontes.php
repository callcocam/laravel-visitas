<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Fontes;

use Callcocam\Visitas\Contracts\FonteDeVisitas;
use Closure;

/**
 * Decide qual fonte atende cada site do painel. Por padrão tudo vem da
 * `FonteLocal`; o pacote laravel-visitas-hub registra aqui os sites remotos
 * (outros projetos), sem que o painel precise saber disso.
 */
final class RegistroDeFontes
{
    /** @var list<Closure(string): (FonteDeVisitas|null)> */
    private array $resolvedores = [];

    /** @var list<Closure(): list<string>> */
    private array $listadores = [];

    public function __construct(private readonly FonteLocal $local) {}

    public function local(): FonteLocal
    {
        return $this->local;
    }

    /**
     * @param  Closure(string): (FonteDeVisitas|null)  $resolvedor  recebe o site e devolve a fonte, ou null se não for dele
     * @param  Closure(): list<string>  $listador  os sites que este resolvedor atende
     */
    public function registrar(Closure $resolvedor, Closure $listador): void
    {
        $this->resolvedores[] = $resolvedor;
        $this->listadores[] = $listador;
    }

    public function paraSite(?string $site): FonteDeVisitas
    {
        if ($site !== null) {
            foreach ($this->resolvedores as $resolvedor) {
                if (($fonte = $resolvedor($site)) !== null) {
                    return $fonte;
                }
            }
        }

        return $this->local;
    }

    /**
     * Sites de fontes remotas registradas (sem repetir).
     *
     * @return list<string>
     */
    public function sitesRemotos(): array
    {
        $sites = [];

        foreach ($this->listadores as $listador) {
            array_push($sites, ...$listador());
        }

        return array_values(array_unique($sites));
    }
}

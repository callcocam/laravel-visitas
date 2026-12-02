<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Painel;

use Callcocam\Visitas\Fontes\RegistroDeFontes;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;

/**
 * A camada de dados única do painel. Vue, React, Blade, Livewire e Filament
 * (e a API JSON) consomem este mesmo formato; nenhuma interface calcula nada.
 *
 * Aqui também ficam a autorização (gate) e a restrição de sites por pessoa.
 *
 * @phpstan-type Contagem array{visualizacoes: int, visitantes: int}
 * @phpstan-type Item array{codigo: string, nome: string, visualizacoes: int, visitantes: int}
 * @phpstan-type DadosPainelArray array{
 *     periodo: array{chave: string, inicio: string, fim: string, dias: int, anterior: array{inicio: string, fim: string}},
 *     site: string|null,
 *     sites: list<string>,
 *     gerado_em: string,
 *     resumo?: array{visualizacoes: int, visitantes: int, anterior: Contagem, variacao: array{visualizacoes: float|null, visitantes: float|null}},
 *     por_dia?: list<array{dia: string, visualizacoes: int, visitantes: int}>,
 *     paginas?: list<Item>,
 *     origens?: list<Item>,
 *     paises?: list<Item>,
 *     estados?: list<Item>,
 *     dispositivos?: list<Item>,
 * }
 */
final class PainelDados
{
    public function __construct(
        private readonly RegistroDeFontes $fontes,
        private readonly Acesso $acesso,
        private readonly Repository $config,
    ) {}

    public function acesso(): Acesso
    {
        return $this->acesso;
    }

    /**
     * Sites que a pessoa atual pode ver (alimenta os seletores).
     *
     * @return list<string>
     */
    public function sitesVisiveis(?Authenticatable $usuario = null): array
    {
        if (! $this->acesso->permitido($usuario)) {
            return [];
        }

        $permitidos = $this->acesso->sitesPermitidos($usuario);
        $sites = $this->fontes->local()->sites($permitidos);
        $remotos = array_filter($this->fontes->sitesRemotos(), fn (string $s): bool => $permitidos === null || in_array($s, $permitidos, true));

        return array_values(array_unique([...$sites, ...$remotos]));
    }

    public function periodoPadrao(): string
    {
        $padrao = (string) $this->config->get('visitas.painel.periodo_padrao', '7');

        return in_array($padrao, Filtros::PERIODOS, true) ? $padrao : '7';
    }

    public function limite(): int
    {
        return max(1, (int) $this->config->get('visitas.painel.limite', 10));
    }

    /**
     * @return DadosPainelArray
     *
     * @throws AuthorizationException quando a pessoa não passa no gate ou pede um site que não pode ver
     */
    public function obter(Filtros $filtros, ?Authenticatable $usuario = null): array
    {
        $usuario ??= $this->acesso->usuario();
        $this->acesso->autorizar($usuario);

        $permitidos = $this->acesso->sitesPermitidos($usuario);

        if ($filtros->site !== null && $permitidos !== null && ! in_array($filtros->site, $permitidos, true)) {
            throw new AuthorizationException('Sem acesso a este site.');
        }

        $fonte = $this->fontes->paraSite($filtros->site);
        $dados = $fonte->painel($filtros, $permitidos);

        // Sites de outros projetos (fontes remotas) também entram no seletor, se a pessoa pode vê-los.
        $remotos = array_values(array_filter(
            $this->fontes->sitesRemotos(),
            fn (string $s): bool => $permitidos === null || in_array($s, $permitidos, true),
        ));

        if ($remotos !== []) {
            $dados['sites'] = array_values(array_unique([...$this->fontes->local()->sites($permitidos), ...$remotos]));
        }

        return $dados;
    }
}

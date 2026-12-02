<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Painel;

use Callcocam\Visitas\Estatisticas;
use Callcocam\Visitas\Support\EstadosBr;
use Callcocam\Visitas\Support\Paises;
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
        private readonly Estatisticas $estatisticas,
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

        return $this->estatisticas->doSite($this->acesso->sitesPermitidos($usuario))->sites();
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

        // Um site escolhido restringe a ele; sem escolha, vale tudo o que a pessoa pode ver.
        $stats = $this->estatisticas->doSite($filtros->site ?? $permitidos);
        $periodo = $filtros->periodoDoFiltro();
        $limite = $this->limite();

        $dados = [
            'periodo' => [
                'chave' => $filtros->periodo,
                'inicio' => $periodo->inicio->format('Y-m-d'),
                'fim' => $periodo->fim->format('Y-m-d'),
                'dias' => $periodo->dias(),
                'anterior' => [
                    'inicio' => $periodo->anterior()->inicio->format('Y-m-d'),
                    'fim' => $periodo->anterior()->fim->format('Y-m-d'),
                ],
            ],
            'site' => $filtros->site,
            'sites' => $stats->doSite($permitidos)->sites(),
            'gerado_em' => now()->toIso8601String(),
        ];

        if ($filtros->pede('resumo')) {
            $comparacao = $stats->comparar($periodo);
            $dados['resumo'] = $comparacao['atual'] + [
                'anterior' => $comparacao['anterior'],
                'variacao' => $comparacao['variacao'],
            ];
        }

        if ($filtros->pede('por_dia')) {
            $dados['por_dia'] = $stats->porDia($periodo);
        }

        if ($filtros->pede('paginas')) {
            $dados['paginas'] = array_map(fn (array $l): array => $this->item($l['caminho'], $l['caminho'], $l), $stats->paginasMaisVistas($periodo, $limite));
        }

        if ($filtros->pede('origens')) {
            $dados['origens'] = array_map(
                fn (array $l): array => $this->item($l['origem'], $l['origem'] === '(direto)' ? __('visitas::painel.direto') : $l['origem'], $l),
                $stats->origens($periodo, $limite),
            );
        }

        if ($filtros->pede('paises')) {
            $dados['paises'] = array_map(fn (array $l): array => $this->item($l['pais'], Paises::nome($l['pais']), $l), $stats->paises($periodo, $limite));
        }

        if ($filtros->pede('estados')) {
            $dados['estados'] = array_map(
                fn (array $l): array => $this->item($l['regiao'], $l['regiao'] === 'desconhecido' ? Paises::nome('desconhecido') : EstadosBr::nome($l['regiao']), $l),
                $stats->estados($periodo, $limite),
            );
        }

        if ($filtros->pede('dispositivos')) {
            $dados['dispositivos'] = array_map(
                fn (array $l): array => $this->item($l['dispositivo'], $this->nomeDoDispositivo($l['dispositivo']), $l),
                $stats->dispositivos($periodo),
            );
        }

        return $dados;
    }

    /**
     * @param  array<string, mixed>  $linha
     * @return Item
     */
    private function item(string $codigo, string $nome, array $linha): array
    {
        return [
            'codigo' => $codigo,
            'nome' => $nome,
            'visualizacoes' => (int) $linha['visualizacoes'],
            'visitantes' => (int) $linha['visitantes'],
        ];
    }

    private function nomeDoDispositivo(string $codigo): string
    {
        $chave = "visitas::painel.dispositivos.{$codigo}";
        $texto = __($chave);

        return $texto === $chave ? ucfirst($codigo) : $texto;
    }
}

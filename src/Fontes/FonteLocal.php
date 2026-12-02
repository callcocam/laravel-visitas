<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Fontes;

use Callcocam\Visitas\Contracts\FonteDeVisitas;
use Callcocam\Visitas\Estatisticas;
use Callcocam\Visitas\Painel\Filtros;
use Callcocam\Visitas\Support\EstadosBr;
use Callcocam\Visitas\Support\Paises;
use Callcocam\Visitas\Models\VisitaTotal;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Schema;

/**
 * Os números do banco deste projeto (as tabelas agregadas).
 *
 * @phpstan-import-type DadosPainelArray from \Callcocam\Visitas\Painel\PainelDados
 * @phpstan-import-type Item from \Callcocam\Visitas\Painel\PainelDados
 */
final class FonteLocal implements FonteDeVisitas
{
    public function __construct(
        private readonly Estatisticas $estatisticas,
        private readonly Repository $config,
    ) {}

    /**
     * @return DadosPainelArray
     */
    public function painel(Filtros $filtros, ?array $sitesPermitidos = null): array
    {
        // Um site escolhido restringe a ele; sem escolha, vale tudo o que a pessoa pode ver.
        $stats = $this->estatisticas->doSite($filtros->site ?? $sitesPermitidos);
        $periodo = $filtros->periodoDoFiltro();
        $limite = max(1, (int) $this->config->get('visitas.painel.limite', 10));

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
            'sites' => $this->sites($sitesPermitidos),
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

    public function sites(?array $sitesPermitidos = null): array
    {
        // Projeto só leitor (o hub, sem as tabelas de coleta): não há site local, e isso não é erro.
        if (! $this->temTabelas()) {
            return [];
        }

        return $this->estatisticas->doSite($sitesPermitidos)->sites();
    }

    private function temTabelas(): bool
    {
        $modelo = new VisitaTotal;

        return Schema::connection($modelo->getConnectionName())->hasTable($modelo->getTable());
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

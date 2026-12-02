<?php

declare(strict_types=1);

namespace Callcocam\Visitas;

use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaTotal;
use Callcocam\Visitas\Support\Periodo;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consultas sobre as contagens diárias (rode `visitas:agregar` para atualizá-las).
 *
 * Os "visitantes" de um dia são únicos naquele dia. Em períodos de vários dias
 * o total é a soma dos visitantes únicos de cada dia: a mesma pessoa que volta
 * em outro dia conta de novo, porque o pacote não consegue (de propósito)
 * reconhecê-la de um dia para o outro. Nas listas por página, origem etc. o
 * número de visitantes segue a mesma regra, somando por linha.
 *
 * Todos os métodos aceitam um Periodo ou um número de dias (contando hoje).
 */
final class Estatisticas
{
    /**
     * @param  string|list<string>|null  $site  um site, vários (ex.: os que a pessoa pode ver) ou null para todos
     */
    public function __construct(private readonly string|array|null $site = null) {}

    /**
     * Uma cópia restrita a um site, a uma lista de sites ou a todos (null).
     *
     * @param  string|list<string>|null  $site
     */
    public function doSite(string|array|null $site): self
    {
        return new self($site);
    }

    /**
     * Sites que já têm dados (dentro do filtro de site desta instância).
     *
     * @return list<string>
     */
    public function sites(): array
    {
        return VisitaTotal::query()
            ->toBase()
            ->when($this->site !== null, fn ($q) => is_array($this->site) ? $q->whereIn('site_key', $this->site) : $q->where('site_key', $this->site))
            ->distinct()
            ->orderBy('site_key')
            ->pluck('site_key')
            ->map(fn ($s): string => (string) $s)
            ->values()
            ->all();
    }

    /**
     * @return array{visualizacoes: int, visitantes: int}
     */
    public function resumo(Periodo|int $periodo = 7): array
    {
        $periodo = Periodo::de($periodo);

        $linha = $this->totais($periodo)
            ->toBase()
            ->selectRaw('coalesce(sum(visualizacoes), 0) as visualizacoes, coalesce(sum(visitantes_unicos), 0) as visitantes')
            ->first();

        return [
            'visualizacoes' => (int) ($linha->visualizacoes ?? 0),
            'visitantes' => (int) ($linha->visitantes ?? 0),
        ];
    }

    /**
     * Uma linha por dia do período, com zeros nos dias sem visita.
     *
     * @return list<array{dia: string, visualizacoes: int, visitantes: int}>
     */
    public function porDia(Periodo|int $periodo = 7): array
    {
        $periodo = Periodo::de($periodo);

        $linhas = $this->totais($periodo)
            ->toBase()
            ->selectRaw('dia, sum(visualizacoes) as visualizacoes, sum(visitantes_unicos) as visitantes')
            ->groupBy('dia')
            ->get()
            ->keyBy(fn ($linha): string => substr((string) $linha->dia, 0, 10));

        $resultado = [];

        for ($dia = $periodo->inicio; $dia <= $periodo->fim; $dia = $dia->addDay()) {
            $chave = $dia->format('Y-m-d');
            $resultado[] = [
                'dia' => $chave,
                'visualizacoes' => (int) ($linhas[$chave]->visualizacoes ?? 0),
                'visitantes' => (int) ($linhas[$chave]->visitantes ?? 0),
            ];
        }

        return $resultado;
    }

    /**
     * @return list<array{caminho: string, visualizacoes: int, visitantes: int}>
     */
    public function paginasMaisVistas(Periodo|int $periodo = 7, int $limite = 10): array
    {
        return array_map(fn (array $l): array => [
            'caminho' => $l['valor'],
            'visualizacoes' => $l['visualizacoes'],
            'visitantes' => $l['visitantes'],
        ], $this->ranking('caminho', $periodo, $limite));
    }

    /**
     * Origem = utm_source quando existe, senão o domínio do referrer, senão "(direto)".
     *
     * @return list<array{origem: string, visualizacoes: int, visitantes: int}>
     */
    public function origens(Periodo|int $periodo = 7, int $limite = 10): array
    {
        return array_map(fn (array $l): array => [
            'origem' => $l['valor'],
            'visualizacoes' => $l['visualizacoes'],
            'visitantes' => $l['visitantes'],
        ], $this->ranking('origem', $periodo, $limite));
    }

    /**
     * @return list<array{dispositivo: string, visualizacoes: int, visitantes: int}>
     */
    public function dispositivos(Periodo|int $periodo = 7): array
    {
        return array_map(fn (array $l): array => [
            'dispositivo' => $l['valor'],
            'visualizacoes' => $l['visualizacoes'],
            'visitantes' => $l['visitantes'],
        ], $this->ranking('dispositivo', $periodo, 10));
    }

    /**
     * Países (código ISO), mais "local" (desenvolvimento) e "desconhecido".
     *
     * @return list<array{pais: string, visualizacoes: int, visitantes: int}>
     */
    public function paises(Periodo|int $periodo = 7, int $limite = 10): array
    {
        return array_map(fn (array $l): array => [
            'pais' => $l['valor'],
            'visualizacoes' => $l['visualizacoes'],
            'visitantes' => $l['visitantes'],
        ], $this->ranking('pais', $periodo, $limite));
    }

    /**
     * Regiões (estados) de um país, por padrão o Brasil, com a sigla (SC, SP...).
     * Visitas sem região conhecida aparecem como "desconhecido".
     *
     * @return list<array{regiao: string, visualizacoes: int, visitantes: int}>
     */
    public function regioes(Periodo|int $periodo = 7, string $pais = 'BR', int $limite = 30): array
    {
        return array_map(fn (array $l): array => [
            'regiao' => $l['valor'],
            'visualizacoes' => $l['visualizacoes'],
            'visitantes' => $l['visitantes'],
        ], $this->ranking('regiao', $periodo, $limite, strtoupper($pais)));
    }

    /**
     * Atalho para os estados do Brasil.
     *
     * @return list<array{regiao: string, visualizacoes: int, visitantes: int}>
     */
    public function estados(Periodo|int $periodo = 7, int $limite = 30): array
    {
        return $this->regioes($periodo, 'BR', $limite);
    }

    /**
     * Cidades de um país (só há dados com `visitas.geo.cidade` ligado).
     *
     * @return list<array{cidade: string, visualizacoes: int, visitantes: int}>
     */
    public function cidades(Periodo|int $periodo = 7, string $pais = 'BR', int $limite = 30): array
    {
        return array_map(fn (array $l): array => [
            'cidade' => $l['valor'],
            'visualizacoes' => $l['visualizacoes'],
            'visitantes' => $l['visitantes'],
        ], $this->ranking('cidade', $periodo, $limite, strtoupper($pais)));
    }

    /**
     * Período atual contra o imediatamente anterior, com a mesma duração.
     * A variação é em % (null quando o período anterior foi zero).
     *
     * @return array{
     *     atual: array{visualizacoes: int, visitantes: int},
     *     anterior: array{visualizacoes: int, visitantes: int},
     *     variacao: array{visualizacoes: float|null, visitantes: float|null},
     * }
     */
    public function comparar(Periodo|int $periodo = 7): array
    {
        $periodo = Periodo::de($periodo);
        $atual = $this->resumo($periodo);
        $anterior = $this->resumo($periodo->anterior());

        return [
            'atual' => $atual,
            'anterior' => $anterior,
            'variacao' => [
                'visualizacoes' => self::variacao($atual['visualizacoes'], $anterior['visualizacoes']),
                'visitantes' => self::variacao($atual['visitantes'], $anterior['visitantes']),
            ],
        ];
    }

    private static function variacao(int $atual, int $anterior): ?float
    {
        return $anterior === 0 ? null : round(($atual - $anterior) / $anterior * 100, 1);
    }

    /**
     * @param  'caminho'|'origem'|'dispositivo'|'pais'|'regiao'|'cidade'  $coluna
     * @return list<array{valor: string, visualizacoes: int, visitantes: int}>
     */
    private function ranking(string $coluna, Periodo|int $periodo, int $limite, ?string $pais = null): array
    {
        $periodo = Periodo::de($periodo);

        return $this->diarias($periodo)
            ->when($pais !== null, fn (Builder $q) => $q->where('pais', $pais))
            ->toBase()
            ->selectRaw("{$coluna} as valor, sum(visualizacoes) as visualizacoes, sum(visitantes_unicos) as visitantes")
            ->groupBy($coluna)
            ->orderByDesc('visualizacoes')
            ->orderBy($coluna)
            ->limit(max(1, $limite))
            ->get()
            ->map(fn ($linha): array => [
                'valor' => (string) $linha->valor === '' ? 'desconhecido' : (string) $linha->valor,
                'visualizacoes' => (int) $linha->visualizacoes,
                'visitantes' => (int) $linha->visitantes,
            ])
            ->values()
            ->all();
    }

    /** @return Builder<VisitaTotal> */
    private function totais(Periodo $periodo): Builder
    {
        return VisitaTotal::query()
            ->whereBetween('dia', [$periodo->inicio->format('Y-m-d'), $periodo->fim->format('Y-m-d')])
            ->when($this->site !== null, fn (Builder $q) => is_array($this->site) ? $q->whereIn('site_key', $this->site) : $q->where('site_key', $this->site));
    }

    /** @return Builder<VisitaDiaria> */
    private function diarias(Periodo $periodo): Builder
    {
        return VisitaDiaria::query()
            ->whereBetween('dia', [$periodo->inicio->format('Y-m-d'), $periodo->fim->format('Y-m-d')])
            ->when($this->site !== null, fn (Builder $q) => is_array($this->site) ? $q->whereIn('site_key', $this->site) : $q->where('site_key', $this->site));
    }
}

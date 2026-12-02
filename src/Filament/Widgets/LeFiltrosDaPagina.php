<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

use Callcocam\Visitas\Painel\Filtros;
use Callcocam\Visitas\Painel\PainelDados;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

/**
 * Lê os filtros da página do Filament (período, datas, site) e busca os dados
 * no PainelDados, que já aplica o gate e os sites permitidos.
 *
 * @phpstan-import-type DadosPainelArray from PainelDados
 */
trait LeFiltrosDaPagina
{
    use InteractsWithPageFilters;

    /**
     * Sem carregamento preguiçoso: os dados já vêm na página, sem uma requisição por widget
     * ao abrir (em paralelo, com sessão em SQLite, elas chegam a devolver 419).
     */
    public static function isLazyLoaded(): bool
    {
        return false;
    }

    public static function canView(): bool
    {
        return app(PainelDados::class)->acesso()->permitido();
    }

    /**
     * @param  list<string>  $blocos
     * @return DadosPainelArray|null
     */
    protected function dadosDoPainel(array $blocos): ?array
    {
        $painel = app(PainelDados::class);
        $f = $this->pageFilters ?? [];

        try {
            return $painel->obter(Filtros::deArray([
                'periodo' => $f['periodo'] ?? $painel->periodoPadrao(),
                'inicio' => $f['inicio'] ?? null,
                'fim' => $f['fim'] ?? null,
                'site' => $f['site'] ?? null,
                'blocos' => implode(',', $blocos),
            ]));
        } catch (AuthorizationException|InvalidArgumentException) {
            return null;
        }
    }
}

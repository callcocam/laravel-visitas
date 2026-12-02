<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Contracts;

use Callcocam\Visitas\Painel\Filtros;

/**
 * De onde vêm os números do painel: do banco deste projeto (`FonteLocal`) ou da
 * API de outro projeto (`FonteRemota`, no pacote laravel-visitas-hub).
 *
 * Só devolve agregados, no formato `DadosPainel` (veja `PainelDados`). A
 * autorização (gate) acontece antes, em `PainelDados`; a fonte não decide quem pode ver.
 *
 * @phpstan-import-type DadosPainelArray from \Callcocam\Visitas\Painel\PainelDados
 */
interface FonteDeVisitas
{
    /**
     * @param  list<string>|null  $sitesPermitidos  restrição de sites (null = sem restrição); fontes remotas a ignoram
     * @return DadosPainelArray
     */
    public function painel(Filtros $filtros, ?array $sitesPermitidos = null): array;

    /**
     * Sites (`site_key`) que esta fonte conhece.
     *
     * @param  list<string>|null  $sitesPermitidos
     * @return list<string>
     */
    public function sites(?array $sitesPermitidos = null): array;
}

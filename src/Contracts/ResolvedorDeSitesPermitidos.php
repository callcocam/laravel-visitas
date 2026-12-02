<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Decide quais sites (`site_key`) uma pessoa pode ver no painel. Essencial em
 * sistemas multiempresa: sem isso quem passa no gate vê todos os sites.
 */
interface ResolvedorDeSitesPermitidos
{
    /**
     * @return list<string>|null null = todos os sites; lista = só estes (vazia = nenhum)
     */
    public function sitesPermitidos(?Authenticatable $usuario): ?array;
}

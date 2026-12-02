<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Contracts;

/**
 * Lê uma base local de geolocalização (formato MaxMind DB), sem rede.
 */
interface LeitorDeBase
{
    /**
     * Registro bruto da base para o IP, ou null se não houver base ou o IP não constar.
     *
     * @return array<string, mixed>|null
     */
    public function consultar(string $ip): ?array;
}

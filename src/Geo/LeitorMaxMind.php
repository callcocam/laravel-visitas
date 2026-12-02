<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Geo;

use Callcocam\Visitas\Contracts\LeitorDeBase;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Leitor do formato MaxMind DB (`.mmdb`), que serve tanto para DB-IP Lite
 * quanto para GeoLite2. Sem rede: só lê o arquivo local. Reabre o arquivo se
 * ele for substituído por uma atualização (workers de longa duração).
 */
final class LeitorMaxMind implements LeitorDeBase
{
    private ?Reader $leitor = null;

    private ?int $versao = null;

    public function __construct(private readonly BaseGeo $base) {}

    public function consultar(string $ip): ?array
    {
        try {
            $leitor = $this->abrir();

            if ($leitor === null) {
                return null;
            }

            $registro = $leitor->get($ip);

            return is_array($registro) ? $registro : null;
        } catch (Throwable) {
            // Base ausente/corrompida ou IP fora do formato: a visita segue sem localização.
            return null;
        }
    }

    private function abrir(): ?Reader
    {
        $caminho = $this->base->caminho();
        $versao = is_file($caminho) ? (int) filemtime($caminho) : null;

        if ($versao === null) {
            $this->fechar();

            return null;
        }

        if ($this->leitor === null || $this->versao !== $versao) {
            $this->fechar();
            $this->leitor = new Reader($caminho);
            $this->versao = $versao;
        }

        return $this->leitor;
    }

    private function fechar(): void
    {
        $this->leitor?->close();
        $this->leitor = null;
        $this->versao = null;
    }
}

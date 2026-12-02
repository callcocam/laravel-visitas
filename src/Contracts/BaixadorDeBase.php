<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Contracts;

/**
 * Baixa uma base de geolocalização para um arquivo `.mmdb`. A única rede que o
 * pacote usa: baixa um arquivo público e não envia nada sobre visitantes.
 */
interface BaixadorDeBase
{
    /** Grava a base (já descompactada) em $destino. Lança exceção se falhar. */
    public function baixar(string $destino): void;

    /** Texto de atribuição que a licença da base exige, se houver. */
    public function atribuicao(): ?string;
}

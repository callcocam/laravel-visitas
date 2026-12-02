<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Intervalo de dias fechado nas duas pontas (início e fim incluídos).
 */
final readonly class Periodo
{
    public CarbonImmutable $inicio;

    public CarbonImmutable $fim;

    public function __construct(CarbonInterface $inicio, CarbonInterface $fim)
    {
        $this->inicio = CarbonImmutable::instance($inicio)->startOfDay();
        $this->fim = CarbonImmutable::instance($fim)->startOfDay();
    }

    /** Os últimos $dias dias, contando o dia de $ate (hoje por padrão). */
    public static function ultimosDias(int $dias, ?CarbonInterface $ate = null): self
    {
        $dias = max(1, $dias);
        $fim = CarbonImmutable::instance($ate ?? now())->startOfDay();

        return new self($fim->subDays($dias - 1), $fim);
    }

    public static function de(self|int $periodo): self
    {
        return $periodo instanceof self ? $periodo : self::ultimosDias($periodo);
    }

    /** Quantidade de dias do período. */
    public function dias(): int
    {
        return (int) $this->inicio->diffInDays($this->fim) + 1;
    }

    /** Período imediatamente anterior, com a mesma duração. */
    public function anterior(): self
    {
        $dias = $this->dias();

        return new self($this->inicio->subDays($dias), $this->inicio->subDay());
    }
}

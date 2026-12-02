<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Painel;

use Callcocam\Visitas\Support\Periodo;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * O que a pessoa escolheu no painel: período, site e quais blocos de dados.
 */
final readonly class Filtros
{
    public const PERIODOS = ['hoje', '7', '30', '90', 'personalizado'];

    public const BLOCOS = ['resumo', 'por_dia', 'paginas', 'origens', 'paises', 'estados', 'dispositivos'];

    public const MAXIMO_DIAS = 366;

    /**
     * @param  list<string>  $blocos
     */
    public function __construct(
        public string $periodo = '7',
        public ?string $inicio = null,
        public ?string $fim = null,
        public ?string $site = null,
        public array $blocos = self::BLOCOS,
    ) {
        if (! in_array($periodo, self::PERIODOS, true)) {
            throw new InvalidArgumentException("Período inválido: {$periodo}.");
        }

        if (array_diff($blocos, self::BLOCOS) !== []) {
            throw new InvalidArgumentException('Bloco desconhecido: '.implode(', ', array_diff($blocos, self::BLOCOS)).'.');
        }

        if ($periodo === 'personalizado') {
            $this->periodoPersonalizado();
        }
    }

    /**
     * @param  array<string, mixed>  $dados  query string (periodo, inicio, fim, site, blocos)
     */
    public static function deArray(array $dados, string $periodoPadrao = '7'): self
    {
        $blocos = $dados['blocos'] ?? null;
        $blocos = is_string($blocos) && $blocos !== '' ? explode(',', $blocos) : (is_array($blocos) && $blocos !== [] ? $blocos : self::BLOCOS);
        $site = isset($dados['site']) ? trim((string) $dados['site']) : '';

        return new self(
            (string) ($dados['periodo'] ?? $periodoPadrao),
            isset($dados['inicio']) ? (string) $dados['inicio'] : null,
            isset($dados['fim']) ? (string) $dados['fim'] : null,
            $site === '' ? null : $site,
            array_values(array_map(fn ($b): string => trim((string) $b), $blocos)),
        );
    }

    public function periodoDoFiltro(): Periodo
    {
        return match ($this->periodo) {
            'hoje' => Periodo::ultimosDias(1),
            'personalizado' => $this->periodoPersonalizado(),
            default => Periodo::ultimosDias((int) $this->periodo),
        };
    }

    public function pede(string $bloco): bool
    {
        return in_array($bloco, $this->blocos, true);
    }

    private function periodoPersonalizado(): Periodo
    {
        if ($this->inicio === null || $this->fim === null) {
            throw new InvalidArgumentException('O período personalizado precisa de início e fim.');
        }

        try {
            $inicio = CarbonImmutable::createFromFormat('!Y-m-d', $this->inicio);
            $fim = CarbonImmutable::createFromFormat('!Y-m-d', $this->fim);
        } catch (\Throwable) {
            throw new InvalidArgumentException('Datas inválidas: use o formato AAAA-MM-DD.');
        }

        if ($inicio === null || $fim === null || $inicio->format('Y-m-d') !== $this->inicio || $fim->format('Y-m-d') !== $this->fim) {
            throw new InvalidArgumentException('Datas inválidas: use o formato AAAA-MM-DD.');
        }

        // Dias futuros não têm dados: o fim nunca passa de hoje.
        $hoje = CarbonImmutable::instance(now())->startOfDay();
        $fim = $fim > $hoje ? $hoje : $fim;

        if ($inicio > $fim) {
            throw new InvalidArgumentException('A data inicial não pode ser depois da final.');
        }

        if ($inicio->diffInDays($fim) + 1 > self::MAXIMO_DIAS) {
            throw new InvalidArgumentException('O período máximo é de '.self::MAXIMO_DIAS.' dias.');
        }

        return new Periodo($inicio, $fim);
    }
}

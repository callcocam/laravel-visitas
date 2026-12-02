<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Carbon\CarbonImmutable;

/**
 * Formatação brasileira usada pelas interfaces PHP (Blade, Livewire, Filament).
 * Vue e React têm o equivalente em resources/js/visitas/shared/formato.ts.
 */
final class Formato
{
    public static function numero(int|float $valor): string
    {
        return number_format($valor, 0, ',', '.');
    }

    /**
     * @return array{seta: string, texto: string, sentido: 'subiu'|'caiu'|'igual'|'indefinido'}
     */
    public static function variacao(?float $valor): array
    {
        if ($valor === null) {
            return ['seta' => '', 'texto' => '', 'sentido' => 'indefinido'];
        }

        $texto = number_format(abs($valor), 1, ',', '.').'%';

        return match (true) {
            $valor > 0 => ['seta' => '▲', 'texto' => $texto, 'sentido' => 'subiu'],
            $valor < 0 => ['seta' => '▼', 'texto' => $texto, 'sentido' => 'caiu'],
            default => ['seta' => '=', 'texto' => $texto, 'sentido' => 'igual'],
        };
    }

    public static function dataCurta(string $dia): string
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', substr($dia, 0, 10))->format('d/m');
    }

    public static function dataLonga(string $dia): string
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', substr($dia, 0, 10))->format('d/m/Y');
    }

    public static function dataHora(string $iso): string
    {
        return CarbonImmutable::parse($iso)->format('d/m/Y H:i');
    }
}

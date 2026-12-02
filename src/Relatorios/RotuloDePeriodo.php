<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

use Callcocam\Visitas\Support\Periodo;

final class RotuloDePeriodo
{
    /** "Dia 01/12", "Semana de 25/11 a 01/12", "Mês de 01/11 a 30/11" ou "Período de ... a ...". */
    public static function gerar(?Frequencia $frequencia, Periodo $periodo): string
    {
        $de = $periodo->inicio->format('d/m');
        $ate = $periodo->fim->format('d/m');

        return match (true) {
            $periodo->dias() === 1 => 'Dia '.$periodo->fim->format('d/m/Y'),
            $frequencia === Frequencia::Semanal => "Semana de {$de} a {$ate}",
            $frequencia === Frequencia::Mensal => "Mês de {$de} a {$ate}",
            default => "Período de {$de} a {$ate}",
        };
    }
}

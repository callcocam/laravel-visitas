<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

use InvalidArgumentException;

enum Frequencia: string
{
    case Diaria = 'diaria';
    case Semanal = 'semanal';
    case Mensal = 'mensal';

    /** Aceita "diaria", "diário", "semanal", "mensal" (qualquer caixa/acento). */
    public static function interpretar(string $valor): self
    {
        $chave = strtolower(trim(strtr($valor, ['á' => 'a', 'Á' => 'a'])));

        return match ($chave) {
            'diaria', 'diario' => self::Diaria,
            'semanal' => self::Semanal,
            'mensal' => self::Mensal,
            default => throw new InvalidArgumentException('Frequência inválida: "'.$valor.'". Use diaria, semanal ou mensal.'),
        };
    }
}

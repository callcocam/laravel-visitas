<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Illuminate\Support\Str;

/**
 * Estados brasileiros: sigla <-> nome. A base DB-IP não traz a sigla (só o
 * nome em inglês, ex.: "Federal District"), então convertemos aqui.
 */
final class EstadosBr
{
    /** @var array<string, string> */
    public const NOMES = [
        'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia',
        'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás',
        'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais',
        'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná', 'PE' => 'Pernambuco', 'PI' => 'Piauí',
        'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte', 'RS' => 'Rio Grande do Sul',
        'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
        'SE' => 'Sergipe', 'TO' => 'Tocantins',
    ];

    /** Aceita sigla ("sc"), nome ("Santa Catarina", "State of Sao Paulo") ou "Federal District". */
    public static function uf(?string $valor): ?string
    {
        if ($valor === null || trim($valor) === '') {
            return null;
        }

        $valor = trim($valor);

        if (isset(self::NOMES[strtoupper($valor)])) {
            return strtoupper($valor);
        }

        $chave = self::chave($valor);
        $chave = preg_replace('/^(state of|estado de|estado do|estado da)\s+/', '', $chave) ?? $chave;

        if ($chave === 'federal district') {
            return 'DF';
        }

        foreach (self::NOMES as $uf => $nome) {
            if (self::chave($nome) === $chave) {
                return $uf;
            }
        }

        return null;
    }

    public static function nome(string $uf): string
    {
        return self::NOMES[strtoupper($uf)] ?? $uf;
    }

    private static function chave(string $texto): string
    {
        return strtolower(Str::ascii(trim($texto)));
    }
}

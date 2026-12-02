<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Callcocam\Visitas\Localizacao;
use Locale;

final class Paises
{
    /** Nomes dos países mais comuns, para quando a extensão intl não existe. */
    private const COMUNS = [
        'BR' => 'Brasil', 'PT' => 'Portugal', 'US' => 'Estados Unidos', 'AR' => 'Argentina', 'PY' => 'Paraguai',
        'UY' => 'Uruguai', 'CL' => 'Chile', 'CO' => 'Colômbia', 'MX' => 'México', 'PE' => 'Peru', 'BO' => 'Bolívia',
        'ES' => 'Espanha', 'FR' => 'França', 'DE' => 'Alemanha', 'IT' => 'Itália', 'GB' => 'Reino Unido',
        'CA' => 'Canadá', 'JP' => 'Japão', 'CN' => 'China', 'IN' => 'Índia', 'AO' => 'Angola', 'MZ' => 'Moçambique',
        'IE' => 'Irlanda', 'NL' => 'Países Baixos', 'CH' => 'Suíça', 'AU' => 'Austrália',
    ];

    /** Nome do país em português; sem a extensão intl, devolve o próprio código. */
    public static function nome(string $codigo): string
    {
        if ($codigo === Localizacao::LOCAL) {
            return 'Local (desenvolvimento)';
        }

        if ($codigo === Localizacao::DESCONHECIDO || $codigo === '') {
            return 'Desconhecido';
        }

        if (class_exists(Locale::class)) {
            $nome = Locale::getDisplayRegion('-'.strtoupper($codigo), 'pt_BR');

            if ($nome !== '' && $nome !== strtoupper($codigo)) {
                return $nome;
            }
        }

        return self::COMUNS[strtoupper($codigo)] ?? strtoupper($codigo);
    }
}

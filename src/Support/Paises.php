<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Callcocam\Visitas\Localizacao;
use Locale;

final class Paises
{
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

        return strtoupper($codigo);
    }
}

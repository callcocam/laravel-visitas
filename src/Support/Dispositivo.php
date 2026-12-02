<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

/**
 * Tipo de dispositivo a partir do User-Agent: celular, tablet ou computador.
 * O User-Agent em si nunca é guardado.
 */
final class Dispositivo
{
    public const CELULAR = 'celular';

    public const TABLET = 'tablet';

    public const COMPUTADOR = 'computador';

    public static function detectar(string $userAgent): string
    {
        $ua = strtolower($userAgent);

        if (preg_match('/ipad|tablet|kindle|silk\/|playbook|nexus 7|nexus 9|sm-t\d|tab\b/', $ua) === 1) {
            return self::TABLET;
        }

        // Android sem "mobile" é tablet.
        if (str_contains($ua, 'android') && ! str_contains($ua, 'mobile')) {
            return self::TABLET;
        }

        if (preg_match('/mobi|iphone|ipod|android|windows phone|blackberry|opera mini|iemobile/', $ua) === 1) {
            return self::CELULAR;
        }

        return self::COMPUTADOR;
    }
}

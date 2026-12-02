<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

final class Ip
{
    /**
     * IP válido e normalizado (IPv6 "mapeado" de IPv4 vira IPv4), ou null.
     */
    public static function normalizar(string $ip): ?string
    {
        $ip = trim($ip);

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $binario = inet_pton($ip);

        if ($binario !== false && strlen($binario) === 16 && str_starts_with($binario, str_repeat("\0", 10)."\xff\xff")) {
            $v4 = inet_ntop(substr($binario, 12));

            return $v4 === false ? null : $v4;
        }

        return $ip;
    }

    /**
     * Verdadeiro para IP que pode ser geolocalizado: fora de faixas privadas,
     * reservadas, loopback, link-local e CGNAT (100.64.0.0/10).
     */
    public static function ehPublico(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $numero = ip2long($ip);

            // 100.64.0.0/10 (CGNAT, Tailscale)
            if ($numero !== false && ($numero & 0xFFC00000) === 0x64400000) {
                return false;
            }
        } else {
            $binario = inet_pton($ip);

            // fc00::/7 (ULA), fe80::/10 (link-local), ::1 e :: (o filtro do PHP cobre, mas garantimos)
            if ($binario !== false) {
                $primeiro = ord($binario[0]);
                $segundo = ord($binario[1]);

                if (($primeiro & 0xFE) === 0xFC || ($primeiro === 0xFE && ($segundo & 0xC0) === 0x80)) {
                    return false;
                }
            }
        }

        return true;
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Support;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Config\Repository;
use RuntimeException;

/**
 * Identifica o visitante único do dia sem cookie e sem guardar o IP.
 *
 * hash = HMAC(IP | User-Agent | site, sal_do_dia), onde
 * sal_do_dia = HMAC(data, segredo). Ao virar o dia o sal muda e o mesmo
 * visitante vira outro hash: não dá para acompanhar uma pessoa de um dia
 * para o outro, só contar visitantes únicos dentro do dia. O site entra no
 * hash para que o mesmo visitante não seja ligável entre sites.
 */
final class Visitante
{
    public function __construct(private readonly Repository $config) {}

    public function hash(string $ip, string $userAgent, string $site, ?CarbonInterface $momento = null): string
    {
        $dia = ($momento ?? now())->format('Y-m-d');
        $salDoDia = hash_hmac('sha256', $dia, $this->segredo());

        return substr(hash_hmac('sha256', $ip.'|'.$userAgent.'|'.$site, $salDoDia), 0, 32);
    }

    private function segredo(): string
    {
        $segredo = (string) ($this->config->get('visitas.privacidade.sal') ?: $this->config->get('app.key'));

        if ($segredo === '') {
            throw new RuntimeException('Defina APP_KEY ou VISITAS_SAL para calcular o visitante único.');
        }

        return $segredo;
    }
}

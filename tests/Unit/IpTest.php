<?php

use Callcocam\Visitas\Support\Ip;

it('reconhece IPs públicos', function (string $ip) {
    expect(Ip::ehPublico($ip))->toBeTrue();
})->with(['200.160.2.3', '8.8.8.8', '2001:4860:4860::8888', '2804:14d:5c80::1']);

it('trata como locais os IPs privados, reservados e de loopback', function (string $ip) {
    expect(Ip::ehPublico($ip))->toBeFalse();
})->with([
    'loopback v4' => '127.0.0.1',
    'loopback v6' => '::1',
    'privado 10/8' => '10.1.2.3',
    'privado 172.16/12 (docker)' => '172.18.0.4',
    'privado 192.168/16' => '192.168.0.10',
    'link-local v4' => '169.254.1.1',
    'cgnat / tailscale' => '100.64.0.5',
    'ula v6' => 'fd00::1',
    'ula v6 (fc)' => 'fc00::1234',
    'link-local v6' => 'fe80::1',
    'não especificado' => '0.0.0.0',
]);

it('normaliza IPv6 mapeado de IPv4 e rejeita lixo', function () {
    expect(Ip::normalizar('::ffff:200.160.2.3'))->toBe('200.160.2.3')
        ->and(Ip::normalizar(' 2804:14d:5c80::1 '))->toBe('2804:14d:5c80::1')
        ->and(Ip::normalizar('nao-e-ip'))->toBeNull()
        ->and(Ip::normalizar(''))->toBeNull()
        ->and(Ip::ehPublico('::ffff:10.0.0.1'))->toBeFalse();
});

<?php

use Callcocam\Visitas\Models\Visita;

it('guarda só o domínio do referrer', function () {
    $this->visitar('/', ['Referer' => 'https://www.google.com/search?q=segredo&token=abc']);

    $visita = Visita::first();
    expect($visita->referrer_dominio)->toBe('google.com')
        ->and($visita->origem)->toBe('google.com');
    expect(json_encode($visita->getAttributes()))->not->toContain('segredo')->not->toContain('token');
});

it('não conta o próprio site nem domínios configurados como origem', function () {
    config(['visitas.ignorar.referrers' => ['rastro.support']]);

    $this->visitar('/', ['Referer' => 'http://localhost/outra']);
    $this->visitar('/', ['Referer' => 'https://acme.rastro.support/x']);

    expect(Visita::pluck('referrer_dominio')->filter()->all())->toBe([]);
});

it('captura utm_source, utm_medium e utm_campaign e usa utm_source como origem', function () {
    $this->visitar('/?utm_source=Instagram&utm_medium=social&utm_campaign=Lancamento-2026&outro=1', [
        'Referer' => 'https://l.instagram.com/',
    ]);

    $visita = Visita::first();
    expect($visita->utm_source)->toBe('instagram')
        ->and($visita->utm_medium)->toBe('social')
        ->and($visita->utm_campaign)->toBe('lancamento-2026')
        ->and($visita->origem)->toBe('instagram')
        ->and($visita->referrer_dominio)->toBe('l.instagram.com')
        ->and($visita->caminho)->toBe('/');
});

it('limpa caracteres estranhos dos parâmetros utm', function () {
    $this->visitar('/?utm_source='.urlencode('<script>alert(1)</script>(direto)'));

    expect(Visita::first()->utm_source)->toBe('scriptalert1scriptdireto');
});

it('grava "desconhecido" quando nada resolve a localização e "local" para IP privado', function () {
    $this->visitar('/', ip: '200.160.2.3');
    $this->visitar('/', ip: '10.0.0.5');
    $this->visitar('/', ip: '127.0.0.1');

    expect(Visita::orderBy('id')->pluck('pais')->all())->toBe(['desconhecido', 'local', 'local']);
});

it('registra data, hora e dia', function () {
    $this->travelTo('2026-12-02 14:30:00');

    $this->visitar('/');

    $visita = Visita::first();
    expect($visita->dia)->toStartWith('2026-12-02')
        ->and((string) $visita->visitado_em)->toStartWith('2026-12-02 14:30:00');
});

it('usa ULID como chave primária', function () {
    $this->visitar('/');

    expect(Visita::first()->id)->toHaveLength(26);
});

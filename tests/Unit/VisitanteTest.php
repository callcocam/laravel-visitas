<?php

use Callcocam\Visitas\Support\Visitante;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->visitante = app(Visitante::class);
});

it('gera o mesmo hash para o mesmo visitante no mesmo dia', function () {
    $a = $this->visitante->hash('203.0.113.7', 'Firefox', 'site-a', Carbon::parse('2026-12-02 08:00'));
    $b = $this->visitante->hash('203.0.113.7', 'Firefox', 'site-a', Carbon::parse('2026-12-02 23:59'));

    expect($a)->toBe($b)->toHaveLength(32);
});

it('muda o hash quando o dia muda (sal diário)', function () {
    $hoje = $this->visitante->hash('203.0.113.7', 'Firefox', 'site-a', Carbon::parse('2026-12-02 23:59'));
    $amanha = $this->visitante->hash('203.0.113.7', 'Firefox', 'site-a', Carbon::parse('2026-12-03 00:01'));

    expect($hoje)->not->toBe($amanha);
});

it('distingue IP, user agent e site', function () {
    $dia = Carbon::parse('2026-12-02');
    $base = $this->visitante->hash('203.0.113.7', 'Firefox', 'site-a', $dia);

    expect($this->visitante->hash('203.0.113.8', 'Firefox', 'site-a', $dia))->not->toBe($base)
        ->and($this->visitante->hash('203.0.113.7', 'Chrome', 'site-a', $dia))->not->toBe($base)
        ->and($this->visitante->hash('203.0.113.7', 'Firefox', 'site-b', $dia))->not->toBe($base);
});

it('não deixa o IP aparecer no hash', function () {
    $hash = $this->visitante->hash('203.0.113.7', 'Firefox', 'site-a');

    expect($hash)->not->toContain('203')->and($hash)->toMatch('/^[0-9a-f]{32}$/');
});

it('usa o sal configurado no lugar da APP_KEY', function () {
    $dia = Carbon::parse('2026-12-02');
    $comKey = $this->visitante->hash('1.1.1.1', 'x', 's', $dia);

    config(['visitas.privacidade.sal' => 'outro-segredo']);

    expect($this->visitante->hash('1.1.1.1', 'x', 's', $dia))->not->toBe($comKey);
});

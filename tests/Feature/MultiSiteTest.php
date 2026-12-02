<?php

use Callcocam\Visitas\Agregador;
use Callcocam\Visitas\Facades\Visitas;
use Callcocam\Visitas\Models\Visita;
use Callcocam\Visitas\Resolvedores\SubdominioResolvedor;
use Illuminate\Http\Request;

it('usa a chave fixa da config por padrão', function () {
    config(['visitas.site.chave' => 'noazul']);

    $this->visitar('/');

    expect(Visita::first()->site_key)->toBe('noazul');
});

it('resolve o site por um closure', function () {
    Visitas::resolverSiteUsando(fn (Request $r) => $r->query('empresa'));

    $this->visitar('/?empresa=acme');
    $this->visitar('/');

    expect(Visita::orderBy('id')->pluck('site_key')->all())->toBe(['acme', 'padrao']);
});

it('resolve o site por uma classe configurada', function () {
    config([
        'visitas.site.resolvedor' => SubdominioResolvedor::class,
        'visitas.site.dominio_base' => 'rastro.support',
    ]);

    $this->visitar('http://acme.rastro.support/');
    $this->visitar('http://www.rastro.support/');
    $this->visitar('http://rastro.support/');
    $this->visitar('http://outro.com/');

    expect(Visita::orderBy('id')->pluck('site_key')->all())->toBe(['acme', 'padrao', 'padrao', 'padrao']);
});

it('separa as consultas por site', function () {
    Visitas::resolverSiteUsando(fn (Request $r) => $r->query('empresa'));

    $this->visitar('/?empresa=acme');
    $this->visitar('/?empresa=acme', ip: '203.0.113.8');
    $this->visitar('/?empresa=beta');
    app(Agregador::class)->agregar();

    expect(Visitas::site('acme')->resumo(1))->toBe(['visualizacoes' => 2, 'visitantes' => 2])
        ->and(Visitas::site('beta')->resumo(1))->toBe(['visualizacoes' => 1, 'visitantes' => 1])
        ->and(Visitas::resumo(1))->toBe(['visualizacoes' => 3, 'visitantes' => 3])
        ->and(Visitas::site('inexistente')->resumo(1))->toBe(['visualizacoes' => 0, 'visitantes' => 0]);
});

it('não liga o mesmo visitante entre sites', function () {
    Visitas::resolverSiteUsando(fn (Request $r) => $r->query('empresa'));

    $this->visitar('/?empresa=acme');
    $this->visitar('/?empresa=beta');

    expect(Visita::pluck('visitante')->unique())->toHaveCount(2);
});

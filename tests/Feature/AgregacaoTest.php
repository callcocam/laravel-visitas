<?php

use Callcocam\Visitas\Agregador;
use Callcocam\Visitas\Models\Visita;
use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaTotal;
use Illuminate\Support\Facades\Artisan;

function visitaBruta(array $atributos = []): Visita
{
    return Visita::create($atributos + [
        'site_key' => 'padrao',
        'dia' => now()->format('Y-m-d'),
        'visitado_em' => now()->format('Y-m-d H:i:s'),
        'caminho' => '/',
        'origem' => null,
        'dispositivo' => 'computador',
        'pais' => null,
        'visitante' => 'aaaa',
    ]);
}

beforeEach(fn () => $this->travelTo('2026-12-10 12:00:00'));

it('soma visualizações e visitantes únicos por dia, página e origem', function () {
    visitaBruta(['visitante' => 'v1']);
    visitaBruta(['visitante' => 'v1']);
    visitaBruta(['visitante' => 'v2']);
    visitaBruta(['visitante' => 'v1', 'caminho' => '/precos']);
    visitaBruta(['visitante' => 'v3', 'origem' => 'google.com']);

    $resultado = app(Agregador::class)->agregar();

    expect($resultado['dias'])->toBe(1);

    $home = VisitaDiaria::where('caminho', '/')->where('origem', '(direto)')->first();
    expect($home->visualizacoes)->toBe(3)->and($home->visitantes_unicos)->toBe(2);
    expect(VisitaDiaria::where('origem', 'google.com')->first()->visualizacoes)->toBe(1);

    // Total do dia: v1, v2 e v3 = 3 únicos (v1 viu duas páginas e conta uma vez).
    $total = VisitaTotal::first();
    expect($total->visualizacoes)->toBe(5)->and($total->visitantes_unicos)->toBe(3);
});

it('é idempotente: rodar de novo não duplica', function () {
    visitaBruta();
    visitaBruta(['visitante' => 'v2']);

    app(Agregador::class)->agregar();
    app(Agregador::class)->agregar();

    expect(VisitaDiaria::count())->toBe(1)
        ->and(VisitaTotal::count())->toBe(1)
        ->and(VisitaTotal::first()->visualizacoes)->toBe(2);
});

it('atualiza o dia corrente quando chegam novas visitas', function () {
    visitaBruta();
    app(Agregador::class)->agregar();

    visitaBruta(['visitante' => 'v2']);
    app(Agregador::class)->agregar();

    expect(VisitaTotal::first()->visualizacoes)->toBe(2);
});

it('apaga as visitas brutas mais antigas que o período de retenção', function () {
    visitaBruta(['dia' => '2026-10-01']); // 70 dias
    visitaBruta(['dia' => '2026-11-09']); // 31 dias
    visitaBruta(['dia' => '2026-11-10']); // 30 dias: fica
    visitaBruta(['dia' => '2026-12-10']);

    $resultado = app(Agregador::class)->agregar();

    expect($resultado['removidas'])->toBe(2)
        ->and(Visita::pluck('dia')->map(fn ($d) => substr((string) $d, 0, 10))->sort()->values()->all())
        ->toBe(['2026-11-10', '2026-12-10']);
});

it('soma os dias antigos antes de apagá-los', function () {
    visitaBruta(['dia' => '2026-10-01', 'caminho' => '/velha']);

    app(Agregador::class)->agregar();

    expect(Visita::count())->toBe(0)
        ->and(VisitaDiaria::where('caminho', '/velha')->count())->toBe(1)
        ->and(VisitaTotal::count())->toBe(1);
});

it('respeita a retenção da config e a opção --reter', function () {
    visitaBruta(['dia' => '2026-12-05']);

    config(['visitas.retencao_dias' => 3]);
    Artisan::call('visitas:agregar');
    expect(Visita::count())->toBe(0);

    visitaBruta(['dia' => '2026-12-05']);
    Artisan::call('visitas:agregar', ['--reter' => 10]);
    expect(Visita::count())->toBe(1);
});

it('não apaga nada com --sem-limpeza', function () {
    visitaBruta(['dia' => '2026-10-01']);

    Artisan::call('visitas:agregar', ['--sem-limpeza' => true]);

    expect(Visita::count())->toBe(1)->and(VisitaTotal::count())->toBe(1);
});

it('não recalcula dias antigos já somados, preservando o histórico', function () {
    visitaBruta(['dia' => '2026-12-01', 'visitante' => 'v1']);
    app(Agregador::class)->agregar(reterDias: 30);

    // Simula a limpeza das brutas desse dia e uma nova rodada.
    Visita::query()->delete();
    app(Agregador::class)->agregar();

    expect(VisitaTotal::where('dia', '2026-12-01')->first()->visualizacoes)->toBe(1);
});

it('mantém ULID nas tabelas agregadas', function () {
    visitaBruta();
    app(Agregador::class)->agregar();

    expect(VisitaDiaria::first()->id)->toHaveLength(26)->and(VisitaTotal::first()->id)->toHaveLength(26);
});

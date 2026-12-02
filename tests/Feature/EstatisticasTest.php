<?php

use Callcocam\Visitas\Facades\Visitas;
use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaTotal;
use Callcocam\Visitas\Support\Periodo;

function diaria(string $dia, string $caminho, int $views, int $unicos, string $origem = '(direto)', string $dispositivo = 'computador', string $site = 'padrao'): void
{
    VisitaDiaria::create([
        'dia' => $dia, 'site_key' => $site, 'caminho' => $caminho, 'origem' => $origem,
        'dispositivo' => $dispositivo, 'pais' => '', 'visualizacoes' => $views, 'visitantes_unicos' => $unicos,
    ]);
}

function totalDoDia(string $dia, int $views, int $unicos, string $site = 'padrao'): void
{
    VisitaTotal::create(['dia' => $dia, 'site_key' => $site, 'visualizacoes' => $views, 'visitantes_unicos' => $unicos]);
}

beforeEach(function () {
    $this->travelTo('2026-12-10 12:00:00');

    // Período atual (7 dias: 04 a 10/12) e anterior (27/11 a 03/12).
    totalDoDia('2026-12-10', 10, 6);
    totalDoDia('2026-12-08', 5, 4);
    totalDoDia('2026-12-02', 6, 3);
    totalDoDia('2026-11-20', 99, 99); // fora dos dois períodos
    diaria('2026-12-10', '/', 7, 5);
    diaria('2026-12-10', '/precos', 3, 2, 'google.com', 'celular');
    diaria('2026-12-08', '/', 5, 4, 'instagram', 'celular');
});

it('devolve visualizações e visitantes do período', function () {
    expect(Visitas::resumo(7))->toBe(['visualizacoes' => 15, 'visitantes' => 10]);
});

it('lista as páginas mais vistas', function () {
    expect(Visitas::paginasMaisVistas(7, 5))->toBe([
        ['caminho' => '/', 'visualizacoes' => 12, 'visitantes' => 9],
        ['caminho' => '/precos', 'visualizacoes' => 3, 'visitantes' => 2],
    ]);
    expect(Visitas::paginasMaisVistas(7, 1))->toHaveCount(1);
});

it('lista as origens mais frequentes', function () {
    expect(array_column(Visitas::origens(7), 'origem'))->toBe(['(direto)', 'instagram', 'google.com'])
        ->and(Visitas::origens(7)[0]['visualizacoes'])->toBe(7);
});

it('agrupa por dispositivo', function () {
    $porDispositivo = collect(Visitas::dispositivos(7))->pluck('visualizacoes', 'dispositivo')->all();

    expect($porDispositivo)->toBe(['computador' => 7, 'celular' => 8] === $porDispositivo ? $porDispositivo : ['celular' => 8, 'computador' => 7]);
});

it('preenche com zero os dias sem visita', function () {
    $dias = Visitas::porDia(3);

    expect($dias)->toHaveCount(3)
        ->and($dias[0])->toBe(['dia' => '2026-12-08', 'visualizacoes' => 5, 'visitantes' => 4])
        ->and($dias[1])->toBe(['dia' => '2026-12-09', 'visualizacoes' => 0, 'visitantes' => 0])
        ->and($dias[2]['visualizacoes'])->toBe(10);
});

it('compara com o período anterior', function () {
    $comparacao = Visitas::comparar(7);

    expect($comparacao['atual']['visualizacoes'])->toBe(15)
        ->and($comparacao['anterior'])->toBe(['visualizacoes' => 6, 'visitantes' => 3])
        ->and($comparacao['variacao']['visualizacoes'])->toBe(150.0)
        ->and($comparacao['variacao']['visitantes'])->toBe(233.3);
});

it('devolve variação nula quando o período anterior foi zero', function () {
    expect(Visitas::comparar(Periodo::ultimosDias(7, now()->subDays(60)))['variacao']['visualizacoes'])->toBeNull();
});

it('calcula o período anterior com a mesma duração', function () {
    $periodo = Periodo::ultimosDias(7);
    $anterior = $periodo->anterior();

    expect($periodo->dias())->toBe(7)->and($anterior->dias())->toBe(7)
        ->and($anterior->fim->format('Y-m-d'))->toBe('2026-12-03')
        ->and($anterior->inicio->format('Y-m-d'))->toBe('2026-11-27');
});

it('mostra o resumo no terminal com visitas:resumo', function () {
    $this->artisan('visitas:resumo', ['--dias' => 7])
        ->expectsOutputToContain('Visitas de 04/12/2026 a 10/12/2026')
        ->expectsOutputToContain('Páginas mais vistas')
        ->assertSuccessful();
});

it('filtra o resumo do terminal por site', function () {
    totalDoDia('2026-12-10', 2, 2, 'acme');

    $this->artisan('visitas:resumo', ['--dias' => 1, '--site' => 'acme'])
        ->expectsOutputToContain('site: acme')
        ->assertSuccessful();
});

it('lida com banco vazio', function () {
    VisitaTotal::query()->delete();
    VisitaDiaria::query()->delete();

    $this->artisan('visitas:resumo')->expectsOutputToContain('Sem dados no período.')->assertSuccessful();
});

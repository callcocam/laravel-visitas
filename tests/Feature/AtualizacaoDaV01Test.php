<?php

use Callcocam\Visitas\Models\VisitaDiaria;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('atualiza um banco da v0.1 com dados: preserva as contagens e converte o país vazio', function () {
    // Volta ao esquema da v0.1 (reverte as duas migrations novas).
    Artisan::call('migrate:rollback', ['--step' => 2]);

    expect(Schema::hasColumn('visitas', 'regiao'))->toBeFalse()
        ->and(Schema::hasTable('visitas_relatorios'))->toBeFalse();

    DB::table('visitas')->insert([
        'id' => '01JABCDEFGHJKMNPQRSTVWXYZ0', 'site_key' => 'noazul', 'dia' => '2026-12-01', 'visitado_em' => '2026-12-01 10:00:00',
        'caminho' => '/', 'dispositivo' => 'celular', 'pais' => null, 'visitante' => 'aaa',
    ]);
    DB::table('visitas_diarias')->insert([
        ['id' => '01JABCDEFGHJKMNPQRSTVWXYZ1', 'dia' => '2026-11-30', 'site_key' => 'noazul', 'caminho' => '/', 'origem' => '(direto)', 'dispositivo' => 'celular', 'pais' => '', 'visualizacoes' => 7, 'visitantes_unicos' => 5],
        ['id' => '01JABCDEFGHJKMNPQRSTVWXYZ2', 'dia' => '2026-11-30', 'site_key' => 'noazul', 'caminho' => '/', 'origem' => '(direto)', 'dispositivo' => 'celular', 'pais' => 'BR', 'visualizacoes' => 3, 'visitantes_unicos' => 2],
    ]);

    Artisan::call('migrate');

    $diarias = VisitaDiaria::orderBy('visualizacoes')->get();
    expect($diarias->pluck('pais')->all())->toBe(['BR', 'desconhecido'])
        ->and($diarias->pluck('visualizacoes')->all())->toBe([3, 7])
        ->and($diarias->pluck('regiao')->unique()->all())->toBe([''])
        ->and(DB::table('visitas')->value('regiao'))->toBeNull();

    // A chave única nova inclui estado e cidade: duas regiões do mesmo país convivem.
    VisitaDiaria::create(['dia' => '2026-11-30', 'site_key' => 'noazul', 'caminho' => '/', 'origem' => '(direto)', 'dispositivo' => 'celular', 'pais' => 'BR', 'regiao' => 'SC', 'cidade' => '', 'visualizacoes' => 1, 'visitantes_unicos' => 1]);
    expect(VisitaDiaria::count())->toBe(3);

    // O agregador segue funcionando e trata o país nulo da v0.1 como "desconhecido".
    Artisan::call('visitas:agregar', ['--sem-limpeza' => true]);
    expect(VisitaDiaria::where('dia', '2026-12-01')->value('pais'))->toBe('desconhecido');
});

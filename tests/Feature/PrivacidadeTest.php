<?php

use Callcocam\Visitas\Jobs\GravarVisita;
use Callcocam\Visitas\Models\Visita;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

const IP_DO_TESTE = '198.51.100.23';

it('não envia nenhum cookie nem abre sessão', function () {
    $resposta = $this->visitar('/', ['Referer' => 'https://google.com'], IP_DO_TESTE);

    $resposta->assertOk();
    expect($resposta->headers->getCookies())->toBe([])
        ->and($resposta->headers->has('Set-Cookie'))->toBeFalse();
});

it('nunca grava o IP em nenhuma coluna', function () {
    $this->visitar('/?utm_source=teste', ['Referer' => 'https://google.com/x'], IP_DO_TESTE);
    $this->visitar('/precos', [], IP_DO_TESTE);
    $this->artisan('visitas:agregar')->assertSuccessful();

    foreach (['visitas', 'visitas_diarias', 'visitas_totais'] as $tabela) {
        foreach (DB::table($tabela)->get() as $linha) {
            expect(json_encode($linha))->not->toContain(IP_DO_TESTE)->not->toContain('198.51.100');
        }
    }
});

it('não tem coluna de IP, user agent nem cookie no esquema', function () {
    foreach (['visitas', 'visitas_diarias', 'visitas_totais'] as $tabela) {
        foreach (Schema::getColumnListing($tabela) as $coluna) {
            expect($coluna)->not->toMatch('/(^|_)(ip|user_?agent|ua|cookie|session)(_|$)/i');
        }
    }
});

it('não guarda o User-Agent', function () {
    $this->visitar('/', ['User-Agent' => 'Mozilla/5.0 UAUnicoDoTeste Chrome/130']);

    expect(json_encode(DB::table('visitas')->get()))->not->toContain('UAUnicoDoTeste');
});

it('não coloca IP nem User-Agent no payload da fila', function () {
    config(['visitas.fila.ativa' => true]);
    Queue::fake();

    $this->visitar('/', ['User-Agent' => 'Mozilla/5.0 UAUnicoDoTeste Chrome/130'], IP_DO_TESTE);

    Queue::assertPushed(GravarVisita::class, function (GravarVisita $job) {
        $payload = json_encode($job->dados).serialize($job);

        expect($payload)->not->toContain(IP_DO_TESTE)->not->toContain('UAUnicoDoTeste');

        return true;
    });
    expect(Visita::count())->toBe(0);
});

it('grava pela fila quando ativada', function () {
    config(['visitas.fila.ativa' => true, 'visitas.fila.nome' => 'visitas']);
    Queue::fake();

    $this->visitar('/precos');

    Queue::assertPushedOn('visitas', GravarVisita::class);

    // Executa o job empurrado: a visita aparece.
    Queue::pushed(GravarVisita::class)->first()->handle();
    expect(Visita::first()->caminho)->toBe('/precos');
});

it('não faz nenhuma chamada a serviços externos', function () {
    Http::fake();

    $this->visitar('/', ['Referer' => 'https://google.com'], IP_DO_TESTE);

    Http::assertNothingSent();
});

it('não usa cookie, localStorage nem terceiros no código do pacote', function () {
    $arquivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/src'));
    $clienteHttp = [];

    foreach ($arquivos as $arquivo) {
        if (! $arquivo->isFile()) {
            continue;
        }

        $codigo = file_get_contents($arquivo->getPathname());

        expect($codigo)
            ->not->toMatch('/\bsetcookie\s*\(/i')
            ->not->toContain('localStorage')
            ->not->toContain('sessionStorage')
            ->not->toMatch('/Facades\\Http\b|Guzzle|curl_init|file_get_contents\(\s*[\'"]https?:/i');

        if (str_contains($codigo, 'Illuminate\\Http\\Client')) {
            $clienteHttp[] = basename($arquivo->getPathname());
        }
    }

    // A única rede do pacote é baixar a base de geolocalização.
    sort($clienteHttp);
    expect($clienteHttp)->toBe(['BaixadorDbIp.php', 'BaixadorMaxMind.php']);
});

it('os baixadores da base geo não tocam em IP, requisição nem dados de visitantes', function () {
    foreach (['BaixadorDbIp.php', 'BaixadorMaxMind.php'] as $arquivo) {
        $codigo = file_get_contents(dirname(__DIR__, 2).'/src/Geo/Baixadores/'.$arquivo);

        expect($codigo)->not->toMatch('/->ip\(|REMOTE_ADDR|Illuminate\\Http\\Request|Models\\Visita|visitante/i');
    }
});

it('só o resultado da localização é gravado: o IP chega ao resolvedor, mas nunca ao banco', function () {
    $base = $this->fingirBase(['198.51.100.23' => [
        'country' => ['iso_code' => 'BR'],
        'subdivisions' => [['names' => ['en' => 'Santa Catarina']]],
        'city' => ['names' => ['en' => 'Joinville']],
    ]]);
    config(['visitas.geo.cidade' => true]);

    $this->visitar('/', ip: IP_DO_TESTE);

    expect($base->consultados)->toBe([IP_DO_TESTE]);

    $visita = Visita::first();
    expect([$visita->pais, $visita->regiao, $visita->cidade])->toBe(['BR', 'SC', 'Joinville']);

    $this->artisan('visitas:agregar')->assertSuccessful();

    foreach (['visitas', 'visitas_diarias', 'visitas_totais'] as $tabela) {
        foreach (DB::table($tabela)->get() as $linha) {
            expect(json_encode($linha))->not->toContain(IP_DO_TESTE)->not->toContain('198.51.100');
        }
    }
});

it('a localização é resolvida antes da fila: o job leva só o resultado', function () {
    $this->fingirBase(['198.51.100.23' => ['country' => ['iso_code' => 'BR'], 'subdivisions' => [['names' => ['en' => 'Bahia']]]]]);
    config(['visitas.fila.ativa' => true]);
    Queue::fake();

    $this->visitar('/', ip: IP_DO_TESTE);

    Queue::assertPushed(GravarVisita::class, function (GravarVisita $job) {
        expect($job->dados['pais'])->toBe('BR')->and($job->dados['regiao'])->toBe('BA')
            ->and(serialize($job))->not->toContain(IP_DO_TESTE);

        return true;
    });
});

it('registra a visita na terminação, sem alterar a resposta', function () {
    $resposta = $this->visitar('/');

    expect($resposta->getContent())->toBe('<html><body>home</body></html>')
        ->and($resposta->headers->keys())->not->toContain('set-cookie');
});

it('não derruba a página se a gravação falhar', function () {
    Schema::drop('visitas');

    $this->visitar('/')->assertOk();
});

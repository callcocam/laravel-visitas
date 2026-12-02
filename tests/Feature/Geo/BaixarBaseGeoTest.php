<?php

use Illuminate\Support\Facades\Http;

const FIXTURE = __DIR__.'/../../fixtures/GeoIP2-City-Test.mmdb';

beforeEach(function () {
    $this->pasta = sys_get_temp_dir().'/visitas-geo-'.bin2hex(random_bytes(4));
    $this->base = $this->pasta.'/base.mmdb';

    config([
        'visitas.geo.base.caminho' => $this->base,
        // O fixture é pequeno e traz IPs de teste, não os de produção.
        'visitas.geo.base.tamanho_minimo' => 1000,
        'visitas.geo.base.ips_de_verificacao' => ['81.2.69.142'],
    ]);
});

afterEach(function () {
    foreach (glob($this->pasta.'/{,.}*', GLOB_BRACE) ?: [] as $arquivo) {
        is_file($arquivo) && unlink($arquivo);
    }
    is_dir($this->pasta) && rmdir($this->pasta);
});

it('baixa, valida, instala a base DB-IP e mostra a atribuição exigida', function () {
    Http::fake(['download.db-ip.com/*' => Http::response(gzencode(file_get_contents(FIXTURE)))]);

    $this->artisan('visitas:baixar-base-geo')
        ->expectsOutputToContain('Base instalada')
        ->expectsOutputToContain('CC BY 4.0')
        ->assertSuccessful();

    expect(file_get_contents($this->base))->toBe(file_get_contents(FIXTURE))
        ->and(glob($this->pasta.'/.baixando-*'))->toBe([]);

    Http::assertSent(fn ($r) => str_contains($r->url(), 'dbip-city-lite-'.now()->format('Y-m').'.mmdb.gz'));
});

it('usa o mês anterior quando o do mês corrente ainda não saiu', function () {
    Http::fake([
        '*'.now()->format('Y-m').'.mmdb.gz' => Http::response('', 404),
        '*'.now()->subMonthNoOverflow()->format('Y-m').'.mmdb.gz' => Http::response(gzencode(file_get_contents(FIXTURE))),
    ]);

    $this->artisan('visitas:baixar-base-geo')->assertSuccessful();

    expect(is_file($this->base))->toBeTrue();
});

it('se o download falhar, mantém a base antiga e devolve erro sem derrubar nada', function () {
    mkdir($this->pasta, 0775, true);
    file_put_contents($this->base, 'BASE-ANTIGA');
    Http::fake(['*' => Http::response('erro', 500)]);

    $this->artisan('visitas:baixar-base-geo')
        ->expectsOutputToContain('Falha ao atualizar')
        ->assertFailed();

    expect(file_get_contents($this->base))->toBe('BASE-ANTIGA')
        ->and(glob($this->pasta.'/.baixando-*'))->toBe([]);
});

it('rejeita arquivo corrompido ou que não é uma base, sem trocar a antiga', function (string $corpo) {
    mkdir($this->pasta, 0775, true);
    file_put_contents($this->base, 'BASE-ANTIGA');
    Http::fake(['*' => Http::response($corpo)]);

    $this->artisan('visitas:baixar-base-geo')->assertFailed();

    expect(file_get_contents($this->base))->toBe('BASE-ANTIGA');
})->with([
    'não é gzip' => fn () => 'isto não é gzip',
    'gzip de lixo' => fn () => gzencode(str_repeat('x', 5000)),
    'gzip truncado' => fn () => substr(gzencode(file_get_contents(FIXTURE)), 0, 3000),
]);

it('rejeita uma base que não é a edição City', function () {
    config(['visitas.geo.base.ips_de_verificacao' => ['1.2.3.4']]); // nenhum consta no fixture
    Http::fake(['*' => Http::response(gzencode(file_get_contents(FIXTURE)))]);

    $this->artisan('visitas:baixar-base-geo')->expectsOutputToContain('Nenhum IP de verificação')->assertFailed();

    expect(is_file($this->base))->toBeFalse();
});

it('rejeita arquivo menor que o tamanho mínimo', function () {
    config(['visitas.geo.base.tamanho_minimo' => 10_000_000]);
    Http::fake(['*' => Http::response(gzencode(file_get_contents(FIXTURE)))]);

    $this->artisan('visitas:baixar-base-geo')->assertFailed();

    expect(is_file($this->base))->toBeFalse();
});

it('o IP do site nunca vai na requisição de download', function () {
    Http::fake(['*' => Http::response(gzencode(file_get_contents(FIXTURE)))]);

    $this->artisan('visitas:baixar-base-geo')->assertSuccessful();

    Http::assertSent(fn ($r) => str_starts_with($r->url(), 'https://download.db-ip.com/free/') && $r->body() === '');
});

describe('driver maxmind', function () {
    function tarGz(string $mmdb): string
    {
        $dir = sys_get_temp_dir().'/visitas-tar-'.bin2hex(random_bytes(4));
        mkdir($dir);
        $tar = $dir.'/g.tar';
        $phar = new PharData($tar);
        $phar->addFromString('GeoLite2-City_20261201/GeoLite2-City.mmdb', $mmdb);
        $phar->addFromString('GeoLite2-City_20261201/LICENSE.txt', 'x');
        $phar->compress(Phar::GZ);
        $conteudo = file_get_contents($tar.'.gz');
        array_map('unlink', glob($dir.'/*'));
        rmdir($dir);

        return $conteudo;
    }

    it('exige conta e chave de licença', function () {
        config(['visitas.geo.base.driver' => 'maxmind']);
        Http::fake();

        $this->artisan('visitas:baixar-base-geo')->expectsOutputToContain('VISITAS_GEO_MAXMIND_CONTA')->assertFailed();

        Http::assertNothingSent();
    });

    it('baixa, confere o SHA-256 e instala', function () {
        config(['visitas.geo.base.maxmind.conta' => '123', 'visitas.geo.base.maxmind.chave' => 'segredo']);
        $pacote = tarGz(file_get_contents(FIXTURE));
        Http::fake([
            '*suffix=tar.gz.sha256*' => Http::response(hash('sha256', $pacote).'  GeoLite2-City_20261201.tar.gz'),
            '*suffix=tar.gz*' => Http::response($pacote),
        ]);

        $this->artisan('visitas:baixar-base-geo', ['--driver' => 'maxmind'])
            ->expectsOutputToContain('MaxMind')
            ->assertSuccessful();

        expect(file_get_contents($this->base))->toBe(file_get_contents(FIXTURE));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'download.maxmind.com') && $r->hasHeader('Authorization'));
    });

    it('recusa o arquivo se o SHA-256 não conferir', function () {
        config(['visitas.geo.base.maxmind.conta' => '123', 'visitas.geo.base.maxmind.chave' => 'segredo']);
        Http::fake([
            '*suffix=tar.gz.sha256*' => Http::response(str_repeat('0', 64).'  x.tar.gz'),
            '*suffix=tar.gz*' => Http::response(tarGz(file_get_contents(FIXTURE))),
        ]);

        $this->artisan('visitas:baixar-base-geo', ['--driver' => 'maxmind'])->expectsOutputToContain('SHA-256')->assertFailed();

        expect(is_file($this->base))->toBeFalse();
    });
});

it('recusa um driver desconhecido', function () {
    $this->artisan('visitas:baixar-base-geo', ['--driver' => 'xyz'])->expectsOutputToContain('Driver de base geo desconhecido')->assertFailed();
});

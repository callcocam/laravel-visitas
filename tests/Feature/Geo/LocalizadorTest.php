<?php

use Callcocam\Visitas\Contracts\ResolvedorDeLocalizacao;
use Callcocam\Visitas\Geo\Localizador;
use Callcocam\Visitas\Localizacao;
use Callcocam\Visitas\Models\Visita;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

const PROXY = '203.0.113.7'; // o REMOTE_ADDR padrão do helper visitar()

afterEach(function () {
    Request::setTrustedProxies([], 0);
    TrustProxies::flushState();
});

function confiarNoProxy(): void
{
    // Como o app faz em bootstrap/app.php: $middleware->trustProxies(at: [...]).
    TrustProxies::at([PROXY]);
    Request::setTrustedProxies([PROXY], Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
}

function dbip(string $uf, ?string $cidade = null, string $pais = 'BR'): array
{
    return ['country' => ['iso_code' => $pais], 'subdivisions' => [['names' => ['en' => $uf]]], 'city' => ['names' => ['en' => $cidade ?? 'Qualquer']]];
}

function localizacaoDe(string $ip = '200.160.2.3', array $cabecalhos = []): Localizacao
{
    $request = Request::create('/', 'GET', server: ['REMOTE_ADDR' => $ip]);
    foreach ($cabecalhos as $k => $v) {
        $request->headers->set($k, $v);
    }

    return app(Localizador::class)->localizar($request);
}

describe('cabeçalhos de CDN', function () {
    it('usa os cabeçalhos quando a requisição veio de um proxy confiável', function () {
        confiarNoProxy();

        $l = localizacaoDe(PROXY, ['CF-IPCountry' => 'br', 'CF-Region-Code' => 'sc']);

        expect([$l->pais, $l->regiao, $l->fonte])->toBe(['BR', 'SC', 'cabecalho']);
    });

    it('ignora os cabeçalhos de quem não é proxy confiável (podem ser forjados)', function () {
        $this->fingirBase(['200.160.2.3' => dbip('Bahia')]);

        $l = localizacaoDe('200.160.2.3', ['CF-IPCountry' => 'US', 'CF-Region-Code' => 'CA']);

        expect([$l->pais, $l->regiao, $l->fonte])->toBe(['BR', 'BA', 'base-local']);
    });

    it('aceita os cabeçalhos de qualquer origem se a config mandar', function () {
        config(['visitas.geo.cabecalhos.exigir_proxy_confiavel' => false]);

        expect(localizacaoDe('200.160.2.3', ['CF-IPCountry' => 'PT'])->pais)->toBe('PT');
    });

    it('descarta valores que não são país', function (string $valor) {
        confiarNoProxy();

        expect(localizacaoDe(PROXY, ['CF-IPCountry' => $valor])->pais)->toBe('desconhecido');
    })->with(['XX', 'T1', 'BRA', '1', '']);

    it('lê cabeçalhos alternativos configurados', function () {
        confiarNoProxy();
        config(['visitas.geo.cabecalhos.pais' => ['X-Meu-Pais'], 'visitas.geo.cabecalhos.regiao' => ['X-Minha-Regiao']]);

        $l = localizacaoDe(PROXY, ['X-Meu-Pais' => 'AR', 'X-Minha-Regiao' => 'B']);

        expect([$l->pais, $l->regiao])->toBe(['AR', 'B']);
    });
});

describe('base local', function () {
    it('resolve estado pelo nome em inglês da DB-IP', function () {
        $this->fingirBase(['200.160.2.3' => dbip('Federal District')]);

        $l = localizacaoDe();

        expect([$l->pais, $l->regiao, $l->cidade])->toBe(['BR', 'DF', null]);
    });

    it('resolve estado pelo iso_code do GeoLite2', function () {
        $this->fingirBase(['200.160.2.3' => [
            'country' => ['iso_code' => 'BR'],
            'subdivisions' => [['iso_code' => 'SC', 'names' => ['en' => 'Santa Catarina']]],
        ]]);

        expect(localizacaoDe()->regiao)->toBe('SC');
    });

    it('deixa a região vazia se o estado brasileiro não for reconhecido', function () {
        $this->fingirBase(['200.160.2.3' => dbip('Atlantida')]);

        $l = localizacaoDe();

        expect([$l->pais, $l->regiao])->toBe(['BR', null]);
    });

    it('mantém a região de outros países como a base informa', function () {
        $this->fingirBase(['8.8.8.8' => dbip('California', 'Mountain View', 'US')]);

        $l = localizacaoDe('8.8.8.8');

        expect([$l->pais, $l->regiao])->toBe(['US', 'California']);
    });

    it('só grava a cidade se a config ligar', function () {
        $this->fingirBase(['200.160.2.3' => dbip('Santa Catarina', 'Joinville')]);

        expect(localizacaoDe()->cidade)->toBeNull();

        config(['visitas.geo.cidade' => true]);

        expect(localizacaoDe()->cidade)->toBe('Joinville');
    });

    it('lê uma base .mmdb de verdade (leitor MaxMind DB)', function () {
        config(['visitas.geo.base.caminho' => __DIR__.'/../../fixtures/GeoIP2-City-Test.mmdb', 'visitas.geo.cidade' => true]);

        $eua = localizacaoDe('216.160.83.56');
        $uk = localizacaoDe('81.2.69.142');

        expect([$eua->pais, $eua->regiao, $eua->cidade])->toBe(['US', 'WA', 'Milton'])
            ->and([$uk->pais, $uk->regiao, $uk->cidade])->toBe(['GB', 'ENG', 'London'])
            ->and(localizacaoDe('8.8.4.4')->pais)->toBe('desconhecido');
    });

    it('não quebra sem arquivo de base', function () {
        expect(localizacaoDe('200.160.2.3')->pais)->toBe('desconhecido');
    });
});

describe('várias fontes', function () {
    it('completa estado e cidade com a base quando o cabeçalho só sabe o país', function () {
        confiarNoProxy();
        config(['visitas.geo.cidade' => true]);
        $this->fingirBase(['200.160.2.3' => dbip('Santa Catarina', 'Joinville')]);

        $l = localizacaoDe(PROXY, ['CF-IPCountry' => 'BR', 'X-Forwarded-For' => '200.160.2.3']);

        expect([$l->pais, $l->regiao, $l->cidade, $l->fonte])->toBe(['BR', 'SC', 'Joinville', 'cabecalho']);
    });

    it('não mistura quando a base discorda do país do cabeçalho', function () {
        confiarNoProxy();
        $this->fingirBase(['200.160.2.3' => dbip('California', 'X', 'US')]);

        $l = localizacaoDe(PROXY, ['CF-IPCountry' => 'BR', 'X-Forwarded-For' => '200.160.2.3']);

        expect([$l->pais, $l->regiao])->toBe(['BR', null]);
    });

    it('não completa com a base se a config pedir só a primeira fonte', function () {
        confiarNoProxy();
        config(['visitas.geo.completar' => false]);
        $base = $this->fingirBase(['200.160.2.3' => dbip('Bahia')]);

        $l = localizacaoDe(PROXY, ['CF-IPCountry' => 'BR', 'X-Forwarded-For' => '200.160.2.3']);

        expect($l->regiao)->toBeNull()->and($base->consultados)->toBe([]);
    });

    it('aceita uma fonte própria e respeita a ordem', function () {
        config(['visitas.geo.fontes' => [FonteDoTeste::class]]);

        $l = localizacaoDe('200.160.2.3');

        expect([$l->pais, $l->regiao, $l->fonte])->toBe(['PT', 'Lisboa', 'teste']);
    });

    it('ignora uma fonte que lança exceção e segue para a próxima', function () {
        config(['visitas.geo.fontes' => [FonteQueFalha::class, FonteDoTeste::class]]);

        expect(localizacaoDe()->pais)->toBe('PT');
    });
});

describe('IPs especiais e proxies', function () {
    it('resolve IP privado, loopback e IPv6 local como "local", sem consultar a base', function (string $ip) {
        $base = $this->fingirBase([]);

        expect(localizacaoDe($ip)->pais)->toBe('local')->and($base->consultados)->toBe([]);
    })->with(['127.0.0.1', '::1', '10.0.0.8', '172.18.0.3', '192.168.1.9', 'fd12:3456::1', 'fe80::1', '100.64.1.1']);

    it('resolve IPv6 público pela base', function () {
        $this->fingirBase(['2804:14d:5c80::1' => dbip('Rio de Janeiro')]);

        expect(localizacaoDe('2804:14d:5c80::1')->regiao)->toBe('RJ');
    });

    it('trata IPv6 mapeado de IPv4 como o IPv4', function () {
        $base = $this->fingirBase(['200.160.2.3' => dbip('Pará')]);

        $l = localizacaoDe('::ffff:200.160.2.3');

        expect($l->regiao)->toBe('PA')->and($base->consultados)->toBe(['200.160.2.3']);
    });

    it('com IP público e nada resolvido grava "desconhecido"', function () {
        $this->fingirBase([]);

        expect(localizacaoDe('200.160.2.3')->pais)->toBe('desconhecido');
    });

    it('usa o IP real atrás de proxy confiável (X-Forwarded-For) e ignora o cabeçalho de quem não é proxy', function () {
        $base = $this->fingirBase(['200.160.2.3' => dbip('Bahia'), '8.8.8.8' => dbip('California', 'MV', 'US')]);

        confiarNoProxy();
        $this->visitar('/', ['X-Forwarded-For' => '200.160.2.3']);

        TrustProxies::flushState();
        Request::setTrustedProxies([], 0);
        $this->visitar('/', ['X-Forwarded-For' => '8.8.8.8']); // forjado: o peer (203.0.113.7) não é confiável

        expect($base->consultados[0])->toBe('200.160.2.3')
            ->and(Visita::orderBy('id')->pluck('pais')->all())->toBe(['BR', 'desconhecido'])
            ->and($base->consultados)->not->toContain('8.8.8.8');
    });

    it('com a geolocalização desligada grava "desconhecido"', function () {
        config(['visitas.geo.ativo' => false]);
        $this->fingirBase(['200.160.2.3' => dbip('Bahia')]);

        expect(localizacaoDe()->pais)->toBe('desconhecido');
    });
});

class FonteDoTeste implements ResolvedorDeLocalizacao
{
    public function resolver(Request $request, string $ip): ?Localizacao
    {
        return new Localizacao('PT', 'Lisboa', null, 'teste');
    }
}

class FonteQueFalha implements ResolvedorDeLocalizacao
{
    public function resolver(Request $request, string $ip): ?Localizacao
    {
        throw new RuntimeException('base corrompida');
    }
}

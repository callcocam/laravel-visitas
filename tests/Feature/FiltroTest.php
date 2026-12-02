<?php

use Callcocam\Visitas\Models\Visita;
use Illuminate\Foundation\Auth\User;

it('registra uma visita de navegador comum', function () {
    $this->visitar('/precos?x=1')->assertOk();

    expect(Visita::count())->toBe(1);
    $visita = Visita::first();
    expect($visita->caminho)->toBe('/precos')
        ->and($visita->dispositivo)->toBe('computador')
        ->and($visita->site_key)->toBe('padrao');
});

it('ignora robôs e crawlers', function (string $userAgent) {
    $this->visitar('/', ['User-Agent' => $userAgent])->assertOk();

    expect(Visita::count())->toBe(0);
})->with([
    'googlebot' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    'bingbot' => 'Mozilla/5.0 (compatible; bingbot/2.0)',
    'curl' => 'curl/8.4.0',
    'python' => 'python-requests/2.31',
    'headless' => 'Mozilla/5.0 HeadlessChrome/120.0',
    'whatsapp preview' => 'WhatsApp/2.23',
    'gptbot' => 'Mozilla/5.0 AppleWebKit/537.36 (compatible; GPTBot/1.0)',
]);

it('ignora user agent vazio', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withHeaders(['User-Agent' => ''])
        ->get('/');

    expect(Visita::count())->toBe(0);
});

it('respeita a lista de robôs configurável', function () {
    config(['visitas.robos' => ['meurobo']]);

    $this->visitar('/', ['User-Agent' => 'MeuRobo/1.0'])->assertOk();
    $this->visitar('/', ['User-Agent' => 'Googlebot'])->assertOk();

    expect(Visita::count())->toBe(1);
});

it('ignora prefetch', function (string $cabecalho, string $valor) {
    $this->visitar('/', [$cabecalho => $valor]);

    expect(Visita::count())->toBe(0);
})->with([
    ['Purpose', 'prefetch'],
    ['Sec-Purpose', 'prefetch;prerender'],
    ['X-Moz', 'prefetch'],
]);

it('ignora o que não é GET, 200 e HTML', function (string $metodo, string $uri) {
    $this->withHeaders(['User-Agent' => self::NAVEGADOR])->call($metodo, $uri);

    expect(Visita::count())->toBe(0);
})->with([
    'POST' => ['POST', '/formulario'],
    '404' => ['GET', '/nao-existe-mesmo'],
    'redirect' => ['GET', '/redireciona'],
    'json' => ['GET', '/json'],
]);

it('ignora rotas, prefixos e assets configurados', function (string $uri) {
    $this->visitar($uri)->assertOk();

    expect(Visita::count())->toBe(0);
})->with(['/admin/painel', '/api/dados', '/up', '/logo.png']);

it('permite configurar os caminhos ignorados', function () {
    config(['visitas.ignorar.caminhos' => ['precos']]);

    $this->visitar('/precos');
    $this->visitar('/admin/painel');

    expect(Visita::pluck('caminho')->all())->toBe(['/admin/painel']);
});

it('não conta usuários logados quando a config pede', function () {
    config(['visitas.privacidade.ignorar_autenticados' => true]);

    $this->actingAs(new User)->visitar('/');
    expect(Visita::count())->toBe(0);

    config(['visitas.privacidade.ignorar_autenticados' => false]);
    $this->actingAs(new User)->visitar('/');
    expect(Visita::count())->toBe(1);
});

it('não grava nada com a coleta desligada', function () {
    config(['visitas.ativo' => false]);

    $this->visitar('/');

    expect(Visita::count())->toBe(0);
});

describe('Inertia', function () {
    it('conta a navegação do SPA (X-Inertia)', function () {
        $this->visitar('/inertia', ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest']);

        expect(Visita::count())->toBe(1)
            ->and(Visita::first()->caminho)->toBe('/inertia');
    });

    it('não conta recarga parcial', function () {
        $this->visitar('/inertia', [
            'X-Inertia' => 'true',
            'X-Inertia-Partial-Component' => 'Home',
            'X-Inertia-Partial-Data' => 'items',
        ]);

        expect(Visita::count())->toBe(0);
    });

    it('não conta prefetch do Inertia', function () {
        $this->visitar('/inertia', ['X-Inertia' => 'true', 'Purpose' => 'prefetch']);

        expect(Visita::count())->toBe(0);
    });

    it('não conta ajax que não é Inertia', function () {
        $this->visitar('/', ['X-Requested-With' => 'XMLHttpRequest']);

        expect(Visita::count())->toBe(0);
    });
});

describe('Do Not Track', function () {
    it('respeita DNT: 1', function () {
        $this->visitar('/', ['DNT' => '1']);

        expect(Visita::count())->toBe(0);
    });

    it('respeita Sec-GPC: 1', function () {
        $this->visitar('/', ['Sec-GPC' => '1']);

        expect(Visita::count())->toBe(0);
    });

    it('conta quando DNT é 0', function () {
        $this->visitar('/', ['DNT' => '0']);

        expect(Visita::count())->toBe(1);
    });

    it('pode ser desligado na config', function () {
        config(['visitas.privacidade.respeitar_dnt' => false, 'visitas.privacidade.respeitar_gpc' => false]);

        $this->visitar('/', ['DNT' => '1']);
        $this->visitar('/', ['Sec-GPC' => '1']);

        expect(Visita::count())->toBe(2);
    });

    it('vem ligado por padrão', function () {
        expect(config('visitas.privacidade.respeitar_dnt'))->toBeTrue()
            ->and(config('visitas.privacidade.respeitar_gpc'))->toBeTrue();
    });
});

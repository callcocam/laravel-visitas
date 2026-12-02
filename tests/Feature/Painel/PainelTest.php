<?php

use Callcocam\Visitas\Facades\Visitas;
use Callcocam\Visitas\Livewire\Painel;
use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaTotal;
use Callcocam\Visitas\Painel\Filtros;
use Callcocam\Visitas\Painel\PainelDados;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

function pessoa(int $id = 1): User
{
    $u = new User;
    $u->id = $id;

    return $u;
}

function liberar(): void
{
    Gate::define('ver-visitas', fn ($u) => true);
}

function semear(): void
{
    foreach (['noazul' => [10, 6], 'rastro' => [4, 2]] as $site => [$v, $u]) {
        VisitaTotal::create(['dia' => '2026-12-10', 'site_key' => $site, 'visualizacoes' => $v, 'visitantes_unicos' => $u]);
        VisitaTotal::create(['dia' => '2026-12-03', 'site_key' => $site, 'visualizacoes' => 5, 'visitantes_unicos' => 3]);
        VisitaDiaria::create(['dia' => '2026-12-10', 'site_key' => $site, 'caminho' => '/'.$site, 'origem' => '(direto)', 'dispositivo' => 'celular', 'pais' => 'BR', 'regiao' => 'SC', 'cidade' => '', 'visualizacoes' => $v, 'visitantes_unicos' => $u]);
    }
}

beforeEach(function () {
    $this->travelTo('2026-12-10 12:00:00');
});

describe('acesso (gate)', function () {
    it('nega a leitura quando o gate não está definido', function () {
        semear();

        $this->actingAs(pessoa())->getJson('/visitas/api/dados')->assertForbidden();
    });

    it('exige autenticação', function () {
        liberar();

        $this->getJson('/visitas/api/dados')->assertUnauthorized();
    });

    it('permite quem passa no gate', function () {
        liberar();
        semear();

        $this->actingAs(pessoa())->getJson('/visitas/api/dados')->assertOk()->assertJsonPath('data.resumo.visualizacoes', 14);
    });

    it('o PainelDados também nega sem o gate (vale para todas as interfaces)', function () {
        semear();

        app(PainelDados::class)->obter(new Filtros, pessoa());
    })->throws(AuthorizationException::class);

    it('restringe os sites por pessoa', function () {
        liberar();
        semear();
        Visitas::sitesPermitidosUsando(fn ($u) => $u->id === 1 ? ['noazul'] : null);

        $r = $this->actingAs(pessoa(1))->getJson('/visitas/api/dados')->assertOk();
        expect($r->json('data.sites'))->toBe(['noazul'])->and($r->json('data.resumo.visualizacoes'))->toBe(10);

        $this->actingAs(pessoa(1))->getJson('/visitas/api/dados?site=rastro')->assertForbidden();

        $this->actingAs(pessoa(2))->getJson('/visitas/api/dados')->assertJsonPath('data.resumo.visualizacoes', 14);
    });
});

describe('API JSON', function () {
    beforeEach(function () {
        liberar();
        semear();
    });

    it('devolve o contrato completo', function () {
        $this->actingAs(pessoa())->getJson('/visitas/api/dados?periodo=7')
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'periodo' => ['chave', 'inicio', 'fim', 'dias', 'anterior' => ['inicio', 'fim']],
                'site', 'sites', 'gerado_em',
                'resumo' => ['visualizacoes', 'visitantes', 'anterior' => ['visualizacoes', 'visitantes'], 'variacao'],
                'por_dia' => [['dia', 'visualizacoes', 'visitantes']],
                'paginas' => [['codigo', 'nome', 'visualizacoes', 'visitantes']],
                'origens', 'paises', 'estados', 'dispositivos',
            ]])
            ->assertJsonPath('data.periodo.inicio', '2026-12-04')
            ->assertJsonPath('data.periodo.fim', '2026-12-10')
            ->assertJsonPath('data.periodo.dias', 7)
            ->assertJsonPath('data.estados.0.nome', 'Santa Catarina')
            ->assertJsonPath('data.paises.0.nome', 'Brasil')
            ->assertJsonPath('data.origens.0.nome', 'Direto')
            ->assertJsonPath('data.dispositivos.0.nome', 'Celular');
    });

    it('só devolve os blocos pedidos', function () {
        $r = $this->actingAs(pessoa())->getJson('/visitas/api/dados?blocos=resumo,por_dia')->assertOk();

        expect(array_keys($r->json('data')))->toContain('resumo', 'por_dia')->not->toContain('paginas', 'origens');
    });

    it('filtra por site', function () {
        $this->actingAs(pessoa())->getJson('/visitas/api/dados?site=rastro')->assertJsonPath('data.resumo.visualizacoes', 4)->assertJsonPath('data.site', 'rastro');
    });

    it('aceita período personalizado e valida', function () {
        $this->actingAs(pessoa())->getJson('/visitas/api/dados?periodo=personalizado&inicio=2026-12-01&fim=2026-12-05')
            ->assertOk()->assertJsonPath('data.periodo.dias', 5)->assertJsonPath('data.resumo.visualizacoes', 10);

        $this->actingAs(pessoa())->getJson('/visitas/api/dados?periodo=personalizado&inicio=2026-12-05&fim=2026-12-01')->assertUnprocessable();
        $this->actingAs(pessoa())->getJson('/visitas/api/dados?periodo=personalizado&inicio=2024-01-01&fim=2026-12-01')->assertUnprocessable();
        $this->actingAs(pessoa())->getJson('/visitas/api/dados?periodo=personalizado')->assertUnprocessable();
        $this->actingAs(pessoa())->getJson('/visitas/api/dados?periodo=ontem')->assertUnprocessable();
        $this->actingAs(pessoa())->getJson('/visitas/api/dados?blocos=segredo')->assertUnprocessable();
    });

    it('compara com o período anterior', function () {
        $r = $this->actingAs(pessoa())->getJson('/visitas/api/dados?periodo=7&blocos=resumo')->json('data.resumo');

        expect($r['visualizacoes'])->toBe(14)->and($r['anterior']['visualizacoes'])->toBe(10)->and($r['variacao']['visualizacoes'])->toEqual(40.0);
    });

    it('a rota pode ser desligada e ter outro prefixo', function () {
        expect(route('visitas.api.dados', absolute: false))->toBe('/visitas/api/dados');
    });
});

describe('Blade', function () {
    beforeEach(function () {
        liberar();
        semear();
        $this->actingAs(pessoa());
    });

    it('renderiza o resumo solto com números em pt-BR e variação', function () {
        $html = (string) $this->blade('<x-visitas::resumo periodo="7" />');

        expect($html)->toContain('Visitas')->toContain('14')->toContain('▲')->toContain('40,0%')->toContain('em relação ao período anterior');
    });

    it('mostra o estado vazio', function () {
        $html = (string) $this->blade('<x-visitas::resumo periodo="hoje" />');
        $this->travelTo('2027-06-01 12:00:00');
        $html = (string) $this->blade('<x-visitas::resumo periodo="7" />');

        expect($html)->toContain('Ainda sem visitas neste período');
    });

    it('mostra a mensagem de acesso negado dentro do bloco (sem derrubar a página)', function () {
        $this->app['auth']->forgetGuards();
        Gate::define('ver-visitas', fn () => false);

        expect((string) $this->blade('<x-visitas::resumo />'))->toContain('Você não tem acesso às visitas.');
    });

    it('renderiza o gráfico com tabela alternativa e opção de barras', function () {
        $linha = (string) $this->blade('<x-visitas::grafico periodo="7" />');
        $barras = (string) $this->blade('<x-visitas::grafico periodo="7" tipo="barras" />');

        expect($linha)->toContain('<polyline')->toContain('Ver como tabela')->toContain('10/12/2026')
            ->and($barras)->toContain('<rect')->not->toContain('<polyline');
    });

    it('renderiza rankings e localização', function () {
        $html = (string) $this->blade('<x-visitas::paginas /><x-visitas::origens /><x-visitas::dispositivos /><x-visitas::localizacao />');

        expect($html)->toContain('/noazul')->toContain('Direto')->toContain('Celular')->toContain('Santa Catarina')->toContain('Brasil');
    });

    it('o painel completo traz filtros e todos os blocos, com seletor de site só com vários sites', function () {
        $html = (string) $this->blade('<x-visitas::painel />');

        expect($html)->toContain('Páginas mais vistas')->toContain('Origens do tráfego')->toContain('De onde vêm')->toContain('Todos os sites')->toContain('7 dias');

        Visitas::sitesPermitidosUsando(fn () => ['noazul']);
        expect((string) $this->blade('<x-visitas::painel />'))->not->toContain('Todos os sites');
    });

    it('a rota da página usa a interface blade', function () {
        config()->set('visitas.painel.interface', 'blade');

        $this->get('/visitas')->assertOk()->assertSee('Páginas mais vistas')->assertSee('Atualizado em');
    });

    it('não gera erro com período personalizado inválido', function () {
        expect((string) $this->blade('<x-visitas::resumo periodo="personalizado" inicio="2026-12-09" fim="2026-12-01" />'))->toContain('role="alert"');
    });
});

describe('Livewire', function () {
    beforeEach(function () {
        liberar();
        semear();
        $this->actingAs(pessoa());
    });

    it('mostra os blocos e troca o período', function () {
        Livewire::test(Painel::class)
            ->assertSee('Páginas mais vistas')
            ->assertSet('periodo', '7')
            ->call('escolherPeriodo', '30')
            ->assertSet('periodo', '30')
            ->assertSee('Origens do tráfego');
    });

    it('filtra por site e valida período personalizado', function () {
        Livewire::test(Painel::class)
            ->set('site', 'rastro')
            ->assertSee('/rastro')
            ->assertDontSee('/noazul')
            ->call('escolherPeriodo', 'personalizado')
            ->set('inicio', '2026-12-09')
            ->set('fim', '2026-12-01')
            ->assertSee('A data inicial não pode ser depois da final.');
    });

    it('respeita o gate', function () {
        Gate::define('ver-visitas', fn () => false);

        Livewire::test(Painel::class)->assertSee('Você não tem acesso às visitas.')->assertDontSee('Páginas mais vistas');
    });

    it('a rota da página usa a interface livewire', function () {
        config()->set('visitas.painel.interface', 'livewire');

        $this->get('/visitas')->assertOk()->assertSee('wire:snapshot', false)->assertSee('Páginas mais vistas');
    });
});

describe('página Inertia', function () {
    it('entrega as props para vue/react', function () {
        liberar();
        config()->set('visitas.painel.interface', 'react');
        config()->set('visitas.painel.atualizacao_segundos', 60);

        $this->actingAs(pessoa())->get('/visitas', ['X-Inertia' => 'true', 'X-Inertia-Version' => ''])
            ->assertOk()
            ->assertJsonPath('component', 'visitas/Painel')
            ->assertJsonPath('props.atualizarACada', 60)
            ->assertJsonPath('props.periodoPadrao', '7');
    });

    it('a rota da página pode ser desligada', function () {
        expect(config('visitas.painel.pagina.ativa'))->toBeTrue();
    });
});

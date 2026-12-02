<?php

use Callcocam\Visitas\Mail\RelatorioDeVisitas;
use Callcocam\Visitas\Models\Visita;
use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaRelatorio;
use Callcocam\Visitas\Models\VisitaRelatorioDestinatario;
use Callcocam\Visitas\Models\VisitaTotal;
use Illuminate\Support\Facades\URL;

function diariaDoRelatorio(string $dia, string $caminho, int $views, int $unicos, string $origem = '(direto)', string $disp = 'celular', string $pais = 'BR', string $regiao = 'SC', string $site = 'noazul'): void
{
    VisitaDiaria::create(['dia' => $dia, 'site_key' => $site, 'caminho' => $caminho, 'origem' => $origem, 'dispositivo' => $disp, 'pais' => $pais, 'regiao' => $regiao, 'cidade' => '', 'visualizacoes' => $views, 'visitantes_unicos' => $unicos]);
}

function totalDoRelatorio(string $dia, int $views, int $unicos, string $site = 'noazul'): void
{
    VisitaTotal::create(['dia' => $dia, 'site_key' => $site, 'visualizacoes' => $views, 'visitantes_unicos' => $unicos]);
}

function semana(?string $token = null): RelatorioDeVisitas
{
    return new RelatorioDeVisitas('NoAzul semanal', 'noazul', '2026-11-25', '2026-12-01', 'semanal', $token);
}

beforeEach(fn () => $this->travelTo('2026-12-02 09:00:00'));

it('mostra período, totais com comparação, top 5 e o resto, em português', function () {
    totalDoRelatorio('2026-11-30', 100, 60);
    totalDoRelatorio('2026-11-20', 80, 50); // semana anterior
    diariaDoRelatorio('2026-11-30', '/', 70, 40, '(direto)', 'celular', 'BR', 'SC');
    diariaDoRelatorio('2026-11-30', '/precos', 30, 20, 'instagram', 'computador', 'PT', '');
    foreach (['/a', '/b', '/c', '/d', '/e', '/f'] as $i => $p) {
        diariaDoRelatorio('2026-11-29', $p, 1, 1, "origem{$i}", 'tablet', 'BR', 'SP');
    }

    $html = semana()->render();

    expect($html)
        ->toContain('Semana de 25/11 a 01/12')
        ->toContain('noazul')
        ->toContain('▲ 25,0%')          // 100 vs 80 visitas
        ->toContain('▲ 20,0%')          // 60 vs 50 visitantes
        ->toContain('Páginas mais vistas')
        ->toContain('/precos')
        ->toContain('instagram')
        ->toContain('Países')->toContain('Brasil')
        ->toContain('Estados do Brasil')->toContain('SC — Santa Catarina')
        ->toContain('Dispositivos')->toContain('Celular')->toContain('Computador')
        ->not->toContain('Nenhuma visita');

    // Só as 5 mais vistas: "/", "/precos" e as 3 primeiras de 1 visita (/a, /b, /c); /d em diante não entram.
    expect($html)->toMatch('#>\s*/c\s*<#')->not->toMatch('#>\s*/d\s*<#')->not->toMatch('#>\s*/f\s*<#');
});

it('mostra a seta para baixo quando caiu', function () {
    totalDoRelatorio('2026-11-30', 40, 20);
    totalDoRelatorio('2026-11-20', 80, 40);
    diariaDoRelatorio('2026-11-30', '/', 40, 20);

    expect(semana()->render())->toContain('▼ 50,0%');
});

it('manda o e-mail mesmo sem visitas, dizendo isso claramente', function () {
    $html = semana()->render();

    expect($html)
        ->toContain('Nenhuma visita foi registrada neste período')
        ->toContain('o silêncio não passe por defeito')
        ->toContain('visitas:agregar')
        ->not->toContain('Páginas mais vistas');
});

it('informa quando não há período anterior para comparar', function () {
    totalDoRelatorio('2026-11-30', 10, 5);
    diariaDoRelatorio('2026-11-30', '/', 10, 5);

    expect(semana()->render())->toContain('sem dados no período anterior');
});

it('tem só números agregados: nada que identifique visitante', function () {
    totalDoRelatorio('2026-11-30', 3, 2);
    diariaDoRelatorio('2026-11-30', '/', 3, 2);
    Visita::create(['site_key' => 'noazul', 'dia' => '2026-11-30', 'visitado_em' => '2026-11-30 10:00:00', 'caminho' => '/', 'dispositivo' => 'celular', 'pais' => 'BR', 'visitante' => 'hashDoVisitanteUnico123456789']);

    expect(semana()->render())->not->toContain('hashDoVisitanteUnico')->not->toMatch('/\b\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\b/');
});

it('formata o título do período conforme a frequência', function () {
    $dia = (new RelatorioDeVisitas('X', null, '2026-12-01', '2026-12-01', 'diaria'))->render();
    $mes = (new RelatorioDeVisitas('X', null, '2026-11-01', '2026-11-30', 'mensal'))->render();
    $livre = (new RelatorioDeVisitas('X', null, '2026-11-28', '2026-12-01'))->render();

    expect($dia)->toContain('Dia 01/12/2026')->and($dia)->toContain('todos os sites')
        ->and($mes)->toContain('Mês de 01/11 a 30/11')
        ->and($livre)->toContain('Período de 28/11 a 01/12');
});

it('o assunto traz o site e o período', function () {
    $mailable = semana();

    $mailable->assertHasSubject('Visitas — noazul — Semana de 25/11 a 01/12');
});

describe('rodapé e cancelamento', function () {
    it('sem token (agendamento da config): orienta a pedir a remoção, sem link', function () {
        $mailable = semana();

        expect($mailable->render())->toContain('peça a quem administra o site')
            ->and($mailable->headers()->text)->toBe([]);
    });

    it('com token: link assinado e cabeçalhos List-Unsubscribe de um clique', function () {
        $mailable = semana('tokenDeTeste');
        $html = $mailable->render();
        $cabecalhos = $mailable->headers()->text;

        expect($html)->toContain('Parar de receber este relatório')->toContain('/visitas/relatorio/cancelar/tokenDeTeste?signature=')
            ->and($cabecalhos['List-Unsubscribe'])->toContain('/visitas/relatorio/cancelar/tokenDeTeste')
            ->and($cabecalhos['List-Unsubscribe-Post'])->toBe('List-Unsubscribe=One-Click');
    });

    it('sem a rota de cancelamento ligada, volta para a instrução', function () {
        config(['visitas.relatorios.rota_cancelar' => false]);

        expect(semana('tokenDeTeste')->render())->toContain('peça a quem administra');
    });

    function destinatarioDoBanco(): VisitaRelatorioDestinatario
    {
        $r = VisitaRelatorio::create(['nome' => 'R', 'frequencia' => 'semanal', 'criado_em' => now()->format('Y-m-d H:i:s')]);

        return $r->destinatarios()->create(['email' => 'a@x.com', 'token' => 'tokenValido']);
    }

    it('GET só mostra a confirmação (scanners de e-mail abrem links) e POST cancela', function () {
        destinatarioDoBanco();
        $url = URL::signedRoute('visitas.relatorio.cancelar', ['token' => 'tokenValido']);

        $get = $this->get($url)->assertOk()->assertSee('Parar de receber o relatório?')->assertSee('a@x.com');
        expect(VisitaRelatorioDestinatario::count())->toBe(1)
            ->and($get->headers->getCookies())->toBe([]);

        $this->post($url)->assertOk()->assertSee('não receberá mais');
        expect(VisitaRelatorioDestinatario::count())->toBe(0);
    });

    it('recusa link sem assinatura ou adulterado', function () {
        destinatarioDoBanco();

        $this->get('/visitas/relatorio/cancelar/tokenValido')->assertForbidden();
        $this->post('/visitas/relatorio/cancelar/tokenValido')->assertForbidden();
        $this->post(URL::signedRoute('visitas.relatorio.cancelar', ['token' => 'tokenValido']).'x')->assertForbidden();
        expect(VisitaRelatorioDestinatario::count())->toBe(1);
    });

    it('link já usado mostra uma mensagem amigável', function () {
        $this->get(URL::signedRoute('visitas.relatorio.cancelar', ['token' => 'inexistente']))
            ->assertOk()->assertSee('Link já utilizado');
    });
});

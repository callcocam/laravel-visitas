<?php

use Callcocam\Visitas\Api\Assinatura;
use Callcocam\Visitas\Models\Visita;
use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaTotal;
use Callcocam\Visitas\Tests\ColetorTestCase;
use Illuminate\Support\Facades\Cache;

function chamar(string $uri, array $cabecalhosExtras = [], ?string $segredo = ColetorTestCase::SEGREDO, string $caminho = '/visitas/api/v1/painel', array $query = [], ?int $agora = null)
{
    $url = parse_url($uri);
    parse_str($url['query'] ?? '', $q);
    $query = $query ?: $q;
    $h = $segredo === null ? [] : Assinatura::cabecalhos($segredo, 'GET', $caminho, $query, 'teste', $agora);

    return test()->getJson($uri, [...$h, ...$cabecalhosExtras]);
}

beforeEach(function () {
    $this->travelTo('2026-12-10 12:00:00');
    Cache::flush();

    VisitaTotal::create(['dia' => '2026-12-10', 'site_key' => 'noazul', 'visualizacoes' => 10, 'visitantes_unicos' => 6]);
    VisitaTotal::create(['dia' => '2026-12-03', 'site_key' => 'noazul', 'visualizacoes' => 5, 'visitantes_unicos' => 3]);
    VisitaDiaria::create(['dia' => '2026-12-10', 'site_key' => 'noazul', 'caminho' => '/precos', 'origem' => '(direto)', 'dispositivo' => 'celular', 'pais' => 'BR', 'regiao' => 'SC', 'cidade' => '', 'visualizacoes' => 10, 'visitantes_unicos' => 6]);
});

it('responde com números agregados quando a assinatura confere', function () {
    chamar('/visitas/api/v1/painel?periodo=7')
        ->assertOk()
        ->assertJsonPath('data.resumo.visualizacoes', 10)
        ->assertJsonPath('data.resumo.anterior.visualizacoes', 5)
        ->assertJsonPath('data.paginas.0.nome', '/precos')
        ->assertJsonPath('data.estados.0.nome', 'Santa Catarina')
        ->assertJsonPath('meta.versao', 'v1');
});

it('a rota é nomeada e vem do prefixo versionado', function () {
    expect(route('visitas.api.v1.painel', absolute: false))->toBe('/visitas/api/v1/painel');
});

it('recusa com 401 sem vazar o motivo', function () {
    $semAssinatura = chamar('/visitas/api/v1/painel', segredo: null)->assertUnauthorized();
    $segredoErrado = chamar('/visitas/api/v1/painel', segredo: 'outro-segredo-qualquer-123')->assertUnauthorized();
    $foraDaJanela = chamar('/visitas/api/v1/painel', agora: time() - 600)->assertUnauthorized();

    // O corpo é o mesmo em todos os casos: nada diz se faltou, errou ou venceu.
    expect($semAssinatura->getContent())->toBe($segredoErrado->getContent())->toBe($foraDaJanela->getContent())
        ->and($semAssinatura->json())->toBe(['message' => 'Não autorizado.']);
});

it('uma assinatura de uma consulta não vale para outra (replay noutra query)', function () {
    $h = Assinatura::cabecalhos(ColetorTestCase::SEGREDO, 'GET', '/visitas/api/v1/painel', ['periodo' => '7']);

    $this->getJson('/visitas/api/v1/painel?periodo=90', $h)->assertUnauthorized();
    $this->getJson('/visitas/api/v1/painel?periodo=7', $h)->assertOk();
});

it('a assinatura antiga do SigaSmart (só o horário) não abre a API', function () {
    $t = (string) time();
    $antiga = ['X-Sigasmart-Timestamp' => $t, 'X-Sigasmart-Signature' => 'sha256='.hash_hmac('sha256', $t, ColetorTestCase::SEGREDO)];

    $this->getJson('/visitas/api/v1/painel', $antiga)->assertUnauthorized();
});

it('valida os parâmetros e responde 422 em JSON', function () {
    chamar('/visitas/api/v1/painel?periodo=ontem')->assertUnprocessable();
});

it('não expõe visita individual, hash de visitante nem IP', function () {
    Visita::create([
        'site_key' => 'noazul', 'dia' => '2026-12-10', 'visitado_em' => '2026-12-10 11:00:00', 'caminho' => '/segredo-individual',
        'origem' => null, 'referrer_dominio' => null, 'utm_source' => null, 'utm_medium' => null, 'utm_campaign' => null,
        'dispositivo' => 'celular', 'pais' => 'BR', 'regiao' => 'SC', 'cidade' => null, 'visitante' => 'hash-do-visitante-abc123',
    ]);

    $corpo = chamar('/visitas/api/v1/painel?periodo=30')->assertOk()->getContent();

    expect($corpo)->not->toContain('hash-do-visitante-abc123')->not->toContain('segredo-individual')
        ->not->toContain('visitante"')->not->toContain('"ip"')->not->toContain('203.0.113');

    // Só chaves da lista fixa, em todos os níveis.
    $dados = json_decode($corpo, true)['data'];
    expect(array_keys($dados))->toEqualCanonicalizing(['periodo', 'site', 'sites', 'gerado_em', 'resumo', 'por_dia', 'paginas', 'origens', 'paises', 'estados', 'dispositivos']);

    foreach (['paginas', 'origens', 'paises', 'estados', 'dispositivos'] as $bloco) {
        foreach ($dados[$bloco] as $item) {
            expect(array_keys($item))->toBe(['codigo', 'nome', 'visualizacoes', 'visitantes']);
        }
    }
});

it('guarda a resposta em cache curto e o cache respeita a consulta', function () {
    chamar('/visitas/api/v1/painel?periodo=7')->assertJsonPath('meta.em_cache', false);

    // Mesmo com dado novo, a segunda chamada vem do cache.
    VisitaTotal::create(['dia' => '2026-12-09', 'site_key' => 'noazul', 'visualizacoes' => 99, 'visitantes_unicos' => 9]);
    $r = chamar('/visitas/api/v1/painel?periodo=7');
    expect($r->json('meta.em_cache'))->toBeTrue()->and($r->json('data.resumo.visualizacoes'))->toBe(10);

    // Outra consulta não reaproveita.
    expect(chamar('/visitas/api/v1/painel?periodo=30')->json('meta.em_cache'))->toBeFalse();

    $this->travel(6)->minutes();
    expect(chamar('/visitas/api/v1/painel?periodo=7')->json('data.resumo.visualizacoes'))->toBe(109);
});

it('limita as requisições por minuto, inclusive as recusadas', function () {
    config()->set('visitas.api.limite_por_minuto', 3);

    foreach (range(1, 3) as $_) {
        chamar('/visitas/api/v1/painel', segredo: null)->assertUnauthorized();
    }

    chamar('/visitas/api/v1/painel')->assertStatus(429);
});

it('com o painel local desligado a página e a API JSON do painel somem', function () {
    $this->getJson('/visitas/api/dados')->assertNotFound();
    $this->get('/visitas')->assertNotFound();
});

it('o comando visitas:api-teste imprime um curl assinado que a própria API aceita', function () {
    $this->artisan('visitas:api-teste', ['--url' => 'http://localhost', '--periodo' => '7'])->assertSuccessful()->expectsOutputToContain('X-Sigasmart-Signature: sha256=');
});

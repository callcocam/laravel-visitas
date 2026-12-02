<?php

use Callcocam\Visitas\Api\Assinatura;

$segredo = 'um-segredo-bem-comprido-123';
$agora = 1_764_240_000;

function assinada(string $segredo, string $metodo, string $caminho, array $query, int $agora): array
{
    $h = Assinatura::cabecalhos($segredo, $metodo, $caminho, $query, 'app', $agora);

    return [$h[Assinatura::CABECALHO_HORARIO], $h[Assinatura::CABECALHO_ASSINATURA], $h[Assinatura::CABECALHO_VERSAO]];
}

it('aceita a assinatura correta', function () use ($segredo, $agora) {
    [$t, $s, $v] = assinada($segredo, 'GET', '/visitas/api/v1/painel', ['periodo' => '7'], $agora);

    expect(Assinatura::conferir($segredo, $t, $s, $v, 'GET', '/visitas/api/v1/painel', 'periodo=7', $agora))->toBeTrue();
});

it('a ordem dos parâmetros e o formato da query não importam', function () use ($segredo, $agora) {
    [$t, $s, $v] = assinada($segredo, 'GET', '/x', ['b' => '2', 'a' => '1'], $agora);

    expect(Assinatura::conferir($segredo, $t, $s, $v, 'get', '/x/', '?a=1&b=2', $agora))->toBeTrue();
});

it('uma assinatura de uma rota não vale para outra', function () use ($segredo, $agora) {
    [$t, $s, $v] = assinada($segredo, 'GET', '/visitas/api/v1/painel', [], $agora);

    expect(Assinatura::conferir($segredo, $t, $s, $v, 'GET', '/visitas/api/v1/outra', '', $agora))->toBeFalse();
});

it('uma assinatura de uma consulta não vale para outra query', function () use ($segredo, $agora) {
    [$t, $s, $v] = assinada($segredo, 'GET', '/p', ['periodo' => '7'], $agora);

    expect(Assinatura::conferir($segredo, $t, $s, $v, 'GET', '/p', 'periodo=90', $agora))->toBeFalse()
        ->and(Assinatura::conferir($segredo, $t, $s, $v, 'GET', '/p', 'periodo=7&site=x', $agora))->toBeFalse();
});

it('não vale para outro método', function () use ($segredo, $agora) {
    [$t, $s, $v] = assinada($segredo, 'GET', '/p', [], $agora);

    expect(Assinatura::conferir($segredo, $t, $s, $v, 'POST', '/p', '', $agora))->toBeFalse();
});

it('recusa fora da janela de 5 minutos, para os dois lados', function () use ($segredo, $agora) {
    [$t, $s, $v] = assinada($segredo, 'GET', '/p', [], $agora);

    expect(Assinatura::conferir($segredo, $t, $s, $v, 'GET', '/p', '', $agora + 300))->toBeTrue()
        ->and(Assinatura::conferir($segredo, $t, $s, $v, 'GET', '/p', '', $agora + 301))->toBeFalse()
        ->and(Assinatura::conferir($segredo, $t, $s, $v, 'GET', '/p', '', $agora - 301))->toBeFalse();
});

it('recusa o segredo errado, vazio ou sem versão', function () use ($segredo, $agora) {
    [$t, $s, $v] = assinada($segredo, 'GET', '/p', [], $agora);

    expect(Assinatura::conferir('outro-segredo', $t, $s, $v, 'GET', '/p', '', $agora))->toBeFalse()
        ->and(Assinatura::conferir('', $t, $s, $v, 'GET', '/p', '', $agora))->toBeFalse()
        ->and(Assinatura::conferir($segredo, $t, $s, null, 'GET', '/p', '', $agora))->toBeFalse()
        ->and(Assinatura::conferir($segredo, $t, $s, '1', 'GET', '/p', '', $agora))->toBeFalse()
        ->and(Assinatura::conferir($segredo, $t, null, $v, 'GET', '/p', '', $agora))->toBeFalse()
        ->and(Assinatura::conferir($segredo, 'abc', $s, $v, 'GET', '/p', '', $agora))->toBeFalse();
});

it('não aceita a assinatura antiga (só do horário): sem rebaixar o esquema', function () use ($segredo, $agora) {
    $antiga = 'sha256='.hash_hmac('sha256', (string) $agora, $segredo);

    expect(Assinatura::conferir($segredo, (string) $agora, $antiga, null, 'GET', '/p', '', $agora))->toBeFalse()
        ->and(Assinatura::conferir($segredo, (string) $agora, $antiga, Assinatura::VERSAO, 'GET', '/p', '', $agora))->toBeFalse();
});

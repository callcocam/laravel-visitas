<?php

use Callcocam\Visitas\Configuracao\ConfiguracaoInvalida;
use Callcocam\Visitas\Configuracao\Validador;
use Illuminate\Config\Repository;

function cfg(array $visitas): Repository
{
    return new Repository(['visitas' => $visitas]);
}

it('aceita as combinações válidas', function () {
    Validador::validar(cfg(['modo' => 'local', 'api' => ['ativa' => false]]));
    Validador::validar(cfg(['modo' => 'coletor', 'api' => ['ativa' => true, 'segredo' => str_repeat('a', 32), 'cache_segundos' => 300, 'limite_por_minuto' => 60]]));

    expect(true)->toBeTrue();
});

it('recusa as combinações inválidas com mensagem clara', function (array $config, string $trecho) {
    expect(fn () => Validador::validar(cfg($config)))->toThrow(ConfiguracaoInvalida::class, $trecho);
})->with([
    'modo desconhecido' => [['modo' => 'hub'], 'VISITAS_MODO'],
    'coletor sem API' => [['modo' => 'coletor', 'api' => ['ativa' => false]], 'VISITAS_API_ATIVA=true'],
    'API no modo local' => [['modo' => 'local', 'api' => ['ativa' => true, 'segredo' => str_repeat('a', 32)]], 'VISITAS_MODO=coletor'],
    'API sem segredo' => [['modo' => 'coletor', 'api' => ['ativa' => true, 'segredo' => '']], 'VISITAS_API_SEGREDO'],
    'segredo curto' => [['modo' => 'coletor', 'api' => ['ativa' => true, 'segredo' => 'curto']], 'pelo menos 16'],
    'cache negativo' => [['modo' => 'coletor', 'api' => ['ativa' => true, 'segredo' => str_repeat('a', 32), 'cache_segundos' => -1, 'limite_por_minuto' => 60]], 'cache_segundos'],
    'limite zero' => [['modo' => 'coletor', 'api' => ['ativa' => true, 'segredo' => str_repeat('a', 32), 'cache_segundos' => 0, 'limite_por_minuto' => 0]], 'limite_por_minuto'],
]);

<?php

use Callcocam\Visitas\Relatorios\Destinatarios;

it('valida, normaliza, tira duplicados e aplica o limite', function () {
    $r = Destinatarios::normalizar(['A@x.com, b@x.com;c@x.com', 'a@x.com', 'ruim', 'sem@dominio', 'd@x.com'], 3);

    expect($r['validos'])->toBe(['a@x.com', 'b@x.com', 'c@x.com'])
        ->and($r['invalidos'])->toBe(['ruim', 'sem@dominio'])
        ->and($r['excedentes'])->toBe(['d@x.com']);
});

it('aceita texto único e ignora vazios', function () {
    expect(Destinatarios::normalizar(' a@x.com ,, ', 10)['validos'])->toBe(['a@x.com'])
        ->and(Destinatarios::normalizar('', 10)['validos'])->toBe([]);
});

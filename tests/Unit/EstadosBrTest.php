<?php

use Callcocam\Visitas\Support\EstadosBr;

it('converte os nomes como a DB-IP os escreve para a sigla', function (string $nome, string $uf) {
    expect(EstadosBr::uf($nome))->toBe($uf);
})->with([
    ['Santa Catarina', 'SC'], ['São Paulo', 'SP'], ['Rio de Janeiro', 'RJ'], ['Federal District', 'DF'],
    ['Amapá', 'AP'], ['Ceará', 'CE'], ['Espírito Santo', 'ES'], ['Goiás', 'GO'], ['Maranhão', 'MA'],
    ['Mato Grosso do Sul', 'MS'], ['Mato Grosso', 'MT'], ['Paraná', 'PR'], ['Paraíba', 'PB'], ['Pará', 'PA'],
    ['Piauí', 'PI'], ['Rondônia', 'RO'], ['Rio Grande do Norte', 'RN'], ['Rio Grande do Sul', 'RS'],
    ['Acre', 'AC'], ['Roraima', 'RR'], ['Tocantins', 'TO'], ['Sergipe', 'SE'], ['Bahia', 'BA'],
    ['Minas Gerais', 'MG'], ['Pernambuco', 'PE'], ['Alagoas', 'AL'], ['Amazonas', 'AM'],
    ['State of Sao Paulo', 'SP'], ['sc', 'SC'], ['Distrito Federal', 'DF'],
]);

it('cobre os 27 estados e devolve null para o que não é estado', function () {
    expect(EstadosBr::NOMES)->toHaveCount(27)
        ->and(EstadosBr::uf('Texas'))->toBeNull()
        ->and(EstadosBr::uf(''))->toBeNull()
        ->and(EstadosBr::uf(null))->toBeNull()
        ->and(EstadosBr::nome('SC'))->toBe('Santa Catarina');
});

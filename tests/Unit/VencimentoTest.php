<?php

use Callcocam\Visitas\Relatorios\Agendamento;
use Callcocam\Visitas\Relatorios\Frequencia;
use Callcocam\Visitas\Relatorios\Vencimento;
use Carbon\CarbonImmutable;

function agendamento(Frequencia $f, int $hora = 8, string $fuso = 'America/Sao_Paulo', int $dow = 1, int $dom = 1, ?CarbonImmutable $criadoEm = null): Agendamento
{
    return new Agendamento('config:t', 'T', null, $f, $dow, $dom, $hora, $fuso, [['email' => 'a@x.com', 'token' => null]], true, $criadoEm);
}

function em(string $quando, string $fuso = 'America/Sao_Paulo'): CarbonImmutable
{
    return CarbonImmutable::parse($quando, $fuso);
}

function intervalo(?array $v): ?string
{
    return $v === null ? null : $v['periodo']->inicio->format('Y-m-d').'..'.$v['periodo']->fim->format('Y-m-d');
}

describe('diário', function () {
    it('vence na hora marcada e cobre o dia anterior', function () {
        expect(intervalo(Vencimento::vencido(agendamento(Frequencia::Diaria), em('2026-12-07 08:00'))))->toBe('2026-12-06..2026-12-06')
            ->and(intervalo(Vencimento::vencido(agendamento(Frequencia::Diaria), em('2026-12-07 08:59'))))->toBe('2026-12-06..2026-12-06');
    });

    it('antes da hora, ainda aponta o disparo anterior (já enviado, o registro de envios evita repetir)', function () {
        expect(intervalo(Vencimento::vencido(agendamento(Frequencia::Diaria), em('2026-12-07 07:59'))))->toBe('2026-12-05..2026-12-05');
    });

    it('não vence depois de 24h sem agendador (não manda relatório velho)', function () {
        $a = agendamento(Frequencia::Diaria);

        expect(Vencimento::vencido($a, em('2026-12-08 08:00')))->not->toBeNull()
            ->and(intervalo(Vencimento::vencido($a, em('2026-12-08 08:00'))))->toBe('2026-12-07..2026-12-07');
    });

    it('não dispara antes de o agendamento existir', function () {
        $a = agendamento(Frequencia::Diaria, criadoEm: em('2026-12-07 09:30'));

        expect(Vencimento::vencido($a, em('2026-12-07 09:45')))->toBeNull()
            ->and(intervalo(Vencimento::vencido($a, em('2026-12-08 08:10'))))->toBe('2026-12-07..2026-12-07');
    });
});

describe('semanal', function () {
    it('vence na segunda e cobre os 7 dias anteriores', function () {
        // 2026-12-07 é segunda-feira
        $a = agendamento(Frequencia::Semanal, dow: 1);

        expect(intervalo(Vencimento::vencido($a, em('2026-12-07 08:00'))))->toBe('2026-11-30..2026-12-06');
    });

    it('na terça ainda vale o disparo de segunda; na quarta já não (passou de 24h)', function () {
        $a = agendamento(Frequencia::Semanal, dow: 1);

        expect(Vencimento::vencido($a, em('2026-12-08 07:00')))->not->toBeNull()
            ->and(Vencimento::vencido($a, em('2026-12-08 09:00')))->toBeNull();
    });

    it('respeita o dia da semana escolhido (domingo = 7)', function () {
        $a = agendamento(Frequencia::Semanal, dow: 7);

        // domingo 2026-12-06 08:00 => semana 29/11 a 05/12
        expect(intervalo(Vencimento::vencido($a, em('2026-12-06 08:30'))))->toBe('2026-11-29..2026-12-05')
            ->and(Vencimento::vencido($a, em('2026-12-09 08:30')))->toBeNull();
    });
});

describe('mensal', function () {
    it('vence no dia 1 e cobre o mês anterior inteiro (virada de ano)', function () {
        $a = agendamento(Frequencia::Mensal, dom: 1);

        expect(intervalo(Vencimento::vencido($a, em('2027-01-01 08:00'))))->toBe('2026-12-01..2026-12-31');
    });

    it('usa o último dia quando o mês é curto (dia 31 em fevereiro)', function () {
        $a = agendamento(Frequencia::Mensal, dom: 31);

        // fevereiro/2027 tem 28 dias (domingo 28/02)
        expect(intervalo(Vencimento::vencido($a, em('2027-02-28 08:00'))))->toBe('2027-01-28..2027-02-27')
            ->and(intervalo(Vencimento::vencido($a, em('2027-03-31 08:00'))))->toBe('2027-02-28..2027-03-30');
    });

    it('no dia 15 cobre de 15 a 14', function () {
        $a = agendamento(Frequencia::Mensal, dom: 15);

        expect(intervalo(Vencimento::vencido($a, em('2026-12-15 08:00'))))->toBe('2026-11-15..2026-12-14');
    });

    it('antes do dia agendado, o disparo anterior (mês passado) já passou de 24h', function () {
        expect(Vencimento::vencido(agendamento(Frequencia::Mensal, dom: 15), em('2026-12-10 08:00')))->toBeNull();
    });
});

describe('fuso horário', function () {
    it('a mesma hora UTC cai em momentos diferentes conforme o fuso do agendamento', function () {
        $utc = CarbonImmutable::parse('2026-12-07 11:00:00', 'UTC'); // 08:00 em São Paulo, 20:00 em Tóquio

        $sp = Vencimento::ultimoDisparo(agendamento(Frequencia::Diaria, 8, 'America/Sao_Paulo'), $utc->setTimezone('America/Sao_Paulo'));
        $tokyo = Vencimento::ultimoDisparo(agendamento(Frequencia::Diaria, 8, 'Asia/Tokyo'), $utc->setTimezone('Asia/Tokyo'));

        expect($sp->utc()->format('Y-m-d H:i'))->toBe('2026-12-07 11:00')
            ->and($tokyo->utc()->format('Y-m-d H:i'))->toBe('2026-12-06 23:00');
    });

    it('a virada do mês depende do fuso: Tóquio já está em janeiro, São Paulo ainda em dezembro', function () {
        $agora = CarbonImmutable::parse('2026-12-31 23:30:00', 'UTC');

        $tokyo = agendamento(Frequencia::Mensal, 8, 'Asia/Tokyo', dom: 1);
        $sp = agendamento(Frequencia::Mensal, 8, 'America/Sao_Paulo', dom: 1);

        // Tóquio: 01/01/2027 08:30 => acabou de vencer, relatório de dezembro
        expect(intervalo(Vencimento::vencido($tokyo, $agora)))->toBe('2026-12-01..2026-12-31')
            // São Paulo: 31/12 20:30 => o último dia 1º foi 01/12 (há 30 dias): nada vence
            ->and(Vencimento::vencido($sp, $agora))->toBeNull();
    });

    it('a hora é a do fuso do agendamento, não a do servidor', function () {
        $a = agendamento(Frequencia::Diaria, 8, 'America/Sao_Paulo');

        // 10:59 UTC = 07:59 em SP: o disparo de hoje ainda não chegou (vale o de ontem).
        expect(intervalo(Vencimento::vencido($a, CarbonImmutable::parse('2026-12-07 10:59', 'UTC'))))->toBe('2026-12-05..2026-12-05')
            ->and(intervalo(Vencimento::vencido($a, CarbonImmutable::parse('2026-12-07 11:00', 'UTC'))))->toBe('2026-12-06..2026-12-06');
    });
});

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

use Callcocam\Visitas\Support\Periodo;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Calcula se um relatório venceu "agora" e qual período ele cobre.
 *
 * O disparo é a ocorrência mais recente do dia/hora agendados, no fuso do
 * agendamento. Ele vale por até 24 horas (se o agendador ficar fora do ar um
 * pouco, o envio sai quando voltar), e nunca antes da criação do agendamento.
 * O período coberto termina no dia anterior ao disparo:
 *
 * - diária: o dia anterior;
 * - semanal: os 7 dias anteriores;
 * - mensal: do mesmo dia do mês anterior até o dia anterior ao disparo.
 *
 * Os dias do período são os dias gravados pela aplicação (fuso do app).
 */
final class Vencimento
{
    private const TOLERANCIA_MINUTOS = 24 * 60;

    /**
     * @return array{periodo: Periodo, disparo: CarbonImmutable}|null
     */
    public static function vencido(Agendamento $agendamento, CarbonInterface $agora): ?array
    {
        $local = CarbonImmutable::instance($agora)->setTimezone($agendamento->fuso);
        $disparo = self::ultimoDisparo($agendamento, $local);

        if ($disparo > $local || $disparo->diffInMinutes($local) >= self::TOLERANCIA_MINUTOS) {
            return null;
        }

        if ($agendamento->criadoEm !== null && $disparo < $agendamento->criadoEm) {
            return null;
        }

        return ['periodo' => self::periodoDoDisparo($agendamento->frequencia, $disparo), 'disparo' => $disparo];
    }

    public static function ultimoDisparo(Agendamento $a, CarbonImmutable $local): CarbonImmutable
    {
        $hoje = $local->startOfDay();

        switch ($a->frequencia) {
            case Frequencia::Diaria:
                $disparo = $hoje->setTime($a->hora, 0);

                return $disparo > $local ? $disparo->subDay() : $disparo;

            case Frequencia::Semanal:
                $recuo = ($local->dayOfWeekIso - $a->diaDaSemana + 7) % 7;
                $disparo = $hoje->subDays($recuo)->setTime($a->hora, 0);

                return $disparo > $local ? $disparo->subWeek() : $disparo;

            case Frequencia::Mensal:
                $disparo = self::diaDoMes($local, $a->diaDoMes)->setTime($a->hora, 0);

                return $disparo > $local
                    ? self::diaDoMes($local->startOfMonth()->subMonthNoOverflow(), $a->diaDoMes)->setTime($a->hora, 0)
                    : $disparo;
        }
    }

    public static function periodoDoDisparo(Frequencia $frequencia, CarbonImmutable $disparo): Periodo
    {
        $dia = $disparo->startOfDay();
        $fim = $dia->subDay();

        return match ($frequencia) {
            Frequencia::Diaria => new Periodo($fim, $fim),
            Frequencia::Semanal => new Periodo($fim->subDays(6), $fim),
            Frequencia::Mensal => new Periodo($dia->subMonthNoOverflow(), $fim),
        };
    }

    /** O dia pedido no mês de $referencia; meses curtos usam o último dia. */
    private static function diaDoMes(CarbonImmutable $referencia, int $dia): CarbonImmutable
    {
        $inicio = $referencia->startOfMonth();

        return $inicio->addDays(min($dia, $inicio->daysInMonth) - 1);
    }
}

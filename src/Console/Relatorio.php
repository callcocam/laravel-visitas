<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Agregador;
use Callcocam\Visitas\Mail\RelatorioDeVisitas;
use Callcocam\Visitas\Relatorios\Destinatarios;
use Callcocam\Visitas\Relatorios\FonteDeAgendamentos;
use Callcocam\Visitas\Relatorios\Frequencia;
use Callcocam\Visitas\Support\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

final class Relatorio extends Command
{
    protected $signature = 'visitas:relatorio
        {--site= : site_key; vazio = todos os sites}
        {--periodo=semanal : diario, semanal, mensal ou um número de dias; termina ontem}
        {--para= : E-mail(s) de destino, separados por vírgula}
        {--agora : Envia na hora, sem passar pela fila}';

    protected $description = 'Envia um relatório de visitas agora, para testar ou reenviar (não registra o período como enviado)';

    public function handle(FonteDeAgendamentos $fonte, Agregador $agregador): int
    {
        $emails = Destinatarios::normalizar((string) $this->option('para'), $fonte->maxDestinatarios());

        if ($emails['invalidos'] !== [] || $emails['excedentes'] !== []) {
            $this->error('E-mail(s) inválido(s) ou acima do limite de '.$fonte->maxDestinatarios().': '.implode(', ', [...$emails['invalidos'], ...$emails['excedentes']]));

            return self::FAILURE;
        }

        if ($emails['validos'] === []) {
            $this->error('Informe o destino com --para=email@exemplo.com.');

            return self::FAILURE;
        }

        $ontem = CarbonImmutable::instance(now())->startOfDay()->subDay();
        $opcao = strtolower((string) $this->option('periodo'));

        if (ctype_digit($opcao) && (int) $opcao > 0) {
            $frequencia = null;
            $periodo = new Periodo($ontem->subDays((int) $opcao - 1), $ontem);
        } else {
            try {
                $frequencia = Frequencia::interpretar($opcao === 'dia' ? 'diaria' : $opcao);
            } catch (\InvalidArgumentException $e) {
                $this->error('Período inválido. Use diario, semanal, mensal ou um número de dias.');

                return self::FAILURE;
            }

            $periodo = match ($frequencia) {
                Frequencia::Diaria => new Periodo($ontem, $ontem),
                Frequencia::Semanal => new Periodo($ontem->subDays(6), $ontem),
                Frequencia::Mensal => new Periodo($ontem->addDay()->subMonthNoOverflow(), $ontem),
            };
        }

        $site = trim((string) $this->option('site'));
        $agregador->agregar(limpar: false);

        foreach ($emails['validos'] as $email) {
            $mailable = new RelatorioDeVisitas(
                'Relatório manual',
                $site === '' ? null : $site,
                $periodo->inicio->format('Y-m-d'),
                $periodo->fim->format('Y-m-d'),
                $frequencia?->value,
            );

            $this->option('agora') ? Mail::to($email)->sendNow($mailable) : Mail::to($email)->send($mailable);
        }

        $this->info(sprintf('Relatório de %s a %s %s para %d destinatário(s).', $periodo->inicio->format('d/m/Y'), $periodo->fim->format('d/m/Y'), $this->option('agora') ? 'enviado' : 'enfileirado', count($emails['validos'])));

        return self::SUCCESS;
    }
}

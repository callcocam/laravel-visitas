<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Models\VisitaRelatorio;
use Callcocam\Visitas\Relatorios\Destinatarios;
use Callcocam\Visitas\Relatorios\FonteDeAgendamentos;
use Callcocam\Visitas\Relatorios\Frequencia;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class RelatorioAgendar extends Command
{
    protected $signature = 'visitas:relatorio-agendar
        {nome : Nome do agendamento (único)}
        {--site= : site_key; vazio = todos os sites}
        {--frequencia=semanal : diaria, semanal ou mensal}
        {--dia-da-semana= : 1 (segunda) a 7 (domingo), para semanal (padrão 1)}
        {--dia-do-mes= : 1 a 31, para mensal (padrão 1)}
        {--hora=8 : Hora do envio, 0 a 23}
        {--fuso=America/Sao_Paulo : Fuso horário}
        {--para=* : E-mail do destinatário (repita a opção ou separe por vírgula)}
        {--inativo : Cria o agendamento desativado}';

    protected $description = 'Agenda um relatório de visitas por e-mail (guardado no banco)';

    public function handle(FonteDeAgendamentos $fonte): int
    {
        $nome = trim((string) $this->argument('nome'));

        try {
            $frequencia = Frequencia::interpretar((string) $this->option('frequencia'));
            $hora = $this->inteiro('hora', 8, 0, 23);
            $diaDaSemana = $this->inteiro('dia-da-semana', 1, 1, 7);
            $diaDoMes = $this->inteiro('dia-do-mes', 1, 1, 31);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $fuso = (string) $this->option('fuso');

        if (! in_array($fuso, timezone_identifiers_list(), true)) {
            $this->error("Fuso horário inválido: {$fuso}.");

            return self::FAILURE;
        }

        if ($nome === '' || mb_strlen($nome) > 100) {
            $this->error('Informe um nome de até 100 caracteres.');

            return self::FAILURE;
        }

        if (VisitaRelatorio::query()->where('nome', $nome)->exists()) {
            $this->error("Já existe um agendamento chamado \"{$nome}\".");

            return self::FAILURE;
        }

        /** @var list<string> $informados */
        $informados = (array) $this->option('para');
        $emails = Destinatarios::normalizar($informados, $fonte->maxDestinatarios());

        if ($emails['invalidos'] !== []) {
            $this->error('E-mail(s) inválido(s): '.implode(', ', $emails['invalidos']));

            return self::FAILURE;
        }

        if ($emails['excedentes'] !== []) {
            $this->error('Máximo de '.$fonte->maxDestinatarios().' destinatários por agendamento (visitas.relatorios.max_destinatarios). Excedem: '.implode(', ', $emails['excedentes']));

            return self::FAILURE;
        }

        if ($emails['validos'] === []) {
            $this->error('Informe ao menos um destinatário com --para=email@exemplo.com.');

            return self::FAILURE;
        }

        $site = trim((string) $this->option('site'));

        $relatorio = VisitaRelatorio::query()->create([
            'nome' => $nome,
            'site_key' => $site === '' ? null : $site,
            'frequencia' => $frequencia->value,
            'dia_da_semana' => $diaDaSemana,
            'dia_do_mes' => $diaDoMes,
            'hora' => $hora,
            'fuso' => $fuso,
            'ativo' => ! $this->option('inativo'),
            'criado_em' => now()->format('Y-m-d H:i:s'),
        ]);

        foreach ($emails['validos'] as $email) {
            $relatorio->destinatarios()->create(['email' => $email, 'token' => Str::random(40)]);
        }

        $this->info(sprintf('Relatório "%s" agendado (%s, %02d:00, %s) para %d destinatário(s). ID: %s', $nome, $frequencia->value, $hora, $fuso, count($emails['validos']), $relatorio->id));
        $this->line('Lembre-se de agendar: Schedule::command(\'visitas:relatorio-enviar\')->hourly();');

        return self::SUCCESS;
    }

    private function inteiro(string $opcao, int $padrao, int $min, int $max): int
    {
        $valor = $this->option($opcao);

        if ($valor === null || $valor === '') {
            return $padrao;
        }

        if (! is_numeric($valor) || (int) $valor < $min || (int) $valor > $max) {
            throw new InvalidArgumentException("--{$opcao} deve ser um número de {$min} a {$max}.");
        }

        return (int) $valor;
    }
}

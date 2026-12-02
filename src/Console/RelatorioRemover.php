<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Models\VisitaRelatorio;
use Illuminate\Console\Command;

final class RelatorioRemover extends Command
{
    protected $signature = 'visitas:relatorio-remover
        {agendamento : ID ou nome do agendamento}
        {--para=* : Remove só estes e-mails, mantendo o agendamento}
        {--force : Não pede confirmação}';

    protected $description = 'Remove um relatório agendado no banco (ou só alguns destinatários dele)';

    public function handle(): int
    {
        $chave = (string) $this->argument('agendamento');

        $relatorio = VisitaRelatorio::query()->where('id', $chave)->orWhere('nome', $chave)->first();

        if ($relatorio === null) {
            $this->error("Nenhum agendamento do banco com ID ou nome \"{$chave}\". (Agendamentos da config se removem em config/visitas.php.)");

            return self::FAILURE;
        }

        /** @var list<string> $emails */
        $emails = array_values(array_filter(array_map(
            fn (string $e): string => strtolower(trim($e)),
            (array) preg_split('/[\s,;]+/', implode(',', (array) $this->option('para')), -1, PREG_SPLIT_NO_EMPTY),
        )));

        if ($emails !== []) {
            $removidos = $relatorio->destinatarios()->whereIn('email', $emails)->delete();
            $this->info("{$removidos} destinatário(s) removido(s) de \"{$relatorio->nome}\".");

            return $removidos > 0 ? self::SUCCESS : self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Remover o agendamento \"{$relatorio->nome}\" e seus destinatários?")) {
            $this->line('Nada foi removido.');

            return self::SUCCESS;
        }

        $nome = $relatorio->nome;
        $relatorio->delete();
        $this->info("Agendamento \"{$nome}\" removido.");

        return self::SUCCESS;
    }
}

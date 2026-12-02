<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Models\VisitaRelatorioEnvio;
use Callcocam\Visitas\Relatorios\Agendamento;
use Callcocam\Visitas\Relatorios\FonteDeAgendamentos;
use Callcocam\Visitas\Relatorios\Frequencia;
use Illuminate\Console\Command;

final class RelatorioListar extends Command
{
    protected $signature = 'visitas:relatorio-listar
        {--emails : Mostra também os e-mails dos destinatários}';

    protected $description = 'Lista os relatórios agendados (config e banco)';

    public function handle(FonteDeAgendamentos $fonte): int
    {
        $agendamentos = $fonte->todos();

        if ($agendamentos === []) {
            $this->line('Nenhum relatório agendado. Use visitas:relatorio-agendar ou visitas.relatorios.agendamentos.');

            return self::SUCCESS;
        }

        $linhas = [];

        foreach ($agendamentos as $a) {
            $ultimo = VisitaRelatorioEnvio::query()->where('chave', $a->chave)->max('periodo_fim');

            $linhas[] = [
                $a->origem,
                $a->origem === 'banco' ? substr($a->chave, 6) : '—',
                $a->nome,
                $a->site ?? 'todos',
                $this->descricao($a),
                $this->destinatarios($a),
                $a->ativo ? 'sim' : 'não',
                $ultimo === null ? 'nunca' : 'até '.date('d/m/Y', (int) strtotime((string) $ultimo)),
            ];
        }

        $this->table(['Origem', 'ID', 'Nome', 'Site', 'Quando', 'Destinatários', 'Ativo', 'Último envio'], $linhas);

        return self::SUCCESS;
    }

    private function descricao(Agendamento $a): string
    {
        $hora = sprintf('%02d:00 %s', $a->hora, $a->fuso);

        return match ($a->frequencia) {
            Frequencia::Diaria => "todo dia, {$hora}",
            Frequencia::Semanal => ['', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo'][$a->diaDaSemana].", {$hora}",
            Frequencia::Mensal => "dia {$a->diaDoMes}, {$hora}",
        };
    }

    private function destinatarios(Agendamento $a): string
    {
        return $this->option('emails')
            ? implode(', ', array_column($a->destinatarios, 'email'))
            : (string) count($a->destinatarios);
    }
}

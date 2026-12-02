<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Relatorios\Enviador;
use Illuminate\Console\Command;

final class RelatorioEnviar extends Command
{
    protected $signature = 'visitas:relatorio-enviar';

    protected $description = 'Envia (pela fila) os relatórios de visitas que venceram agora; agende de hora em hora';

    public function handle(Enviador $enviador): int
    {
        $enviados = $enviador->enviarVencidos();

        foreach ($enviados as $e) {
            $this->line(sprintf('%s: %s para %d destinatário(s).', $e['nome'], $e['periodo'], $e['destinatarios']));
        }

        if ($enviados === []) {
            $this->line('Nenhum relatório vencido neste momento.');
        }

        return self::SUCCESS;
    }
}

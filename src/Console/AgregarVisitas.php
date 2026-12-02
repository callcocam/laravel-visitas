<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Agregador;
use Illuminate\Console\Command;

final class AgregarVisitas extends Command
{
    protected $signature = 'visitas:agregar
        {--reter= : Dias de visitas brutas a manter (padrão: visitas.retencao_dias)}
        {--sem-limpeza : Só soma, sem apagar as visitas brutas antigas}';

    protected $description = 'Soma as visitas brutas em contagens diárias e apaga as brutas antigas';

    public function handle(Agregador $agregador): int
    {
        $reter = $this->option('reter');

        $resultado = $agregador->agregar(
            $reter === null || $reter === '' ? null : (int) $reter,
            ! $this->option('sem-limpeza'),
        );

        $this->info(sprintf(
            '%d dia(s) somado(s), %d linha(s) diária(s) gravada(s), %d visita(s) bruta(s) removida(s).',
            $resultado['dias'],
            $resultado['linhas'],
            $resultado['removidas'],
        ));

        return self::SUCCESS;
    }
}

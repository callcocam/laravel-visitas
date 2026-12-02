<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Estatisticas;
use Callcocam\Visitas\Support\EstadosBr;
use Callcocam\Visitas\Support\Paises;
use Callcocam\Visitas\Support\Periodo;
use Illuminate\Console\Command;

final class ResumoVisitas extends Command
{
    protected $signature = 'visitas:resumo
        {--dias=7 : Quantidade de dias, contando hoje}
        {--site= : Restringe a um site (site_key); vazio = todos}
        {--limite=10 : Linhas por ranking}';

    protected $description = 'Mostra visitas, páginas mais vistas, origens e dispositivos do período';

    public function handle(Estatisticas $estatisticas): int
    {
        $dias = max(1, (int) $this->option('dias'));
        $limite = max(1, (int) $this->option('limite'));
        $site = $this->option('site');
        $site = is_string($site) && $site !== '' ? $site : null;

        $stats = $estatisticas->doSite($site);
        $periodo = Periodo::ultimosDias($dias);

        $this->line(sprintf(
            'Visitas de %s a %s (%d dia%s) — site: %s',
            $periodo->inicio->format('d/m/Y'),
            $periodo->fim->format('d/m/Y'),
            $dias,
            $dias === 1 ? '' : 's',
            $site ?? 'todos',
        ));
        $this->line('Dados até a última execução de visitas:agregar.');
        $this->newLine();

        $comparacao = $stats->comparar($periodo);

        $this->table(
            ['', 'Período', 'Anterior', 'Variação'],
            [
                ['Visualizações', $this->numero($comparacao['atual']['visualizacoes']), $this->numero($comparacao['anterior']['visualizacoes']), $this->variacao($comparacao['variacao']['visualizacoes'])],
                ['Visitantes únicos*', $this->numero($comparacao['atual']['visitantes']), $this->numero($comparacao['anterior']['visitantes']), $this->variacao($comparacao['variacao']['visitantes'])],
            ],
        );
        $this->line('* únicos por dia, somados no período.');

        $this->secao('Páginas mais vistas', ['Página', 'Visualizações', 'Visitantes'], array_map(
            fn (array $l): array => [$l['caminho'], $this->numero($l['visualizacoes']), $this->numero($l['visitantes'])],
            $stats->paginasMaisVistas($periodo, $limite),
        ));

        $this->secao('Origens', ['Origem', 'Visualizações', 'Visitantes'], array_map(
            fn (array $l): array => [$l['origem'], $this->numero($l['visualizacoes']), $this->numero($l['visitantes'])],
            $stats->origens($periodo, $limite),
        ));

        $this->secao('Dispositivos', ['Dispositivo', 'Visualizações', 'Visitantes'], array_map(
            fn (array $l): array => [$l['dispositivo'], $this->numero($l['visualizacoes']), $this->numero($l['visitantes'])],
            $stats->dispositivos($periodo),
        ));

        $this->secao('Países', ['País', 'Visualizações', 'Visitantes'], array_map(
            fn (array $l): array => [Paises::nome($l['pais']), $this->numero($l['visualizacoes']), $this->numero($l['visitantes'])],
            $stats->paises($periodo, $limite),
        ));

        $this->secao('Estados do Brasil', ['Estado', 'Visualizações', 'Visitantes'], array_map(
            fn (array $l): array => [$l['regiao'] === 'desconhecido' ? 'Desconhecido' : $l['regiao'].' — '.EstadosBr::nome($l['regiao']), $this->numero($l['visualizacoes']), $this->numero($l['visitantes'])],
            $stats->estados($periodo, $limite),
        ));

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $cabecalho
     * @param  list<list<string>>  $linhas
     */
    private function secao(string $titulo, array $cabecalho, array $linhas): void
    {
        $this->newLine();
        $this->line("<options=bold>{$titulo}</>");

        if ($linhas === []) {
            $this->line('  Sem dados no período.');

            return;
        }

        $this->table($cabecalho, $linhas);
    }

    private function numero(int $valor): string
    {
        return number_format($valor, 0, ',', '.');
    }

    private function variacao(?float $valor): string
    {
        if ($valor === null) {
            return '—';
        }

        return ($valor > 0 ? '+' : '').number_format($valor, 1, ',', '.').'%';
    }
}

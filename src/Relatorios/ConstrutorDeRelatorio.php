<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

use Callcocam\Visitas\Estatisticas;
use Callcocam\Visitas\Support\EstadosBr;
use Callcocam\Visitas\Support\Paises;
use Callcocam\Visitas\Support\Periodo;

/**
 * Monta os números do e-mail. Só agregados: nada que identifique um visitante.
 *
 * @phpstan-type Linha array{nome: string, visualizacoes: int, visitantes: int}
 * @phpstan-type DadosRelatorio array{
 *     vazio: bool,
 *     visualizacoes: int,
 *     visitantes: int,
 *     variacao_visualizacoes: string,
 *     variacao_visitantes: string,
 *     anterior_visualizacoes: int,
 *     anterior_visitantes: int,
 *     paginas: list<Linha>,
 *     origens: list<Linha>,
 *     paises: list<Linha>,
 *     estados: list<Linha>,
 *     dispositivos: list<Linha>,
 * }
 */
final class ConstrutorDeRelatorio
{
    public function __construct(private readonly Estatisticas $estatisticas) {}

    /**
     * @return DadosRelatorio
     */
    public function construir(?string $site, Periodo $periodo, int $limite = 5): array
    {
        $stats = $this->estatisticas->doSite($site);
        $comparacao = $stats->comparar($periodo);

        return [
            'vazio' => $comparacao['atual']['visualizacoes'] === 0,
            'visualizacoes' => $comparacao['atual']['visualizacoes'],
            'visitantes' => $comparacao['atual']['visitantes'],
            'variacao_visualizacoes' => self::seta($comparacao['variacao']['visualizacoes']),
            'variacao_visitantes' => self::seta($comparacao['variacao']['visitantes']),
            'anterior_visualizacoes' => $comparacao['anterior']['visualizacoes'],
            'anterior_visitantes' => $comparacao['anterior']['visitantes'],
            'paginas' => array_map(fn (array $l): array => ['nome' => $l['caminho']] + $this->numeros($l), $stats->paginasMaisVistas($periodo, $limite)),
            'origens' => array_map(fn (array $l): array => ['nome' => $l['origem']] + $this->numeros($l), $stats->origens($periodo, $limite)),
            'paises' => array_map(fn (array $l): array => ['nome' => Paises::nome($l['pais'])] + $this->numeros($l), $stats->paises($periodo, $limite)),
            'estados' => array_map(fn (array $l): array => [
                'nome' => $l['regiao'] === 'desconhecido' ? 'Desconhecido' : $l['regiao'].' — '.EstadosBr::nome($l['regiao']),
            ] + $this->numeros($l), $stats->estados($periodo, $limite)),
            'dispositivos' => array_map(fn (array $l): array => ['nome' => ucfirst($l['dispositivo'])] + $this->numeros($l), $stats->dispositivos($periodo)),
        ];
    }

    /** "▲ 12,5%", "▼ 3,0%", "= 0,0%" ou "—" quando o período anterior foi zero. */
    public static function seta(?float $variacao): string
    {
        if ($variacao === null) {
            return '— (sem dados no período anterior)';
        }

        $texto = number_format(abs($variacao), 1, ',', '.').'%';

        return match (true) {
            $variacao > 0 => '▲ '.$texto,
            $variacao < 0 => '▼ '.$texto,
            default => '= '.$texto,
        };
    }

    /**
     * @param  array<string, mixed>  $linha
     * @return array{visualizacoes: int, visitantes: int}
     */
    private function numeros(array $linha): array
    {
        return ['visualizacoes' => (int) $linha['visualizacoes'], 'visitantes' => (int) $linha['visitantes']];
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Facades;

use Callcocam\Visitas\Estatisticas;
use Closure;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void resolverSiteUsando(Closure $resolvedor)
 * @method static void sitesPermitidosUsando(Closure $resolvedor)
 * @method static Estatisticas site(?string $site)
 * @method static Estatisticas estatisticas()
 * @method static array{visualizacoes: int, visitantes: int} resumo(\Callcocam\Visitas\Support\Periodo|int $periodo = 7)
 * @method static list<array{dia: string, visualizacoes: int, visitantes: int}> porDia(\Callcocam\Visitas\Support\Periodo|int $periodo = 7)
 * @method static list<array{caminho: string, visualizacoes: int, visitantes: int}> paginasMaisVistas(\Callcocam\Visitas\Support\Periodo|int $periodo = 7, int $limite = 10)
 * @method static list<array{origem: string, visualizacoes: int, visitantes: int}> origens(\Callcocam\Visitas\Support\Periodo|int $periodo = 7, int $limite = 10)
 * @method static list<array{dispositivo: string, visualizacoes: int, visitantes: int}> dispositivos(\Callcocam\Visitas\Support\Periodo|int $periodo = 7)
 * @method static list<array{pais: string, visualizacoes: int, visitantes: int}> paises(\Callcocam\Visitas\Support\Periodo|int $periodo = 7, int $limite = 10)
 * @method static list<array{regiao: string, visualizacoes: int, visitantes: int}> regioes(\Callcocam\Visitas\Support\Periodo|int $periodo = 7, string $pais = 'BR', int $limite = 30)
 * @method static list<array{regiao: string, visualizacoes: int, visitantes: int}> estados(\Callcocam\Visitas\Support\Periodo|int $periodo = 7, int $limite = 30)
 * @method static list<array{cidade: string, visualizacoes: int, visitantes: int}> cidades(\Callcocam\Visitas\Support\Periodo|int $periodo = 7, string $pais = 'BR', int $limite = 30)
 * @method static array{atual: array{visualizacoes: int, visitantes: int}, anterior: array{visualizacoes: int, visitantes: int}, variacao: array{visualizacoes: float|null, visitantes: float|null}} comparar(\Callcocam\Visitas\Support\Periodo|int $periodo = 7)
 *
 * @see \Callcocam\Visitas\Visitas
 */
class Visitas extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Callcocam\Visitas\Visitas::class;
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Models;

/**
 * Contagem diária por site, página, origem, dispositivo e país.
 *
 * @property string $id
 * @property string $dia
 * @property string $site_key
 * @property string $caminho
 * @property string $origem
 * @property string $dispositivo
 * @property string $pais
 * @property int $visualizacoes
 * @property int $visitantes_unicos
 */
class VisitaDiaria extends ModeloVisitas
{
    protected $table = 'visitas_diarias';
}

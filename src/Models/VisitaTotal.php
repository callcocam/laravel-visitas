<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Models;

/**
 * Total do dia por site (visitantes únicos do dia inteiro).
 *
 * @property string $id
 * @property string $dia
 * @property string $site_key
 * @property int $visualizacoes
 * @property int $visitantes_unicos
 */
class VisitaTotal extends ModeloVisitas
{
    protected $table = 'visitas_totais';
}

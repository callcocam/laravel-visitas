<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Models;

/**
 * Visita bruta (uma linha por visualização de página).
 *
 * @property string $id
 * @property string $site_key
 * @property string $dia
 * @property string $caminho
 * @property string|null $origem
 * @property string $dispositivo
 * @property string|null $pais
 * @property string $visitante
 */
class Visita extends ModeloVisitas
{
    protected $table = 'visitas';
}

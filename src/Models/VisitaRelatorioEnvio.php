<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Models;

/**
 * Registro de que um período de um agendamento já foi enviado.
 *
 * @property string $id
 * @property string $chave
 * @property string $periodo_inicio
 * @property string $periodo_fim
 * @property int $destinatarios
 * @property string $enviado_em
 */
class VisitaRelatorioEnvio extends ModeloVisitas
{
    protected $table = 'visitas_relatorio_envios';
}

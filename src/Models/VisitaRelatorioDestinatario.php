<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $relatorio_id
 * @property string $email
 * @property string $token
 */
class VisitaRelatorioDestinatario extends ModeloVisitas
{
    protected $table = 'visitas_relatorio_destinatarios';

    /** @return BelongsTo<VisitaRelatorio, $this> */
    public function relatorio(): BelongsTo
    {
        return $this->belongsTo(VisitaRelatorio::class, 'relatorio_id');
    }
}

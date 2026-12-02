<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Agendamento de relatório por e-mail guardado no banco.
 *
 * @property string $id
 * @property string $nome
 * @property string|null $site_key
 * @property string $frequencia
 * @property int $dia_da_semana
 * @property int $dia_do_mes
 * @property int $hora
 * @property string $fuso
 * @property bool $ativo
 * @property string $criado_em
 */
class VisitaRelatorio extends ModeloVisitas
{
    protected $table = 'visitas_relatorios';

    protected static function booted(): void
    {
        // Além do ON DELETE CASCADE do banco: nem todo driver/ambiente impõe chave estrangeira.
        static::deleting(fn (self $relatorio) => $relatorio->destinatarios()->delete());
    }

    protected function casts(): array
    {
        return ['ativo' => 'boolean'];
    }

    /** @return HasMany<VisitaRelatorioDestinatario, $this> */
    public function destinatarios(): HasMany
    {
        return $this->hasMany(VisitaRelatorioDestinatario::class, 'relatorio_id');
    }
}

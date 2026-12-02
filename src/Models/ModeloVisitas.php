<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Base dos modelos do pacote: ULID como chave, sem timestamps automáticos e
 * conexão configurável em `visitas.conexao`.
 */
abstract class ModeloVisitas extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $guarded = [];

    public function getConnectionName(): ?string
    {
        /** @var string|null $conexao */
        $conexao = config('visitas.conexao');

        return $conexao ?: parent::getConnectionName();
    }
}

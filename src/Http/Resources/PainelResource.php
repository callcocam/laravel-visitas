<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Formato JSON do painel: `{ "data": DadosPainel }`. O mesmo contrato dos
 * tipos TypeScript em resources/js/visitas/shared/types.ts.
 *
 * @property array<string, mixed> $resource
 */
final class PainelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}

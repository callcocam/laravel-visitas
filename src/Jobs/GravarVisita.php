<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Jobs;

use Callcocam\Visitas\Models\Visita;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Grava uma visita já montada. O payload não tem IP nem User-Agent: só o hash
 * do visitante e os dados agregáveis.
 *
 * @phpstan-import-type DadosVisita from \Callcocam\Visitas\Support\Registrador
 */
final class GravarVisita implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /**
     * @param  DadosVisita  $dados
     */
    public function __construct(public readonly array $dados) {}

    public function handle(): void
    {
        Visita::query()->create($this->dados);
    }
}

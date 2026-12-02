<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Controllers;

use Callcocam\Visitas\Http\Requests\PainelRequest;
use Callcocam\Visitas\Http\Resources\PainelResource;
use Callcocam\Visitas\Painel\PainelDados;

/**
 * GET {visitas.painel.api.prefixo}/dados — nome da rota: visitas.api.dados.
 */
final class DadosController
{
    public function __invoke(PainelRequest $request, PainelDados $painel): PainelResource
    {
        return new PainelResource($painel->obter($request->filtros()));
    }
}

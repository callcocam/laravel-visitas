<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Requests;

/**
 * Mesmos parâmetros do painel, mas a API sempre responde JSON (422 em vez de redirecionar).
 */
final class PainelApiRequest extends PainelRequest
{
    public function expectsJson(): bool
    {
        return true;
    }

    public function wantsJson(): bool
    {
        return true;
    }
}

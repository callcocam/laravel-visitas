<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Callcocam\Visitas\Painel\Filtros;
use Callcocam\Visitas\Painel\PainelDados;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * Base dos blocos Blade: busca no PainelDados só o que o bloco precisa (ou usa
 * `$dados` já carregados pelo painel completo, sem nova consulta).
 *
 * Uso solto:  <x-visitas::resumo periodo="30" />
 */
abstract class Bloco extends Component
{
    public bool $semAcesso = false;

    public ?string $erro = null;

    /** @var array<string, mixed> */
    public array $dados = [];

    /**
     * @param  array<string, mixed>|null  $dados  dados já carregados (o painel completo repassa)
     */
    public function __construct(
        public ?string $periodo = null,
        public ?string $inicio = null,
        public ?string $fim = null,
        public ?string $site = null,
        public ?int $limite = null,
        ?array $dados = null,
    ) {
        $painel = app(PainelDados::class);

        try {
            $this->dados = $dados ?? $painel->obter(Filtros::deArray([
                'periodo' => $periodo ?? $painel->periodoPadrao(),
                'inicio' => $inicio,
                'fim' => $fim,
                'site' => $site,
                'blocos' => implode(',', $this->blocos()),
            ]));
        } catch (AuthorizationException) {
            $this->semAcesso = true;
        } catch (InvalidArgumentException $e) {
            $this->erro = $e->getMessage();
        }

        $this->limite ??= $painel->limite();
    }

    /**
     * @return list<string>
     */
    abstract protected function blocos(): array;

    /**
     * @param  list<array<string, mixed>>  $itens
     * @return list<array<string, mixed>>
     */
    public function recortar(array $itens): array
    {
        return array_slice($itens, 0, $this->limite ?? 10);
    }
}

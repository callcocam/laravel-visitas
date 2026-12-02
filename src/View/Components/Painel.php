<?php

declare(strict_types=1);

namespace Callcocam\Visitas\View\Components;

use Callcocam\Visitas\Painel\Filtros;
use Callcocam\Visitas\Painel\PainelDados;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * O painel completo em Blade: filtros + todos os blocos, numa única consulta.
 * `<x-visitas::painel />` (lê periodo, inicio, fim e site da query string).
 */
final class Painel extends Component
{
    public bool $semAcesso = false;

    public ?string $erro = null;

    /** @var array<string, mixed> */
    public array $dados = [];

    public Filtros $filtros;

    public function __construct(
        ?string $periodo = null,
        ?string $inicio = null,
        ?string $fim = null,
        ?string $site = null,
        public ?int $limite = null,
        public ?string $tipo = null,
        public ?int $atualizarACada = null,
    ) {
        $painel = app(PainelDados::class);
        $request = request();

        $parametros = [
            'periodo' => $periodo ?? $request->query('periodo', $painel->periodoPadrao()),
            'inicio' => $inicio ?? $request->query('inicio'),
            'fim' => $fim ?? $request->query('fim'),
            'site' => $site ?? $request->query('site'),
        ];

        try {
            $this->filtros = Filtros::deArray($parametros);
            $this->dados = $painel->obter($this->filtros);
        } catch (AuthorizationException) {
            $this->semAcesso = true;
        } catch (InvalidArgumentException $e) {
            $this->erro = $e->getMessage();
        }

        $this->filtros ??= new Filtros($painel->periodoPadrao());
        $this->limite ??= $painel->limite();
        $segundos = config('visitas.painel.atualizacao_segundos');
        $this->atualizarACada ??= is_numeric($segundos) && (int) $segundos > 0 ? (int) $segundos : null;
    }

    public function render(): View
    {
        return view('visitas::components.painel');
    }
}

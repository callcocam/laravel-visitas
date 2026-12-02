<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Livewire;

use Callcocam\Visitas\Painel\Filtros;
use Callcocam\Visitas\Painel\PainelDados;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * O painel completo em Livewire: `<livewire:visitas-painel />`.
 * Filtros reativos (período, datas, site) e polling opcional.
 */
class Painel extends Component
{
    #[Url(as: 'periodo')]
    public string $periodo = '';

    #[Url(as: 'inicio')]
    public ?string $inicio = null;

    #[Url(as: 'fim')]
    public ?string $fim = null;

    #[Url(as: 'site')]
    public ?string $site = null;

    public ?int $limite = null;

    public ?string $tipo = null;

    public ?int $atualizarACada = null;

    public function mount(PainelDados $painel): void
    {
        $this->periodo = $this->periodo !== '' ? $this->periodo : $painel->periodoPadrao();
        $segundos = config('visitas.painel.atualizacao_segundos');
        $this->atualizarACada ??= is_numeric($segundos) && (int) $segundos > 0 ? (int) $segundos : null;
    }

    public function escolherPeriodo(string $periodo): void
    {
        $this->periodo = $periodo;

        if ($periodo !== 'personalizado') {
            $this->inicio = $this->fim = null;
        }
    }

    public function render(PainelDados $painel): View
    {
        $semAcesso = false;
        $erro = null;
        $dados = [];
        $filtros = new Filtros($painel->periodoPadrao());

        try {
            $filtros = Filtros::deArray([
                'periodo' => $this->periodo,
                'inicio' => $this->inicio,
                'fim' => $this->fim,
                'site' => $this->site,
            ], $painel->periodoPadrao());
            $dados = $painel->obter($filtros);
        } catch (AuthorizationException) {
            $semAcesso = true;
        } catch (InvalidArgumentException $e) {
            $erro = $e->getMessage();
        }

        return view('visitas::livewire.painel', [
            'dados' => $dados,
            'filtros' => $filtros,
            'semAcesso' => $semAcesso,
            'erro' => $erro,
            'limite' => $this->limite ?? $painel->limite(),
            'tipo' => $this->tipo ?? (config('visitas.painel.grafico') === 'barras' ? 'barras' : 'linha'),
        ]);
    }
}

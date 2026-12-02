<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Widgets;

use Filament\Widgets\Widget;

/**
 * Base dos rankings (páginas, origens, países, estados, dispositivos): uma
 * tabela com barra proporcional. As subclasses só dizem o bloco e o título.
 */
abstract class RankingDeVisitas extends Widget
{
    use LeFiltrosDaPagina;

    protected string $view = 'visitas::filament.ranking';

    /** Bloco do PainelDados: paginas | origens | paises | estados | dispositivos. */
    abstract protected function bloco(): string;

    abstract protected function titulo(): string;

    abstract protected function coluna(): string;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $dados = $this->dadosDoPainel([$this->bloco()]);

        return [
            'titulo' => $this->titulo(),
            'coluna' => $this->coluna(),
            'itens' => $dados[$this->bloco()] ?? [],
            'semAcesso' => $dados === null,
        ];
    }
}

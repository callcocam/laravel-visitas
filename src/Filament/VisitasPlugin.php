<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament;

use Callcocam\Visitas\Filament\Pages\PainelDeVisitas;
use Callcocam\Visitas\Filament\Widgets\DispositivosDosVisitantes;
use Callcocam\Visitas\Filament\Widgets\EstadosDosVisitantes;
use Callcocam\Visitas\Filament\Widgets\GraficoDeVisitas;
use Callcocam\Visitas\Filament\Widgets\OrigensDoTrafego;
use Callcocam\Visitas\Filament\Widgets\PaginasMaisVistas;
use Callcocam\Visitas\Filament\Widgets\PaisesDosVisitantes;
use Callcocam\Visitas\Filament\Widgets\ResumoDeVisitas;
use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * Registra a página "Visitas" no painel Filament:
 *
 *     ->plugin(VisitasPlugin::make())
 *
 * Os widgets também funcionam soltos (veja o README): ResumoDeVisitas,
 * GraficoDeVisitas, PaginasMaisVistas, OrigensDoTrafego, PaisesDosVisitantes,
 * EstadosDosVisitantes e DispositivosDosVisitantes.
 */
final class VisitasPlugin implements Plugin
{
    /** @var list<class-string> */
    public const WIDGETS = [
        ResumoDeVisitas::class,
        GraficoDeVisitas::class,
        PaginasMaisVistas::class,
        OrigensDoTrafego::class,
        PaisesDosVisitantes::class,
        EstadosDosVisitantes::class,
        DispositivosDosVisitantes::class,
    ];

    private bool $pagina = true;

    public static function make(): static
    {
        return new self;
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(self::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'visitas';
    }

    /** Não registra a página; só os widgets ficam disponíveis. */
    public function semPagina(): static
    {
        $this->pagina = false;

        return $this;
    }

    public function register(Panel $panel): void
    {
        if ($this->pagina) {
            $panel->pages([PainelDeVisitas::class]);
        }

        // Sem registrar os widgets no Livewire, eles aparecem na página mas toda atualização
        // devolve 419 (componente não encontrado). `livewireComponents` registra sem pôr os
        // widgets no dashboard do painel.
        $panel->livewireComponents(self::WIDGETS);
    }

    public function boot(Panel $panel): void {}
}

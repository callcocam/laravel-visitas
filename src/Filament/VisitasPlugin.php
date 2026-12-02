<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament;

use Callcocam\Visitas\Filament\Pages\PainelDeVisitas;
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
    }

    public function boot(Panel $panel): void {}
}

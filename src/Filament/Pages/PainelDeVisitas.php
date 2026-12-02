<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Filament\Pages;

use BackedEnum;
use Callcocam\Visitas\Filament\Widgets\DispositivosDosVisitantes;
use Callcocam\Visitas\Filament\Widgets\EstadosDosVisitantes;
use Callcocam\Visitas\Filament\Widgets\GraficoDeVisitas;
use Callcocam\Visitas\Filament\Widgets\OrigensDoTrafego;
use Callcocam\Visitas\Filament\Widgets\PaginasMaisVistas;
use Callcocam\Visitas\Filament\Widgets\PaisesDosVisitantes;
use Callcocam\Visitas\Filament\Widgets\ResumoDeVisitas;
use Callcocam\Visitas\Painel\Filtros;
use Callcocam\Visitas\Painel\PainelDados;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * A página "Visitas" do painel Filament: filtros no topo e todos os blocos.
 */
class PainelDeVisitas extends Dashboard
{
    use HasFiltersForm;

    protected static string $routePath = 'visitas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 50;

    public static function canAccess(): bool
    {
        return app(PainelDados::class)->acesso()->permitido();
    }

    public static function getNavigationLabel(): string
    {
        return __('visitas::painel.titulo');
    }

    public function getTitle(): string|Htmlable
    {
        return __('visitas::painel.titulo');
    }

    public function filtersForm(Schema $schema): Schema
    {
        $painel = app(PainelDados::class);
        $sites = $painel->sitesVisiveis();

        return $schema->components([
            Select::make('periodo')
                ->label(__('visitas::painel.periodo'))
                ->options(array_combine(Filtros::PERIODOS, array_map(fn (string $p): string => __('visitas::painel.periodos.'.$p), Filtros::PERIODOS)))
                ->default($painel->periodoPadrao())
                ->native(false)
                ->live(),
            DatePicker::make('inicio')->label(__('visitas::painel.de'))->visible(fn ($get): bool => $get('periodo') === 'personalizado')->maxDate(now())->live(),
            DatePicker::make('fim')->label(__('visitas::painel.ate'))->visible(fn ($get): bool => $get('periodo') === 'personalizado')->maxDate(now())->live(),
            Select::make('site')
                ->label(__('visitas::painel.site'))
                ->placeholder(__('visitas::painel.todos_os_sites'))
                ->options(array_combine($sites, $sites))
                ->visible(count($sites) > 1)
                ->native(false)
                ->live(),
        ]);
    }

    public function getWidgets(): array
    {
        return [
            ResumoDeVisitas::class,
            GraficoDeVisitas::class,
            PaginasMaisVistas::class,
            OrigensDoTrafego::class,
            PaisesDosVisitantes::class,
            EstadosDosVisitantes::class,
            DispositivosDosVisitantes::class,
        ];
    }

    public function getColumns(): int|array
    {
        return ['md' => 2];
    }
}

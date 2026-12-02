<?php

use Callcocam\Visitas\Filament\Pages\PainelDeVisitas;
use Callcocam\Visitas\Filament\VisitasPlugin;
use Callcocam\Visitas\Filament\Widgets\EstadosDosVisitantes;
use Callcocam\Visitas\Filament\Widgets\GraficoDeVisitas;
use Callcocam\Visitas\Filament\Widgets\PaginasMaisVistas;
use Callcocam\Visitas\Filament\Widgets\ResumoDeVisitas;
use Callcocam\Visitas\Models\VisitaDiaria;
use Callcocam\Visitas\Models\VisitaTotal;
use Filament\Panel;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-10 12:00:00');
    $u = new User;
    $u->id = 1;
    $this->actingAs($u);
    VisitaTotal::create(['dia' => '2026-12-10', 'site_key' => 'noazul', 'visualizacoes' => 10, 'visitantes_unicos' => 6]);
    VisitaTotal::create(['dia' => '2026-12-03', 'site_key' => 'noazul', 'visualizacoes' => 5, 'visitantes_unicos' => 3]);
    VisitaDiaria::create(['dia' => '2026-12-10', 'site_key' => 'noazul', 'caminho' => '/precos', 'origem' => '(direto)', 'dispositivo' => 'celular', 'pais' => 'BR', 'regiao' => 'SC', 'cidade' => '', 'visualizacoes' => 10, 'visitantes_unicos' => 6]);
});

it('o plugin registra a página e pode omiti-la', function () {
    $painel = Panel::make()->id('admin')->plugin(VisitasPlugin::make());
    expect($painel->getPages())->toContain(PainelDeVisitas::class);

    $sem = Panel::make()->id('outro')->plugin(VisitasPlugin::make()->semPagina());
    expect($sem->getPages())->not->toContain(PainelDeVisitas::class);
});

it('o plugin registra os widgets no Livewire (sem isso toda atualização devolve 419)', function () {
    $painel = Panel::make()->id('reg')->plugin(VisitasPlugin::make()->semPagina());
    $registrados = (new ReflectionProperty($painel, 'livewireComponents'))->getValue($painel);

    expect(array_values($registrados))->toEqualCanonicalizing(VisitasPlugin::WIDGETS)
        ->and($painel->getWidgets())->toBe([]);
});

it('os widgets só aparecem para quem passa no gate', function () {
    Gate::define('ver-visitas', fn () => false);
    expect(ResumoDeVisitas::canView())->toBeFalse()->and(PaginasMaisVistas::canView())->toBeFalse()->and(PainelDeVisitas::canAccess())->toBeFalse();

    Gate::define('ver-visitas', fn () => true);
    expect(ResumoDeVisitas::canView())->toBeTrue()->and(PainelDeVisitas::canAccess())->toBeTrue();
});

it('mostra o resumo com a variação', function () {
    Gate::define('ver-visitas', fn () => true);

    Livewire::test(ResumoDeVisitas::class)->assertSee('Visitas')->assertSee('10')->assertSee('▲');
});

it('mostra o gráfico, o ranking e os estados', function () {
    Gate::define('ver-visitas', fn () => true);

    Livewire::test(GraficoDeVisitas::class)->assertOk();
    Livewire::test(PaginasMaisVistas::class)->assertSee('/precos');
    Livewire::test(EstadosDosVisitantes::class)->assertSee('Santa Catarina');
});

it('respeita os filtros da página (site sem dados mostra o estado vazio)', function () {
    Gate::define('ver-visitas', fn () => true);

    Livewire::test(PaginasMaisVistas::class, ['pageFilters' => ['periodo' => '7', 'site' => 'outro']])->assertSee('Ainda sem visitas neste período');
});

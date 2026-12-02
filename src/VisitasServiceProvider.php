<?php

declare(strict_types=1);

namespace Callcocam\Visitas;

use Callcocam\Visitas\Console\AgregarVisitas;
use Callcocam\Visitas\Console\BaixarBaseGeo;
use Callcocam\Visitas\Console\Relatorio;
use Callcocam\Visitas\Console\RelatorioAgendar;
use Callcocam\Visitas\Console\RelatorioEnviar;
use Callcocam\Visitas\Console\RelatorioListar;
use Callcocam\Visitas\Console\RelatorioRemover;
use Callcocam\Visitas\Console\ResumoVisitas;
use Callcocam\Visitas\Contracts\LeitorDeBase;
use Callcocam\Visitas\Geo\BaseGeo;
use Callcocam\Visitas\Geo\LeitorMaxMind;
use Callcocam\Visitas\Http\Middleware\AutorizarPainel;
use Callcocam\Visitas\Http\Middleware\RegistrarVisita;
use Callcocam\Visitas\Painel\Acesso;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class VisitasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/visitas.php', 'visitas');

        // Singleton: guarda o resolvedor de site definido em runtime.
        $this->app->singleton(Visitas::class);

        // Singletons: guardam o arquivo da base aberto durante o processo.
        $this->app->singleton(Acesso::class);
        $this->app->singleton(BaseGeo::class);
        $this->app->singleton(LeitorDeBase::class, LeitorMaxMind::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('visitas', RegistrarVisita::class);
        $router->aliasMiddleware('visitas.autorizar', AutorizarPainel::class);

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'visitas');
        $this->loadRoutesFrom(__DIR__.'/../routes/painel.php');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'visitas');
        Blade::componentNamespace('Callcocam\\Visitas\\View\\Components', 'visitas');

        // Livewire e Filament são opcionais: só registramos o que existe.
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('visitas-painel', Livewire\Painel::class);
        }

        if (config('visitas.relatorios.rota_cancelar', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/relatorio.php');
        }

        if (config('visitas.rodar_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                AgregarVisitas::class,
                ResumoVisitas::class,
                BaixarBaseGeo::class,
                Relatorio::class,
                RelatorioAgendar::class,
                RelatorioEnviar::class,
                RelatorioListar::class,
                RelatorioRemover::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/visitas.php' => config_path('visitas.php'),
            ], 'visitas-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'visitas-migrations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/visitas'),
            ], 'visitas-views');

            $this->publishes([
                __DIR__.'/../resources/js/visitas/shared' => resource_path('js/visitas/shared'),
                __DIR__.'/../resources/js/visitas/vue' => resource_path('js/visitas/vue'),
                __DIR__.'/../resources/js/pages-stubs/vue/Painel.vue' => resource_path('js/pages/visitas/Painel.vue'),
            ], 'visitas-vue');

            $this->publishes([
                __DIR__.'/../resources/js/visitas/shared' => resource_path('js/visitas/shared'),
                __DIR__.'/../resources/js/visitas/react' => resource_path('js/visitas/react'),
                __DIR__.'/../resources/js/pages-stubs/react/Painel.tsx' => resource_path('js/pages/visitas/Painel.tsx'),
            ], 'visitas-react');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/visitas'),
            ], 'visitas-lang');
        }
    }
}

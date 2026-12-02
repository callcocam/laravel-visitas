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
use Callcocam\Visitas\Http\Middleware\RegistrarVisita;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class VisitasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/visitas.php', 'visitas');

        // Singleton: guarda o resolvedor de site definido em runtime.
        $this->app->singleton(Visitas::class);

        // Singletons: guardam o arquivo da base aberto durante o processo.
        $this->app->singleton(BaseGeo::class);
        $this->app->singleton(LeitorDeBase::class, LeitorMaxMind::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('visitas', RegistrarVisita::class);

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'visitas');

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
        }
    }
}

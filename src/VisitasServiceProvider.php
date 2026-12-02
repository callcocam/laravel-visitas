<?php

declare(strict_types=1);

namespace Callcocam\Visitas;

use Callcocam\Visitas\Console\AgregarVisitas;
use Callcocam\Visitas\Console\ResumoVisitas;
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
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('visitas', RegistrarVisita::class);

        if (config('visitas.rodar_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([AgregarVisitas::class, ResumoVisitas::class]);

            $this->publishes([
                __DIR__.'/../config/visitas.php' => config_path('visitas.php'),
            ], 'visitas-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'visitas-migrations');
        }
    }
}

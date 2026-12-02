<?php

declare(strict_types=1);

namespace Callcocam\Visitas;

use Callcocam\Visitas\Configuracao\Validador;
use Callcocam\Visitas\Console\AgregarVisitas;
use Callcocam\Visitas\Console\ApiTeste;
use Callcocam\Visitas\Console\BaixarBaseGeo;
use Callcocam\Visitas\Console\Relatorio;
use Callcocam\Visitas\Console\RelatorioAgendar;
use Callcocam\Visitas\Console\RelatorioEnviar;
use Callcocam\Visitas\Console\RelatorioListar;
use Callcocam\Visitas\Console\RelatorioRemover;
use Callcocam\Visitas\Console\ResumoVisitas;
use Callcocam\Visitas\Contracts\FonteDeVisitas;
use Callcocam\Visitas\Contracts\LeitorDeBase;
use Callcocam\Visitas\Fontes\FonteLocal;
use Callcocam\Visitas\Fontes\RegistroDeFontes;
use Callcocam\Visitas\Geo\BaseGeo;
use Callcocam\Visitas\Geo\LeitorMaxMind;
use Callcocam\Visitas\Http\Middleware\AutorizarPainel;
use Callcocam\Visitas\Http\Middleware\RegistrarVisita;
use Callcocam\Visitas\Http\Middleware\VerificarAssinatura;
use Callcocam\Visitas\Painel\Acesso;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->app->singleton(RegistroDeFontes::class);
        $this->app->bind(FonteDeVisitas::class, FonteLocal::class);
        $this->app->singleton(BaseGeo::class);
        $this->app->singleton(LeitorDeBase::class, LeitorMaxMind::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('visitas', RegistrarVisita::class);
        $router->aliasMiddleware('visitas.autorizar', AutorizarPainel::class);
        $router->aliasMiddleware('visitas.assinatura', VerificarAssinatura::class);

        // Antes de registrar qualquer rota: combinação inválida de modo/API/segredo para a aplicação aqui.
        if (! $this->deveIgnorarValidacao()) {
            Validador::validar($this->app->make('config'));
        }

        RateLimiter::for('visitas-api', fn (Request $request): Limit => Limit::perMinute(max(1, (int) config('visitas.api.limite_por_minuto', 60)))->by('visitas-api|'.$request->ip()));

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'visitas');
        $this->loadRoutesFrom(__DIR__.'/../routes/painel.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');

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
                ApiTeste::class,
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

    /** `composer install` (package:discover) roda sem o .env de produção: não deve falhar por causa dele. */
    private function deveIgnorarValidacao(): bool
    {
        if (! $this->app->runningInConsole()) {
            return false;
        }

        $comando = $_SERVER['argv'][1] ?? '';

        return in_array($comando, ['package:discover', 'config:cache', 'config:clear', 'optimize:clear', 'key:generate'], true);
    }
}

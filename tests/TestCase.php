<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Callcocam\Visitas\Contracts\LeitorDeBase;
use Callcocam\Visitas\VisitasServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    public const NAVEGADOR = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    protected function getPackageProviders($app): array
    {
        $opcionais = [
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
        ];

        return [
            ...array_values(array_filter($opcionais, 'class_exists')),
            VisitasServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('mail.default', 'array');
        // O Livewire injeta scripts em páginas HTML; os testes de privacidade comparam o corpo exato.
        $app['config']->set('livewire.inject_assets', false);
        // Nunca depender de uma base de verdade que exista na máquina.
        $app['config']->set('visitas.geo.base.caminho', sys_get_temp_dir().'/visitas-teste-inexistente.mmdb');
    }

    protected function defineRoutes($router): void
    {
        // Sem grupo "web" de propósito: se o pacote tentasse escrever cookie ou
        // sessão, o teste de privacidade enxergaria; e nada mais interfere.
        Route::middleware('visitas')->group(function (): void {
            Route::get('/', fn () => response('<html><body>home</body></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']));
            Route::get('/precos', fn () => response('<html>precos</html>', 200, ['Content-Type' => 'text/html']));
            Route::get('/admin/painel', fn () => response('<html>admin</html>', 200, ['Content-Type' => 'text/html']));
            Route::get('/api/dados', fn () => response('<html>api</html>', 200, ['Content-Type' => 'text/html']));
            Route::get('/up', fn () => response('<html>up</html>', 200, ['Content-Type' => 'text/html']));
            Route::get('/logo.png', fn () => response('<html>x</html>', 200, ['Content-Type' => 'text/html']));
            Route::get('/json', fn () => response()->json(['ok' => true]));
            Route::get('/nao-existe-mesmo', fn () => response('<html>404</html>', 404, ['Content-Type' => 'text/html']));
            Route::get('/redireciona', fn () => redirect('/'));
            Route::post('/formulario', fn () => response('<html>ok</html>', 200, ['Content-Type' => 'text/html']));
            Route::get('/inertia', fn () => response()->json(['component' => 'Home'], 200, ['X-Inertia' => 'true']));
        });
    }

    /**
     * Troca a base local por uma falsa: IP => registro no formato MaxMind DB.
     * Devolve o objeto, que guarda os IPs consultados em `$consultados`.
     *
     * @param  array<string, array<string, mixed>>  $registros
     */
    protected function fingirBase(array $registros): object
    {
        $falso = new class($registros) implements LeitorDeBase
        {
            /** @var list<string> */
            public array $consultados = [];

            /** @param array<string, array<string, mixed>> $registros */
            public function __construct(private array $registros) {}

            public function consultar(string $ip): ?array
            {
                $this->consultados[] = $ip;

                return $this->registros[$ip] ?? null;
            }
        };

        $this->app->instance(LeitorDeBase::class, $falso);

        return $falso;
    }

    /**
     * GET como um navegador comum, com IP e User-Agent controláveis.
     *
     * @param  array<string, string>  $cabecalhos
     */
    protected function visitar(string $uri, array $cabecalhos = [], string $ip = '203.0.113.7'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeaders(array_merge(['User-Agent' => self::NAVEGADOR], $cabecalhos))
            ->get($uri);
    }
}

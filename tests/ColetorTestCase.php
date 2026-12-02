<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Tests;

/**
 * Aplicação no modo "coletor": a API de leitura assinada ligada, painel local desligado.
 */
abstract class ColetorTestCase extends TestCase
{
    public const SEGREDO = 'segredo-de-teste-com-mais-de-16-caracteres';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('visitas.modo', 'coletor');
        $app['config']->set('visitas.api.ativa', true);
        $app['config']->set('visitas.api.segredo', self::SEGREDO);
        $app['config']->set('visitas.api.cache_segundos', 300);
        $app['config']->set('visitas.api.limite_por_minuto', 1000);
        $app['config']->set('visitas.painel.ativo', false);
    }
}

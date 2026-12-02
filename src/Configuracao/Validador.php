<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Configuracao;

use Illuminate\Contracts\Config\Repository;

/**
 * Confere, na inicialização, se o modo de uso e as chaves combinam. Falhar cedo
 * e com mensagem clara é melhor do que subir uma API aberta ou um painel quebrado.
 *
 * Modos: `local` (padrão: coleta e mostra, sem API) e `coletor` (coleta e expõe a
 * API de leitura assinada; o painel local pode ficar desligado).
 */
final class Validador
{
    public const MODOS = ['local', 'coletor'];

    public const TAMANHO_MINIMO_DO_SEGREDO = 16;

    /**
     * @throws ConfiguracaoInvalida
     */
    public static function validar(Repository $config): void
    {
        $modo = (string) $config->get('visitas.modo', 'local');
        $apiAtiva = (bool) $config->get('visitas.api.ativa', false);
        $segredo = (string) $config->get('visitas.api.segredo', '');

        if (! in_array($modo, self::MODOS, true)) {
            throw new ConfiguracaoInvalida("visitas.modo \"{$modo}\" não existe. Use \"local\" ou \"coletor\" (VISITAS_MODO).");
        }

        if ($modo === 'coletor' && ! $apiAtiva) {
            throw new ConfiguracaoInvalida('No modo "coletor" a API de leitura precisa estar ligada: defina VISITAS_API_ATIVA=true (visitas.api.ativa) ou volte para VISITAS_MODO=local.');
        }

        if ($modo === 'local' && $apiAtiva) {
            throw new ConfiguracaoInvalida('A API de leitura (VISITAS_API_ATIVA=true) só funciona no modo "coletor". Defina VISITAS_MODO=coletor ou desligue a API.');
        }

        if ($apiAtiva && strlen($segredo) < self::TAMANHO_MINIMO_DO_SEGREDO) {
            throw new ConfiguracaoInvalida('A API de leitura precisa de um segredo de pelo menos '.self::TAMANHO_MINIMO_DO_SEGREDO.' caracteres em VISITAS_API_SEGREDO (visitas.api.segredo); o mesmo valor é cadastrado no SigaSmart. Para gerar um: php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"');
        }

        $cache = $config->get('visitas.api.cache_segundos');

        if ($apiAtiva && (! is_numeric($cache) || (int) $cache < 0)) {
            throw new ConfiguracaoInvalida('visitas.api.cache_segundos deve ser um número de segundos (0 desliga o cache).');
        }

        $limite = $config->get('visitas.api.limite_por_minuto');

        if ($apiAtiva && (! is_numeric($limite) || (int) $limite < 1)) {
            throw new ConfiguracaoInvalida('visitas.api.limite_por_minuto deve ser um número maior que zero.');
        }
    }
}

<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Api\Assinatura;
use Illuminate\Console\Command;

/**
 * Imprime um comando curl já assinado para testar a API de leitura.
 */
final class ApiTeste extends Command
{
    protected $signature = 'visitas:api-teste
        {--url= : Endereço público do projeto (padrão: APP_URL)}
        {--periodo=7 : hoje, 7, 30 ou 90}
        {--site= : site_key}';

    protected $description = 'Mostra um curl assinado de exemplo para testar a API de leitura (modo coletor)';

    public function handle(): int
    {
        $segredo = (string) config('visitas.api.segredo');

        if (! config('visitas.api.ativa') || $segredo === '') {
            $this->components->error('A API está desligada. Defina VISITAS_MODO=coletor, VISITAS_API_ATIVA=true e VISITAS_API_SEGREDO.');

            return self::FAILURE;
        }

        $base = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
        $caminho = '/'.trim((string) config('visitas.api.prefixo', 'visitas/api/v1'), '/').'/painel';
        $query = array_filter(['periodo' => (string) $this->option('periodo'), 'site' => (string) $this->option('site')]);

        $cabecalhos = Assinatura::cabecalhos($segredo, 'GET', $caminho, $query, 'teste');
        $url = $base.$caminho.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        $this->line('A assinatura vale por '.(Assinatura::JANELA_EM_SEGUNDOS / 60).' minutos e só para esta URL. Rode já:');
        $this->newLine();
        $partes = ["curl -s '{$url}'", "-H 'Accept: application/json'"];

        foreach ($cabecalhos as $nome => $valor) {
            $partes[] = "-H '{$nome}: {$valor}'";
        }

        $this->line(implode(" \\\n  ", $partes));
        $this->newLine();
        $this->line('Sem os cabeçalhos, ou com outra rota ou query, a resposta é 401.');

        return self::SUCCESS;
    }
}

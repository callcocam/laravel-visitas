<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Console;

use Callcocam\Visitas\Geo\BaseGeo;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

final class BaixarBaseGeo extends Command
{
    protected $signature = 'visitas:baixar-base-geo
        {--driver= : dbip (padrão) ou maxmind; vazio usa visitas.geo.base.driver}';

    protected $description = 'Baixa/atualiza a base local de geolocalização (país, estado, cidade)';

    public function handle(BaseGeo $base): int
    {
        $diretorio = $base->diretorio();
        $temporario = $diretorio.'/.baixando-'.Str::random(8).'.mmdb';

        try {
            if (! is_dir($diretorio) && ! mkdir($diretorio, 0775, true) && ! is_dir($diretorio)) {
                throw new \RuntimeException('Não foi possível criar '.$diretorio);
            }

            $baixador = $base->baixador($this->option('driver') ?: null);

            $this->line('Baixando a base ('.$base->driver($this->option('driver') ?: null).')...');
            $baixador->baixar($temporario);

            $info = $base->validar($temporario);
            $base->instalar($temporario);
        } catch (Throwable $e) {
            // A base anterior (se houver) continua no lugar e o site segue funcionando.
            $this->error('Falha ao atualizar a base de geolocalização: '.$e->getMessage());
            $this->line('A base atual, se existir, não foi alterada.');
            report($e);

            return self::FAILURE;
        } finally {
            foreach ([$temporario, $temporario.'.gz', $temporario.'.tar.gz'] as $lixo) {
                if (is_file($lixo)) {
                    @unlink($lixo);
                }
            }
        }

        $this->info(sprintf(
            'Base instalada em %s (%s, gerada em %s).',
            $base->caminho(),
            $info['tipo'],
            date('d/m/Y', $info['build']),
        ));

        if ($atribuicao = $baixador->atribuicao()) {
            $this->newLine();
            $this->line('Atribuição exigida pela licença (ponha no rodapé/política do site):');
            $this->line('  '.$atribuicao);
        }

        return self::SUCCESS;
    }
}

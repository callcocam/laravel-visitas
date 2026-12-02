<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Geo\Baixadores;

use Callcocam\Visitas\Contracts\BaixadorDeBase;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory;
use PharData;
use RuntimeException;

/**
 * MaxMind GeoLite2 City. Exige conta gratuita e chave de licença
 * (VISITAS_GEO_MAXMIND_CONTA e VISITAS_GEO_MAXMIND_CHAVE). Confere o SHA-256
 * publicado pela MaxMind antes de aceitar o arquivo.
 */
final class BaixadorMaxMind implements BaixadorDeBase
{
    private const URL = 'https://download.maxmind.com/geoip/databases/GeoLite2-City/download';

    public function __construct(
        private readonly Factory $http,
        private readonly Repository $config,
    ) {}

    public function baixar(string $destino): void
    {
        $conta = (string) $this->config->get('visitas.geo.base.maxmind.conta');
        $chave = (string) $this->config->get('visitas.geo.base.maxmind.chave');

        if ($conta === '' || $chave === '') {
            throw new RuntimeException('Defina VISITAS_GEO_MAXMIND_CONTA e VISITAS_GEO_MAXMIND_CHAVE para usar o driver maxmind.');
        }

        $arquivo = $destino.'.tar.gz';
        $pasta = $destino.'.extraido';

        try {
            $resposta = $this->http->withBasicAuth($conta, $chave)->timeout(900)->connectTimeout(30)
                ->sink($arquivo)->get(self::URL, ['suffix' => 'tar.gz']);

            if (! $resposta->successful()) {
                throw new RuntimeException('MaxMind respondeu HTTP '.$resposta->status().' (verifique conta e chave).');
            }

            $this->conferirHash($arquivo, $conta, $chave);

            mkdir($pasta, 0775, true);
            (new PharData($arquivo))->extractTo($pasta, null, true);

            $mmdb = glob($pasta.'/*/*.mmdb')[0] ?? glob($pasta.'/*.mmdb')[0] ?? null;

            if ($mmdb === null || ! rename($mmdb, $destino)) {
                throw new RuntimeException('O pacote da MaxMind não trouxe um arquivo .mmdb.');
            }
        } finally {
            @unlink($arquivo);
            $this->apagarPasta($pasta);
        }
    }

    public function atribuicao(): string
    {
        return 'Este produto inclui dados GeoLite2 criados pela MaxMind, disponíveis em https://www.maxmind.com.';
    }

    private function conferirHash(string $arquivo, string $conta, string $chave): void
    {
        $resposta = $this->http->withBasicAuth($conta, $chave)->timeout(60)
            ->get(self::URL, ['suffix' => 'tar.gz.sha256']);

        if (! $resposta->successful()) {
            throw new RuntimeException('Não foi possível obter o SHA-256 da MaxMind (HTTP '.$resposta->status().').');
        }

        $esperado = strtolower(strtok(trim($resposta->body()), " \t") ?: '');

        if ($esperado === '' || ! hash_equals($esperado, hash_file('sha256', $arquivo) ?: '')) {
            throw new RuntimeException('SHA-256 do arquivo baixado não confere: download corrompido.');
        }
    }

    private function apagarPasta(string $pasta): void
    {
        if (! is_dir($pasta)) {
            return;
        }

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($pasta, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST) as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($pasta);
    }
}

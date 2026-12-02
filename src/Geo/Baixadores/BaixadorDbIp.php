<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Geo\Baixadores;

use Callcocam\Visitas\Contracts\BaixadorDeBase;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use RuntimeException;

/**
 * DB-IP Lite "City" (CC-BY 4.0, sem chave). Publicada no início de cada mês em
 * https://download.db-ip.com/free/dbip-city-lite-AAAA-MM.mmdb.gz. Tenta o mês
 * atual e, se ainda não saiu, o anterior.
 */
final class BaixadorDbIp implements BaixadorDeBase
{
    public function __construct(private readonly Factory $http) {}

    public function baixar(string $destino): void
    {
        $hoje = CarbonImmutable::instance(now());
        $erros = [];

        foreach ([$hoje, $hoje->subMonthNoOverflow()] as $mes) {
            $url = 'https://download.db-ip.com/free/dbip-city-lite-'.$mes->format('Y-m').'.mmdb.gz';
            $compactado = $destino.'.gz';

            try {
                $resposta = $this->http->timeout(900)->connectTimeout(30)->sink($compactado)->get($url);

                if (! $resposta->successful()) {
                    $erros[] = $url.' => HTTP '.$resposta->status();
                    @unlink($compactado);

                    continue;
                }

                $this->descompactar($compactado, $destino);

                return;
            } finally {
                @unlink($compactado);
            }
        }

        throw new RuntimeException('Não foi possível baixar a base DB-IP. '.implode('; ', $erros));
    }

    public function atribuicao(): string
    {
        return 'IP Geolocation by DB-IP (https://db-ip.com), licenciado sob CC BY 4.0.';
    }

    private function descompactar(string $origem, string $destino): void
    {
        $entrada = @gzopen($origem, 'rb');

        if ($entrada === false) {
            throw new RuntimeException('Arquivo .gz inválido ou ilegível.');
        }

        $saida = fopen($destino, 'wb');

        if ($saida === false) {
            gzclose($entrada);

            throw new RuntimeException('Não foi possível escrever em '.$destino);
        }

        try {
            while (! gzeof($entrada)) {
                $bloco = gzread($entrada, 1024 * 1024);

                if ($bloco === false) {
                    throw new RuntimeException('Falha ao descompactar a base (arquivo corrompido?).');
                }

                fwrite($saida, $bloco);
            }
        } finally {
            gzclose($entrada);
            fclose($saida);
        }
    }
}

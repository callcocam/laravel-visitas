<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Geo;

use Callcocam\Visitas\Contracts\BaixadorDeBase;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use MaxMind\Db\Reader;
use RuntimeException;
use Throwable;

/**
 * Caminho, validação e instalação atômica da base local de geolocalização.
 */
final class BaseGeo
{
    public function __construct(
        private readonly Repository $config,
        private readonly Container $container,
    ) {}

    public function caminho(): string
    {
        $caminho = $this->config->get('visitas.geo.base.caminho');

        return is_string($caminho) && $caminho !== ''
            ? $caminho
            : storage_path('app/visitas/geo/base.mmdb');
    }

    public function driver(?string $driver = null): string
    {
        return strtolower($driver ?: (string) $this->config->get('visitas.geo.base.driver', 'dbip'));
    }

    public function baixador(?string $driver = null): BaixadorDeBase
    {
        return match ($this->driver($driver)) {
            'dbip' => $this->container->make(Baixadores\BaixadorDbIp::class),
            'maxmind' => $this->container->make(Baixadores\BaixadorMaxMind::class),
            default => throw new InvalidArgumentException('Driver de base geo desconhecido: "'.$this->driver($driver).'". Use "dbip" ou "maxmind".'),
        };
    }

    /**
     * Confere se o arquivo é mesmo uma base de cidades utilizável.
     *
     * @return array{tipo: string, build: int}
     */
    public function validar(string $arquivo): array
    {
        $tamanhoMinimo = (int) $this->config->get('visitas.geo.base.tamanho_minimo', 5_000_000);

        if (! is_file($arquivo) || filesize($arquivo) < $tamanhoMinimo) {
            throw new RuntimeException('Arquivo de base ausente ou menor que o esperado ('.$tamanhoMinimo.' bytes): download incompleto?');
        }

        try {
            $leitor = new Reader($arquivo);
        } catch (Throwable $e) {
            throw new RuntimeException('Arquivo não é uma base MaxMind DB válida: '.$e->getMessage(), 0, $e);
        }

        try {
            $meta = $leitor->metadata();

            if (! str_contains(strtolower($meta->databaseType), 'city')) {
                throw new RuntimeException('Base inesperada ("'.$meta->databaseType.'"): é preciso a edição City.');
            }

            if ($meta->buildEpoch > time() + 86400) {
                throw new RuntimeException('Data de geração da base está no futuro.');
            }

            /** @var list<string> $ips */
            $ips = (array) $this->config->get('visitas.geo.base.ips_de_verificacao', ['8.8.8.8', '1.1.1.1', '200.160.2.3']);

            foreach ($ips as $ip) {
                $registro = $leitor->get($ip);

                if (is_array($registro) && isset($registro['country']['iso_code'])) {
                    return ['tipo' => $meta->databaseType, 'build' => $meta->buildEpoch];
                }
            }

            throw new RuntimeException('Nenhum IP de verificação foi encontrado na base.');
        } finally {
            $leitor->close();
        }
    }

    /** Troca a base pela nova de uma vez (rename no mesmo diretório). */
    public function instalar(string $temporario): void
    {
        $destino = $this->caminho();

        if (! rename($temporario, $destino)) {
            throw new RuntimeException('Não foi possível instalar a base em '.$destino);
        }
    }

    public function diretorio(): string
    {
        return dirname($this->caminho());
    }
}

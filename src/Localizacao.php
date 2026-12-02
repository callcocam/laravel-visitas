<?php

declare(strict_types=1);

namespace Callcocam\Visitas;

/**
 * Resultado da geolocalização de uma visita. Não carrega IP: o IP é descartado
 * assim que a localização é descoberta.
 *
 * `pais` é o código ISO de 2 letras, ou "local" (IP privado/loopback, comum em
 * desenvolvimento) ou "desconhecido".
 */
final readonly class Localizacao
{
    public const LOCAL = 'local';

    public const DESCONHECIDO = 'desconhecido';

    public function __construct(
        public string $pais,
        public ?string $regiao = null,
        public ?string $cidade = null,
        public string $fonte = 'nenhuma',
    ) {}

    public static function local(): self
    {
        return new self(self::LOCAL, fonte: 'ip-local');
    }

    public static function desconhecida(): self
    {
        return new self(self::DESCONHECIDO);
    }

    public function ehPaisReal(): bool
    {
        return $this->pais !== self::LOCAL && $this->pais !== self::DESCONHECIDO;
    }

    /** Preenche região e cidade que faltam com as de outra localização (do mesmo país). */
    public function completarCom(self $outra): self
    {
        return new self($this->pais, $this->regiao ?? $outra->regiao, $this->cidade ?? $outra->cidade, $this->fonte);
    }

    public function semCidade(): self
    {
        return new self($this->pais, $this->regiao, null, $this->fonte);
    }
}

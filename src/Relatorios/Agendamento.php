<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

use Carbon\CarbonImmutable;

/**
 * Um agendamento de relatório, venha da config ou do banco.
 */
final readonly class Agendamento
{
    /**
     * @param  string  $chave  Identifica o agendamento no registro de envios ("config:nome" ou "banco:<id>")
     * @param  list<array{email: string, token: string|null}>  $destinatarios  token só existe nos do banco (link de cancelamento)
     */
    public function __construct(
        public string $chave,
        public string $nome,
        public ?string $site,
        public Frequencia $frequencia,
        public int $diaDaSemana,
        public int $diaDoMes,
        public int $hora,
        public string $fuso,
        public array $destinatarios,
        public bool $ativo = true,
        public ?CarbonImmutable $criadoEm = null,
        public string $origem = 'config',
    ) {}
}

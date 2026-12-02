<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Api;

/**
 * Assinatura das chamadas à API de leitura (versão 2 do padrão do SigaSmart).
 *
 * Os cabeçalhos são os mesmos do diretório do SigaSmart (`X-Sigasmart-Timestamp`
 * e `X-Sigasmart-Signature: sha256=<hex>`, HMAC-SHA256, janela de 5 minutos). A
 * diferença: o HMAC cobre o método, o caminho e a query, e não só o horário. Assim
 * uma assinatura roubada não vale para outra rota nem para outra consulta.
 *
 * Como convive com o padrão antigo: a versão vem em `X-Sigasmart-Signature-Version: 2`.
 * Quem não manda essa versão (o diretório atual) continua sendo validado pelo
 * middleware antigo do projeto, que não muda. Esta API **nunca** aceita a assinatura
 * antiga (só do horário), para não permitir rebaixar o esquema.
 *
 * Texto assinado (cada parte numa linha):
 *     SIGASMART-V2 \n timestamp \n MÉTODO \n /caminho \n query-canônica
 * A query canônica tem as chaves ordenadas e codificação RFC 3986.
 */
final class Assinatura
{
    public const VERSAO = '2';

    public const JANELA_EM_SEGUNDOS = 300;

    public const CABECALHO_HORARIO = 'X-Sigasmart-Timestamp';

    public const CABECALHO_ASSINATURA = 'X-Sigasmart-Signature';

    public const CABECALHO_VERSAO = 'X-Sigasmart-Signature-Version';

    public const CABECALHO_APLICACAO = 'X-Sigasmart-Application';

    /**
     * @param  array<string, mixed>|string  $query  array ou query string (com ou sem "?")
     */
    public static function textoAssinado(string $horario, string $metodo, string $caminho, array|string $query): string
    {
        return implode("\n", [
            'SIGASMART-V2',
            $horario,
            strtoupper($metodo),
            self::caminhoCanonico($caminho),
            self::queryCanonica($query),
        ]);
    }

    /**
     * @param  array<string, mixed>|string  $query
     */
    public static function calcular(string $segredo, string $horario, string $metodo, string $caminho, array|string $query): string
    {
        return 'sha256='.hash_hmac('sha256', self::textoAssinado($horario, $metodo, $caminho, $query), $segredo);
    }

    /**
     * Cabeçalhos que o cliente envia.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    public static function cabecalhos(string $segredo, string $metodo, string $caminho, array $query = [], ?string $aplicacao = null, ?int $agora = null): array
    {
        $horario = (string) ($agora ?? time());

        return array_filter([
            self::CABECALHO_HORARIO => $horario,
            self::CABECALHO_ASSINATURA => self::calcular($segredo, $horario, $metodo, $caminho, $query),
            self::CABECALHO_VERSAO => self::VERSAO,
            self::CABECALHO_APLICACAO => $aplicacao,
        ], fn (?string $v): bool => $v !== null && $v !== '');
    }

    /**
     * Confere a chamada. Devolve só verdadeiro/falso: quem chama não deve contar ao cliente o motivo.
     *
     * @param  array<string, mixed>|string  $query
     */
    public static function conferir(
        string $segredo,
        ?string $horario,
        ?string $assinatura,
        ?string $versao,
        string $metodo,
        string $caminho,
        array|string $query,
        ?int $agora = null,
    ): bool {
        $horario = (string) $horario;
        $esperada = self::calcular($segredo, $horario, $metodo, $caminho, $query);

        // Tudo é avaliado (sem sair no primeiro erro) e a comparação é em tempo constante.
        $assinaturaConfere = hash_equals($esperada, (string) $assinatura);
        $versaoConfere = $versao === self::VERSAO;
        $horarioValido = $horario !== '' && ctype_digit($horario) && abs(($agora ?? time()) - (int) $horario) <= self::JANELA_EM_SEGUNDOS;

        return $segredo !== '' && $assinaturaConfere && $versaoConfere && $horarioValido;
    }

    public static function caminhoCanonico(string $caminho): string
    {
        $caminho = parse_url($caminho, PHP_URL_PATH) ?: $caminho;

        return '/'.trim($caminho, '/');
    }

    /**
     * @param  array<string, mixed>|string  $query
     */
    public static function queryCanonica(array|string $query): string
    {
        if (is_string($query)) {
            $query = ltrim($query, '?');
            parse_str($query, $dados);
            $query = $dados;
        }

        $query = array_filter($query, fn (mixed $v): bool => $v !== null && $v !== '');
        self::ordenar($query);

        return http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param  array<int|string, mixed>  $dados
     */
    private static function ordenar(array &$dados): void
    {
        ksort($dados);

        foreach ($dados as &$valor) {
            if (is_array($valor)) {
                self::ordenar($valor);
            }
        }
    }
}

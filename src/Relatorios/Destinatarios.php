<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Relatorios;

/**
 * Validação e limpeza de e-mails de destinatários.
 */
final class Destinatarios
{
    /**
     * Separa por vírgula/ponto e vírgula/espaço, valida, tira duplicados (sem
     * diferenciar maiúsculas) e aplica o limite.
     *
     * @param  list<string>|string  $entrada
     * @return array{validos: list<string>, invalidos: list<string>, excedentes: list<string>}
     */
    public static function normalizar(array|string $entrada, int $maximo): array
    {
        $itens = is_array($entrada) ? $entrada : [$entrada];
        $validos = [];
        $invalidos = [];
        $excedentes = [];

        foreach ($itens as $item) {
            foreach (preg_split('/[\s,;]+/', (string) $item, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $email) {
                $email = strtolower($email);

                if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
                    $invalidos[] = $email;
                } elseif (in_array($email, $validos, true) || in_array($email, $excedentes, true)) {
                    continue;
                } elseif (count($validos) >= $maximo) {
                    $excedentes[] = $email;
                } else {
                    $validos[] = $email;
                }
            }
        }

        return ['validos' => $validos, 'invalidos' => $invalidos, 'excedentes' => $excedentes];
    }
}

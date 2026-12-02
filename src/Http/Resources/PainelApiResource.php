<?php

declare(strict_types=1);

namespace Callcocam\Visitas\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Formato da API de leitura v1: SOMENTE números agregados. Cada campo é copiado
 * de uma lista fixa, então nada além disso (visita individual, hash de
 * visitante, IP) consegue sair por aqui, mesmo que a fonte passe a devolver mais.
 *
 * @property array<string, mixed> $resource
 */
final class PainelApiResource extends JsonResource
{
    public const BLOCOS_DE_ITENS = ['paginas', 'origens', 'paises', 'estados', 'dispositivos'];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $d = $this->resource;
        $saida = [
            'periodo' => [
                'chave' => (string) $d['periodo']['chave'],
                'inicio' => (string) $d['periodo']['inicio'],
                'fim' => (string) $d['periodo']['fim'],
                'dias' => (int) $d['periodo']['dias'],
                'anterior' => [
                    'inicio' => (string) $d['periodo']['anterior']['inicio'],
                    'fim' => (string) $d['periodo']['anterior']['fim'],
                ],
            ],
            'site' => $d['site'] ?? null,
            'sites' => array_values(array_map('strval', $d['sites'] ?? [])),
            'gerado_em' => (string) $d['gerado_em'],
        ];

        if (isset($d['resumo'])) {
            $r = $d['resumo'];
            $saida['resumo'] = [
                'visualizacoes' => (int) $r['visualizacoes'],
                'visitantes' => (int) $r['visitantes'],
                'anterior' => [
                    'visualizacoes' => (int) $r['anterior']['visualizacoes'],
                    'visitantes' => (int) $r['anterior']['visitantes'],
                ],
                'variacao' => [
                    'visualizacoes' => isset($r['variacao']['visualizacoes']) ? (float) $r['variacao']['visualizacoes'] : null,
                    'visitantes' => isset($r['variacao']['visitantes']) ? (float) $r['variacao']['visitantes'] : null,
                ],
            ];
        }

        if (isset($d['por_dia'])) {
            $saida['por_dia'] = array_map(fn (array $l): array => [
                'dia' => (string) $l['dia'],
                'visualizacoes' => (int) $l['visualizacoes'],
                'visitantes' => (int) $l['visitantes'],
            ], $d['por_dia']);
        }

        foreach (self::BLOCOS_DE_ITENS as $bloco) {
            if (isset($d[$bloco])) {
                $saida[$bloco] = array_map(fn (array $l): array => [
                    'codigo' => (string) $l['codigo'],
                    'nome' => (string) $l['nome'],
                    'visualizacoes' => (int) $l['visualizacoes'],
                    'visitantes' => (int) $l['visitantes'],
                ], $d[$bloco]);
            }
        }

        return $saida;
    }
}

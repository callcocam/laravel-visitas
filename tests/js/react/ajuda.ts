import { vi } from 'vitest';
import { dadosDeExemplo } from '../../../resources/js/visitas/shared/fixtures';
import type { DadosPainel } from '../../../resources/js/visitas/shared/types';

export type FetchSimulado = ReturnType<typeof simularFetch>;

/** Troca o `fetch` global por um mock que responde `{ data }` (formato RespostaPainel). */
export function simularFetch(dados: DadosPainel = dadosDeExemplo) {
    const fn = vi.fn(async () => new Response(JSON.stringify({ data: dados }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
    vi.stubGlobal('fetch', fn);

    return fn;
}

/** Faz o `fetch` falhar (HTTP 500) nas próximas chamadas. */
export function simularFalha() {
    const fn = vi.fn(async () => new Response('{}', { status: 500 }));
    vi.stubGlobal('fetch', fn);

    return fn;
}

/** URLs pedidas, decodificadas (a vírgula de `blocos` vem como %2C). */
export function urlsPedidas(fn: FetchSimulado): string[] {
    return fn.mock.calls.map((chamada) => decodeURIComponent(String((chamada as unknown[])[0])));
}

export function comDados(parcial: Partial<DadosPainel>): DadosPainel {
    return { ...dadosDeExemplo, ...parcial };
}

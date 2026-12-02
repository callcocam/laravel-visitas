import { vi } from 'vitest';
import type { DadosPainel } from '../../../resources/js/visitas/shared/types';
import { dadosDeExemplo } from '../../../resources/js/visitas/shared/fixtures';

export function resposta(dados: DadosPainel = dadosDeExemplo, status = 200): Response {
    return new Response(JSON.stringify({ data: dados }), { status, headers: { 'Content-Type': 'application/json' } });
}

export function simularFetch(dados: DadosPainel = dadosDeExemplo) {
    const mock = vi.fn(() => Promise.resolve(resposta(dados)));
    vi.stubGlobal('fetch', mock);

    return mock;
}

export function urlsChamadas(mock: ReturnType<typeof vi.fn>): string[] {
    return mock.mock.calls.map((c) => decodeURIComponent(String(c[0])));
}

export const semVisitas: DadosPainel = {
    ...dadosDeExemplo,
    resumo: { visualizacoes: 0, visitantes: 0, anterior: { visualizacoes: 0, visitantes: 0 }, variacao: { visualizacoes: null, visitantes: null } },
    por_dia: dadosDeExemplo.por_dia?.map((d) => ({ ...d, visualizacoes: 0, visitantes: 0 })),
    paginas: [],
    origens: [],
    paises: [],
    estados: [],
    dispositivos: [],
};

import { urlDados } from './rotas';
import type { Bloco, DadosPainel, Filtros, RespostaPainel } from './types';

export class ErroDeApi extends Error {
    constructor(
        message: string,
        public readonly status: number,
    ) {
        super(message);
        this.name = 'ErroDeApi';
    }
}

/** Busca os dados do painel. Mesma origem, com os cookies de sessão do app. */
export async function buscarDados(filtros: Filtros, blocos?: readonly Bloco[], sinal?: AbortSignal): Promise<DadosPainel> {
    const resposta = await fetch(urlDados(filtros, blocos), {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal: sinal,
    });

    if (!resposta.ok) {
        throw new ErroDeApi(`HTTP ${resposta.status}`, resposta.status);
    }

    return ((await resposta.json()) as RespostaPainel).data;
}

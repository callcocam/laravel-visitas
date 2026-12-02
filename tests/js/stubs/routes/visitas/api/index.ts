// Dublê do arquivo que o Wayfinder gera no projeto (`resources/js/routes/visitas/api/index.ts`).
// Só existe para os testes e a checagem de tipos do próprio pacote.
export interface RouteQueryOptions {
    query?: Record<string, string | number | boolean | null | undefined>;
}

export const dados = (options?: RouteQueryOptions) => ({ url: dados.url(options), method: 'get' as const });

dados.definition = { methods: ['get', 'head'], url: '/visitas/api/dados' } as const;

dados.url = (options?: RouteQueryOptions): string => {
    const query = Object.entries(options?.query ?? {})
        .filter(([, valor]) => valor !== null && valor !== undefined && valor !== '')
        .map(([chave, valor]) => `${encodeURIComponent(chave)}=${encodeURIComponent(String(valor))}`)
        .join('&');

    return dados.definition.url + (query ? `?${query}` : '');
};

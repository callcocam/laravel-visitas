import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { buscarDados } from '../../shared/api';
import { textos } from '../../shared/textos';
import type { Bloco, DadosPainel, EstadoVisitas, Filtros } from '../../shared/types';

export interface OpcoesUseVisitas {
    /** Quando true, o hook não busca nada (o estado vem de um componente pai). */
    desligado?: boolean;
    /** Segundos entre atualizações automáticas; null/0 = desligado. */
    atualizarACada?: number | null;
}

interface EstadoInterno {
    dados: DadosPainel | null;
    carregando: boolean;
    erro: string | null;
}

/**
 * Busca os dados do painel para os filtros e blocos informados.
 *
 * - Refaz a busca ao montar e quando os filtros/blocos mudam (comparados por valor).
 * - Cancela a requisição anterior (AbortController) e mantém os dados antigos enquanto recarrega.
 * - Com `atualizarACada > 0` repete a busca em intervalo.
 */
export function useVisitas(filtros: Filtros, blocos: readonly Bloco[], opcoes: OpcoesUseVisitas = {}): EstadoVisitas {
    const { desligado = false, atualizarACada = null } = opcoes;

    // Chaves por valor: o objeto `filtros` pode ser novo a cada render.
    const chaveFiltros = JSON.stringify([filtros.periodo, filtros.inicio ?? null, filtros.fim ?? null, filtros.site ?? null]);
    const chaveBlocos = blocos.join(',');

    const [estado, setEstado] = useState<EstadoInterno>({ dados: null, carregando: !desligado, erro: null });
    const controlador = useRef<AbortController | null>(null);

    const filtrosEstaveis = useMemo<Filtros>(() => {
        const [periodo, inicio, fim, site] = JSON.parse(chaveFiltros) as [Filtros['periodo'], string | null, string | null, string | null];

        return { periodo, inicio, fim, site };
    }, [chaveFiltros]);

    const blocosEstaveis = useMemo<Bloco[]>(() => (chaveBlocos === '' ? [] : (chaveBlocos.split(',') as Bloco[])), [chaveBlocos]);

    const carregar = useCallback(async (): Promise<void> => {
        controlador.current?.abort();
        const atual = new AbortController();
        controlador.current = atual;

        setEstado((anterior) => ({ ...anterior, carregando: true, erro: null }));

        try {
            const dados = await buscarDados(filtrosEstaveis, blocosEstaveis, atual.signal);

            if (atual.signal.aborted) return;
            setEstado({ dados, carregando: false, erro: null });
        } catch {
            // Cancelamento (troca de filtro, desmontagem, StrictMode) não é erro.
            if (atual.signal.aborted) return;
            setEstado((anterior) => ({ ...anterior, carregando: false, erro: textos.erro }));
        }
    }, [filtrosEstaveis, blocosEstaveis]);

    useEffect(() => {
        if (desligado) return undefined;

        void carregar();

        const intervalo = atualizarACada && atualizarACada > 0 ? setInterval(() => void carregar(), atualizarACada * 1000) : null;

        return () => {
            if (intervalo !== null) clearInterval(intervalo);
            controlador.current?.abort();
        };
    }, [carregar, desligado, atualizarACada]);

    const recarregar = useCallback(() => {
        void carregar();
    }, [carregar]);

    return { dados: estado.dados, carregando: estado.carregando, erro: estado.erro, recarregar };
}

import { computed, onBeforeUnmount, onMounted, ref, shallowRef, toValue, watch } from 'vue';
import type { MaybeRefOrGetter, Ref } from 'vue';
import { buscarDados } from '../../shared/api';
import { textos } from '../../shared/textos';
import type { Bloco, DadosPainel, EstadoVisitas, Filtros } from '../../shared/types';

export interface OpcoesVisitas {
    /** Segundos entre atualizações automáticas; só liga com valor > 0. */
    atualizarACada?: number | null;
    /** Não busca nada (usado quando o estado vem do componente pai). */
    desligado?: boolean;
}

export interface RetornoVisitas {
    dados: Ref<DadosPainel | null>;
    carregando: Ref<boolean>;
    erro: Ref<string | null>;
    recarregar: () => void;
}

/**
 * Busca os dados do painel (um pedido por vez; o anterior é cancelado).
 *
 * Os dados antigos continuam disponíveis enquanto recarrega. Para montar um
 * `EstadoVisitas` (o que os blocos recebem na prop `estado`):
 *
 * ```ts
 * const v = useVisitas(filtros, TODOS_OS_BLOCOS);
 * const estado = computed<EstadoVisitas>(() => ({
 *     dados: v.dados.value, carregando: v.carregando.value, erro: v.erro.value, recarregar: v.recarregar,
 * }));
 * ```
 */
export function useVisitas(
    filtros: MaybeRefOrGetter<Filtros>,
    blocos: readonly Bloco[],
    opcoes: MaybeRefOrGetter<OpcoesVisitas> = {},
): RetornoVisitas {
    const dados = shallowRef<DadosPainel | null>(null);
    const carregando = ref(false);
    const erro = ref<string | null>(null);
    const montado = ref(false);
    let controlador: AbortController | null = null;

    const desligado = computed(() => toValue(opcoes).desligado === true);
    // Chave estável: objetos novos com o mesmo conteúdo não disparam nova busca.
    const chaveDosFiltros = computed(() => JSON.stringify(toValue(filtros)));
    const intervalo = computed(() => {
        const segundos = toValue(opcoes).atualizarACada;

        return segundos && segundos > 0 ? segundos : 0;
    });

    async function carregar(): Promise<void> {
        if (desligado.value) return;

        controlador?.abort();
        const atual = new AbortController();
        controlador = atual;
        carregando.value = true;
        erro.value = null;

        try {
            const resposta = await buscarDados(toValue(filtros), blocos, atual.signal);
            if (controlador === atual) dados.value = resposta;
        } catch (e) {
            if (atual.signal.aborted || (e instanceof DOMException && e.name === 'AbortError')) return;
            erro.value = textos.erro;
        } finally {
            if (controlador === atual) carregando.value = false;
        }
    }

    function recarregar(): void {
        void carregar();
    }

    onMounted(() => {
        montado.value = true;
        void carregar();
    });

    onBeforeUnmount(() => {
        controlador?.abort();
        montado.value = false;
    });

    watch([chaveDosFiltros, desligado], () => {
        if (montado.value) void carregar();
    });

    watch(
        [montado, intervalo, desligado],
        ([ligado, segundos, parado], _antigo, aoLimpar) => {
            if (!ligado || parado || segundos <= 0) return;
            const id = setInterval(() => void carregar(), segundos * 1000);
            aoLimpar(() => clearInterval(id));
        },
        { immediate: true },
    );

    return { dados, carregando, erro, recarregar };
}

export interface PropsComuns {
    filtros?: Filtros;
    atualizarACada?: number | null;
    estado?: EstadoVisitas;
}

export const FILTROS_PADRAO: Filtros = { periodo: '7' };

/**
 * Usado pelos blocos soltos: se vier `estado` do pai, usa ele (e não busca);
 * senão busca sozinho só os blocos de dados de que precisa.
 */
export function useEstadoDoBloco(props: PropsComuns, blocos: readonly Bloco[]) {
    const proprio = useVisitas(() => props.filtros ?? FILTROS_PADRAO, blocos, () => ({
        atualizarACada: props.atualizarACada,
        desligado: props.estado !== undefined,
    }));

    return computed<EstadoVisitas>(
        () =>
            props.estado ?? {
                dados: proprio.dados.value,
                carregando: proprio.carregando.value,
                erro: proprio.erro.value,
                recarregar: proprio.recarregar,
            },
    );
}

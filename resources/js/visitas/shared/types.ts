/**
 * Contrato de dados do painel de visitas.
 *
 * É o formato que `GET {visitas.api}/dados` devolve (dentro de `data`) e que o
 * serviço PHP `PainelDados` produz. Vue e React usam estes mesmos tipos; nenhuma
 * interface calcula números por conta própria.
 */

export type PeriodoChave = 'hoje' | '7' | '30' | '90' | 'personalizado';

export type Bloco = 'resumo' | 'por_dia' | 'paginas' | 'origens' | 'paises' | 'estados' | 'dispositivos';

export type TipoGrafico = 'linha' | 'barras';

/** O que a pessoa escolhe nos seletores. */
export interface Filtros {
    periodo: PeriodoChave;
    /** "AAAA-MM-DD"; só vale com periodo = 'personalizado'. */
    inicio?: string | null;
    fim?: string | null;
    /** `site_key`; vazio/null = todos os sites a que a pessoa tem acesso. */
    site?: string | null;
}

export interface IntervaloDatas {
    inicio: string;
    fim: string;
}

export interface PeriodoInfo extends IntervaloDatas {
    chave: PeriodoChave;
    /** Quantidade de dias, contando o primeiro e o último. */
    dias: number;
    /** Período imediatamente anterior, com a mesma duração (base da variação). */
    anterior: IntervaloDatas;
}

export interface Contagem {
    visualizacoes: number;
    /** Únicos por dia, somados no período. */
    visitantes: number;
}

export interface Resumo extends Contagem {
    anterior: Contagem;
    /** Variação em %, ou null quando o período anterior foi zero. */
    variacao: {
        visualizacoes: number | null;
        visitantes: number | null;
    };
}

export interface PontoDia extends Contagem {
    /** "AAAA-MM-DD" */
    dia: string;
}

/**
 * Linha de ranking. `codigo` é o valor bruto (caminho, "(direto)", "BR", "SC",
 * "celular") e `nome` é o texto já em português para mostrar.
 */
export interface Item extends Contagem {
    codigo: string;
    nome: string;
}

export interface DadosPainel {
    periodo: PeriodoInfo;
    /** Site filtrado, ou null para "todos". */
    site: string | null;
    /** Sites que a pessoa pode ver (alimenta o seletor; o seletor só aparece com mais de um). */
    sites: string[];
    /** Momento em que a resposta foi gerada (ISO 8601). */
    gerado_em: string;

    // Os blocos abaixo só vêm quando pedidos (`blocos=` na requisição).
    resumo?: Resumo;
    por_dia?: PontoDia[];
    paginas?: Item[];
    origens?: Item[];
    paises?: Item[];
    estados?: Item[];
    dispositivos?: Item[];
}

/** Envelope do API Resource do Laravel. */
export interface RespostaPainel {
    data: DadosPainel;
}

/** Estado de carregamento que os blocos consomem (do composable/hook `useVisitas`). */
export interface EstadoVisitas {
    dados: DadosPainel | null;
    carregando: boolean;
    erro: string | null;
    recarregar: () => void;
}

/** Props que o servidor entrega à página Inertia do painel completo. */
export interface PropsPaginaPainel {
    periodoPadrao: PeriodoChave;
    /** Segundos entre atualizações automáticas; null = desligado. */
    atualizarACada: number | null;
    grafico: TipoGrafico;
    limite: number;
}

export const PERIODOS: readonly PeriodoChave[] = ['hoje', '7', '30', '90', 'personalizado'];

export const TODOS_OS_BLOCOS: readonly Bloco[] = ['resumo', 'por_dia', 'paginas', 'origens', 'paises', 'estados', 'dispositivos'];

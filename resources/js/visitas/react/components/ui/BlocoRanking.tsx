import { useVisitas } from '../../hooks/useVisitas';
import type { Bloco, EstadoVisitas, Filtros } from '../../../shared/types';
import { Cartao } from './Cartao';
import { CorpoDoBloco } from './Estados';
import { Ranking } from './Ranking';

export interface PropsBlocoSolto {
    filtros?: Filtros;
    atualizarACada?: number | null;
    limite?: number;
    /** Estado vindo do painel; quando presente, o bloco não busca por conta própria. */
    estado?: EstadoVisitas;
}

interface BlocoRankingProps extends PropsBlocoSolto {
    bloco: Extract<Bloco, 'paginas' | 'origens' | 'dispositivos'>;
    titulo: string;
    coluna: string;
}

const FILTROS_PADRAO: Filtros = { periodo: '7' };

/** Implementação comum de Páginas, Origens e Dispositivos. */
export function BlocoRanking({ bloco, titulo, coluna, filtros = FILTROS_PADRAO, atualizarACada = null, limite = 10, estado }: BlocoRankingProps) {
    const proprio = useVisitas(filtros, [bloco], { desligado: estado !== undefined, atualizarACada });
    const atual = estado ?? proprio;

    return (
        <Cartao titulo={titulo}>
            <CorpoDoBloco estado={atual} vazio={(dados) => (dados[bloco] ?? []).length === 0}>
                {(dados) => <Ranking itens={dados[bloco] ?? []} coluna={coluna} legenda={titulo} limite={limite} />}
            </CorpoDoBloco>
        </Cartao>
    );
}

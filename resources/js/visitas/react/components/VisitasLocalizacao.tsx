import { useId } from 'react';
import { textos } from '../../shared/textos';
import type { Item } from '../../shared/types';
import type { Bloco, Filtros } from '../../shared/types';
import { useVisitas } from '../hooks/useVisitas';
import type { PropsBlocoSolto } from './ui/BlocoRanking';
import { Cartao } from './ui/Cartao';
import { CorpoDoBloco } from './ui/Estados';
import { Ranking } from './ui/Ranking';

export type VisitasLocalizacaoProps = PropsBlocoSolto;

const BLOCOS: readonly Bloco[] = ['paises', 'estados'];
const FILTROS_PADRAO: Filtros = { periodo: '7' };

interface SubRankingProps {
    titulo: string;
    coluna: string;
    itens: readonly Item[];
    limite: number;
}

function SubRanking({ titulo, coluna, itens, limite }: SubRankingProps) {
    const id = useId();

    return (
        <div role="group" aria-labelledby={id}>
            <h3 id={id} className="mb-2 text-sm font-medium text-muted-foreground">
                {titulo}
            </h3>
            <Ranking itens={itens} coluna={coluna} legenda={titulo} limite={limite} />
        </div>
    );
}

export function VisitasLocalizacao({ filtros = FILTROS_PADRAO, atualizarACada = null, limite = 10, estado }: VisitasLocalizacaoProps) {
    const proprio = useVisitas(filtros, BLOCOS, { desligado: estado !== undefined, atualizarACada });
    const atual = estado ?? proprio;

    return (
        <Cartao titulo={textos.localizacao.titulo}>
            <CorpoDoBloco estado={atual} vazio={(dados) => (dados.paises ?? []).length === 0 && (dados.estados ?? []).length === 0}>
                {(dados) => {
                    const paises = dados.paises ?? [];
                    const estados = dados.estados ?? [];

                    return (
                        <div className={estados.length > 0 && paises.length > 0 ? 'grid gap-6 lg:grid-cols-2' : 'grid gap-6'}>
                            {paises.length > 0 && (
                                <SubRanking titulo={textos.localizacao.paises} coluna={textos.localizacao.pais} itens={paises} limite={limite} />
                            )}
                            {estados.length > 0 && (
                                <SubRanking titulo={textos.localizacao.estados} coluna={textos.localizacao.estado} itens={estados} limite={limite} />
                            )}
                        </div>
                    );
                }}
            </CorpoDoBloco>
        </Cartao>
    );
}

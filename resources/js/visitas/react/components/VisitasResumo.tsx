import { useId } from 'react';
import { numero, variacao } from '../../shared/formato';
import { textos } from '../../shared/textos';
import type { Bloco, Filtros } from '../../shared/types';
import { useVisitas } from '../hooks/useVisitas';
import type { PropsBlocoSolto } from './ui/BlocoRanking';
import { BlocoErro, BlocoVazio, Esqueleto } from './ui/Estados';

export type VisitasResumoProps = Omit<PropsBlocoSolto, 'limite'>;

const BLOCOS: readonly Bloco[] = ['resumo'];
const FILTROS_PADRAO: Filtros = { periodo: '7' };
const CARTAO = 'rounded-xl border border-border bg-card p-4 text-card-foreground';

interface CartaoNumeroProps {
    rotulo: string;
    valor: number;
    variacaoPct: number | null;
    nota?: string;
}

function CartaoNumero({ rotulo, valor, variacaoPct, nota }: CartaoNumeroProps) {
    const v = variacao(variacaoPct);
    const cor =
        v.sentido === 'subiu'
            ? 'text-emerald-600 dark:text-emerald-400'
            : v.sentido === 'caiu'
              ? 'text-red-600 dark:text-red-400'
              : 'text-muted-foreground';

    return (
        <div className={CARTAO}>
            <dt className="text-sm text-muted-foreground">{rotulo}</dt>
            <dd className="mt-1">
                <span className="block text-3xl font-semibold tabular-nums">{numero(valor)}</span>
                {v.sentido === 'indefinido' ? (
                    <span className="mt-1 block text-sm text-muted-foreground">{textos.resumo.semComparacao}</span>
                ) : (
                    <span className="mt-1 block text-sm">
                        <span className={`font-medium ${cor}`}>
                            {v.seta} {v.texto}
                        </span>{' '}
                        <span className="text-muted-foreground">{textos.resumo.comparacao}</span>
                    </span>
                )}
                {nota && <span className="mt-1 block text-xs text-muted-foreground">{nota}</span>}
            </dd>
        </div>
    );
}

export function VisitasResumo({ filtros = FILTROS_PADRAO, atualizarACada = null, estado }: VisitasResumoProps) {
    const idTitulo = useId();
    const proprio = useVisitas(filtros, BLOCOS, { desligado: estado !== undefined, atualizarACada });
    const atual = estado ?? proprio;
    const resumo = atual.dados?.resumo;

    let corpo;

    if (atual.erro) {
        corpo = (
            <div className={CARTAO}>
                <BlocoErro onTentarNovamente={atual.recarregar} />
            </div>
        );
    } else if (!atual.dados) {
        corpo = (
            <div className="grid grid-cols-2 gap-3">
                <div className={CARTAO}>
                    <Esqueleto linhas={2} />
                </div>
                <div className={CARTAO}>
                    <Esqueleto linhas={2} />
                </div>
            </div>
        );
    } else if (!resumo || resumo.visualizacoes === 0) {
        corpo = (
            <div className={CARTAO}>
                <BlocoVazio />
            </div>
        );
    } else {
        corpo = (
            <dl className="grid grid-cols-2 gap-3">
                <CartaoNumero rotulo={textos.resumo.visitas} valor={resumo.visualizacoes} variacaoPct={resumo.variacao.visualizacoes} />
                <CartaoNumero
                    rotulo={textos.resumo.visitantes}
                    valor={resumo.visitantes}
                    variacaoPct={resumo.variacao.visitantes}
                    nota={textos.resumo.nota}
                />
            </dl>
        );
    }

    return (
        <section aria-labelledby={idTitulo}>
            <h2 id={idTitulo} className="sr-only">
                {textos.resumo.titulo}
            </h2>
            {corpo}
        </section>
    );
}

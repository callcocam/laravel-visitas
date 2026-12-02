import type { ReactNode } from 'react';
import { textos } from '../../../shared/textos';
import type { DadosPainel, EstadoVisitas } from '../../../shared/types';
import { BotaoAcao } from './Botao';

export interface EsqueletoProps {
    linhas?: number;
}

export function Esqueleto({ linhas = 4 }: EsqueletoProps) {
    return (
        <div role="status" aria-busy="true" className="animate-pulse space-y-2">
            <span className="sr-only">{textos.carregando}</span>
            {Array.from({ length: linhas }, (_, i) => (
                <div key={i} className="h-6 rounded-md bg-muted" />
            ))}
        </div>
    );
}

export interface BlocoErroProps {
    onTentarNovamente: () => void;
}

export function BlocoErro({ onTentarNovamente }: BlocoErroProps) {
    return (
        <div role="alert" className="flex flex-col items-start gap-3">
            <p className="text-sm text-red-600 dark:text-red-400">{textos.erro}</p>
            <BotaoAcao onClick={onTentarNovamente}>{textos.tentarNovamente}</BotaoAcao>
        </div>
    );
}

export function BlocoVazio() {
    return (
        <div className="py-6 text-center">
            <p className="text-sm font-medium">{textos.vazio}</p>
            <p className="mt-1 text-sm text-muted-foreground">{textos.vazioDica}</p>
        </div>
    );
}

export interface CorpoDoBlocoProps {
    estado: EstadoVisitas;
    /** Decide se os dados recebidos contam como "sem visitas". */
    vazio: (dados: DadosPainel) => boolean;
    linhasEsqueleto?: number;
    children: (dados: DadosPainel) => ReactNode;
}

/** Escolhe entre erro, carregando, vazio e conteúdo. */
export function CorpoDoBloco({ estado, vazio, linhasEsqueleto, children }: CorpoDoBlocoProps) {
    if (estado.erro) return <BlocoErro onTentarNovamente={estado.recarregar} />;
    if (!estado.dados) return <Esqueleto linhas={linhasEsqueleto} />;
    if (vazio(estado.dados)) return <BlocoVazio />;

    return <>{children(estado.dados)}</>;
}

import { textos } from '../../shared/textos';
import { BlocoRanking } from './ui/BlocoRanking';
import type { PropsBlocoSolto } from './ui/BlocoRanking';

export type VisitasPaginasProps = PropsBlocoSolto;

export function VisitasPaginas(props: VisitasPaginasProps) {
    return <BlocoRanking {...props} bloco="paginas" titulo={textos.paginas.titulo} coluna={textos.paginas.coluna} />;
}

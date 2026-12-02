import { textos } from '../../shared/textos';
import { BlocoRanking } from './ui/BlocoRanking';
import type { PropsBlocoSolto } from './ui/BlocoRanking';

export type VisitasOrigensProps = PropsBlocoSolto;

export function VisitasOrigens(props: VisitasOrigensProps) {
    return <BlocoRanking {...props} bloco="origens" titulo={textos.origens.titulo} coluna={textos.origens.coluna} />;
}

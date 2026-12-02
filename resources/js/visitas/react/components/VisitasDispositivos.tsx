import { textos } from '../../shared/textos';
import { BlocoRanking } from './ui/BlocoRanking';
import type { PropsBlocoSolto } from './ui/BlocoRanking';

export type VisitasDispositivosProps = PropsBlocoSolto;

export function VisitasDispositivos(props: VisitasDispositivosProps) {
    return <BlocoRanking {...props} bloco="dispositivos" titulo={textos.dispositivos.titulo} coluna={textos.dispositivos.coluna} />;
}

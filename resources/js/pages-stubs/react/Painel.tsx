import { VisitasPainel } from '@/visitas/react/components/VisitasPainel';
import type { PropsPaginaPainel } from '@/visitas/shared/types';

// Para usar o layout do projeto, atribua-o à página (sem importar Inertia aqui):
//   Painel.layout = (page: ReactNode) => <AppLayout>{page}</AppLayout>;
export default function Painel({ periodoPadrao, atualizarACada, grafico, limite }: PropsPaginaPainel) {
    return <VisitasPainel periodoPadrao={periodoPadrao} atualizarACada={atualizarACada} grafico={grafico} limite={limite} />;
}

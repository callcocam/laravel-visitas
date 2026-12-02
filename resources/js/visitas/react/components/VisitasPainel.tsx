import { useState } from 'react';
import { textos } from '../../shared/textos';
import { TODOS_OS_BLOCOS } from '../../shared/types';
import type { Filtros, PeriodoChave, TipoGrafico } from '../../shared/types';
import { useVisitas } from '../hooks/useVisitas';
import { VisitasDispositivos } from './VisitasDispositivos';
import { VisitasFiltros } from './VisitasFiltros';
import { VisitasGrafico } from './VisitasGrafico';
import { VisitasLocalizacao } from './VisitasLocalizacao';
import { VisitasOrigens } from './VisitasOrigens';
import { VisitasPaginas } from './VisitasPaginas';
import { VisitasResumo } from './VisitasResumo';

export interface VisitasPainelProps {
    periodoPadrao?: PeriodoChave;
    atualizarACada?: number | null;
    grafico?: TipoGrafico;
    /** Quantos itens mostrar em cada ranking. */
    limite?: number;
    site?: string | null;
}

/** "02/12/2026 14:30" (horário local do navegador). */
function dataEHora(iso: string): string {
    const data = new Date(iso);

    return `${data.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' })} ${data.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })}`;
}

export function VisitasPainel({ periodoPadrao = '7', atualizarACada = null, grafico = 'linha', limite = 10, site = null }: VisitasPainelProps) {
    const [filtros, setFiltros] = useState<Filtros>({ periodo: periodoPadrao, site });

    // Uma única requisição com todos os blocos; os filhos só recebem o estado.
    const estado = useVisitas(filtros, TODOS_OS_BLOCOS, { atualizarACada });

    return (
        <div className="flex flex-col gap-4">
            <header className="flex flex-wrap items-baseline justify-between gap-2">
                <h1 className="text-xl font-semibold">{textos.titulo}</h1>
                {estado.dados && (
                    <p className="text-sm text-muted-foreground">
                        {textos.atualizadoEm} {dataEHora(estado.dados.gerado_em)}
                    </p>
                )}
            </header>

            <VisitasFiltros value={filtros} onChange={setFiltros} sites={estado.dados?.sites ?? []} />

            <div className="grid gap-4 md:grid-cols-2">
                <div className="md:col-span-2">
                    <VisitasResumo estado={estado} />
                </div>
                <div className="md:col-span-2">
                    <VisitasGrafico estado={estado} tipo={grafico} />
                </div>
                <VisitasPaginas estado={estado} limite={limite} />
                <VisitasOrigens estado={estado} limite={limite} />
                <div className="md:col-span-2">
                    <VisitasLocalizacao estado={estado} limite={limite} />
                </div>
                <VisitasDispositivos estado={estado} limite={limite} />
            </div>
        </div>
    );
}

import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { paraData } from '../../shared/formato';
import { textos } from '../../shared/textos';
import { PERIODOS } from '../../shared/types';
import type { Filtros, PeriodoChave } from '../../shared/types';
import { BotaoAcao, BotaoSegmento } from './ui/Botao';

export interface VisitasFiltrosProps {
    value: Filtros;
    onChange: (filtros: Filtros) => void;
    sites?: string[];
}

// Mensagens de validação do período personalizado (não existem em shared/textos.ts).
const mensagens = {
    datasObrigatorias: 'Informe as duas datas.',
    inicioDepoisDoFim: 'A data inicial não pode ser depois da data final.',
    periodoLongo: 'O período máximo é de 366 dias.',
} as const;

const MAXIMO_DE_DIAS = 366;
const DIA_EM_MS = 86_400_000;

function validar(inicio: string, fim: string): string | null {
    if (!inicio || !fim) return mensagens.datasObrigatorias;
    if (inicio > fim) return mensagens.inicioDepoisDoFim;

    const dias = Math.round((paraData(fim).getTime() - paraData(inicio).getTime()) / DIA_EM_MS) + 1;

    return dias > MAXIMO_DE_DIAS ? mensagens.periodoLongo : null;
}

const CAMPO =
    'min-h-10 rounded-md border border-border bg-background px-3 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring md:min-h-9';

export function VisitasFiltros({ value, onChange, sites = [] }: VisitasFiltrosProps) {
    const idSite = useId();
    const idDe = useId();
    const idAte = useId();
    const idErro = useId();

    const [personalizado, setPersonalizado] = useState(value.periodo === 'personalizado');
    const [inicio, setInicio] = useState(value.inicio ?? '');
    const [fim, setFim] = useState(value.fim ?? '');
    const [erro, setErro] = useState<string | null>(null);

    function escolher(periodo: PeriodoChave) {
        setErro(null);

        if (periodo === 'personalizado') {
            setPersonalizado(true);

            return;
        }

        setPersonalizado(false);
        onChange({ ...value, periodo, inicio: null, fim: null });
    }

    function aplicar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();

        const problema = validar(inicio, fim);
        setErro(problema);

        if (problema === null) onChange({ ...value, periodo: 'personalizado', inicio, fim });
    }

    return (
        <div className="flex flex-col gap-3">
            <div className="flex flex-wrap items-end gap-3">
                <div role="group" aria-label={textos.periodoLabel} className="flex flex-wrap gap-1">
                    {PERIODOS.map((periodo) => (
                        <BotaoSegmento
                            key={periodo}
                            pressionado={periodo === 'personalizado' ? personalizado : !personalizado && value.periodo === periodo}
                            onClick={() => escolher(periodo)}
                        >
                            {textos.periodos[periodo]}
                        </BotaoSegmento>
                    ))}
                </div>

                {sites.length > 1 && (
                    <div className="flex flex-col gap-1">
                        <label htmlFor={idSite} className="text-sm text-muted-foreground">
                            {textos.site}
                        </label>
                        <select
                            id={idSite}
                            className={CAMPO}
                            value={value.site ?? ''}
                            onChange={(e) => onChange({ ...value, site: e.target.value === '' ? null : e.target.value })}
                        >
                            <option value="">{textos.todosOsSites}</option>
                            {sites.map((site) => (
                                <option key={site} value={site}>
                                    {site}
                                </option>
                            ))}
                        </select>
                    </div>
                )}
            </div>

            {personalizado && (
                <form onSubmit={aplicar} noValidate className="flex flex-wrap items-end gap-3">
                    <div className="flex flex-col gap-1">
                        <label htmlFor={idDe} className="text-sm text-muted-foreground">
                            {textos.de}
                        </label>
                        <input
                            id={idDe}
                            type="date"
                            className={CAMPO}
                            value={inicio}
                            aria-describedby={erro ? idErro : undefined}
                            onChange={(e) => setInicio(e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label htmlFor={idAte} className="text-sm text-muted-foreground">
                            {textos.ate}
                        </label>
                        <input
                            id={idAte}
                            type="date"
                            className={CAMPO}
                            value={fim}
                            aria-describedby={erro ? idErro : undefined}
                            onChange={(e) => setFim(e.target.value)}
                        />
                    </div>
                    <BotaoAcao type="submit">{textos.aplicar}</BotaoAcao>
                    {erro && (
                        <p id={idErro} role="alert" className="w-full text-sm text-red-600 dark:text-red-400">
                            {erro}
                        </p>
                    )}
                </form>
            )}
        </div>
    );
}

import type { ReactNode } from 'react';

export interface BotaoSegmentoProps {
    pressionado: boolean;
    onClick: () => void;
    children: ReactNode;
}

const base =
    'inline-flex min-h-10 items-center justify-center rounded-md border px-3 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring md:min-h-9';

/** Botão de segmento/alternância (usa aria-pressed). */
export function BotaoSegmento({ pressionado, onClick, children }: BotaoSegmentoProps) {
    const estilo = pressionado
        ? 'border-primary bg-primary text-primary-foreground'
        : 'border-border bg-background text-foreground hover:bg-muted';

    return (
        <button type="button" aria-pressed={pressionado} onClick={onClick} className={`${base} ${estilo}`}>
            {children}
        </button>
    );
}

export interface BotaoAcaoProps {
    onClick?: () => void;
    type?: 'button' | 'submit';
    children: ReactNode;
}

export function BotaoAcao({ onClick, type = 'button', children }: BotaoAcaoProps) {
    return (
        <button
            type={type}
            onClick={onClick}
            className={`${base} border-border bg-background text-foreground hover:bg-muted`}
        >
            {children}
        </button>
    );
}

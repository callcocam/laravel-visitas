import { useId } from 'react';
import type { ReactNode } from 'react';

export interface CartaoProps {
    titulo: string;
    /** Controles à direita do título. */
    acao?: ReactNode;
    className?: string;
    children: ReactNode;
}

/** Cartão de um bloco: <section> rotulada pelo título. */
export function Cartao({ titulo, acao, className = '', children }: CartaoProps) {
    const idTitulo = useId();

    return (
        <section
            aria-labelledby={idTitulo}
            className={`rounded-xl border border-border bg-card p-4 text-card-foreground ${className}`.trim()}
        >
            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 id={idTitulo} className="text-base font-semibold">
                    {titulo}
                </h2>
                {acao}
            </div>
            {children}
        </section>
    );
}

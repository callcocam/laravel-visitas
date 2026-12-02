import { numero } from '../../../shared/formato';
import { textos } from '../../../shared/textos';
import type { Item } from '../../../shared/types';

export interface RankingProps {
    itens: readonly Item[];
    /** Cabeçalho da primeira coluna (Página, Origem…). */
    coluna: string;
    /** Legenda da tabela (só para leitores de tela). */
    legenda: string;
    limite?: number;
}

/** Tabela de ranking com barra proporcional ao maior valor. */
export function Ranking({ itens, coluna, legenda, limite = 10 }: RankingProps) {
    const visiveis = itens.slice(0, limite);
    const maior = Math.max(1, ...visiveis.map((item) => item.visualizacoes));

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <caption className="sr-only">{legenda}</caption>
                <thead>
                    <tr className="text-left text-muted-foreground">
                        <th scope="col" className="pb-2 pr-3 font-medium">
                            {coluna}
                        </th>
                        <th scope="col" className="pb-2 pl-3 text-right font-medium">
                            {textos.visualizacoes}
                        </th>
                        <th scope="col" className="pb-2 pl-3 text-right font-medium">
                            {textos.visitantes}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {visiveis.map((item) => (
                        <tr key={item.codigo} className="border-t border-border">
                            <th scope="row" className="min-w-40 py-2 pr-3 text-left font-normal">
                                <span className="block break-all">{item.nome}</span>
                                <span aria-hidden="true" className="mt-1 block h-1.5 rounded-full bg-muted">
                                    <span
                                        className="block h-full rounded-full bg-primary"
                                        style={{ width: `${(item.visualizacoes / maior) * 100}%` }}
                                    />
                                </span>
                            </th>
                            <td className="py-2 pl-3 text-right tabular-nums">{numero(item.visualizacoes)}</td>
                            <td className="py-2 pl-3 text-right tabular-nums">{numero(item.visitantes)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

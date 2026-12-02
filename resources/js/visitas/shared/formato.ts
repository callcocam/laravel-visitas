/** Formatação brasileira de números, porcentagens e datas. */

const inteiro = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 0 });
const decimal = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

export function numero(valor: number): string {
    return inteiro.format(valor);
}

export interface VariacaoFormatada {
    /** '▲', '▼' ou '=' (ou '' quando não há base de comparação). */
    seta: '▲' | '▼' | '=' | '';
    /** "12,5%" (sempre positivo); "" sem base de comparação. */
    texto: string;
    sentido: 'subiu' | 'caiu' | 'igual' | 'indefinido';
}

export function variacao(valor: number | null | undefined): VariacaoFormatada {
    if (valor === null || valor === undefined || Number.isNaN(valor)) {
        return { seta: '', texto: '', sentido: 'indefinido' };
    }

    const texto = `${decimal.format(Math.abs(valor))}%`;

    if (valor > 0) return { seta: '▲', texto, sentido: 'subiu' };
    if (valor < 0) return { seta: '▼', texto, sentido: 'caiu' };

    return { seta: '=', texto, sentido: 'igual' };
}

/** "AAAA-MM-DD" como data local (sem deslocar por fuso horário). */
export function paraData(iso: string): Date {
    const [ano, mes, dia] = iso.slice(0, 10).split('-').map(Number);

    return new Date(ano, mes - 1, dia);
}

/** "01/12" */
export function dataCurta(iso: string): string {
    return paraData(iso).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
}

/** "01/12/2026" */
export function dataLonga(iso: string): string {
    return paraData(iso).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

/** "ter., 01/12" — para tooltips. */
export function dataComDiaDaSemana(iso: string): string {
    return paraData(iso).toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit' });
}

/** "01/12 a 07/12" ou "01/12/2026" (um dia só). */
export function intervalo(inicio: string, fim: string): string {
    return inicio === fim ? dataLonga(inicio) : `${dataCurta(inicio)} a ${dataCurta(fim)}`;
}

/** Hoje como "AAAA-MM-DD" no horário local do navegador. */
export function hojeIso(): string {
    const d = new Date();

    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

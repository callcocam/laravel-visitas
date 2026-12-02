import { useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { dataComDiaDaSemana, dataCurta, numero } from '../../shared/formato';
import { textos } from '../../shared/textos';
import type { Bloco, Filtros, PontoDia, TipoGrafico } from '../../shared/types';
import { useVisitas } from '../hooks/useVisitas';
import type { PropsBlocoSolto } from './ui/BlocoRanking';
import { BotaoSegmento } from './ui/Botao';
import { Cartao } from './ui/Cartao';
import { CorpoDoBloco } from './ui/Estados';

export interface VisitasGraficoProps extends Omit<PropsBlocoSolto, 'limite'> {
    tipo?: TipoGrafico;
}

const BLOCOS: readonly Bloco[] = ['por_dia'];
const FILTROS_PADRAO: Filtros = { periodo: '7' };

const LARGURA = 640;
const ALTURA = 260;
const MARGEM = { topo: 12, direita: 12, base: 28, esquerda: 44 };
const AREA_L = LARGURA - MARGEM.esquerda - MARGEM.direita;
const AREA_A = ALTURA - MARGEM.topo - MARGEM.base;
const DIVISOES = 4;

function passoAgradavel(max: number): number {
    const bruto = max / DIVISOES;
    const magnitude = 10 ** Math.floor(Math.log10(bruto));
    const fator = bruto / magnitude;
    const multiplo = fator <= 1 ? 1 : fator <= 2 ? 2 : fator <= 5 ? 5 : 10;

    return Math.max(1, multiplo * magnitude);
}

function rotuloDoPonto(ponto: PontoDia): string {
    return `${dataComDiaDaSemana(ponto.dia)}: ${numero(ponto.visualizacoes)} ${textos.visualizacoes.toLowerCase()}, ${numero(ponto.visitantes)} ${textos.visitantes.toLowerCase()}`;
}

interface GraficoSvgProps {
    pontos: readonly PontoDia[];
    tipo: TipoGrafico;
}

function GraficoSvg({ pontos, tipo }: GraficoSvgProps) {
    const [ativo, setAtivo] = useState<number | null>(null);
    const alvos = useRef<(SVGRectElement | null)[]>([]);

    const n = pontos.length;
    const maximo = Math.max(1, ...pontos.map((p) => Math.max(p.visualizacoes, p.visitantes)));
    const passo = passoAgradavel(maximo);
    const topo = passo * DIVISOES;
    const faixa = AREA_L / n;

    const x = (i: number) => MARGEM.esquerda + faixa * (i + 0.5);
    const y = (valor: number) => MARGEM.topo + AREA_A - (valor / topo) * AREA_A;
    const linha = (campo: 'visualizacoes' | 'visitantes') =>
        pontos.map((p, i) => `${i === 0 ? 'M' : 'L'}${x(i).toFixed(1)} ${y(p[campo]).toFixed(1)}`).join(' ');

    const passoRotulos = Math.ceil(n / 6);

    function aoTeclar(evento: KeyboardEvent<SVGRectElement>, i: number) {
        const destino = evento.key === 'ArrowRight' ? i + 1 : evento.key === 'ArrowLeft' ? i - 1 : evento.key === 'Home' ? 0 : evento.key === 'End' ? n - 1 : null;

        if (destino === null) return;
        evento.preventDefault();
        alvos.current[destino]?.focus();
    }

    const pontoAtivo = ativo !== null ? pontos[ativo] : null;
    const esquerdaPct = ativo !== null ? Math.min(88, Math.max(12, (x(ativo) / LARGURA) * 100)) : 0;
    const topoPct = pontoAtivo ? (y(pontoAtivo.visualizacoes) / ALTURA) * 100 : 0;

    return (
        <div className="relative">
            <svg
                viewBox={`0 0 ${LARGURA} ${ALTURA}`}
                className="h-auto w-full"
                role="group"
                aria-label={textos.grafico.descricao}
                onMouseLeave={() => setAtivo(null)}
            >
                {Array.from({ length: DIVISOES + 1 }, (_, k) => {
                    const valor = k * passo;

                    return (
                        <g key={k}>
                            <line x1={MARGEM.esquerda} x2={LARGURA - MARGEM.direita} y1={y(valor)} y2={y(valor)} className="stroke-border" strokeWidth={1} />
                            <text x={MARGEM.esquerda - 6} y={y(valor)} textAnchor="end" dominantBaseline="middle" className="fill-muted-foreground text-[11px]">
                                {numero(valor)}
                            </text>
                        </g>
                    );
                })}

                {pontos.map((p, i) =>
                    i % passoRotulos === 0 ? (
                        <text key={p.dia} x={x(i)} y={ALTURA - 8} textAnchor="middle" className="fill-muted-foreground text-[11px]">
                            {dataCurta(p.dia)}
                        </text>
                    ) : null,
                )}

                {tipo === 'linha' ? (
                    <>
                        <path d={linha('visitantes')} fill="none" className="stroke-muted-foreground" strokeWidth={2} strokeDasharray="5 4" strokeLinejoin="round" />
                        <path d={linha('visualizacoes')} fill="none" className="stroke-primary" strokeWidth={2.5} strokeLinejoin="round" />
                        {pontos.map((p, i) =>
                            n <= 31 || ativo === i ? (
                                <circle key={p.dia} cx={x(i)} cy={y(p.visualizacoes)} r={ativo === i ? 5 : 3} className="fill-primary" />
                            ) : null,
                        )}
                    </>
                ) : (
                    pontos.map((p, i) => {
                        const largura = faixa * 0.6;
                        const larguraMenor = largura * 0.5;

                        return (
                            <g key={p.dia}>
                                <rect x={x(i) - largura / 2} y={y(p.visualizacoes)} width={largura} height={y(0) - y(p.visualizacoes)} rx={2} className="fill-primary" />
                                <rect x={x(i) - larguraMenor / 2} y={y(p.visitantes)} width={larguraMenor} height={y(0) - y(p.visitantes)} rx={1} className="fill-muted-foreground" />
                            </g>
                        );
                    })
                )}

                {pontos.map((p, i) => (
                    <rect
                        key={p.dia}
                        ref={(el) => {
                            alvos.current[i] = el;
                        }}
                        x={x(i) - faixa / 2}
                        y={MARGEM.topo}
                        width={faixa}
                        height={AREA_A}
                        tabIndex={0}
                        role="img"
                        aria-label={rotuloDoPonto(p)}
                        className="fill-transparent outline-none hover:fill-primary/10 focus-visible:fill-primary/15 focus-visible:stroke-ring focus-visible:stroke-2"
                        onMouseEnter={() => setAtivo(i)}
                        onFocus={() => setAtivo(i)}
                        onBlur={() => setAtivo((atual) => (atual === i ? null : atual))}
                        onKeyDown={(e) => aoTeclar(e, i)}
                    />
                ))}
            </svg>

            {pontoAtivo && (
                <div
                    role="tooltip"
                    className="pointer-events-none absolute -mt-2 -translate-x-1/2 -translate-y-full rounded-md border border-border bg-popover px-2 py-1 text-xs whitespace-nowrap text-popover-foreground shadow-md"
                    style={{ left: `${esquerdaPct}%`, top: `${topoPct}%` }}
                >
                    <span className="block font-medium">{dataComDiaDaSemana(pontoAtivo.dia)}</span>
                    <span className="block">
                        {textos.visualizacoes}: {numero(pontoAtivo.visualizacoes)}
                    </span>
                    <span className="block">
                        {textos.visitantes}: {numero(pontoAtivo.visitantes)}
                    </span>
                </div>
            )}

            <ul className="mt-2 flex flex-wrap gap-4 text-xs text-muted-foreground">
                <li className="flex items-center gap-2">
                    <span aria-hidden="true" className="inline-block h-0.5 w-5 bg-primary" />
                    {textos.visualizacoes}
                </li>
                <li className="flex items-center gap-2">
                    <span aria-hidden="true" className="inline-block w-5 border-t-2 border-dashed border-muted-foreground" />
                    {textos.visitantes}
                </li>
            </ul>
        </div>
    );
}

function TabelaDias({ pontos }: { pontos: readonly PontoDia[] }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <caption className="sr-only">{textos.grafico.titulo}</caption>
                <thead>
                    <tr className="text-left text-muted-foreground">
                        <th scope="col" className="pb-2 pr-3 font-medium">
                            {textos.grafico.dia}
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
                    {pontos.map((p) => (
                        <tr key={p.dia} className="border-t border-border">
                            <th scope="row" className="py-2 pr-3 text-left font-normal">
                                {dataComDiaDaSemana(p.dia)}
                            </th>
                            <td className="py-2 pl-3 text-right tabular-nums">{numero(p.visualizacoes)}</td>
                            <td className="py-2 pl-3 text-right tabular-nums">{numero(p.visitantes)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export function VisitasGrafico({ filtros = FILTROS_PADRAO, atualizarACada = null, estado, tipo = 'linha' }: VisitasGraficoProps) {
    const proprio = useVisitas(filtros, BLOCOS, { desligado: estado !== undefined, atualizarACada });
    const atual = estado ?? proprio;
    const [tipoAtual, setTipoAtual] = useState<TipoGrafico>(tipo);
    const [comoTabela, setComoTabela] = useState(false);

    const controles = (
        <div className="flex flex-wrap items-center gap-2">
            {!comoTabela && (
                <div role="group" aria-label={textos.grafico.tipo} className="flex gap-1">
                    <BotaoSegmento pressionado={tipoAtual === 'linha'} onClick={() => setTipoAtual('linha')}>
                        {textos.grafico.linha}
                    </BotaoSegmento>
                    <BotaoSegmento pressionado={tipoAtual === 'barras'} onClick={() => setTipoAtual('barras')}>
                        {textos.grafico.barras}
                    </BotaoSegmento>
                </div>
            )}
            <BotaoSegmento pressionado={comoTabela} onClick={() => setComoTabela((v) => !v)}>
                {comoTabela ? textos.grafico.verGrafico : textos.grafico.verTabela}
            </BotaoSegmento>
        </div>
    );

    return (
        <Cartao titulo={textos.grafico.titulo} acao={atual.dados ? controles : undefined}>
            <CorpoDoBloco
                estado={atual}
                linhasEsqueleto={6}
                vazio={(dados) => (dados.por_dia ?? []).every((p) => p.visualizacoes === 0 && p.visitantes === 0)}
            >
                {(dados) => {
                    const pontos = dados.por_dia ?? [];

                    return comoTabela ? <TabelaDias pontos={pontos} /> : <GraficoSvg pontos={pontos} tipo={tipoAtual} />;
                }}
            </CorpoDoBloco>
        </Cartao>
    );
}

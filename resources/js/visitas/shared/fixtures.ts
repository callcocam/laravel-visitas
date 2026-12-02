import type { DadosPainel } from './types';

/** Dados de exemplo (usados nos testes e nas capturas de tela do README). */
export const dadosDeExemplo: DadosPainel = {
    periodo: { chave: '7', inicio: '2026-11-26', fim: '2026-12-02', dias: 7, anterior: { inicio: '2026-11-19', fim: '2026-11-25' } },
    site: null,
    sites: ['noazul', 'rastro'],
    gerado_em: '2026-12-02T14:30:00-03:00',
    resumo: {
        visualizacoes: 1520,
        visitantes: 640,
        anterior: { visualizacoes: 1210, visitantes: 598 },
        variacao: { visualizacoes: 25.6, visitantes: 7.0 },
    },
    por_dia: [
        { dia: '2026-11-26', visualizacoes: 180, visitantes: 80 },
        { dia: '2026-11-27', visualizacoes: 210, visitantes: 90 },
        { dia: '2026-11-28', visualizacoes: 150, visitantes: 70 },
        { dia: '2026-11-29', visualizacoes: 120, visitantes: 55 },
        { dia: '2026-11-30', visualizacoes: 260, visitantes: 110 },
        { dia: '2026-12-01', visualizacoes: 330, visitantes: 140 },
        { dia: '2026-12-02', visualizacoes: 270, visitantes: 95 },
    ],
    paginas: [
        { codigo: '/', nome: '/', visualizacoes: 820, visitantes: 410 },
        { codigo: '/precos', nome: '/precos', visualizacoes: 301, visitantes: 188 },
        { codigo: '/blog/como-comecar', nome: '/blog/como-comecar', visualizacoes: 140, visitantes: 96 },
    ],
    origens: [
        { codigo: '(direto)', nome: 'Direto', visualizacoes: 610, visitantes: 300 },
        { codigo: 'instagram', nome: 'instagram', visualizacoes: 402, visitantes: 180 },
        { codigo: 'google.com', nome: 'google.com', visualizacoes: 288, visitantes: 150 },
    ],
    paises: [
        { codigo: 'BR', nome: 'Brasil', visualizacoes: 1390, visitantes: 590 },
        { codigo: 'PT', nome: 'Portugal', visualizacoes: 60, visitantes: 30 },
        { codigo: 'desconhecido', nome: 'Desconhecido', visualizacoes: 40, visitantes: 20 },
    ],
    estados: [
        { codigo: 'SC', nome: 'Santa Catarina', visualizacoes: 540, visitantes: 230 },
        { codigo: 'SP', nome: 'São Paulo', visualizacoes: 310, visitantes: 140 },
        { codigo: 'PR', nome: 'Paraná', visualizacoes: 150, visitantes: 70 },
    ],
    dispositivos: [
        { codigo: 'celular', nome: 'Celular', visualizacoes: 1040, visitantes: 430 },
        { codigo: 'computador', nome: 'Computador', visualizacoes: 430, visitantes: 190 },
        { codigo: 'tablet', nome: 'Tablet', visualizacoes: 50, visitantes: 20 },
    ],
};

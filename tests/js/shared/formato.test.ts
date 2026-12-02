import { describe, expect, it } from 'vitest';
import { dataComDiaDaSemana, dataCurta, dataLonga, intervalo, numero, variacao } from '../../../resources/js/visitas/shared/formato';
import { urlDados } from '../../../resources/js/visitas/shared/rotas';

describe('formato', () => {
    it('formata números no padrão brasileiro', () => {
        expect(numero(1520)).toBe('1.520');
        expect(numero(0)).toBe('0');
    });

    it('formata a variação com seta e vírgula decimal', () => {
        expect(variacao(25.6)).toEqual({ seta: '▲', texto: '25,6%', sentido: 'subiu' });
        expect(variacao(-3)).toEqual({ seta: '▼', texto: '3,0%', sentido: 'caiu' });
        expect(variacao(0)).toEqual({ seta: '=', texto: '0,0%', sentido: 'igual' });
        expect(variacao(null)).toEqual({ seta: '', texto: '', sentido: 'indefinido' });
    });

    it('formata datas sem deslocar por fuso', () => {
        expect(dataCurta('2026-12-01')).toBe('01/12');
        expect(dataLonga('2026-12-01')).toBe('01/12/2026');
        expect(dataComDiaDaSemana('2026-12-01')).toMatch(/ter.*01\/12/);
        expect(intervalo('2026-11-25', '2026-12-01')).toBe('25/11 a 01/12');
        expect(intervalo('2026-12-01', '2026-12-01')).toBe('01/12/2026');
    });
});

describe('urlDados (Wayfinder)', () => {
    it('monta a URL com período, site e blocos', () => {
        expect(urlDados({ periodo: '7' })).toBe('/visitas/api/dados?periodo=7');
        expect(urlDados({ periodo: '30', site: 'noazul' }, ['resumo', 'por_dia'])).toBe('/visitas/api/dados?periodo=30&site=noazul&blocos=resumo%2Cpor_dia');
    });

    it('só envia início e fim no período personalizado', () => {
        expect(urlDados({ periodo: 'personalizado', inicio: '2026-11-01', fim: '2026-11-30' })).toBe('/visitas/api/dados?periodo=personalizado&inicio=2026-11-01&fim=2026-11-30');
        expect(urlDados({ periodo: '7', inicio: '2026-11-01', fim: '2026-11-30' })).toBe('/visitas/api/dados?periodo=7');
    });
});

import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { VisitasDispositivos } from '../../../resources/js/visitas/react/components/VisitasDispositivos';
import { VisitasLocalizacao } from '../../../resources/js/visitas/react/components/VisitasLocalizacao';
import { VisitasOrigens } from '../../../resources/js/visitas/react/components/VisitasOrigens';
import { VisitasPaginas } from '../../../resources/js/visitas/react/components/VisitasPaginas';
import { VisitasResumo } from '../../../resources/js/visitas/react/components/VisitasResumo';
import { dadosDeExemplo } from '../../../resources/js/visitas/shared/fixtures';
import { comDados, simularFalha, simularFetch, urlsPedidas } from './ajuda';

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('VisitasResumo', () => {
    it('mostra números pt-BR, variações e a nota', async () => {
        const fetchMock = simularFetch();
        render(<VisitasResumo />);

        expect(await screen.findByText('1.520')).toBeInTheDocument();
        expect(screen.getByText('640')).toBeInTheDocument();
        expect(screen.getByText('▲ 25,6%')).toBeInTheDocument();
        expect(screen.getByText('▲ 7,0%')).toBeInTheDocument();
        expect(screen.getAllByText('em relação ao período anterior')).toHaveLength(2);
        expect(screen.getByText('Únicos por dia, somados no período.')).toBeInTheDocument();
        expect(urlsPedidas(fetchMock)).toEqual(['/visitas/api/dados?periodo=7&blocos=resumo']);
    });

    it('mostra seta para baixo e "sem dados" quando a variação é nula', async () => {
        const base = dadosDeExemplo.resumo!;
        simularFetch(comDados({ resumo: { ...base, variacao: { visualizacoes: -3.2, visitantes: null } } }));
        render(<VisitasResumo />);

        expect(await screen.findByText('▼ 3,2%')).toBeInTheDocument();
        expect(screen.getByText('sem dados no período anterior')).toBeInTheDocument();
    });

    it('mostra o esqueleto enquanto carrega', () => {
        simularFetch();
        render(<VisitasResumo />);

        expect(screen.getAllByRole('status').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Carregando').length).toBeGreaterThan(0);
    });

    it('mostra o estado vazio sem visitas', async () => {
        const base = dadosDeExemplo.resumo!;
        simularFetch(comDados({ resumo: { ...base, visualizacoes: 0, visitantes: 0 } }));
        render(<VisitasResumo />);

        expect(await screen.findByText('Ainda sem visitas neste período')).toBeInTheDocument();
    });

    it('mostra o erro e se recupera ao tentar novamente', async () => {
        const falha = simularFalha();
        const usuario = userEvent.setup();
        render(<VisitasResumo />);

        const alerta = await screen.findByRole('alert');
        expect(within(alerta).getByText('Não foi possível carregar os dados.')).toBeInTheDocument();
        expect(falha).toHaveBeenCalledTimes(1);

        const ok = simularFetch();
        await usuario.click(screen.getByRole('button', { name: 'Tentar novamente' }));

        expect(await screen.findByText('1.520')).toBeInTheDocument();
        expect(ok).toHaveBeenCalledTimes(1);
        expect(screen.queryByRole('alert')).not.toBeInTheDocument();
    });

    it('não busca quando recebe `estado` pronto', () => {
        const fetchMock = simularFetch();
        render(<VisitasResumo estado={{ dados: dadosDeExemplo, carregando: false, erro: null, recarregar: vi.fn() }} />);

        expect(screen.getByText('1.520')).toBeInTheDocument();
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('não refaz a requisição quando só a identidade de `filtros` muda', async () => {
        const fetchMock = simularFetch();
        const { rerender } = render(<VisitasResumo filtros={{ periodo: '30' }} />);
        await screen.findByText('1.520');

        rerender(<VisitasResumo filtros={{ periodo: '30' }} />);
        expect(fetchMock).toHaveBeenCalledTimes(1);

        rerender(<VisitasResumo filtros={{ periodo: '90' }} />);
        await screen.findByText('1.520');
        expect(urlsPedidas(fetchMock)).toEqual(['/visitas/api/dados?periodo=30&blocos=resumo', '/visitas/api/dados?periodo=90&blocos=resumo']);
    });
});

describe('rankings', () => {
    it('VisitasPaginas mostra tabela semântica com números pt-BR e respeita o limite', async () => {
        const fetchMock = simularFetch();
        const { rerender } = render(<VisitasPaginas />);

        const tabela = await screen.findByRole('table');
        expect(within(tabela).getAllByRole('columnheader').map((c) => c.textContent)).toEqual(['Página', 'Visualizações', 'Visitantes']);
        expect(within(tabela).getAllByRole('columnheader')[0]).toHaveAttribute('scope', 'col');
        expect(within(tabela).getByText('/precos')).toBeInTheDocument();
        expect(within(tabela).getByText('820')).toBeInTheDocument();
        expect(within(tabela).getAllByRole('row')).toHaveLength(4);
        expect(urlsPedidas(fetchMock)[0]).toContain('blocos=paginas');

        rerender(<VisitasPaginas limite={2} />);
        expect(within(screen.getByRole('table')).getAllByRole('row')).toHaveLength(3);
    });

    it('VisitasOrigens mostra as origens', async () => {
        const fetchMock = simularFetch();
        render(<VisitasOrigens />);

        expect(await screen.findByText('Direto')).toBeInTheDocument();
        expect(screen.getByRole('columnheader', { name: 'Origem' })).toBeInTheDocument();
        expect(urlsPedidas(fetchMock)[0]).toContain('blocos=origens');
    });

    it('VisitasDispositivos mostra os dispositivos', async () => {
        const fetchMock = simularFetch();
        render(<VisitasDispositivos />);

        expect(await screen.findByText('Celular')).toBeInTheDocument();
        expect(screen.getByText('1.040')).toBeInTheDocument();
        expect(urlsPedidas(fetchMock)[0]).toContain('blocos=dispositivos');
    });

    it('mostra a barra proporcional ao maior valor', async () => {
        simularFetch();
        const { container } = render(<VisitasPaginas />);
        await screen.findByRole('table');

        const barras = Array.from(container.querySelectorAll<HTMLElement>('span[style]')).map((el) => el.style.width);
        expect(barras[0]).toBe('100%');
        expect(parseFloat(barras[1])).toBeCloseTo((301 / 820) * 100, 1);
    });

    it('mostra o estado vazio quando a lista vem vazia', async () => {
        simularFetch(comDados({ paginas: [] }));
        render(<VisitasPaginas />);

        expect(await screen.findByText('Ainda sem visitas neste período')).toBeInTheDocument();
        expect(screen.getByText(/Escolha um período maior/)).toBeInTheDocument();
    });

    it('mostra o esqueleto e depois o erro com nova tentativa', async () => {
        simularFalha();
        const usuario = userEvent.setup();
        render(<VisitasOrigens />);

        expect(screen.getByRole('status')).toHaveAttribute('aria-busy', 'true');
        expect(await screen.findByRole('alert')).toBeInTheDocument();

        simularFetch();
        await usuario.click(screen.getByRole('button', { name: 'Tentar novamente' }));
        expect(await screen.findByText('Direto')).toBeInTheDocument();
    });
});

describe('VisitasLocalizacao', () => {
    it('mostra países e estados do Brasil e pede os dois blocos', async () => {
        const fetchMock = simularFetch();
        render(<VisitasLocalizacao />);

        expect(await screen.findByRole('heading', { name: 'Países' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Estados do Brasil' })).toBeInTheDocument();
        expect(screen.getByText('Santa Catarina')).toBeInTheDocument();
        expect(screen.getAllByRole('table')).toHaveLength(2);
        expect(urlsPedidas(fetchMock)[0]).toContain('blocos=paises,estados');
    });

    it('mostra só países quando não há estados', async () => {
        simularFetch(comDados({ estados: [] }));
        render(<VisitasLocalizacao />);

        expect(await screen.findByText('Brasil')).toBeInTheDocument();
        expect(screen.getAllByRole('table')).toHaveLength(1);
        expect(screen.queryByRole('heading', { name: 'Estados do Brasil' })).not.toBeInTheDocument();
    });

    it('mostra o estado vazio sem países nem estados', async () => {
        simularFetch(comDados({ paises: [], estados: [] }));
        render(<VisitasLocalizacao />);

        expect(await screen.findByText('Ainda sem visitas neste período')).toBeInTheDocument();
    });
});

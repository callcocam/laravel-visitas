import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { StrictMode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { VisitasFiltros } from '../../../resources/js/visitas/react/components/VisitasFiltros';
import { VisitasPainel } from '../../../resources/js/visitas/react/components/VisitasPainel';
import { VisitasResumo } from '../../../resources/js/visitas/react/components/VisitasResumo';
import { dadosDeExemplo } from '../../../resources/js/visitas/shared/fixtures';
import type { Filtros } from '../../../resources/js/visitas/shared/types';
import { comDados, simularFalha, simularFetch, urlsPedidas } from './ajuda';

const TODOS = 'resumo,por_dia,paginas,origens,paises,estados,dispositivos';

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

describe('VisitasPainel', () => {
    it('faz uma única requisição com todos os blocos e renderiza tudo', async () => {
        const fetchMock = simularFetch();
        render(<VisitasPainel />);

        expect(await screen.findByText('1.520')).toBeInTheDocument();
        expect(screen.getByRole('heading', { level: 1, name: 'Visitas' })).toBeInTheDocument();
        expect(screen.getByText(/Atualizado em \d{2}\/\d{2}\/\d{4} \d{2}:\d{2}/)).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Visitas por dia' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Páginas mais vistas' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Origens do tráfego' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'De onde vêm' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Dispositivos' })).toBeInTheDocument();
        expect(screen.getByText('Santa Catarina')).toBeInTheDocument();

        expect(urlsPedidas(fetchMock)).toEqual([`/visitas/api/dados?periodo=7&blocos=${TODOS}`]);
    });

    it('dentro de StrictMode os filhos não fazem requisições extras', async () => {
        const fetchMock = simularFetch();
        render(
            <StrictMode>
                <VisitasPainel />
            </StrictMode>,
        );

        expect(await screen.findByText('1.520')).toBeInTheDocument();

        // Critério: o StrictMode de desenvolvimento executa o efeito do hook do painel 2x (monta, limpa, monta),
        // então até 2 requisições são esperadas (a primeira é cancelada). Se algum dos 6 filhos buscasse por
        // conta própria, haveria mais requisições e/ou URLs com blocos diferentes de TODOS_OS_BLOCOS.
        const urls = urlsPedidas(fetchMock);
        expect(urls.length).toBeLessThanOrEqual(2);
        expect(new Set(urls)).toEqual(new Set([`/visitas/api/dados?periodo=7&blocos=${TODOS}`]));
    });

    it('trocar o período dispara nova requisição com a URL esperada', async () => {
        const fetchMock = simularFetch();
        const usuario = userEvent.setup();
        render(<VisitasPainel />);
        await screen.findByText('1.520');

        expect(screen.getByRole('button', { name: '7 dias' })).toHaveAttribute('aria-pressed', 'true');
        await usuario.click(screen.getByRole('button', { name: '30 dias' }));

        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        expect(urlsPedidas(fetchMock)[1]).toBe(`/visitas/api/dados?periodo=30&blocos=${TODOS}`);
        expect(screen.getByRole('button', { name: '30 dias' })).toHaveAttribute('aria-pressed', 'true');
        // Mantém os dados anteriores enquanto recarrega.
        expect(screen.getByText('1.520')).toBeInTheDocument();
    });

    it('usa periodoPadrao e site iniciais', async () => {
        const fetchMock = simularFetch();
        render(<VisitasPainel periodoPadrao="90" site="noazul" />);
        await screen.findByText('1.520');

        expect(urlsPedidas(fetchMock)[0]).toBe(`/visitas/api/dados?periodo=90&site=noazul&blocos=${TODOS}`);
    });

    it('trocar o site refaz a busca com o site escolhido', async () => {
        const fetchMock = simularFetch();
        const usuario = userEvent.setup();
        render(<VisitasPainel />);
        await screen.findByText('1.520');

        await usuario.selectOptions(screen.getByLabelText('Site'), 'rastro');
        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        expect(urlsPedidas(fetchMock)[1]).toBe(`/visitas/api/dados?periodo=7&site=rastro&blocos=${TODOS}`);
    });

    it('mostra o erro e se recupera ao tentar novamente (uma requisição por tentativa)', async () => {
        simularFalha();
        const usuario = userEvent.setup();
        render(<VisitasPainel />);

        const alertas = await screen.findAllByRole('alert');
        expect(alertas.length).toBeGreaterThan(0);

        const ok = simularFetch();
        await usuario.click(screen.getAllByRole('button', { name: 'Tentar novamente' })[0]);

        expect(await screen.findByText('1.520')).toBeInTheDocument();
        expect(ok).toHaveBeenCalledTimes(1);
        expect(screen.queryByRole('alert')).not.toBeInTheDocument();
    });

    it('mostra esqueletos enquanto carrega', () => {
        simularFetch();
        render(<VisitasPainel />);

        expect(screen.getAllByRole('status').length).toBeGreaterThanOrEqual(6);
    });

    it('mostra o estado vazio nos blocos sem visitas', async () => {
        simularFetch(
            comDados({
                resumo: { ...dadosDeExemplo.resumo!, visualizacoes: 0, visitantes: 0 },
                por_dia: [],
                paginas: [],
                origens: [],
                paises: [],
                estados: [],
                dispositivos: [],
            }),
        );
        render(<VisitasPainel />);

        expect(await screen.findAllByText('Ainda sem visitas neste período')).toHaveLength(6);
    });

    it('liga o polling só com atualizarACada > 0 e para ao desmontar', async () => {
        vi.useFakeTimers();
        const fetchMock = simularFetch();
        const { unmount } = render(<VisitasPainel atualizarACada={5} />);

        await act(async () => {
            await vi.advanceTimersByTimeAsync(0);
        });
        expect(fetchMock).toHaveBeenCalledTimes(1);

        await act(async () => {
            await vi.advanceTimersByTimeAsync(5000);
        });
        expect(fetchMock).toHaveBeenCalledTimes(2);

        await act(async () => {
            await vi.advanceTimersByTimeAsync(5000);
        });
        expect(fetchMock).toHaveBeenCalledTimes(3);

        unmount();
        await act(async () => {
            await vi.advanceTimersByTimeAsync(30000);
        });
        expect(fetchMock).toHaveBeenCalledTimes(3);
    });

    it('não faz polling sem atualizarACada', async () => {
        vi.useFakeTimers();
        const fetchMock = simularFetch();
        render(<VisitasResumo />);

        await act(async () => {
            await vi.advanceTimersByTimeAsync(120000);
        });
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });
});

function Controlado({ sites, inicial = { periodo: '7' } }: { sites?: string[]; inicial?: Filtros }) {
    return <VisitasFiltros value={inicial} onChange={aoMudar} sites={sites} />;
}

const aoMudar = vi.fn();

describe('VisitasFiltros', () => {
    afterEach(() => aoMudar.mockClear());

    it('emite o período escolhido', async () => {
        const usuario = userEvent.setup();
        render(<Controlado />);

        expect(screen.getByRole('button', { name: '7 dias' })).toHaveAttribute('aria-pressed', 'true');
        await usuario.click(screen.getByRole('button', { name: 'Hoje' }));
        expect(aoMudar).toHaveBeenCalledWith({ periodo: 'hoje', inicio: null, fim: null });
    });

    it('só mostra o seletor de site com mais de 1 site', async () => {
        const usuario = userEvent.setup();
        const { rerender } = render(<Controlado sites={['a']} />);
        expect(screen.queryByLabelText('Site')).not.toBeInTheDocument();

        rerender(<Controlado sites={[]} />);
        expect(screen.queryByLabelText('Site')).not.toBeInTheDocument();

        rerender(<Controlado sites={['a', 'b']} />);
        const seletor = screen.getByLabelText('Site');
        expect(screen.getByRole('option', { name: 'Todos os sites' })).toBeInTheDocument();

        await usuario.selectOptions(seletor, 'b');
        expect(aoMudar).toHaveBeenCalledWith({ periodo: '7', site: 'b' });
    });

    it('valida o período personalizado (início depois do fim)', async () => {
        const usuario = userEvent.setup();
        render(<Controlado />);

        expect(screen.queryByLabelText('De')).not.toBeInTheDocument();
        await usuario.click(screen.getByRole('button', { name: 'Personalizado' }));

        await usuario.type(screen.getByLabelText('De'), '2026-12-10');
        await usuario.type(screen.getByLabelText('Até'), '2026-12-01');
        await usuario.click(screen.getByRole('button', { name: 'Aplicar' }));

        expect(await screen.findByRole('alert')).toHaveTextContent('não pode ser depois');
        expect(aoMudar).not.toHaveBeenCalled();
    });

    it('rejeita períodos maiores que 366 dias e datas vazias', async () => {
        const usuario = userEvent.setup();
        render(<Controlado />);
        await usuario.click(screen.getByRole('button', { name: 'Personalizado' }));

        await usuario.click(screen.getByRole('button', { name: 'Aplicar' }));
        expect(await screen.findByRole('alert')).toHaveTextContent('Informe as duas datas');

        await usuario.type(screen.getByLabelText('De'), '2025-01-01');
        await usuario.type(screen.getByLabelText('Até'), '2026-12-01');
        await usuario.click(screen.getByRole('button', { name: 'Aplicar' }));
        expect(await screen.findByRole('alert')).toHaveTextContent('366 dias');
        expect(aoMudar).not.toHaveBeenCalled();
    });

    it('aplica um período personalizado válido', async () => {
        const usuario = userEvent.setup();
        render(<Controlado />);
        await usuario.click(screen.getByRole('button', { name: 'Personalizado' }));

        await usuario.type(screen.getByLabelText('De'), '2026-11-01');
        await usuario.type(screen.getByLabelText('Até'), '2026-11-30');
        await usuario.click(screen.getByRole('button', { name: 'Aplicar' }));

        expect(aoMudar).toHaveBeenCalledWith({ periodo: 'personalizado', inicio: '2026-11-01', fim: '2026-11-30' });
        expect(screen.queryByRole('alert')).not.toBeInTheDocument();
    });
});

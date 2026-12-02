import { act, render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { VisitasGrafico } from '../../../resources/js/visitas/react/components/VisitasGrafico';
import { dadosDeExemplo } from '../../../resources/js/visitas/shared/fixtures';
import { comDados, simularFalha, simularFetch, urlsPedidas } from './ajuda';

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('VisitasGrafico', () => {
    it('desenha um ponto acessível por dia, com rótulos de data curtos', async () => {
        const fetchMock = simularFetch();
        const { container } = render(<VisitasGrafico />);

        const pontos = await screen.findAllByRole('img');
        expect(pontos).toHaveLength(7);
        expect(pontos[0].getAttribute('aria-label')).toContain('180 visualizações');
        expect(pontos[5].getAttribute('aria-label')).toContain('330 visualizações, 140 visitantes');
        expect(container.querySelector('svg')).toHaveAttribute('viewBox');
        expect(container.querySelector('svg path.stroke-primary')).not.toBeNull();
        expect(container.querySelector('svg path[stroke-dasharray]')).not.toBeNull();
        expect(container.querySelector('svg text')).not.toBeNull();
        expect(urlsPedidas(fetchMock)[0]).toBe('/visitas/api/dados?periodo=7&blocos=por_dia');
    });

    it('alterna entre linha e barras', async () => {
        const usuario = userEvent.setup();
        simularFetch();
        const { container } = render(<VisitasGrafico />);
        await screen.findAllByRole('img');

        const linha = screen.getByRole('button', { name: 'Linha' });
        const barras = screen.getByRole('button', { name: 'Barras' });
        expect(linha).toHaveAttribute('aria-pressed', 'true');
        expect(container.querySelector('svg path.stroke-primary')).not.toBeNull();

        await usuario.click(barras);
        expect(barras).toHaveAttribute('aria-pressed', 'true');
        expect(linha).toHaveAttribute('aria-pressed', 'false');
        expect(container.querySelector('svg path.stroke-primary')).toBeNull();
        expect(container.querySelectorAll('svg rect.fill-primary').length).toBe(7);
    });

    it('respeita a prop `tipo` inicial', async () => {
        simularFetch();
        render(<VisitasGrafico tipo="barras" />);
        await screen.findAllByRole('img');

        expect(screen.getByRole('button', { name: 'Barras' })).toHaveAttribute('aria-pressed', 'true');
    });

    it('alterna para a tabela e de volta ao gráfico', async () => {
        simularFetch();
        const usuario = userEvent.setup();
        render(<VisitasGrafico />);
        await screen.findAllByRole('img');

        const botao = screen.getByRole('button', { name: 'Ver como tabela' });
        expect(botao).toHaveAttribute('aria-pressed', 'false');
        await usuario.click(botao);

        const tabela = screen.getByRole('table', { name: 'Visitas por dia' });
        expect(within(tabela).getAllByRole('columnheader').map((c) => c.textContent)).toEqual(['Dia', 'Visualizações', 'Visitantes']);
        expect(within(tabela).getAllByRole('row')).toHaveLength(8);
        expect(within(tabela).getByText('330')).toBeInTheDocument();
        expect(screen.queryAllByRole('img')).toHaveLength(0);

        await usuario.click(screen.getByRole('button', { name: 'Ver como gráfico' }));
        expect(screen.getAllByRole('img')).toHaveLength(7);
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
    });

    it('mostra tooltip ao focar e move o foco com as setas', async () => {
        simularFetch();
        const usuario = userEvent.setup();
        render(<VisitasGrafico />);
        const pontos = await screen.findAllByRole('img');

        expect(screen.queryByRole('tooltip')).not.toBeInTheDocument();
        pontos.forEach((p) => expect(p).toHaveAttribute('tabindex', '0'));

        act(() => pontos[0].focus());
        expect(await screen.findByRole('tooltip')).toHaveTextContent('Visualizações: 180');

        await usuario.keyboard('{ArrowRight}');
        expect(pontos[1]).toHaveFocus();
        expect(screen.getByRole('tooltip')).toHaveTextContent('Visualizações: 210');

        await usuario.keyboard('{ArrowLeft}{ArrowLeft}');
        expect(pontos[0]).toHaveFocus();

        act(() => pontos[0].blur());
        expect(screen.queryByRole('tooltip')).not.toBeInTheDocument();
    });

    it('mostra tooltip ao passar o mouse', async () => {
        simularFetch();
        const usuario = userEvent.setup();
        render(<VisitasGrafico />);
        const pontos = await screen.findAllByRole('img');

        await usuario.hover(pontos[5]);
        expect(screen.getByRole('tooltip')).toHaveTextContent('Visitantes: 140');

        await usuario.unhover(pontos[5]);
        expect(screen.queryByRole('tooltip')).not.toBeInTheDocument();
    });

    it('mostra o estado vazio quando todos os dias são zero', async () => {
        simularFetch(comDados({ por_dia: dadosDeExemplo.por_dia!.map((p) => ({ ...p, visualizacoes: 0, visitantes: 0 })) }));
        render(<VisitasGrafico />);

        expect(await screen.findByText('Ainda sem visitas neste período')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Ver como tabela' })).toBeInTheDocument();
    });

    it('mostra esqueleto e erro com nova tentativa', async () => {
        simularFalha();
        const usuario = userEvent.setup();
        render(<VisitasGrafico />);

        expect(screen.getByRole('status')).toBeInTheDocument();
        await screen.findByRole('alert');

        simularFetch();
        await usuario.click(screen.getByRole('button', { name: 'Tentar novamente' }));
        expect(await screen.findAllByRole('img')).toHaveLength(7);
    });
});

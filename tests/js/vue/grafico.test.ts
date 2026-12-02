import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import VisitasGrafico from '../../../resources/js/visitas/vue/components/VisitasGrafico.vue';
import { semVisitas, simularFetch, urlsChamadas } from './ajuda';

afterEach(() => vi.unstubAllGlobals());

async function montar(props: Record<string, unknown> = {}) {
    const fetchMock = simularFetch();
    const w = mount(VisitasGrafico, { props, attachTo: document.body });
    await flushPromises();

    return { w, fetchMock };
}

describe('VisitasGrafico', () => {
    it('desenha um ponto acessível por dia e pede só por_dia', async () => {
        const { w, fetchMock } = await montar();

        const pontos = w.findAll('[data-ponto]');
        expect(pontos).toHaveLength(7);
        expect(pontos[0].attributes('tabindex')).toBe('0');
        expect(pontos[0].attributes('role')).toBe('img');
        expect(pontos[0].attributes('aria-label')).toContain('180');
        expect(w.find('polyline').exists()).toBe(true);
        expect(urlsChamadas(fetchMock)).toEqual(['/visitas/api/dados?periodo=7&blocos=por_dia']);
        w.unmount();
    });

    it('alterna entre linha e barras', async () => {
        const { w } = await montar();
        const [linha, barras] = w.findAll('[role="group"] button');

        expect(linha.attributes('aria-pressed')).toBe('true');
        await barras.trigger('click');
        expect(barras.attributes('aria-pressed')).toBe('true');
        expect(w.find('polyline').exists()).toBe(false);
        expect(w.findAll('svg rect.fill-primary')).toHaveLength(7);
        w.unmount();
    });

    it('começa em barras quando tipo="barras"', async () => {
        const { w } = await montar({ tipo: 'barras' });
        expect(w.find('polyline').exists()).toBe(false);
        w.unmount();
    });

    it('alterna entre gráfico e tabela', async () => {
        const { w } = await montar();
        const alternar = w.findAll('button').find((b) => b.text() === 'Ver como tabela');
        expect(alternar).toBeDefined();

        await alternar!.trigger('click');
        expect(alternar!.text()).toBe('Ver como gráfico');
        expect(alternar!.attributes('aria-pressed')).toBe('true');
        expect(w.find('svg').exists()).toBe(false);
        expect(w.find('caption').exists()).toBe(true);
        expect(w.findAll('tbody tr')).toHaveLength(7);
        expect(w.text()).toContain('Visualizações');
        expect(w.text()).toContain('330');

        await alternar!.trigger('click');
        expect(w.find('svg').exists()).toBe(true);
        w.unmount();
    });

    it('mostra tooltip ao focar e ao passar o mouse, e move o foco com as setas', async () => {
        const { w } = await montar();
        const pontos = w.findAll('[data-ponto]');

        expect(w.find('[data-tooltip]').exists()).toBe(false);
        await pontos[1].trigger('focus');
        expect(w.get('[data-tooltip]').text()).toContain('210');
        await pontos[1].trigger('blur');
        expect(w.find('[data-tooltip]').exists()).toBe(false);

        await pontos[2].trigger('mouseenter');
        expect(w.get('[data-tooltip]').text()).toContain('150');

        (pontos[0].element as unknown as HTMLElement).focus();
        await pontos[0].trigger('keydown', { key: 'ArrowRight' });
        expect(document.activeElement).toBe(pontos[1].element);
        await pontos[1].trigger('keydown', { key: 'ArrowLeft' });
        expect(document.activeElement).toBe(pontos[0].element);
        w.unmount();
    });

    it('mostra o estado vazio quando todos os dias são zero', async () => {
        simularFetch(semVisitas);
        const w = mount(VisitasGrafico);
        await flushPromises();

        expect(w.text()).toContain('Ainda sem visitas neste período');
        expect(w.find('svg').exists()).toBe(false);
    });
});

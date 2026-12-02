import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, expect, it, vi } from 'vitest';
import Painel from '../../../resources/js/pages-stubs/vue/Painel.vue';
import { simularFetch, urlsChamadas } from './ajuda';

afterEach(() => vi.unstubAllGlobals());

it('a página Inertia repassa as props do servidor ao painel', async () => {
    const fetchMock = simularFetch();
    const w = mount(Painel, { props: { periodoPadrao: '30', atualizarACada: null, grafico: 'barras', limite: 2 } });
    await flushPromises();

    expect(urlsChamadas(fetchMock)[0]).toContain('periodo=30');
    expect(w.findAll('tbody tr').length).toBeGreaterThan(0);
    expect(w.find('polyline').exists()).toBe(false);
});

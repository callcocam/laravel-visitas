import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import VisitasFiltros from '../../../resources/js/visitas/vue/components/VisitasFiltros.vue';
import VisitasPainel from '../../../resources/js/visitas/vue/components/VisitasPainel.vue';
import { resposta, simularFetch, urlsChamadas } from './ajuda';

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

function botao(w: ReturnType<typeof mount>, texto: string) {
    const b = w.findAll('button').find((x) => x.text() === texto);
    if (!b) throw new Error(`botão não encontrado: ${texto}`);

    return b;
}

describe('VisitasFiltros', () => {
    it('marca o período atual e emite ao trocar', async () => {
        const w = mount(VisitasFiltros, { props: { modelValue: { periodo: '7' } } });

        expect(botao(w, '7 dias').attributes('aria-pressed')).toBe('true');
        expect(botao(w, '30 dias').attributes('aria-pressed')).toBe('false');
        await botao(w, '30 dias').trigger('click');

        expect(w.emitted('update:modelValue')?.[0]).toEqual([{ periodo: '30', inicio: null, fim: null }]);
    });

    it('só mostra o seletor de site com mais de um site', async () => {
        const w = mount(VisitasFiltros, { props: { modelValue: { periodo: '7' }, sites: ['a'] } });
        expect(w.find('select').exists()).toBe(false);

        await w.setProps({ sites: ['a', 'b'] });
        expect(w.get('label span').text()).toBe('Site');
        expect(w.findAll('option').map((o) => o.text())).toEqual(['Todos os sites', 'a', 'b']);

        await w.get('select').setValue('b');
        expect(w.emitted('update:modelValue')?.[0]).toEqual([{ periodo: '7', site: 'b' }]);
        await w.get('select').setValue('');
        expect(w.emitted('update:modelValue')?.[1]).toEqual([{ periodo: '7', site: null }]);
    });

    it('valida o período personalizado', async () => {
        const w = mount(VisitasFiltros, { props: { modelValue: { periodo: '7' } } });
        await botao(w, 'Personalizado').trigger('click');
        const [de, ate] = w.findAll('input[type="date"]');
        expect(w.emitted('update:modelValue')).toBeUndefined();

        await de.setValue('2026-12-10');
        await ate.setValue('2026-12-01');
        await botao(w, 'Aplicar').trigger('click');
        expect(w.get('[role="alert"]').text()).toContain('não pode ser depois');
        expect(w.emitted('update:modelValue')).toBeUndefined();

        await de.setValue('2025-01-01');
        await ate.setValue('2026-12-01');
        await botao(w, 'Aplicar').trigger('click');
        expect(w.get('[role="alert"]').text()).toContain('366');

        await de.setValue('2026-11-01');
        await botao(w, 'Aplicar').trigger('click');
        expect(w.find('[role="alert"]').exists()).toBe(false);
        expect(w.emitted('update:modelValue')?.[0]).toEqual([{ periodo: 'personalizado', inicio: '2026-11-01', fim: '2026-12-01' }]);
    });

    it('tem rótulos De e Até', async () => {
        const w = mount(VisitasFiltros, { props: { modelValue: { periodo: 'personalizado', inicio: '2026-11-01', fim: '2026-11-30' } } });
        expect(w.findAll('label').map((l) => l.text())).toEqual(['De', 'Até']);
    });
});

describe('VisitasPainel', () => {
    it('faz uma única requisição com todos os blocos e mostra tudo', async () => {
        const fetchMock = simularFetch();
        const w = mount(VisitasPainel);
        await flushPromises();

        expect(fetchMock).toHaveBeenCalledTimes(1);
        expect(urlsChamadas(fetchMock)[0]).toBe(
            '/visitas/api/dados?periodo=7&blocos=resumo,por_dia,paginas,origens,paises,estados,dispositivos',
        );
        expect(w.find('h1').text()).toBe('Visitas');
        expect(w.text()).toContain('1.520');
        expect(w.text()).toContain('Páginas mais vistas');
        expect(w.text()).toContain('Origens do tráfego');
        expect(w.text()).toContain('Estados do Brasil');
        expect(w.text()).toContain('Dispositivos');
        expect(w.text()).toMatch(/Atualizado em \d{2}\/\d{2}\/\d{4} \d{2}:\d{2}/);
        expect(w.find('select').exists()).toBe(true);
    });

    it('trocar o período dispara uma nova requisição', async () => {
        const fetchMock = simularFetch();
        const w = mount(VisitasPainel);
        await flushPromises();

        await botao(w, '30 dias').trigger('click');
        await flushPromises();

        expect(fetchMock).toHaveBeenCalledTimes(2);
        expect(urlsChamadas(fetchMock)[1]).toContain('/visitas/api/dados?periodo=30&blocos=resumo,');
    });

    it('mantém os dados anteriores enquanto recarrega', async () => {
        const mock = vi.fn().mockResolvedValueOnce(resposta()).mockReturnValue(new Promise(() => undefined));
        vi.stubGlobal('fetch', mock);
        const w = mount(VisitasPainel);
        await flushPromises();
        await botao(w, '90 dias').trigger('click');

        expect(w.text()).toContain('1.520');
        expect(w.find('[role="status"]').exists()).toBe(false);
    });

    it('mostra um único alerta com "Tentar novamente" e se recupera', async () => {
        const mock = vi.fn().mockResolvedValueOnce(new Response('{}', { status: 500 })).mockResolvedValue(resposta());
        vi.stubGlobal('fetch', mock);
        const w = mount(VisitasPainel);
        await flushPromises();

        expect(w.findAll('[role="alert"]')).toHaveLength(1);
        await botao(w, 'Tentar novamente').trigger('click');
        await flushPromises();
        expect(mock).toHaveBeenCalledTimes(2);
        expect(w.find('[role="alert"]').exists()).toBe(false);
        expect(w.text()).toContain('1.520');
    });

    it('mostra o esqueleto no carregamento inicial', () => {
        vi.stubGlobal('fetch', vi.fn(() => new Promise(() => undefined)));
        const w = mount(VisitasPainel);
        expect(w.findAll('[role="status"]').length).toBeGreaterThan(0);
    });

    it('polling só liga com atualizarACada > 0 e para ao desmontar', async () => {
        vi.useFakeTimers();
        const fetchMock = simularFetch();

        const parado = mount(VisitasPainel);
        await flushPromises();
        await vi.advanceTimersByTimeAsync(120_000);
        expect(fetchMock).toHaveBeenCalledTimes(1);
        parado.unmount();

        fetchMock.mockClear();
        const w = mount(VisitasPainel, { props: { atualizarACada: 30 } });
        await flushPromises();
        expect(fetchMock).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(30_000);
        expect(fetchMock).toHaveBeenCalledTimes(2);
        await vi.advanceTimersByTimeAsync(30_000);
        expect(fetchMock).toHaveBeenCalledTimes(3);

        w.unmount();
        await vi.advanceTimersByTimeAsync(120_000);
        expect(fetchMock).toHaveBeenCalledTimes(3);
    });

    it('propaga período padrão e site', async () => {
        const fetchMock = simularFetch();
        mount(VisitasPainel, { props: { periodoPadrao: 'hoje', site: 'rastro' } });
        await flushPromises();

        expect(urlsChamadas(fetchMock)[0]).toContain('periodo=hoje&site=rastro');
    });
});

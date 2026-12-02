import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import VisitasDispositivos from '../../../resources/js/visitas/vue/components/VisitasDispositivos.vue';
import VisitasLocalizacao from '../../../resources/js/visitas/vue/components/VisitasLocalizacao.vue';
import VisitasOrigens from '../../../resources/js/visitas/vue/components/VisitasOrigens.vue';
import VisitasPaginas from '../../../resources/js/visitas/vue/components/VisitasPaginas.vue';
import VisitasResumo from '../../../resources/js/visitas/vue/components/VisitasResumo.vue';
import { dadosDeExemplo } from '../../../resources/js/visitas/shared/fixtures';
import { resposta, semVisitas, simularFetch, urlsChamadas } from './ajuda';

beforeEach(() => vi.useRealTimers());
afterEach(() => vi.unstubAllGlobals());

describe('VisitasResumo', () => {
    it('mostra números formatados e variação com seta', async () => {
        const fetchMock = simularFetch();
        const w = mount(VisitasResumo);
        await flushPromises();

        expect(w.text()).toContain('1.520');
        expect(w.text()).toContain('640');
        expect(w.text()).toContain('▲ 25,6%');
        expect(w.text()).toContain('em relação ao período anterior');
        expect(w.text()).toContain('Únicos por dia, somados no período.');
        expect(urlsChamadas(fetchMock)).toEqual(['/visitas/api/dados?periodo=7&blocos=resumo']);
    });

    it('mostra seta para baixo e texto sem comparação', async () => {
        simularFetch({
            ...dadosDeExemplo,
            resumo: { visualizacoes: 10, visitantes: 5, anterior: { visualizacoes: 20, visitantes: 0 }, variacao: { visualizacoes: -50, visitantes: null } },
        });
        const w = mount(VisitasResumo);
        await flushPromises();

        expect(w.text()).toContain('▼ 50,0%');
        expect(w.text()).toContain('sem dados no período anterior');
    });

    it('mostra o esqueleto enquanto carrega', () => {
        vi.stubGlobal('fetch', vi.fn(() => new Promise(() => undefined)));
        const w = mount(VisitasResumo);

        const status = w.get('[role="status"]');
        expect(status.text()).toBe('Carregando');
        expect(status.attributes('aria-busy')).toBe('true');
        expect(w.find('.animate-pulse').exists()).toBe(true);
    });

    it('mostra o estado vazio', async () => {
        simularFetch(semVisitas);
        const w = mount(VisitasResumo);
        await flushPromises();

        expect(w.text()).toContain('Ainda sem visitas neste período');
        expect(w.text()).toContain('Escolha um período maior');
    });

    it('mostra o erro, refaz a requisição e se recupera', async () => {
        const mock = vi.fn().mockResolvedValueOnce(new Response('{}', { status: 500 })).mockResolvedValue(resposta());
        vi.stubGlobal('fetch', mock);
        const w = mount(VisitasResumo);
        await flushPromises();

        expect(w.get('[role="alert"]').text()).toContain('Não foi possível carregar os dados.');
        expect(w.text()).not.toContain('HTTP 500');

        await w.get('[role="alert"] button').trigger('click');
        await flushPromises();

        expect(mock).toHaveBeenCalledTimes(2);
        expect(w.find('[role="alert"]').exists()).toBe(false);
        expect(w.text()).toContain('1.520');
    });

    it('não busca quando recebe o estado do pai', async () => {
        const fetchMock = simularFetch();
        const w = mount(VisitasResumo, {
            props: { estado: { dados: dadosDeExemplo, carregando: false, erro: null, recarregar: vi.fn() } },
        });
        await flushPromises();

        expect(fetchMock).not.toHaveBeenCalled();
        expect(w.text()).toContain('1.520');
    });

    it('busca de novo quando os filtros mudam e usa a URL esperada', async () => {
        const fetchMock = simularFetch();
        const w = mount(VisitasResumo, { props: { filtros: { periodo: '30' } } });
        await flushPromises();
        await w.setProps({ filtros: { periodo: '30' } });
        await flushPromises();
        expect(fetchMock).toHaveBeenCalledTimes(1);

        await w.setProps({ filtros: { periodo: '90', site: 'noazul' } });
        await flushPromises();
        expect(urlsChamadas(fetchMock)).toEqual([
            '/visitas/api/dados?periodo=30&blocos=resumo',
            '/visitas/api/dados?periodo=90&site=noazul&blocos=resumo',
        ]);
    });
});

describe('rankings', () => {
    it('VisitasPaginas mostra tabela semântica com números e limite', async () => {
        const fetchMock = simularFetch();
        const w = mount(VisitasPaginas, { props: { limite: 2 } });
        await flushPromises();

        expect(w.findAll('thead th[scope="col"]')).toHaveLength(3);
        expect(w.findAll('tbody tr')).toHaveLength(2);
        expect(w.text()).toContain('/precos');
        expect(w.text()).toContain('820');
        expect(w.text()).not.toContain('/blog/como-comecar');
        expect(w.get('tbody tr [style]').attributes('style')).toContain('width: 100%');
        expect(urlsChamadas(fetchMock)[0]).toContain('blocos=paginas');
    });

    it('VisitasOrigens e VisitasDispositivos pedem só o seu bloco', async () => {
        const fetchMock = simularFetch();
        const o = mount(VisitasOrigens);
        const d = mount(VisitasDispositivos);
        await flushPromises();

        expect(o.text()).toContain('Direto');
        expect(d.text()).toContain('Celular');
        expect(d.text()).toContain('1.040');
        expect(urlsChamadas(fetchMock)).toEqual(['/visitas/api/dados?periodo=7&blocos=origens', '/visitas/api/dados?periodo=7&blocos=dispositivos']);
    });

    it('lista vazia mostra o estado vazio', async () => {
        simularFetch(semVisitas);
        const w = mount(VisitasPaginas);
        await flushPromises();

        expect(w.text()).toContain('Ainda sem visitas neste período');
    });

    it('VisitasLocalizacao mostra países e estados, ou só países', async () => {
        const fetchMock = simularFetch();
        const w = mount(VisitasLocalizacao);
        await flushPromises();

        expect(w.text()).toContain('Países');
        expect(w.text()).toContain('Estados do Brasil');
        expect(w.text()).toContain('Santa Catarina');
        expect(urlsChamadas(fetchMock)[0]).toContain('blocos=paises,estados');

        simularFetch({ ...dadosDeExemplo, estados: [] });
        const so = mount(VisitasLocalizacao);
        await flushPromises();
        expect(so.text()).toContain('Brasil');
        expect(so.text()).not.toContain('Estados do Brasil');
        expect(so.findAll('table')).toHaveLength(1);
    });
});

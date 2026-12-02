<script setup lang="ts">
import { computed, ref } from 'vue';
import { textos } from '../../shared/textos';
import { TODOS_OS_BLOCOS } from '../../shared/types';
import type { EstadoVisitas, Filtros, PeriodoChave, TipoGrafico } from '../../shared/types';
import { useVisitas } from '../composables/useVisitas';
import VisitasDispositivos from './VisitasDispositivos.vue';
import VisitasFiltros from './VisitasFiltros.vue';
import VisitasGrafico from './VisitasGrafico.vue';
import VisitasLocalizacao from './VisitasLocalizacao.vue';
import VisitasOrigens from './VisitasOrigens.vue';
import VisitasPaginas from './VisitasPaginas.vue';
import VisitasResumo from './VisitasResumo.vue';
import Alerta from './ui/Alerta.vue';

const props = withDefaults(
    defineProps<{
        periodoPadrao?: PeriodoChave;
        atualizarACada?: number | null;
        grafico?: TipoGrafico;
        limite?: number;
        site?: string | null;
    }>(),
    { periodoPadrao: '7', atualizarACada: null, grafico: 'linha', limite: 10, site: null },
);

const filtros = ref<Filtros>({ periodo: props.periodoPadrao, site: props.site });

// Uma única requisição com todos os blocos; os filhos só recebem o estado.
const visitas = useVisitas(filtros, TODOS_OS_BLOCOS, () => ({ atualizarACada: props.atualizarACada }));
const estado = computed<EstadoVisitas>(() => ({
    dados: visitas.dados.value,
    carregando: visitas.carregando.value,
    erro: visitas.erro.value,
    recarregar: visitas.recarregar,
}));

const sites = computed(() => estado.value.dados?.sites ?? []);

// Textos de data/hora com hora não existem em formato.ts; formata aqui com o mesmo locale.
const atualizadoEm = computed(() => {
    const iso = estado.value.dados?.gerado_em;
    if (!iso) return null;
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return null;
    const data = d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' });
    const hora = d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', hour12: false });

    return `${data} ${hora}`;
});
</script>

<template>
  <div class="flex flex-col gap-4">
    <header class="flex flex-col gap-3">
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h1 class="text-xl font-semibold text-foreground">
          {{ textos.titulo }}
        </h1>
        <p
          v-if="atualizadoEm"
          class="text-xs text-muted-foreground"
        >
          {{ textos.atualizadoEm }} {{ atualizadoEm }}
        </p>
      </div>
      <VisitasFiltros
        v-model="filtros"
        :sites="sites"
      />
    </header>

    <Alerta
      v-if="estado.erro && !estado.dados"
      :mensagem="estado.erro"
      @tentar-novamente="estado.recarregar()"
    />
    <div
      v-else
      class="grid grid-cols-1 gap-4 md:grid-cols-2"
    >
      <VisitasResumo
        :estado="estado"
        class="md:col-span-2"
      />
      <VisitasGrafico
        :estado="estado"
        :tipo="grafico"
        class="md:col-span-2"
      />
      <VisitasPaginas
        :estado="estado"
        :limite="limite"
      />
      <VisitasOrigens
        :estado="estado"
        :limite="limite"
      />
      <VisitasLocalizacao
        :estado="estado"
        :limite="limite"
        class="md:col-span-2"
      />
      <VisitasDispositivos
        :estado="estado"
        :limite="limite"
      />
    </div>
  </div>
</template>

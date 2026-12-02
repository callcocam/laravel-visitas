<script setup lang="ts">
import { computed } from 'vue';
import { textos } from '../../shared/textos';
import { useEstadoDoBloco } from '../composables/useVisitas';
import type { PropsComuns } from '../composables/useVisitas';
import Moldura from './ui/Moldura.vue';
import TabelaRanking from './ui/TabelaRanking.vue';

interface Props extends PropsComuns {
    limite?: number;
}

const props = withDefaults(defineProps<Props>(), { limite: 10 });

const estado = useEstadoDoBloco(props, ['paises', 'estados']);
const paises = computed(() => estado.value.dados?.paises ?? []);
const estados = computed(() => estado.value.dados?.estados ?? []);
</script>

<template>
  <Moldura
    :titulo="textos.localizacao.titulo"
    :estado="estado"
    :vazio="paises.length === 0 && estados.length === 0"
  >
    <div
      class="grid gap-6"
      :class="{ 'lg:grid-cols-2': estados.length > 0 }"
    >
      <div v-if="paises.length > 0">
        <h3 class="mb-1 text-sm font-semibold">
          {{ textos.localizacao.paises }}
        </h3>
        <TabelaRanking
          :itens="paises"
          :coluna="textos.localizacao.pais"
          :legenda="textos.localizacao.paises"
          :limite="limite"
        />
      </div>
      <div v-if="estados.length > 0">
        <h3 class="mb-1 text-sm font-semibold">
          {{ textos.localizacao.estados }}
        </h3>
        <TabelaRanking
          :itens="estados"
          :coluna="textos.localizacao.estado"
          :legenda="textos.localizacao.estados"
          :limite="limite"
        />
      </div>
    </div>
  </Moldura>
</template>

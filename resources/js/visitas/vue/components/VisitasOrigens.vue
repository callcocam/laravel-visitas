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

const estado = useEstadoDoBloco(props, ['origens']);
const itens = computed(() => estado.value.dados?.origens ?? []);
</script>

<template>
  <Moldura
    :titulo="textos.origens.titulo"
    :estado="estado"
    :vazio="itens.length === 0"
  >
    <TabelaRanking
      :itens="itens"
      :coluna="textos.origens.coluna"
      :legenda="textos.origens.titulo"
      :limite="limite"
    />
  </Moldura>
</template>

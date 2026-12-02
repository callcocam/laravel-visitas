<script setup lang="ts">
import { computed } from 'vue';
import { numero, variacao } from '../../shared/formato';
import { textos } from '../../shared/textos';
import { useEstadoDoBloco } from '../composables/useVisitas';
import type { PropsComuns } from '../composables/useVisitas';
import Moldura from './ui/Moldura.vue';

const props = defineProps<PropsComuns & { limite?: number }>();

const estado = useEstadoDoBloco(props, ['resumo']);
const resumo = computed(() => estado.value.dados?.resumo);

const cartoes = computed(() => {
    const r = resumo.value;
    if (!r) return [];

    return [
        { chave: 'visitas', rotulo: textos.resumo.visitas, valor: r.visualizacoes, variacao: variacao(r.variacao.visualizacoes) },
        { chave: 'visitantes', rotulo: textos.resumo.visitantes, valor: r.visitantes, variacao: variacao(r.variacao.visitantes) },
    ];
});

const cores = {
    subiu: 'text-emerald-700 dark:text-emerald-400',
    caiu: 'text-red-700 dark:text-red-400',
    igual: 'text-muted-foreground',
    indefinido: 'text-muted-foreground',
};
</script>

<template>
  <Moldura
    :titulo="textos.resumo.titulo"
    :estado="estado"
    :vazio="!resumo || resumo.visualizacoes === 0"
    :linhas="2"
  >
    <div class="grid grid-cols-2 gap-3">
      <div
        v-for="c in cartoes"
        :key="c.chave"
        class="rounded-lg border border-border p-3"
        :data-cartao="c.chave"
      >
        <p class="text-sm text-muted-foreground">
          {{ c.rotulo }}
        </p>
        <p class="mt-1 text-2xl font-semibold tabular-nums">
          {{ numero(c.valor) }}
        </p>
        <p class="mt-1 text-xs text-muted-foreground">
          <template v-if="c.variacao.sentido !== 'indefinido'">
            <span
              class="font-medium"
              :class="cores[c.variacao.sentido]"
            >
              {{ c.variacao.seta }} {{ c.variacao.texto }}
            </span>
            {{ textos.resumo.comparacao }}
          </template>
          <template v-else>
            {{ textos.resumo.semComparacao }}
          </template>
        </p>
      </div>
    </div>
    <p class="mt-3 text-xs text-muted-foreground">
      {{ textos.resumo.nota }}
    </p>
  </Moldura>
</template>

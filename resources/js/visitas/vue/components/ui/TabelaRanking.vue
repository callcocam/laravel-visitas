<script setup lang="ts">
import { computed } from 'vue';
import { numero } from '../../../shared/formato';
import { textos } from '../../../shared/textos';
import type { Item } from '../../../shared/types';

const props = defineProps<{ itens: Item[]; coluna: string; legenda: string; limite?: number }>();

const exibidos = computed(() => (props.limite && props.limite > 0 ? props.itens.slice(0, props.limite) : props.itens));
const maior = computed(() => Math.max(0, ...exibidos.value.map((i) => i.visualizacoes)));

function largura(item: Item): string {
    return maior.value > 0 ? `${(item.visualizacoes / maior.value) * 100}%` : '0%';
}
</script>

<template>
  <table class="w-full table-fixed text-sm">
    <caption class="sr-only">
      {{ legenda }}
    </caption>
    <thead>
      <tr class="text-muted-foreground">
        <th
          scope="col"
          class="py-2 pr-2 text-left font-medium"
        >
          {{ coluna }}
        </th>
        <th
          scope="col"
          class="w-24 py-2 pl-2 text-right font-medium sm:w-28"
        >
          {{ textos.visualizacoes }}
        </th>
        <th
          scope="col"
          class="w-20 py-2 pl-2 text-right font-medium sm:w-24"
        >
          {{ textos.visitantes }}
        </th>
      </tr>
    </thead>
    <tbody>
      <tr
        v-for="item in exibidos"
        :key="item.codigo"
        class="border-t border-border"
      >
        <td class="py-1 pr-2">
          <div class="relative flex min-h-9 items-center">
            <div
              class="absolute inset-y-0 left-0 rounded bg-primary/15"
              :style="{ width: largura(item) }"
              aria-hidden="true"
            />
            <span
              class="relative truncate px-2"
              :title="item.nome"
            >{{ item.nome }}</span>
          </div>
        </td>
        <td class="py-1 pl-2 text-right tabular-nums">
          {{ numero(item.visualizacoes) }}
        </td>
        <td class="py-1 pl-2 text-right tabular-nums">
          {{ numero(item.visitantes) }}
        </td>
      </tr>
    </tbody>
  </table>
</template>

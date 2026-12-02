<script setup lang="ts">
import { textos } from '../../../shared/textos';

withDefaults(defineProps<{ linhas?: number }>(), { linhas: 4 });

const larguras = ['w-full', 'w-5/6', 'w-2/3', 'w-3/4'];
</script>

<template>
  <div
    role="status"
    aria-busy="true"
  >
    <span class="sr-only">{{ textos.carregando }}</span>
    <div
      class="space-y-3"
      aria-hidden="true"
    >
      <div
        v-for="n in linhas"
        :key="n"
        class="h-5 animate-pulse rounded bg-muted"
        :class="larguras[(n - 1) % larguras.length]"
      />
    </div>
  </div>
</template>

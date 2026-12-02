<script setup lang="ts">
import type { PeriodoChave, TipoGrafico } from '@/visitas/shared/types';
import VisitasPainel from '@/visitas/vue/components/VisitasPainel.vue';

// Para usar o layout do seu projeto, importe-o e descomente:
// import AppLayout from '@/layouts/AppLayout.vue';
// defineOptions({ layout: AppLayout });

// Mesmo formato de `PropsPaginaPainel` (declarado aqui porque o compilador do Vue
// não resolve o alias "@/" dentro de defineProps).
defineProps<{
    periodoPadrao: PeriodoChave;
    atualizarACada: number | null;
    grafico: TipoGrafico;
    limite: number;
}>();
</script>

<template>
  <div class="mx-auto w-full max-w-6xl p-4">
    <VisitasPainel
      :periodo-padrao="periodoPadrao"
      :atualizar-a-cada="atualizarACada"
      :grafico="grafico"
      :limite="limite"
    />
  </div>
</template>

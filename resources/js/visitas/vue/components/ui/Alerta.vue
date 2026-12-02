<script setup lang="ts">
import { textos } from '../../../shared/textos';
import { botaoBase, botaoInativo } from './classes';

defineProps<{ mensagem: string }>();
defineEmits<{ (e: 'tentar-novamente'): void }>();
</script>

<template>
  <div
    role="alert"
    class="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-muted p-3 text-sm text-foreground"
  >
    <p class="flex-1">
      {{ mensagem }}
    </p>
    <button
      type="button"
      :class="[botaoBase, botaoInativo]"
      @click="$emit('tentar-novamente')"
    >
      {{ textos.tentarNovamente }}
    </button>
  </div>
</template>

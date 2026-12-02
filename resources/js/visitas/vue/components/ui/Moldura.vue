<script setup lang="ts">
import { computed, useId } from 'vue';
import type { EstadoVisitas } from '../../../shared/types';
import Alerta from './Alerta.vue';
import Esqueleto from './Esqueleto.vue';
import Vazio from './Vazio.vue';

/** Cartão de um bloco: título, ações e os estados carregando / erro / vazio. */
const props = withDefaults(defineProps<{ titulo: string; estado: EstadoVisitas; vazio?: boolean; linhas?: number }>(), { vazio: false, linhas: 4 });

const idTitulo = useId();
const mostrarConteudo = computed(() => props.estado.dados !== null && !props.vazio);
</script>

<template>
  <section
    :aria-labelledby="idTitulo"
    class="rounded-xl border border-border bg-card p-4 text-card-foreground"
  >
    <header class="mb-3 flex flex-wrap items-center justify-between gap-2">
      <h2
        :id="idTitulo"
        class="text-base font-semibold"
      >
        {{ titulo }}
      </h2>
      <slot
        v-if="mostrarConteudo"
        name="acoes"
      />
    </header>
    <Alerta
      v-if="estado.erro"
      :mensagem="estado.erro"
      class="mb-3"
      @tentar-novamente="estado.recarregar()"
    />
    <Esqueleto
      v-if="estado.dados === null && !estado.erro"
      :linhas="linhas"
    />
    <Vazio v-else-if="estado.dados !== null && vazio" />
    <slot v-else-if="mostrarConteudo" />
  </section>
</template>

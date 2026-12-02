<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue';
import { hojeIso, paraData } from '../../shared/formato';
import { textos } from '../../shared/textos';
import { PERIODOS } from '../../shared/types';
import type { Filtros, PeriodoChave } from '../../shared/types';
import { botaoAtivo, botaoBase, botaoInativo } from './ui/classes';

const props = withDefaults(defineProps<{ modelValue: Filtros; sites?: string[] }>(), { sites: () => [] });
const emit = defineEmits<{ (e: 'update:modelValue', valor: Filtros): void }>();

// Este arquivo é o único com mensagens de validação (não existem em `textos`).
const mensagens = {
    obrigatorio: 'Informe as duas datas.',
    invertido: 'A data inicial não pode ser depois da data final.',
    longo: 'O período pode ter no máximo 366 dias.',
};
const MAXIMO_DIAS = 366;

const idSite = useId();
const idInicio = useId();
const idFim = useId();

const personalizando = ref(props.modelValue.periodo === 'personalizado');
const inicio = ref(props.modelValue.inicio ?? hojeIso());
const fim = ref(props.modelValue.fim ?? hojeIso());
const erro = ref<string | null>(null);

watch(
    () => props.modelValue,
    (v) => {
        personalizando.value = v.periodo === 'personalizado';
        if (v.inicio) inicio.value = v.inicio;
        if (v.fim) fim.value = v.fim;
    },
);

const selecionado = computed<PeriodoChave>(() => (personalizando.value ? 'personalizado' : props.modelValue.periodo));

function escolher(periodo: PeriodoChave): void {
    erro.value = null;
    if (periodo === 'personalizado') {
        personalizando.value = true;

        return;
    }
    personalizando.value = false;
    emit('update:modelValue', { ...props.modelValue, periodo, inicio: null, fim: null });
}

function aplicar(): void {
    if (!inicio.value || !fim.value) {
        erro.value = mensagens.obrigatorio;

        return;
    }
    if (inicio.value > fim.value) {
        erro.value = mensagens.invertido;

        return;
    }
    const dias = Math.round((paraData(fim.value).getTime() - paraData(inicio.value).getTime()) / 86_400_000) + 1;
    if (dias > MAXIMO_DIAS) {
        erro.value = mensagens.longo;

        return;
    }
    erro.value = null;
    emit('update:modelValue', { ...props.modelValue, periodo: 'personalizado', inicio: inicio.value, fim: fim.value });
}

function trocarSite(evento: Event): void {
    const valor = (evento.target as HTMLSelectElement).value;
    emit('update:modelValue', { ...props.modelValue, site: valor === '' ? null : valor });
}

const campo =
    'min-h-10 rounded-md border border-border bg-background px-3 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
  <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
    <div
      role="group"
      :aria-label="textos.periodoLabel"
      class="flex flex-wrap gap-1"
    >
      <button
        v-for="p in PERIODOS"
        :key="p"
        type="button"
        :aria-pressed="selecionado === p"
        :class="[botaoBase, selecionado === p ? botaoAtivo : botaoInativo]"
        @click="escolher(p)"
      >
        {{ textos.periodos[p] }}
      </button>
    </div>

    <div v-if="sites.length > 1">
      <label
        :for="idSite"
        class="flex flex-col gap-1"
      >
        <span class="text-xs text-muted-foreground">{{ textos.site }}</span>
        <select
          :id="idSite"
          :class="campo"
          :value="modelValue.site ?? ''"
          @change="trocarSite"
        >
          <option value="">{{ textos.todosOsSites }}</option>
          <option
            v-for="s in sites"
            :key="s"
            :value="s"
          >{{ s }}</option>
        </select>
      </label>
    </div>

    <div
      v-if="personalizando"
      class="flex flex-wrap items-end gap-3"
    >
      <label
        :for="idInicio"
        class="flex flex-col gap-1"
      >
        <span class="text-xs text-muted-foreground">{{ textos.de }}</span>
        <input
          :id="idInicio"
          v-model="inicio"
          type="date"
          :class="campo"
        >
      </label>
      <label
        :for="idFim"
        class="flex flex-col gap-1"
      >
        <span class="text-xs text-muted-foreground">{{ textos.ate }}</span>
        <input
          :id="idFim"
          v-model="fim"
          type="date"
          :class="campo"
        >
      </label>
      <button
        type="button"
        :class="[botaoBase, botaoAtivo]"
        @click="aplicar"
      >
        {{ textos.aplicar }}
      </button>
      <p
        v-if="erro"
        role="alert"
        class="w-full text-sm text-red-700 dark:text-red-400"
      >
        {{ erro }}
      </p>
    </div>
  </div>
</template>

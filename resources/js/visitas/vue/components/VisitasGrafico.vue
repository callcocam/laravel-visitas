<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { dataComDiaDaSemana, dataCurta, numero } from '../../shared/formato';
import { textos } from '../../shared/textos';
import type { TipoGrafico } from '../../shared/types';
import { useEstadoDoBloco } from '../composables/useVisitas';
import type { PropsComuns } from '../composables/useVisitas';
import Moldura from './ui/Moldura.vue';
import { botaoAtivo, botaoBase, botaoInativo } from './ui/classes';

interface Props extends PropsComuns {
    tipo?: TipoGrafico;
    limite?: number;
}

const props = withDefaults(defineProps<Props>(), { tipo: 'linha', limite: 10 });

const LARGURA = 640;
const ALTURA = 280;
const MARGEM = { esq: 48, dir: 12, topo: 12, base: 32 };
const AREA_L = LARGURA - MARGEM.esq - MARGEM.dir;
const AREA_A = ALTURA - MARGEM.topo - MARGEM.base;
const DIVISOES = 4;

const estado = useEstadoDoBloco(props, ['por_dia']);
const dias = computed(() => estado.value.dados?.por_dia ?? []);

const tipoAtual = ref<TipoGrafico>(props.tipo);
watch(
    () => props.tipo,
    (novo) => (tipoAtual.value = novo),
);
const verTabela = ref(false);
const ativo = ref<number | null>(null);
const alvos = ref<(SVGElement | null)[]>([]);

/** Maior valor "redondo" (1, 2, 5 × 10^n) para o eixo vertical. */
const topoDoEixo = computed(() => {
    const maior = Math.max(1, ...dias.value.flatMap((d) => [d.visualizacoes, d.visitantes]));
    const bruto = maior / DIVISOES;
    const potencia = 10 ** Math.floor(Math.log10(bruto));
    const passo = ([1, 2, 5, 10].find((m) => m * potencia >= bruto) ?? 10) * potencia;

    return Math.max(1, Math.ceil(passo) * DIVISOES);
});

const grades = computed(() =>
    Array.from({ length: DIVISOES + 1 }, (_, i) => {
        const valor = (topoDoEixo.value / DIVISOES) * i;

        return { valor, y: MARGEM.topo + AREA_A - (valor / topoDoEixo.value) * AREA_A };
    }),
);

const passoX = computed(() => AREA_L / Math.max(1, dias.value.length));

function centroX(i: number): number {
    return MARGEM.esq + passoX.value * (i + 0.5);
}

function yDe(valor: number): number {
    return MARGEM.topo + AREA_A - (valor / topoDoEixo.value) * AREA_A;
}

function pontos(chave: 'visualizacoes' | 'visitantes'): string {
    return dias.value.map((d, i) => `${centroX(i)},${yDe(d[chave])}`).join(' ');
}

const rotulosX = computed(() => {
    const n = dias.value.length;
    const quantos = Math.min(n, 6);
    if (quantos === 0) return [];
    const indices = new Set(Array.from({ length: quantos }, (_, k) => (quantos === 1 ? 0 : Math.round((k * (n - 1)) / (quantos - 1)))));

    return [...indices].map((i) => ({ i, x: centroX(i), texto: dataCurta(dias.value[i].dia) }));
});

const descricoes = computed(() =>
    dias.value.map((d) => `${dataComDiaDaSemana(d.dia)}: ${numero(d.visualizacoes)} ${textos.visualizacoes.toLowerCase()}, ${numero(d.visitantes)} ${textos.visitantes.toLowerCase()}`),
);

const tooltip = computed(() => {
    if (ativo.value === null) return null;
    const d = dias.value[ativo.value];
    if (!d) return null;
    const porcento = (centroX(ativo.value) / LARGURA) * 100;

    return { dia: dataComDiaDaSemana(d.dia), d, esquerda: `${Math.min(88, Math.max(12, porcento))}%` };
});

function mover(evento: KeyboardEvent, i: number): void {
    const destino = evento.key === 'ArrowRight' ? i + 1 : evento.key === 'ArrowLeft' ? i - 1 : null;
    if (destino === null) return;
    evento.preventDefault();
    alvos.value[destino]?.focus();
}

const vazio = computed(() => dias.value.every((d) => d.visualizacoes === 0 && d.visitantes === 0));
const tipos: { valor: TipoGrafico; rotulo: string }[] = [
    { valor: 'linha', rotulo: textos.grafico.linha },
    { valor: 'barras', rotulo: textos.grafico.barras },
];
</script>

<template>
  <Moldura
    :titulo="textos.grafico.titulo"
    :estado="estado"
    :vazio="vazio"
    :linhas="6"
  >
    <template #acoes>
      <div class="flex flex-wrap items-center gap-2">
        <div
          v-if="!verTabela"
          role="group"
          :aria-label="textos.grafico.tipo"
          class="flex gap-1"
        >
          <button
            v-for="t in tipos"
            :key="t.valor"
            type="button"
            :aria-pressed="tipoAtual === t.valor"
            :class="[botaoBase, tipoAtual === t.valor ? botaoAtivo : botaoInativo]"
            @click="tipoAtual = t.valor"
          >
            {{ t.rotulo }}
          </button>
        </div>
        <button
          type="button"
          :aria-pressed="verTabela"
          :class="[botaoBase, botaoInativo]"
          @click="verTabela = !verTabela"
        >
          {{ verTabela ? textos.grafico.verGrafico : textos.grafico.verTabela }}
        </button>
      </div>
    </template>

    <!-- O mouse/foco só mostram o tooltip (aria-hidden); a informação completa está no aria-label de cada ponto e na tabela. -->
    <!-- eslint-disable-next-line vuejs-accessibility/mouse-events-have-key-events, vuejs-accessibility/no-static-element-interactions -->
    <div
      v-if="!verTabela"
      class="relative"
      @mouseleave="ativo = null"
      @focusout="ativo = null"
    >
      <svg
        :viewBox="`0 0 ${LARGURA} ${ALTURA}`"
        class="h-auto w-full"
        role="group"
        :aria-label="textos.grafico.descricao"
      >
        <g
          v-for="g in grades"
          :key="g.valor"
        >
          <line
            :x1="MARGEM.esq"
            :x2="LARGURA - MARGEM.dir"
            :y1="g.y"
            :y2="g.y"
            class="stroke-border"
            stroke-width="1"
          />
          <text
            :x="MARGEM.esq - 6"
            :y="g.y + 4"
            text-anchor="end"
            class="fill-muted-foreground text-[14px]"
          >{{ numero(g.valor) }}</text>
        </g>
        <text
          v-for="r in rotulosX"
          :key="r.i"
          :x="r.x"
          :y="ALTURA - 8"
          text-anchor="middle"
          class="fill-muted-foreground text-[14px]"
        >{{ r.texto }}</text>

        <template v-if="tipoAtual === 'linha'">
          <polyline
            :points="pontos('visitantes')"
            fill="none"
            class="stroke-muted-foreground"
            stroke-width="2"
            stroke-dasharray="6 4"
          />
          <polyline
            :points="pontos('visualizacoes')"
            fill="none"
            class="stroke-primary"
            stroke-width="2.5"
            stroke-linejoin="round"
          />
          <circle
            v-for="(d, i) in dias"
            :key="`p${d.dia}`"
            :cx="centroX(i)"
            :cy="yDe(d.visualizacoes)"
            :r="ativo === i ? 5 : 3"
            class="fill-primary"
          />
        </template>
        <template v-else>
          <template
            v-for="(d, i) in dias"
            :key="`b${d.dia}`"
          >
            <rect
              :x="centroX(i) - passoX * 0.36"
              :y="yDe(d.visualizacoes)"
              :width="passoX * 0.36"
              :height="MARGEM.topo + AREA_A - yDe(d.visualizacoes)"
              class="fill-primary"
            />
            <rect
              :x="centroX(i)"
              :y="yDe(d.visitantes)"
              :width="passoX * 0.36"
              :height="MARGEM.topo + AREA_A - yDe(d.visitantes)"
              class="fill-muted-foreground"
            />
          </template>
        </template>

        <!-- eslint-disable-next-line vuejs-accessibility/no-static-element-interactions -- role="img" focável: o alvo do foco/tooltip do gráfico -->
        <rect
          v-for="(d, i) in dias"
          :key="`h${d.dia}`"
          :ref="(el) => (alvos[i] = el as SVGElement | null)"
          :x="MARGEM.esq + passoX * i"
          :y="MARGEM.topo"
          :width="passoX"
          :height="AREA_A"
          tabindex="0"
          role="img"
          :aria-label="descricoes[i]"
          class="fill-transparent outline-none hover:fill-muted/50 focus-visible:fill-muted/60 focus-visible:stroke-ring focus-visible:stroke-2"
          data-ponto
          @mouseenter="ativo = i"
          @focus="ativo = i"
          @blur="ativo = null"
          @keydown="mover($event, i)"
        />
      </svg>
      <div
        v-if="tooltip"
        aria-hidden="true"
        data-tooltip
        class="pointer-events-none absolute top-0 -translate-x-1/2 rounded-md border border-border bg-background px-2 py-1 text-xs text-foreground shadow-md"
        :style="{ left: tooltip.esquerda }"
      >
        <p class="font-medium">
          {{ tooltip.dia }}
        </p>
        <p>{{ textos.visualizacoes }}: {{ numero(tooltip.d.visualizacoes) }}</p>
        <p>{{ textos.visitantes }}: {{ numero(tooltip.d.visitantes) }}</p>
      </div>
      <div
        class="mt-2 flex flex-wrap gap-4 text-xs text-muted-foreground"
        aria-hidden="true"
      >
        <span class="inline-flex items-center gap-1"><span class="inline-block h-0.5 w-5 bg-primary" />{{ textos.visualizacoes }}</span>
        <span class="inline-flex items-center gap-1"><span class="inline-block h-0.5 w-5 border-t-2 border-dashed border-muted-foreground" />{{ textos.visitantes }}</span>
      </div>
    </div>

    <div
      v-else
      class="overflow-x-auto"
    >
      <table class="w-full text-sm">
        <caption class="mb-2 text-left text-sm text-muted-foreground">
          {{ textos.grafico.descricao }}
        </caption>
        <thead>
          <tr class="text-muted-foreground">
            <th
              scope="col"
              class="py-2 pr-2 text-left font-medium"
            >
              {{ textos.grafico.dia }}
            </th>
            <th
              scope="col"
              class="py-2 pl-2 text-right font-medium"
            >
              {{ textos.visualizacoes }}
            </th>
            <th
              scope="col"
              class="py-2 pl-2 text-right font-medium"
            >
              {{ textos.visitantes }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="d in dias"
            :key="d.dia"
            class="border-t border-border"
          >
            <th
              scope="row"
              class="py-2 pr-2 text-left font-normal"
            >
              {{ dataComDiaDaSemana(d.dia) }}
            </th>
            <td class="py-2 pl-2 text-right tabular-nums">
              {{ numero(d.visualizacoes) }}
            </td>
            <td class="py-2 pl-2 text-right tabular-nums">
              {{ numero(d.visitantes) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </Moldura>
</template>

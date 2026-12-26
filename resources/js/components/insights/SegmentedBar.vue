<template>
  <div ref="root" class="relative">
    <ChartTooltip :tip="tip" />
    <!-- Bar tinggi: tiap bagian satu blok, pangkal 4px, jarak 2px -->
    <div v-if="total > 0" class="flex h-7 w-full gap-0.5" role="img" :aria-label="summary">
      <button
        v-for="p in visible" :key="p.key" type="button"
        class="group flex min-w-0 cursor-default items-center overflow-hidden rounded-[4px] px-2 text-sm font-bold outline-none transition-[filter] hover:brightness-95 focus-visible:ring-2 focus-visible:ring-brand-brown/40"
        :style="{ width: share(p) + '%', backgroundColor: p.color, color: p.textColor || '#ffffff' }"
        :aria-label="`${p.label}: ${p.value} (${pct(p)})`"
        @pointerenter="show($event, tipFor(p))" @pointerleave="hide" @focus="show($event, tipFor(p))" @blur="hide"
      >
        <!-- label hanya dicetak bila muat; bila tidak, nilainya ada di legenda & tooltip -->
        <span v-if="share(p) >= 9" class="truncate">{{ pct(p) }}</span>
      </button>
    </div>
    <div v-else class="flex h-7 w-full items-center justify-center rounded-[4px] bg-slate-100 text-sm text-slate-700">Belum ada data</div>

    <ul v-if="legend" class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-700">
      <li v-for="p in parts" :key="p.key" class="inline-flex items-center gap-1.5">
        <span class="h-2.5 w-2.5 rounded-[3px]" :style="{ backgroundColor: p.color }"></span>
        {{ p.label }} <span class="font-bold text-slate-800">{{ fmtInt(p.value) }}</span>
      </li>
    </ul>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import ChartTooltip from './ChartTooltip.vue';
import { fmtInt, useChartTip } from '../../lib/insightFormat.js';

const props = defineProps({
  // [{ key, label, value, color, textColor? }]
  parts: { type: Array, required: true },
  // Legenda di bawah bar; matikan bila angkanya sudah tampil di tempat lain.
  legend: { type: Boolean, default: true },
});

const { root, tip, show, hide } = useChartTip();

const total = computed(() => props.parts.reduce((s, p) => s + (Number(p.value) || 0), 0));
const visible = computed(() => props.parts.filter((p) => p.value > 0)); // bagian 0 tidak digambar
const share = (p) => (total.value ? (p.value / total.value) * 100 : 0);
const pct = (p) => `${Math.round(share(p))}%`;
const summary = computed(() => props.parts.map((p) => `${p.label} ${p.value}`).join(', '));
const tipFor = (p) => ({ title: p.label, rows: [{ color: p.color, label: `dari ${fmtInt(total.value)}`, value: `${fmtInt(p.value)} (${pct(p)})` }] });
</script>

<template>
  <section class="rounded-2xl border border-slate-100 bg-white shadow-sm" aria-labelledby="compliance-title">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
      <div class="min-w-0">
        <h3 id="compliance-title" class="flex items-center gap-2 text-sm font-bold text-slate-800">
          <ClipboardCheck class="h-4 w-4 shrink-0 text-brand-brown" />
          Kepatuhan Jadwal
        </h3>
        <p class="mt-0.5 text-xs text-slate-500">Status tiap mesin yang dijadwalkan per bulan: selesai dicek, sebagian, atau belum sama sekali.</p>
      </div>
      <div class="flex items-center gap-3">
        <p v-if="data" class="text-right text-[11px] text-slate-500">
          Rata-rata 6 bulan <span class="text-sm font-bold text-slate-800">{{ fmtPct(data.average.percent) }}</span>
        </p>
        <button type="button" @click="load(true)" :disabled="loading" title="Muat ulang"
          class="cursor-pointer rounded-xl border border-slate-200 p-2 text-slate-500 transition-colors hover:bg-slate-50 disabled:opacity-50">
          <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': loading }" />
        </button>
      </div>
    </header>

    <div v-if="!data && loading" class="animate-pulse p-5">
      <div class="h-52 rounded-xl bg-slate-50"></div>
    </div>

    <div v-else-if="error" class="p-8 text-center">
      <p class="text-sm font-semibold text-slate-700">{{ error }}</p>
      <button type="button" @click="load(true)" class="mt-3 cursor-pointer rounded-xl bg-brand-brown px-4 py-2 text-xs font-bold text-white hover:opacity-90">Coba lagi</button>
    </div>

    <div v-else-if="data" class="p-5 transition-opacity" :class="{ 'opacity-60': loading }">
      <!-- Legenda -->
      <div class="mb-4 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-slate-600">
        <span v-for="s in statuses" :key="s.key" class="inline-flex items-center gap-1.5">
          <span class="h-2.5 w-2.5 rounded-[3px]" :style="{ backgroundColor: s.color }"></span>{{ s.label }}
        </span>
      </div>

      <div ref="root" class="relative">
        <ChartTooltip :tip="tip" />

        <!-- Garis acuan 50% dan 100% dari jumlah mesin tertinggi -->
        <div class="relative" :style="{ height: H + 'px' }">
          <div v-for="g in ticks" :key="g" class="absolute inset-x-0 flex items-center" :style="{ bottom: (g / axisMax) * H + 'px' }">
            <span class="w-9 pr-2 text-right text-[10px] text-slate-400">{{ g }}</span>
            <span class="h-px flex-1" :class="g === 0 ? 'bg-slate-300' : 'bg-slate-100'"></span>
          </div>
          <div class="absolute inset-y-0 left-11 right-0 flex items-end gap-2 sm:gap-4">
            <button
              v-for="m in data.months" :key="m.key" type="button"
              class="group flex h-full min-w-0 flex-1 cursor-default flex-col justify-end outline-none focus-visible:ring-2 focus-visible:ring-brand-brown/40"
              :aria-label="ariaFor(m)"
              @pointerenter="show($event, tipFor(m))" @pointerleave="hide" @focus="show($event, tipFor(m))" @blur="hide"
            >
              <span class="mx-auto flex w-full max-w-[56px] flex-col-reverse gap-0.5 transition-[filter] group-hover:brightness-95" :class="m.has_schedule ? '' : 'opacity-60'">
                <span v-for="seg in segments(m)" :key="seg.key" class="block w-full rounded-t-[4px]"
                  :style="{ height: seg.h + 'px', backgroundColor: seg.color }"></span>
              </span>
            </button>
          </div>
        </div>

        <!-- Label bulan + persen selesai dicek -->
        <div class="mt-2 flex gap-2 pl-11 sm:gap-4">
          <div v-for="m in data.months" :key="m.key" class="min-w-0 flex-1 text-center">
            <p class="truncate text-[11px] font-semibold text-slate-500">{{ m.label }}</p>
            <p class="text-sm font-bold text-slate-800">
              {{ fmtPct(m.percent) }}<span v-if="!m.has_schedule && m.total" class="text-slate-400" title="Jadwal bulan ini belum tercatat di sistem">*</span>
            </p>
            <p class="text-[10px] text-slate-400">{{ fmtInt(m.complete) }}/{{ fmtInt(m.total) }} mesin</p>
          </div>
        </div>
      </div>

      <p class="mt-4 text-[11px] text-slate-400">
        Persen = mesin yang semua komponennya sudah dicek dibagi mesin yang dijadwalkan di bulan itu.
        <span v-if="data.months.some(m => !m.has_schedule && m.total)">* Jadwal bulan itu belum tercatat di sistem, jadi hanya mesin yang sudah dicek yang dihitung.</span>
      </p>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import { ClipboardCheck, RefreshCw } from 'lucide-vue-next';
import ChartTooltip from './ChartTooltip.vue';
import { COLORS, fmtInt, fmtPct, niceMax, useChartTip } from '../../lib/insightFormat.js';

const H = 180; // tinggi area grafik (px)
// Urutan tumpukan dari dasar: selesai → sebagian → belum
const statuses = [
  { key: 'complete', label: 'Selesai dicek', color: COLORS.onTime },
  { key: 'partial', label: 'Sebagian', color: COLORS.late },
  { key: 'none', label: 'Belum dicek', color: COLORS.missed },
];

const data = ref(null);
const loading = ref(false);
const error = ref('');
const { root, tip, show, hide } = useChartTip();

const axisMax = ref(1);
const ticks = ref([0]);

const segments = (m) =>
  statuses
    .map((s) => ({ key: s.key, color: s.color, n: m[s.key], h: m[s.key] > 0 ? Math.max(Math.round((m[s.key] / axisMax.value) * H), 3) : 0 }))
    .filter((s) => s.n > 0);

const tipFor = (m) => ({
  title: m.full_label,
  rows: [
    ...statuses.map((s) => ({ color: s.color, label: s.label.toLowerCase(), value: `${fmtInt(m[s.key])} mesin` })),
    { color: 'transparent', label: 'selesai dicek', value: fmtPct(m.percent, 1) },
  ],
  note: !m.has_schedule && m.total ? 'Jadwal belum tercatat — hanya mesin yang sudah dicek yang dihitung' : '',
});
const ariaFor = (m) =>
  `${m.full_label}: ${m.complete} mesin selesai dicek, ${m.partial} sebagian, ${m.none} belum dicek dari ${m.total} mesin.`;

const load = async (refresh = false) => {
  loading.value = true;
  error.value = '';
  try {
    const res = await axios.get('/api/dashboard/compliance', { params: refresh ? { refresh: 1 } : {} });
    data.value = res.data;
    // Skala sumbu dari jumlah mesin terbanyak di 6 bulan
    const peak = Math.max(...res.data.months.map((m) => m.total), 1);
    axisMax.value = niceMax(peak);
    ticks.value = [0, Math.round(axisMax.value / 2), axisMax.value];
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat kepatuhan jadwal.';
  } finally {
    loading.value = false;
  }
};

onMounted(load);
</script>

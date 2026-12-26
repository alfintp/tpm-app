<template>
  <section class="panel" aria-labelledby="compliance-title">
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 px-4 py-3 md:px-5">
      <div class="min-w-0">
        <h3 id="compliance-title" class="flex items-center gap-2 text-base font-semibold text-slate-900">
          <ClipboardCheck class="size-5 shrink-0 text-brand-gradation" aria-hidden="true" />
          Kepatuhan Jadwal per Bulan
        </h3>
        <p class="mt-0.5 text-sm text-slate-700">Dari semua jadwal yang jatuh tempo, berapa yang diisi tepat waktu, terlambat, atau belum diisi.</p>
      </div>
      <button type="button" class="btn btn-secondary btn-icon" :disabled="loading" title="Muat ulang" aria-label="Muat ulang grafik" @click="load(true)">
        <RefreshCw :class="{ 'animate-spin': loading }" aria-hidden="true" />
      </button>
    </header>

    <!-- Rentang bulan -->
    <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-3 md:flex-row md:items-end md:justify-between md:px-5">
      <div class="grid grid-cols-2 gap-3 md:w-96">
        <div>
          <label for="cmp-from" class="field-label">Dari bulan</label>
          <select id="cmp-from" :value="from" class="field" @change="setFrom($event.target.value)">
            <option v-for="m in monthChoices" :key="m.value" :value="m.value">{{ m.label }}</option>
          </select>
        </div>
        <div>
          <label for="cmp-to" class="field-label">Sampai bulan</label>
          <select id="cmp-to" :value="to" class="field" @change="setTo($event.target.value)">
            <option v-for="m in monthChoices" :key="m.value" :value="m.value">{{ m.label }}</option>
          </select>
        </div>
      </div>
      <p v-if="data" class="text-sm text-slate-700" aria-live="polite">
        <template v-if="data.total.due > 0">
          Tepat waktu <span class="text-lg font-bold text-slate-900">{{ fmtPct(data.total.on_time_rate) }}</span>
          dari {{ fmtInt(data.total.due) }} jadwal jatuh tempo
        </template>
        <template v-else>Belum ada jadwal jatuh tempo pada rentang ini.</template>
      </p>
    </div>

    <div v-if="!data && loading" class="animate-pulse p-4 md:p-5" role="status">
      <span class="sr-only">Memuat grafik kepatuhan</span>
      <div class="h-52 rounded-lg bg-slate-100"></div>
    </div>

    <div v-else-if="error" class="px-4 py-10 text-center" role="alert">
      <p class="text-sm font-semibold text-slate-900">{{ error }}</p>
      <p class="mt-1 text-sm text-slate-700">Periksa koneksi, lalu muat ulang grafik.</p>
      <button type="button" class="btn btn-primary mt-3" @click="load(true)">Coba lagi</button>
    </div>

    <div v-else-if="data" class="p-4 transition-opacity md:p-5" :class="{ 'opacity-60': loading }">
      <!-- Legenda: tiga status, urutan sama dengan tumpukan dari bawah -->
      <ul class="mb-4 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-800">
        <li v-for="s in statuses" :key="s.key" class="inline-flex items-center gap-1.5">
          <span class="size-3 rounded-sm" :style="{ backgroundColor: s.color }" aria-hidden="true"></span>{{ s.label }}
        </li>
      </ul>

      <!-- Grafik boleh digeser ke samping di layar sempit (rentang panjang), halaman tidak ikut bergeser -->
      <div class="overflow-x-auto pb-1">
        <div ref="root" class="relative" :style="{ minWidth: chartMinWidth }">
          <ChartTooltip :tip="tip" />

          <div class="relative" :style="{ height: H + 'px' }">
            <div v-for="g in ticks" :key="g" class="absolute inset-x-0 flex items-center" :style="{ bottom: (g / axisMax) * H + 'px' }">
              <span class="w-9 pr-2 text-right text-xs text-slate-700">{{ g }}</span>
              <span class="h-px flex-1" :class="g === 0 ? 'bg-slate-400' : 'bg-slate-200'"></span>
            </div>
            <div class="absolute inset-y-0 left-10 right-0 flex items-end gap-1 sm:gap-3">
              <button
                v-for="m in data.months" :key="m.key" type="button"
                class="group flex h-full min-w-0 flex-1 cursor-default flex-col justify-end rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-brand-brown"
                :aria-label="ariaFor(m)"
                @pointerenter="show($event, tipFor(m))" @pointerleave="hide" @focus="show($event, tipFor(m))" @blur="hide"
              >
                <span class="mx-auto flex w-full max-w-14 flex-col-reverse gap-0.5 transition-[filter] group-hover:brightness-95">
                  <span v-for="seg in segments(m)" :key="seg.key" class="block w-full rounded-t-sm"
                    :style="{ height: seg.h + 'px', backgroundColor: seg.color }"></span>
                </span>
              </button>
            </div>
          </div>

          <!-- Bawah tiap batang: bulan, persen tepat waktu, jumlah -->
          <ul class="mt-2 flex gap-1 pl-10 sm:gap-3">
            <li v-for="(m, i) in data.months" :key="m.key" class="min-w-0 flex-1 text-center">
              <p class="truncate text-sm font-semibold text-slate-800">{{ m.label }}</p>
              <p v-if="showYear(i)" class="text-xs text-slate-700">{{ m.year }}</p>
              <p class="mt-0.5 text-sm font-bold text-slate-900">{{ m.due > 0 ? fmtPct(m.on_time_rate) : '–' }}</p>
              <p class="text-xs text-slate-700">{{ m.due > 0 ? `${fmtInt(m.on_time)}/${fmtInt(m.due)}` : 'kosong' }}</p>
            </li>
          </ul>
        </div>
      </div>

      <p class="mt-4 text-sm text-slate-700">
        Persen di bawah batang = jadwal tepat waktu dibagi jadwal yang sudah jatuh tempo bulan itu.
        <span v-if="data.total.upcoming > 0">{{ fmtInt(data.total.upcoming) }} jadwal belum jatuh tempo dan belum dihitung.</span>
        <span v-if="noScheduleMonths">Bulan tanpa data jadwal hanya menghitung laporan yang masuk.</span>
      </p>

      <details class="mt-3 rounded-lg border border-slate-300">
        <summary class="min-h-11 cursor-pointer px-3 py-2.5 text-sm font-semibold text-slate-900 focus-visible:outline-2 focus-visible:outline-brand-brown">Lihat angka dalam tabel</summary>
        <div class="overflow-x-auto border-t border-slate-200">
          <table class="w-full min-w-96 border-collapse text-left text-sm">
            <caption class="sr-only">Kepatuhan jadwal per bulan</caption>
            <thead class="bg-slate-100 font-semibold text-slate-900">
              <tr>
                <th scope="col" class="px-3 py-2">Bulan</th>
                <th scope="col" class="px-3 py-2 text-right">Jatuh tempo</th>
                <th scope="col" class="px-3 py-2 text-right">Tepat waktu</th>
                <th scope="col" class="px-3 py-2 text-right">Terlambat</th>
                <th scope="col" class="px-3 py-2 text-right">Belum diisi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 tabular-nums">
              <tr v-for="m in data.months" :key="m.key">
                <th scope="row" class="px-3 py-2 font-medium text-slate-900">{{ m.full_label }}</th>
                <td class="px-3 py-2 text-right">{{ fmtInt(m.due) }}</td>
                <td class="px-3 py-2 text-right">{{ fmtInt(m.on_time) }}</td>
                <td class="px-3 py-2 text-right">{{ fmtInt(m.late) }}</td>
                <td class="px-3 py-2 text-right">{{ fmtInt(m.missed) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </details>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import axios from 'axios';
import { ClipboardCheck, RefreshCw } from 'lucide-vue-next';
import ChartTooltip from './ChartTooltip.vue';
import { COLORS, fmtInt, fmtPct, niceMax, useChartTip } from '../../lib/insightFormat.js';
import { filters } from '../../lib/insightFilters.js';

const H = 180; // tinggi area grafik (px)
const MAX_SPAN = 12; // bulan, sama dengan batas di server

// Urutan tumpukan dari dasar: tepat waktu, terlambat, belum diisi
const statuses = [
  { key: 'on_time', label: 'Tepat waktu', color: COLORS.onTime },
  { key: 'late', label: 'Terlambat (diisi lewat tanggal jatuh tempo)', color: COLORS.late },
  { key: 'missed', label: 'Belum diisi', color: COLORS.missed },
];

const pad = (n) => String(n).padStart(2, '0');
const toYm = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
const ymIndex = (ym) => { const [y, m] = ym.split('-').map(Number); return y * 12 + (m - 1); };
const fromIndex = (i) => `${Math.floor(i / 12)}-${pad((i % 12) + 1)}`;

// Pilihan: 24 bulan terakhir, terbaru dulu
const now = new Date();
const currentYm = toYm(now);
const monthChoices = Array.from({ length: 24 }, (_, i) => {
  const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
  return { value: toYm(d), label: d.toLocaleString('id-ID', { month: 'long', year: 'numeric' }) };
});

const to = ref(currentYm);
const from = ref(fromIndex(ymIndex(currentYm) - 5));

const setFrom = (v) => {
  from.value = v;
  if (ymIndex(v) > ymIndex(to.value)) to.value = v;
  else if (ymIndex(to.value) - ymIndex(v) >= MAX_SPAN) to.value = fromIndex(Math.min(ymIndex(v) + MAX_SPAN - 1, ymIndex(currentYm)));
  load();
};
const setTo = (v) => {
  to.value = v;
  if (ymIndex(v) < ymIndex(from.value)) from.value = v;
  else if (ymIndex(v) - ymIndex(from.value) >= MAX_SPAN) from.value = fromIndex(ymIndex(v) - MAX_SPAN + 1);
  load();
};

const data = ref(null);
const loading = ref(false);
const error = ref('');
const { root, tip, show, hide } = useChartTip();

const axisMax = ref(1);
const ticks = ref([0]);

const chartMinWidth = computed(() => `${(data.value?.months.length ?? 6) * 56 + 40}px`);
const noScheduleMonths = computed(() => data.value?.months.some((m) => m.occ_total === 0 && m.due > 0));
const showYear = (i) => i === 0 || data.value.months[i].year !== data.value.months[i - 1].year;

const segments = (m) =>
  statuses
    .map((s) => ({ key: s.key, color: s.color, n: m[s.key], h: m[s.key] > 0 ? Math.max(Math.round((m[s.key] / axisMax.value) * H), 3) : 0 }))
    .filter((s) => s.n > 0);

const tipFor = (m) => ({
  title: m.full_label,
  rows: [
    { color: 'transparent', label: 'jatuh tempo', value: `${fmtInt(m.due)} jadwal` },
    ...statuses.map((s) => ({ color: s.color, label: s.label.split(' (')[0].toLowerCase(), value: fmtInt(m[s.key]) })),
    ...(m.upcoming ? [{ color: 'transparent', label: 'belum jatuh tempo', value: fmtInt(m.upcoming) }] : []),
  ],
  note: m.occ_total === 0 && m.due > 0 ? 'Jadwal bulan ini belum tercatat di sistem, hanya laporan yang masuk yang dihitung' : '',
});
const ariaFor = (m) =>
  `${m.full_label}: ${m.on_time} tepat waktu, ${m.late} terlambat, ${m.missed} belum diisi dari ${m.due} jadwal jatuh tempo.`;

const load = async (refresh = false) => {
  loading.value = true;
  error.value = '';
  try {
    const res = await axios.get('/api/dashboard/compliance', {
      params: { from: from.value, to: to.value, kota: filters.kota, ...(refresh ? { refresh: 1 } : {}) },
    });
    data.value = res.data;
    const max = Math.max(...res.data.months.map((m) => m.on_time + m.late + m.missed), 1);
    axisMax.value = niceMax(max);
    ticks.value = [0, axisMax.value / 2, axisMax.value].filter((v, i, a) => a.indexOf(v) === i);
  } catch (e) {
    error.value = e.response?.data?.message || 'Grafik kepatuhan gagal dimuat.';
  } finally {
    loading.value = false;
  }
};

onMounted(load);
watch(() => filters.kota, () => load());
</script>

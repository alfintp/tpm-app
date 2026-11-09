<template>
  <section class="rounded-2xl border border-slate-100 bg-white shadow-sm" aria-labelledby="stock-title">
    <header class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
      <div>
        <h3 id="stock-title" class="flex items-center gap-2 text-base font-bold text-slate-800">
          <Package class="h-5 w-5 text-brand-brown" />
          Ringkasan Stok
        </h3>
        <p class="mt-0.5 text-xs text-slate-500">Stok yang perlu diisi ulang dan pemakaian bulan ini.</p>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" @click="load(true)" :disabled="loading" title="Muat ulang"
          class="cursor-pointer rounded-xl border border-slate-200 p-2 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-700 disabled:opacity-50">
          <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': loading }" />
        </button>
        <button type="button" @click="router.visit('/stock')"
          class="cursor-pointer rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 transition-colors hover:bg-slate-50">
          Buka Stok
        </button>
      </div>
    </header>
    <div class="border-b border-slate-100 px-5 py-3"><InsightFilterBar /></div>

    <div v-if="!data && loading" class="animate-pulse space-y-4 p-5">
      <div class="h-12 w-32 rounded-xl bg-slate-100"></div>
      <div class="h-2 rounded-full bg-slate-100"></div>
      <div class="space-y-2"><div v-for="i in 4" :key="i" class="h-9 rounded-lg bg-slate-50"></div></div>
    </div>

    <div v-else-if="error" class="p-8 text-center">
      <p class="text-sm font-semibold text-slate-700">{{ error }}</p>
      <button type="button" @click="load(true)" class="mt-3 cursor-pointer rounded-xl bg-brand-brown px-4 py-2 text-xs font-bold text-white hover:opacity-90">Coba lagi</button>
    </div>

    <!-- Dua kolom di layar lebar: kiri kondisi stok, kanan pemakaian -->
    <div v-else-if="data" class="grid gap-x-10 gap-y-6 p-5 transition-opacity lg:grid-cols-2" :class="{ 'opacity-60': loading }">
     <div class="min-w-0 space-y-5">
      <!-- Hero: stok menipis -->
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-semibold text-slate-500">Stok menipis</p>
          <p class="mt-1 flex items-baseline gap-2">
            <span class="text-5xl font-bold leading-none text-slate-800">{{ fmtInt(data.low) }}</span>
            <span class="text-sm text-slate-500">dari {{ fmtInt(data.total) }} item aktif</span>
          </p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
          <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 font-semibold"
            :class="data.empty > 0 ? 'border-red-200 bg-red-50 text-red-700' : 'border-slate-200 bg-slate-50 text-slate-500'">
            <XCircle class="h-3.5 w-3.5" :style="{ color: COLORS.missed }" /> {{ fmtInt(data.empty) }} habis
          </span>
          <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-600">
            <CheckCircle2 class="h-3.5 w-3.5" :style="{ color: COLORS.onTime }" /> {{ fmtInt(data.healthy) }} aman
          </span>
        </div>
      </div>

      <!-- Bar tipis: proporsi aman vs menipis (angkanya sudah di teks sekitarnya) -->
      <div class="flex h-2 w-full gap-0.5 overflow-hidden rounded-full bg-slate-100" role="img"
        :aria-label="`${data.healthy} item aman, ${data.low} item menipis dari ${data.total} item aktif`">
        <span :style="{ width: pctOf(data.healthy) + '%', backgroundColor: COLORS.onTime }"></span>
        <span :style="{ width: pctOf(data.low - data.empty) + '%', backgroundColor: COLORS.late }"></span>
        <span :style="{ width: pctOf(data.empty) + '%', backgroundColor: COLORS.missed }"></span>
      </div>

      <!-- Daftar stok menipis -->
      <div>
        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Perlu diisi ulang</h4>
        <p v-if="!data.low_items.length" class="mt-3 rounded-xl bg-slate-50 px-4 py-5 text-center text-xs text-slate-500">Semua stok di atas batas minimum.</p>
        <ul v-else class="mt-2 divide-y divide-slate-100">
          <li v-for="s in data.low_items" :key="s.id" class="flex items-center gap-3 py-2">
            <AlertTriangle class="h-4 w-4 shrink-0" :style="{ color: s.quantity <= 0 ? COLORS.missed : COLORS.late }" />
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-semibold text-slate-700">{{ s.name }}</p>
              <p class="text-[11px] text-slate-400">{{ s.code }}</p>
            </div>
            <p class="shrink-0 text-right text-xs">
              <span class="text-sm font-bold text-slate-800">{{ fmtInt(s.quantity) }}</span>
              <span class="text-slate-400"> / min {{ fmtInt(s.limit_qty) }} {{ s.unit }}</span>
            </p>
          </li>
        </ul>
        <p v-if="data.low > data.low_items.length" class="mt-1 text-[11px] text-slate-400">+ {{ fmtInt(data.low - data.low_items.length) }} item lain — lihat di halaman Stok.</p>
      </div>

     </div>

     <div class="min-w-0 space-y-5">
      <!-- Pemakaian bulan ini -->
      <div>
        <div class="flex items-baseline justify-between">
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Pemakaian {{ data.month_label }}</h4>
          <p class="text-xs text-slate-500"><span class="font-bold text-slate-800">{{ fmtInt(data.month_usage.qty) }}</span> unit · {{ fmtInt(data.month_usage.items) }} item</p>
        </div>

        <p v-if="!data.top_used.length" class="mt-3 rounded-xl bg-slate-50 px-4 py-5 text-center text-xs text-slate-500">Belum ada pemakaian stok bulan ini.</p>
        <ol v-else class="mt-2 space-y-1.5">
          <li v-for="(s, i) in data.top_used" :key="s.code">
            <button type="button"
              class="group relative flex w-full cursor-default items-center gap-3 rounded-lg px-1 py-1 text-left outline-none focus-visible:ring-2 focus-visible:ring-brand-brown/40"
              :aria-label="`${s.name}: ${fmtInt(s.qty)} ${s.unit}, ${fmtInt(s.times)} kali pemakaian`">
              <span class="w-4 shrink-0 text-right text-[11px] font-bold text-slate-400">{{ i + 1 }}</span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-xs font-semibold text-slate-700">{{ s.name }}</span>
                <span class="mt-1 block h-2 w-full overflow-hidden rounded-full bg-slate-100">
                  <span class="block h-full rounded-r-[4px] transition-[filter] group-hover:brightness-110" :style="{ width: barPct(s.qty) + '%', backgroundColor: COLORS.accent }"></span>
                </span>
              </span>
              <span class="w-16 shrink-0 text-right text-xs"><span class="font-bold text-slate-800">{{ fmtInt(s.qty) }}</span> <span class="text-slate-400">{{ s.unit }}</span></span>
            </button>
          </li>
        </ol>
      </div>

      <!-- Tren 6 bulan -->
      <div>
        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Tren pemakaian 6 bulan (unit)</h4>
        <div class="relative mt-2" ref="trendRoot">
          <ChartTooltip :tip="trendTip" />
          <div class="flex h-20 items-end justify-between gap-2 border-b border-slate-200">
            <button v-for="t in data.trend" :key="t.key" type="button"
              class="group flex h-full min-w-0 flex-1 cursor-default flex-col items-center justify-end outline-none focus-visible:ring-2 focus-visible:ring-brand-brown/40"
              :aria-label="`${t.full_label}: ${t.qty} unit`"
              @pointerenter="showTrend($event, { title: t.full_label, rows: [{ color: COLORS.accent, label: 'unit terpakai', value: fmtInt(t.qty) }] })"
              @pointerleave="hideTrend" @focus="showTrend($event, { title: t.full_label, rows: [{ color: COLORS.accent, label: 'unit terpakai', value: fmtInt(t.qty) }] })" @blur="hideTrend">
              <span class="block w-6 rounded-t-[4px] transition-[filter] group-hover:brightness-110"
                :style="{ height: t.qty > 0 ? Math.max((t.qty / trendMax) * 72, 3) + 'px' : '0px', backgroundColor: t.key === lastKey ? COLORS.accent : '#d9b8a3' }"></span>
            </button>
          </div>
          <div class="mt-1 flex justify-between gap-2">
            <span v-for="t in data.trend" :key="t.key" class="min-w-0 flex-1 text-center text-[10px] text-slate-500">{{ t.label }}</span>
          </div>
        </div>
      </div>
     </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import InsightFilterBar from './InsightFilterBar.vue';
import { periodKey, periodParams } from '../../lib/insightFilters.js';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { Package, RefreshCw, AlertTriangle, XCircle, CheckCircle2 } from 'lucide-vue-next';
import ChartTooltip from './ChartTooltip.vue';
import { COLORS, fmtInt, useChartTip } from '../../lib/insightFormat.js';

const data = ref(null);
const loading = ref(false);
const error = ref('');

// Tooltip hanya untuk grafik tren; daftar peringkat menampilkan nilainya langsung.
const { root: trendRoot, tip: trendTip, show: showTrend, hide: hideTrend } = useChartTip();

const pctOf = (n) => (data.value.total > 0 ? (Math.max(n, 0) / data.value.total) * 100 : 0);
const topMax = computed(() => Math.max(...data.value.top_used.map((s) => Number(s.qty)), 1));
const barPct = (qty) => Math.max((Number(qty) / topMax.value) * 100, 3);
const trendMax = computed(() => Math.max(...data.value.trend.map((t) => t.qty), 1));
const lastKey = computed(() => data.value.trend[data.value.trend.length - 1]?.key);

const load = async (refresh = false) => {
  loading.value = true;
  error.value = '';
  try {
    const res = await axios.get('/api/dashboard/stock', { params: { ...periodParams(), ...(refresh ? { refresh: 1 } : {}) } });
    data.value = res.data;
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat ringkasan stok.';
  } finally {
    loading.value = false;
  }
};

onMounted(load);
watch(periodKey, () => load());
</script>

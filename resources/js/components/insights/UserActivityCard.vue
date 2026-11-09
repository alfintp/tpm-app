<template>
  <section class="rounded-2xl border border-slate-100 bg-white shadow-sm" aria-labelledby="activity-title">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
      <div class="min-w-0">
        <h3 id="activity-title" class="flex items-center gap-2 text-sm font-bold text-slate-800">
          <Users class="h-4 w-4 shrink-0 text-brand-brown" />
          Aktivitas User
        </h3>
        <p class="mt-0.5 text-xs text-slate-500">Laporan, approval, dan login tiap user pada periode terpilih.</p>
      </div>
      <button type="button" @click="load(true)" :disabled="loading" title="Muat ulang"
        class="cursor-pointer rounded-xl border border-slate-200 p-2 text-slate-500 transition-colors hover:bg-slate-50 disabled:opacity-50">
        <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': loading }" />
      </button>
    </header>
    <div class="border-b border-slate-100 px-5 py-3"><InsightFilterBar /></div>

    <div v-if="!data && loading" class="animate-pulse space-y-4 p-5">
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4"><div v-for="i in 4" :key="i" class="h-20 rounded-xl bg-slate-100"></div></div>
      <div class="h-28 rounded-xl bg-slate-50"></div>
      <div class="space-y-2"><div v-for="i in 5" :key="i" class="h-10 rounded-lg bg-slate-50"></div></div>
    </div>

    <div v-else-if="error" class="p-8 text-center">
      <p class="text-sm font-semibold text-slate-700">{{ error }}</p>
      <button type="button" @click="load(true)" class="mt-3 cursor-pointer rounded-xl bg-brand-brown px-4 py-2 text-xs font-bold text-white hover:opacity-90">Coba lagi</button>
    </div>

    <div v-else-if="data" class="space-y-5 p-5 transition-opacity" :class="{ 'opacity-60': loading }">
      <!-- Ringkasan -->
      <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <li v-for="k in kpis" :key="k.label" class="min-w-0 rounded-xl border border-slate-100 bg-slate-50/60 p-3">
          <p class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500"><component :is="k.icon" class="h-4 w-4 shrink-0 text-slate-400" /><span class="truncate">{{ k.label }}</span></p>
          <p class="mt-1 text-2xl font-bold leading-none text-slate-800">{{ k.value }}</p>
          <p class="mt-1 flex items-center gap-1 truncate text-[10px] text-slate-400">
            <template v-if="k.delta">
              <span class="inline-flex items-center gap-0.5 font-bold" :class="k.delta.dir > 0 ? 'text-[#006300]' : k.delta.dir < 0 ? 'text-red-600' : 'text-slate-500'">
                <ArrowUpRight v-if="k.delta.dir > 0" class="h-3 w-3" /><ArrowDownRight v-else-if="k.delta.dir < 0" class="h-3 w-3" /><Minus v-else class="h-3 w-3" />{{ k.delta.text }}
              </span>
              vs periode lalu
            </template>
            <template v-else>{{ k.hint }}</template>
          </p>
        </li>
      </ul>

      <!-- Per hari: laporan vs keputusan -->
      <div v-if="data.daily.length">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Per hari</h4>
          <div class="flex items-center gap-4 text-[11px] text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[3px]" :style="{ backgroundColor: COLORS.seriesA }"></span>Laporan dikirim</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[3px]" :style="{ backgroundColor: COLORS.seriesB }"></span>Keputusan approval</span>
          </div>
        </div>
        <div ref="root" class="relative mt-3">
          <ChartTooltip :tip="tip" />
          <div class="flex items-end gap-1 border-b border-slate-200" :style="{ height: H + 'px' }">
            <button v-for="d in data.daily" :key="d.date" type="button"
              class="group flex h-full min-w-0 flex-1 cursor-default items-end justify-center gap-0.5 rounded outline-none focus-visible:ring-2 focus-visible:ring-brand-brown/40"
              :class="d.dow === 'Min' ? 'bg-slate-50' : ''"
              :aria-label="`${d.dow} ${d.label}: ${d.reports} laporan, ${d.decisions} keputusan`"
              @pointerenter="show($event, tipFor(d))" @pointerleave="hide" @focus="show($event, tipFor(d))" @blur="hide">
              <span class="block w-full max-w-3 rounded-t-[4px] transition-[filter] group-hover:brightness-110" :style="{ height: barH(d.reports) + 'px', backgroundColor: COLORS.seriesA }"></span>
              <span class="block w-full max-w-3 rounded-t-[4px] transition-[filter] group-hover:brightness-110" :style="{ height: barH(d.decisions) + 'px', backgroundColor: COLORS.seriesB }"></span>
            </button>
          </div>
          <div class="mt-1 flex gap-1">
            <span v-for="d in data.daily" :key="d.date" class="min-w-0 flex-1 text-center text-[10px] leading-tight" :class="d.dow === 'Min' ? 'text-rose-400' : 'text-slate-500'">
              <template v-if="data.daily.length <= 8">{{ d.dow }}<br /></template>{{ data.daily.length <= 16 || d.label % 5 === 1 ? d.label : '' }}
            </span>
          </div>
        </div>
      </div>

      <!-- Tabel user -->
      <div>
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Per user <span class="font-normal normal-case text-slate-400">· klik judul kolom untuk mengurutkan</span></h4>
          <div class="flex items-center gap-3">
            <label class="flex cursor-pointer items-center gap-1.5 text-xs text-slate-600">
              <input type="checkbox" v-model="onlyActive" class="h-3.5 w-3.5 rounded border-slate-300 text-brand-brown focus:ring-brand-brown" /> Hanya yang aktif
            </label>
            <div class="relative">
              <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
              <input v-model="search" type="search" placeholder="Cari user..." class="w-40 rounded-xl border border-slate-200 py-1.5 pl-8 pr-3 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-brown/40" />
            </div>
          </div>
        </div>

        <div class="mt-2 overflow-x-auto rounded-xl border border-slate-100">
          <table class="w-full min-w-[820px] border-collapse text-left text-xs">
            <caption class="sr-only">Aktivitas user pada {{ data.period.label }}</caption>
            <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
              <tr>
                <th v-for="c in columns" :key="c.key" scope="col" :aria-sort="ariaSort(c.key)"
                  class="px-3 py-2.5 first:pl-4 last:pr-4" :class="c.align === 'right' ? 'text-right' : ''">
                  <button type="button" @click="sortBy(c.key)" class="inline-flex cursor-pointer items-center gap-1 uppercase tracking-wider hover:text-slate-800" :class="c.align === 'right' ? 'flex-row-reverse' : ''">
                    {{ c.label }}
                    <span class="text-[9px]" :class="sort.key === c.key ? 'text-brand-brown' : 'text-slate-300'">{{ sort.key === c.key ? (sort.dir === 'desc' ? '▼' : '▲') : '↕' }}</span>
                  </button>
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 tabular-nums">
              <tr v-if="!visibleRows.length"><td :colspan="columns.length" class="px-4 py-8 text-center text-slate-400">Tidak ada user yang cocok.</td></tr>
              <tr v-for="u in visibleRows" :key="u.id" :class="isIdle(u) ? 'text-slate-400' : 'hover:bg-slate-50/60'">
                <td class="px-3 py-2.5 pl-4">
                  <p class="font-bold" :class="isIdle(u) ? 'text-slate-400' : 'text-slate-800'">{{ u.name }}</p>
                  <p class="text-[10px] text-slate-400">{{ u.role_display }}<span v-if="u.city !== 'both'"> · {{ kotaLabel(u.city) }}</span></p>
                </td>
                <td class="px-3 py-2.5 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <span class="hidden h-1.5 w-12 overflow-hidden rounded-full bg-slate-100 sm:block"><span class="block h-full rounded-r-[3px]" :style="{ width: (maxReports ? (u.reports_sent / maxReports) * 100 : 0) + '%', backgroundColor: COLORS.seriesA }"></span></span>
                    <span class="w-6 font-bold text-slate-700">{{ fmtInt(u.reports_sent) }}</span>
                  </div>
                </td>
                <td class="px-3 py-2.5 text-right">{{ u.components_checked ? fmtInt(u.components_checked) : '–' }}</td>
                <td class="px-3 py-2.5 text-right">{{ fmtPct(u.on_time_rate) }}</td>
                <td class="px-3 py-2.5 text-right">
                  <span class="font-semibold text-slate-700">{{ fmtInt(u.approved) }}</span><span class="text-slate-300"> / </span><span :class="u.rejected ? 'font-semibold text-red-600' : ''">{{ fmtInt(u.rejected) }}</span>
                </td>
                <td class="px-3 py-2.5 text-right">{{ fmtMinutes(u.avg_response_min) }}</td>
                <td class="px-3 py-2.5 text-right">{{ fmtInt(u.logins) }}</td>
                <td class="px-3 py-2.5 text-right">{{ fmtInt(u.other_actions) }}</td>
                <td class="px-3 py-2.5 text-right text-slate-500" :title="u.last_login_at ? fmtDateTime(u.last_login_at) : ''">{{ relTime(u.last_login_at) }}</td>
                <td class="px-3 py-2.5 pr-4 text-right">
                  <span v-if="isIdle(u)" class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-400">Tidak aktif</span>
                  <span v-else class="text-sm font-bold text-slate-800">{{ fmtInt(u.total_actions) }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-400">
          <p>Total = laporan + approve + tolak + aksi lain. Respons = rata-rata waktu dari laporan masuk (atau tahap sebelumnya) sampai diputuskan.</p>
          <button v-if="filteredRows.length > limit" type="button" @click="showAll = !showAll" class="cursor-pointer font-bold text-brand-gradation hover:underline">
            {{ showAll ? 'Tampilkan lebih sedikit' : `Tampilkan semua (${filteredRows.length})` }}
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import axios from 'axios';
import { Users, RefreshCw, Search, ArrowUpRight, ArrowDownRight, Minus, ClipboardCheck, Gavel, LogIn } from 'lucide-vue-next';
import ChartTooltip from './ChartTooltip.vue';
import InsightFilterBar from './InsightFilterBar.vue';
import { COLORS, fmtInt, fmtPct, fmtMinutes, fmtDateTime, relTime, kotaLabel, delta, useChartTip } from '../../lib/insightFormat.js';
import { periodKey, periodParams } from '../../lib/insightFilters.js';

const H = 96;
const limit = 10;
const columns = [
  { key: 'name', label: 'User' },
  { key: 'reports_sent', label: 'Laporan', align: 'right' },
  { key: 'components_checked', label: 'Komponen', align: 'right' },
  { key: 'on_time_rate', label: 'Tepat waktu', align: 'right' },
  { key: 'approved', label: 'Setuju / Tolak', align: 'right' },
  { key: 'avg_response_min', label: 'Respons', align: 'right' },
  { key: 'logins', label: 'Login', align: 'right' },
  { key: 'other_actions', label: 'Aksi lain', align: 'right' },
  { key: 'last_login_at', label: 'Login terakhir', align: 'right' },
  { key: 'total_actions', label: 'Total', align: 'right' },
];

const data = ref(null);
const loading = ref(false);
const error = ref('');
const search = ref('');
const onlyActive = ref(false);
const showAll = ref(false);
const sort = ref({ key: 'total_actions', dir: 'desc' });
const { root, tip, show, hide } = useChartTip();

const load = async (refresh = false) => {
  loading.value = true;
  error.value = '';
  try {
    const res = await axios.get('/api/dashboard/activity', { params: { ...periodParams(), ...(refresh ? { refresh: 1 } : {}) } });
    data.value = res.data;
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat aktivitas user.';
  } finally {
    loading.value = false;
  }
};

const kpis = computed(() => {
  const s = data.value.summary;
  return [
    { label: 'Laporan dikirim', icon: ClipboardCheck, value: fmtInt(s.reports), delta: delta(s.reports, s.prev_reports) },
    { label: 'Keputusan approval', icon: Gavel, value: fmtInt(s.decisions), delta: delta(s.decisions, s.prev_decisions) },
    { label: 'Login', icon: LogIn, value: fmtInt(s.logins), hint: 'jumlah sesi masuk' },
    { label: 'User aktif', icon: Users, value: `${fmtInt(s.active_users)}/${fmtInt(s.users)}`, hint: 'punya aksi atau login' },
  ];
});

const dailyMax = computed(() => Math.max(...data.value.daily.flatMap((d) => [d.reports, d.decisions]), 1));
const barH = (n) => (n > 0 ? Math.max(Math.round((n / dailyMax.value) * H), 3) : 0);
const tipFor = (d) => ({
  title: `${d.dow}, ${d.date.split('-').reverse().join('/')}`,
  rows: [
    { color: COLORS.seriesA, label: 'laporan dikirim', value: fmtInt(d.reports) },
    { color: COLORS.seriesB, label: 'keputusan approval', value: fmtInt(d.decisions) },
  ],
});

const maxReports = computed(() => Math.max(...data.value.users.map((u) => u.reports_sent), 0));

const isIdle = (u) => u.total_actions === 0 && u.logins === 0;
const filteredRows = computed(() => {
  const q = search.value.trim().toLowerCase();
  let list = data.value.users;
  if (onlyActive.value) list = list.filter((u) => !isIdle(u));
  if (q) list = list.filter((u) => u.name.toLowerCase().includes(q) || (u.role_display ?? '').toLowerCase().includes(q));
  const { key, dir } = sort.value;
  const mul = dir === 'asc' ? 1 : -1;
  return [...list].sort((a, b) => {
    const x = a[key];
    const y = b[key];
    // nilai kosong selalu di bawah, apa pun arah urutannya
    if (x === null || x === undefined) return y === null || y === undefined ? 0 : 1;
    if (y === null || y === undefined) return -1;
    return (typeof x === 'string' ? x.localeCompare(y, 'id') : x - y) * mul || a.name.localeCompare(b.name, 'id');
  });
});
const visibleRows = computed(() => (showAll.value ? filteredRows.value : filteredRows.value.slice(0, limit)));

const sortBy = (key) => {
  sort.value = sort.value.key === key
    ? { key, dir: sort.value.dir === 'desc' ? 'asc' : 'desc' }
    : { key, dir: key === 'name' ? 'asc' : 'desc' };
};
const ariaSort = (key) => (sort.value.key === key ? (sort.value.dir === 'desc' ? 'descending' : 'ascending') : 'none');

onMounted(load);
watch(periodKey, () => load());
</script>

<template>
  <Teleport to="body">
    <div v-if="show" class="recap-overlay fixed inset-0 z-[70] flex items-center justify-center bg-black/50 p-2 backdrop-blur-sm sm:p-6" @click.self="close">
      <div class="recap-sheet flex max-h-full w-full max-w-5xl flex-col overflow-hidden rounded-md bg-white shadow-lg" role="dialog" aria-modal="true" aria-labelledby="recap-title">

        <!-- Header: tidak ikut scroll, latar pekat -->
        <div class="no-print relative z-10 shrink-0 rounded-t-md bg-brand-brown px-4 py-3 text-white sm:px-6 sm:py-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 id="recap-title" class="text-base font-bold sm:text-lg">Rekap Maintenance</h2>
              <p class="text-xs text-white/90">Pratinjau sebelum diunduh atau dicetak</p>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" @click="doPrint" :disabled="!data"
                class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-md bg-white px-3 text-sm font-bold pointer-coarse:min-h-11 text-brand-brown transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">
                <Printer class="h-4 w-4" /> Cetak / PDF
              </button>
              <button type="button" @click="close" aria-label="Tutup" class="relative z-10 flex size-10 cursor-pointer items-center justify-center rounded-md transition-colors hover:bg-white/20 pointer-coarse:size-11">
                <X class="h-5 w-5" />
              </button>
            </div>
          </div>

          <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-3">
            <!-- Jenis periode -->
            <div class="flex items-center gap-1 rounded-md bg-black/20 p-1" role="group" aria-label="Jenis rekap">
              <button v-for="t in types" :key="t.key" type="button" @click="setType(t.key)"
                :class="type === t.key ? 'bg-white text-brand-brown shadow-sm' : 'text-white/80 hover:text-white'"
                class="inline-flex min-h-9 cursor-pointer items-center rounded-md px-4 text-sm font-bold transition-all pointer-coarse:min-h-11">{{ t.label }}</button>
            </div>

            <!-- Kota -->
            <div v-if="!data?.scope_locked" class="flex items-center gap-1 rounded-md bg-black/20 p-1" role="group" aria-label="Kota">
              <button v-for="c in cities" :key="c.key" type="button" @click="setKota(c.key)"
                :class="kota === c.key ? 'bg-white text-brand-brown shadow-sm' : 'text-white/80 hover:text-white'"
                class="inline-flex min-h-9 cursor-pointer items-center rounded-md px-3 text-sm font-bold transition-all pointer-coarse:min-h-11">{{ c.label }}</button>
            </div>

            <!-- Navigasi periode -->
            <div class="flex items-center gap-1 text-xs">
              <button type="button" @click="go('prev')" :disabled="!data" class="flex size-9 cursor-pointer items-center justify-center rounded-md hover:bg-white/20 disabled:opacity-40 pointer-coarse:size-11" aria-label="Periode sebelumnya"><ChevronLeft class="h-4 w-4" /></button>
              <span class="min-w-44 text-center text-sm font-bold">{{ data?.period.label ?? 'Memuat...' }}</span>
              <button type="button" @click="go('next')" :disabled="!data || !data.period.has_next" class="flex size-9 cursor-pointer items-center justify-center rounded-md hover:bg-white/20 disabled:cursor-not-allowed disabled:opacity-30 pointer-coarse:size-11" aria-label="Periode berikutnya"><ChevronRight class="h-4 w-4" /></button>
              <button v-if="date" type="button" @click="resetPeriod" class="ml-1 inline-flex min-h-9 cursor-pointer items-center rounded-md px-2 text-sm font-semibold text-white/90 pointer-coarse:min-h-11 hover:text-white hover:underline">
                {{ type === 'week' ? 'Minggu ini' : 'Bulan ini' }}
              </button>
            </div>
          </div>
        </div>

        <!-- Isi: satu-satunya bagian yang di-scroll -->
        <div class="recap-scroll min-h-0 flex-1 overflow-y-auto">
          <div v-if="!data && loading" class="animate-pulse space-y-4 p-6 sm:p-8">
            <div class="h-8 w-2/3 rounded-md bg-slate-100"></div>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-5"><div v-for="i in 5" :key="i" class="h-20 rounded-md bg-slate-100"></div></div>
            <div class="h-40 rounded-md bg-slate-50"></div>
          </div>

          <div v-else-if="error" class="p-12 text-center">
            <p class="text-sm font-semibold text-slate-700">{{ error }}</p>
            <button type="button" @click="load(true)" class="mt-3 inline-flex min-h-10 cursor-pointer items-center rounded-md bg-brand-brown px-4 text-sm font-bold text-white hover:opacity-90 pointer-coarse:min-h-11">Coba lagi</button>
          </div>

          <article v-else-if="data" class="recap-paper space-y-7 p-6 transition-opacity sm:p-8" :class="{ 'opacity-60': loading }">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-brand-brown pb-4">
              <div>
                <p class="text-sm font-semibold text-brand-gradation">Rekap Maintenance {{ type === 'week' ? 'Mingguan' : 'Bulanan' }} · {{ kotaLabel(data.scope) }}</p>
                <h3 class="mt-1 text-2xl font-bold text-slate-800 sm:text-3xl">{{ data.period.label }}</h3>
                <p class="mt-1 text-xs text-slate-500">{{ data.period.sublabel }}</p>
                <p v-if="data.period.is_current" class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
                  <Clock class="h-3.5 w-3.5" /> Periode berjalan, angka dapat bertambah
                </p>
              </div>
              <p class="text-right text-xs text-slate-500">Dibuat oleh {{ data.generated_by }}<br />{{ fmtDateTime(data.generated_at) }}</p>
            </header>

            <!-- 1. Pengecekan mesin -->
            <section aria-label="Pengecekan mesin">
              <ul class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <li class="recap-avoid-break rounded-md border border-brand-brown/20 bg-brand-cream p-4">
                  <p class="text-xs font-semibold text-slate-500">Mesin dipantau</p>
                  <p class="mt-1.5 text-3xl font-bold leading-none text-slate-800">{{ fmtInt(s.machines_total) }}</p>
                  <p class="mt-1.5 text-xs text-slate-500">dijadwalkan atau dicek periode ini</p>
                </li>
                <li v-for="k in machineKpis" :key="k.label" class="recap-avoid-break rounded-md border border-slate-100 bg-slate-50/60 p-4">
                  <p class="flex items-center gap-1.5 text-xs font-semibold text-slate-500"><span class="h-2.5 w-2.5 rounded-[3px]" :style="{ backgroundColor: k.color }"></span>{{ k.label }}</p>
                  <p class="mt-1.5 text-3xl font-bold leading-none text-slate-800">{{ fmtInt(k.value) }}</p>
                  <p class="mt-1.5 text-xs text-slate-500">{{ fmtPct(k.pct) }} dari mesin</p>
                </li>
              </ul>
            </section>

            <section class="recap-avoid-break grid gap-6 md:grid-cols-2">
              <div>
                <h4 class="text-sm font-bold text-slate-800">Status pengecekan mesin</h4>
                <p class="mb-3 text-xs text-slate-500">{{ fmtInt(s.components_checked) }} komponen dicek dalam periode ini.</p>
                <SegmentedBar :parts="machineParts" />
                <ul v-if="data.scope === 'both' && data.machine_by_kota.some(k => k.total)" class="mt-4 space-y-2 border-t border-slate-100 pt-3">
                  <li v-for="k in data.machine_by_kota" :key="k.kota" class="text-xs">
                    <div class="flex items-baseline justify-between">
                      <span class="font-semibold text-slate-700">{{ kotaLabel(k.kota) }}</span>
                      <span class="text-slate-500">{{ fmtInt(k.complete) }} selesai · {{ fmtInt(k.partial) }} sebagian · {{ fmtInt(k.none) }} belum, dari {{ fmtInt(k.total) }}</span>
                    </div>
                  </li>
                </ul>
              </div>

              <div>
                <h4 class="text-sm font-bold text-slate-800">Kepatuhan jadwal</h4>
                <p class="mb-3 text-xs text-slate-500">
                  <template v-if="schedule.due > 0">{{ fmtPct(schedule.on_time_rate) }} tepat waktu dari {{ fmtInt(schedule.due) }} jadwal yang jatuh tempo.</template>
                  <template v-else>Belum ada jadwal jatuh tempo pada periode ini.</template>
                </p>
                <SegmentedBar :parts="schedulePartsList" />
              </div>
            </section>

            <!-- 2. Approval -->
            <section class="recap-avoid-break grid gap-6 md:grid-cols-2">
              <div>
                <h4 class="text-sm font-bold text-slate-800">Tahap approval laporan</h4>
                <p class="mb-3 text-xs text-slate-500">Posisi tiap laporan periode ini. Laporan dikirim {{ fmtInt(s.approved + s.in_progress + s.waiting + s.rejected) }} kali.</p>
                <ul class="space-y-2.5 text-xs">
                  <li class="flex items-center gap-3">
                    <span class="w-40 shrink-0 font-semibold text-slate-700">Disetujui penuh</span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-r-[4px]" :style="{ width: barPct(s.approved, approvalTotal) + '%', backgroundColor: COLORS.onTime }"></span></span>
                    <span class="w-10 text-right font-bold text-slate-800">{{ fmtInt(s.approved) }}</span>
                  </li>
                  <li v-for="st in data.approval_stages" :key="st.role" class="flex items-center gap-3">
                    <span class="w-40 shrink-0 truncate font-semibold text-slate-700" :title="'Menunggu ' + st.label">Menunggu {{ st.label }}</span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-r-[4px]" :style="{ width: barPct(st.count, approvalTotal) + '%', backgroundColor: COLORS.seriesA }"></span></span>
                    <span class="w-10 text-right font-bold text-slate-800">{{ fmtInt(st.count) }}</span>
                  </li>
                  <li class="flex items-center gap-3">
                    <span class="w-40 shrink-0 font-semibold text-slate-700">Ditolak</span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-r-[4px]" :style="{ width: barPct(s.rejected, approvalTotal) + '%', backgroundColor: COLORS.missed }"></span></span>
                    <span class="w-10 text-right font-bold text-slate-800">{{ fmtInt(s.rejected) }}</span>
                  </li>
                </ul>
              </div>

              <div>
                <h4 class="text-sm font-bold text-slate-800">Keputusan approver</h4>
                <p class="mb-3 text-xs text-slate-500">Setuju dan tolak yang dibuat dalam periode ini.</p>
                <div v-if="data.approvers.length" class="overflow-x-auto rounded-md border border-slate-100">
                  <table class="w-full border-collapse text-left text-xs">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700">
                      <tr><th class="px-3 py-2">Approver</th><th class="px-3 py-2 text-right">Setuju</th><th class="px-3 py-2 text-right">Tolak</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                      <tr v-for="a in data.approvers" :key="a.name">
                        <td class="px-3 py-2 font-semibold text-slate-700">{{ a.name }}</td>
                        <td class="px-3 py-2 text-right font-bold text-slate-800">{{ fmtInt(a.approved) }}</td>
                        <td class="px-3 py-2 text-right" :class="a.rejected ? 'font-semibold text-red-600' : 'text-slate-500'">{{ fmtInt(a.rejected) }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <p v-else class="rounded-md bg-slate-50 px-3 py-4 text-center text-xs text-slate-600">Belum ada keputusan approval pada periode ini.</p>
              </div>
            </section>

            <!-- 3. Mesin sebagian & belum dicek -->
            <section class="grid gap-6 md:grid-cols-2">
              <div class="recap-avoid-break">
                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                  <span class="h-2.5 w-2.5 rounded-[3px]" :style="{ backgroundColor: COLORS.late }"></span>
                  Sebagian dicek <span class="font-normal text-slate-600">({{ fmtInt(data.machines_partial.length) }})</span>
                </h4>
                <ul v-if="data.machines_partial.length" class="mt-2 divide-y divide-slate-100 rounded-md border border-slate-100">
                  <li v-for="m in shownPartial" :key="m.name" class="flex items-center gap-3 px-3 py-2 text-xs">
                    <span class="min-w-0 flex-1 truncate font-semibold text-slate-700">{{ m.name }} <span class="font-normal text-slate-600">· {{ kotaLabel(m.kota) }}</span></span>
                    <span class="shrink-0 font-bold text-slate-800">{{ m.checked }}<span class="font-normal text-slate-600"> / {{ m.total }} komp.</span></span>
                  </li>
                </ul>
                <p v-else class="mt-2 rounded-md bg-green-50 px-3 py-3 text-xs font-semibold text-[#006300]">Tidak ada mesin yang dicek sebagian.</p>
                <button v-if="data.machines_partial.length > LIST_LIMIT" type="button" @click="expandPartial = !expandPartial" class="mt-2 cursor-pointer text-xs font-bold text-brand-gradation hover:underline">
                  {{ expandPartial ? 'Tampilkan lebih sedikit' : `Tampilkan semua (${data.machines_partial.length})` }}
                </button>
              </div>

              <div class="recap-avoid-break">
                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                  <span class="h-2.5 w-2.5 rounded-[3px]" :style="{ backgroundColor: COLORS.missed }"></span>
                  Belum dicek sama sekali <span class="font-normal text-slate-600">({{ fmtInt(data.machines_none.length) }})</span>
                </h4>
                <ul v-if="data.machines_none.length" class="mt-2 divide-y divide-slate-100 rounded-md border border-slate-100">
                  <li v-for="m in shownNone" :key="m.name" class="flex items-center gap-3 px-3 py-2 text-xs">
                    <span class="min-w-0 flex-1 truncate font-semibold text-slate-700">{{ m.name }} <span class="font-normal text-slate-600">· {{ kotaLabel(m.kota) }}</span></span>
                    <span class="shrink-0 text-slate-600">0 / {{ m.total }} komp.</span>
                  </li>
                </ul>
                <p v-else class="mt-2 rounded-md bg-green-50 px-3 py-3 text-xs font-semibold text-[#006300]">Semua mesin sudah dicek.</p>
                <button v-if="data.machines_none.length > LIST_LIMIT" type="button" @click="expandNone = !expandNone" class="mt-2 cursor-pointer text-xs font-bold text-brand-gradation hover:underline">
                  {{ expandNone ? 'Tampilkan lebih sedikit' : `Tampilkan semua (${data.machines_none.length})` }}
                </button>
              </div>
            </section>

            <!-- 4. Teknisi & stok -->
            <section class="grid gap-6 md:grid-cols-2">
              <div class="recap-avoid-break">
                <h4 class="text-sm font-bold text-slate-800">Kinerja teknisi</h4>
                <p class="mb-2 text-xs text-slate-500">Mesin dan komponen yang diperiksa tiap teknisi.</p>
                <div v-if="data.technicians.length" class="overflow-x-auto rounded-md border border-slate-100">
                  <table class="w-full border-collapse text-left text-xs">
                    <thead class="bg-slate-50 text-xs font-semibold text-slate-700">
                      <tr><th class="px-3 py-2">Teknisi</th><th class="px-3 py-2 text-right">Mesin</th><th class="px-3 py-2 text-right">Komponen</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                      <tr v-for="t in data.technicians" :key="t.name">
                        <td class="px-3 py-2 font-semibold text-slate-700">{{ t.name }}</td>
                        <td class="px-3 py-2 text-right font-bold text-slate-800">{{ fmtInt(t.machines) }}</td>
                        <td class="px-3 py-2 text-right">{{ fmtInt(t.components) }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <p v-else class="rounded-md bg-slate-50 px-3 py-4 text-center text-xs text-slate-600">Belum ada pengecekan pada periode ini.</p>
              </div>

              <div class="recap-avoid-break">
                <h4 class="text-sm font-bold text-slate-800">Pemakaian stok</h4>
                <p class="mb-2 text-xs text-slate-500">
                  <span class="font-bold text-slate-700">{{ fmtInt(data.stock.used_qty) }}</span> unit dari {{ fmtInt(data.stock.used_items) }} item ·
                  <span :class="data.stock.low_count ? 'font-semibold text-orange-700' : ''">{{ fmtInt(data.stock.low_count) }} item menipis saat ini</span>
                </p>
                <ul v-if="data.stock.top.length" class="divide-y divide-slate-100 rounded-md border border-slate-100">
                  <li v-for="i in data.stock.top" :key="i.code" class="flex items-center gap-3 px-3 py-2">
                    <div class="min-w-0 flex-1"><p class="truncate text-xs font-semibold text-slate-700">{{ i.name }}</p><p class="text-xs text-slate-600">{{ i.code }}</p></div>
                    <span class="shrink-0 text-xs font-bold text-slate-800">{{ fmtInt(i.qty) }}<span class="font-normal text-slate-600"> {{ i.unit }}</span></span>
                  </li>
                </ul>
                <p v-else class="rounded-md bg-slate-50 px-3 py-4 text-center text-xs text-slate-600">Tidak ada pemakaian stok pada periode ini.</p>
              </div>
            </section>

            <footer class="border-t border-slate-100 pt-3 text-xs leading-relaxed text-slate-600">
              Mesin dihitung jika dijadwalkan atau dicek pada periode ini. "Selesai" = semua komponen mesin sudah dicek; "sebagian" = sebagian; "belum" = tidak ada komponen yang dicek.
              Laporan yang ditolak tidak dihitung sebagai pengecekan. Hari kerja Senin–Sabtu.
            </footer>
          </article>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';
import { Printer, X, ChevronLeft, ChevronRight, Clock } from 'lucide-vue-next';
import SegmentedBar from './SegmentedBar.vue';
import { COLORS, fmtInt, fmtPct, fmtDateTime, kotaLabel } from '../../lib/insightFormat.js';
import { filters, setMonth, mondayOf, weekOptions, periodKey, periodParams } from '../../lib/insightFilters.js';

const props = defineProps({ show: { type: Boolean, required: true } });
const emit = defineEmits(['close']);

const LIST_LIMIT = 8;
const types = [{ key: 'week', label: 'Mingguan' }, { key: 'month', label: 'Bulanan' }];
const cities = [{ key: 'both', label: 'Semua kota' }, { key: 'sby', label: 'Surabaya' }, { key: 'pasuruan', label: 'Pasuruan' }];

// Filter periode & kota dibagi dengan seluruh seksi (lihat lib/insightFilters.js)
const type = computed(() => (filters.week ? 'week' : 'month'));
const kota = computed({ get: () => filters.kota, set: (v) => { filters.kota = v; } });
const date = computed(() => filters.week || null);
const data = ref(null);
const loading = ref(false);
const error = ref('');
const expandPartial = ref(false);
const expandNone = ref(false);
let requestId = 0;

const s = computed(() => data.value.summary);
const schedule = computed(() => data.value.schedule);
const approvalTotal = computed(() => {
  const x = s.value;
  return x.approved + x.in_progress + x.waiting + x.rejected || 1;
});
const barPct = (n, total) => Math.max((n / total) * 100, n > 0 ? 3 : 0);

const machineKpis = computed(() => [
  { label: 'Selesai dicek', value: s.value.complete, pct: pctOf(s.value.complete), color: COLORS.onTime },
  { label: 'Sebagian', value: s.value.partial, pct: pctOf(s.value.partial), color: COLORS.late },
  { label: 'Belum dicek', value: s.value.none, pct: pctOf(s.value.none), color: COLORS.missed },
]);
const pctOf = (n) => (s.value.machines_total ? Math.round((n / s.value.machines_total) * 1000) / 10 : null);

const machineParts = computed(() => [
  { key: 'complete', label: 'Selesai dicek', value: s.value.complete, color: COLORS.onTime },
  { key: 'partial', label: 'Sebagian', value: s.value.partial, color: COLORS.late, textColor: '#0b0b0b' },
  { key: 'none', label: 'Belum dicek', value: s.value.none, color: COLORS.missed },
]);
const schedulePartsList = computed(() => [
  { key: 'on_time', label: 'Tepat waktu', value: schedule.value.on_time, color: COLORS.onTime },
  { key: 'late', label: 'Terlambat', value: schedule.value.late, color: COLORS.late, textColor: '#0b0b0b' },
  { key: 'missed', label: 'Terlewat', value: schedule.value.missed, color: COLORS.missed },
  { key: 'upcoming', label: 'Akan datang', value: schedule.value.upcoming, color: COLORS.upcoming, textColor: '#0b0b0b' },
]);

const shownPartial = computed(() => (expandPartial.value ? data.value.machines_partial : data.value.machines_partial.slice(0, LIST_LIMIT)));
const shownNone = computed(() => (expandNone.value ? data.value.machines_none : data.value.machines_none.slice(0, LIST_LIMIT)));

const load = async (refresh = false) => {
  const id = ++requestId;
  loading.value = true;
  error.value = '';
  try {
    const res = await axios.get('/api/dashboard/recap', {
      params: { ...periodParams(), ...(refresh ? { refresh: 1 } : {}) },
    });
    if (id === requestId) {
      data.value = res.data;
      expandPartial.value = false;
      expandNone.value = false;
    }
  } catch (e) {
    if (id === requestId) error.value = e.response?.data?.message || 'Gagal memuat rekap.';
  } finally {
    if (id === requestId) loading.value = false;
  }
};

const isoOf = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

// Mingguan: pilih minggu yang berisi hari ini bila berada di bulan terpilih, selainnya minggu pertama.
const setType = (t) => {
  if (t === 'month') {
    filters.week = '';
    return;
  }
  const options = weekOptions(filters.month);
  const today = new Date();
  const thisMonday = isoOf(mondayOf(today));
  filters.week = options.find((o) => o.value === thisMonday)?.value ?? options[0]?.value ?? '';
};
const setKota = (k) => { filters.kota = k; };
const resetPeriod = () => {
  const now = new Date();
  setMonth(`${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`);
};
// Geser periode: minggu ±7 hari, bulan ±1 bulan.
const go = (dir) => {
  const step = dir === 'prev' ? -1 : 1;
  if (filters.week) {
    const [y, m, d] = filters.week.split('-').map(Number);
    const monday = new Date(y, m - 1, d + 7 * step);
    const saturday = new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + 5);
    filters.month = `${saturday.getFullYear()}-${String(saturday.getMonth() + 1).padStart(2, '0')}`;
    filters.week = isoOf(monday);
  } else {
    const [y, m] = filters.month.split('-').map(Number);
    const d = new Date(y, m - 1 + step, 1);
    setMonth(`${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`);
  }
};

const close = () => emit('close');
const onKey = (e) => { if (e.key === 'Escape') close(); };
// Filter berubah (dari seksi lain atau di sini) → rekap ikut dimuat ulang saat modal terbuka
watch(periodKey, () => { if (props.show) load(); });

// Setiap kali dibuka: langsung muat periode berjalan (minggu ini), data lama tetap tampil redup.
watch(() => props.show, (open) => {
  document.body.style.overflow = open ? 'hidden' : '';
  if (open) {
    window.addEventListener('keydown', onKey);
    load();
  } else {
    window.removeEventListener('keydown', onKey);
  }
}, { immediate: true });

onBeforeUnmount(() => {
  document.body.style.overflow = '';
  window.removeEventListener('keydown', onKey);
});

const doPrint = () => {
  const previous = document.title;
  document.title = `Rekap Maintenance ${type.value === 'week' ? 'Mingguan' : 'Bulanan'} - ${data.value.period.label}`;
  const restore = () => { document.title = previous; window.removeEventListener('afterprint', restore); };
  window.addEventListener('afterprint', restore);
  window.print();
};
</script>

<style>
@media print {
  @page { size: A4; margin: 12mm; }
  body > *:not(.recap-overlay) { display: none !important; }
  html, body { background: #fff !important; overflow: visible !important; }
  .recap-overlay { position: static !important; inset: auto !important; display: block !important; background: none !important; padding: 0 !important; backdrop-filter: none !important; }
  .recap-sheet { max-height: none !important; overflow: visible !important; max-width: none !important; width: 100% !important; box-shadow: none !important; border-radius: 0 !important; display: block !important; }
  .recap-scroll { overflow: visible !important; }
  .recap-paper { padding: 0 !important; opacity: 1 !important; }
  .no-print { display: none !important; }
  .recap-avoid-break { break-inside: avoid; page-break-inside: avoid; }
  * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>

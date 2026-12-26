<template>
  <Teleport to="body">
    <div v-if="show" class="recap-overlay fixed inset-0 z-[70] flex items-end justify-center bg-black/50 sm:items-center sm:p-6" @click.self="close">
      <div
        ref="sheet"
        class="recap-sheet flex max-h-dvh w-full max-w-4xl flex-col overflow-hidden rounded-t-lg bg-white shadow-lg outline-none sm:max-h-[92dvh] sm:rounded-lg"
        role="dialog" aria-modal="true" aria-labelledby="recap-title" tabindex="-1"
      >
        <!-- Kepala: judul dan aksi. Tidak ikut scroll, tidak ikut tercetak -->
        <div class="no-print flex shrink-0 items-center justify-between gap-3 bg-brand-brown px-4 py-3 text-white sm:px-6">
          <div class="min-w-0">
            <h2 id="recap-title" class="text-lg font-semibold">Rekap Maintenance</h2>
            <p class="text-sm text-white/90">Pratinjau sebelum dicetak atau disimpan sebagai PDF</p>
          </div>
          <div class="flex shrink-0 items-center gap-2">
            <button type="button" class="btn btn-secondary" :disabled="!data" @click="doPrint">
              <Printer aria-hidden="true" /> Cetak / PDF
            </button>
            <button ref="closeBtn" type="button" aria-label="Tutup rekap" class="flex size-10 cursor-pointer items-center justify-center rounded-md hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-white pointer-coarse:size-11" @click="close">
              <X class="size-5" aria-hidden="true" />
            </button>
          </div>
        </div>

        <!-- Filter periode: sama dengan filter di dashboard, jadi mengubahnya di sini juga mengubah dashboard -->
        <div class="no-print shrink-0 border-b border-slate-200 bg-slate-50 px-4 py-3 sm:px-6">
          <InsightFilterBar />
        </div>

        <!-- Isi: satu-satunya bagian yang di-scroll -->
        <div class="recap-scroll min-h-0 flex-1 overflow-y-auto">
          <div v-if="!data && loading" class="animate-pulse space-y-4 p-4 sm:p-6" role="status">
            <span class="sr-only">Memuat rekap</span>
            <div class="h-8 w-2/3 rounded-md bg-slate-100"></div>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4"><div v-for="i in 4" :key="i" class="h-24 rounded-lg bg-slate-100"></div></div>
            <div class="h-40 rounded-lg bg-slate-100"></div>
          </div>

          <div v-else-if="error" class="px-4 py-12 text-center" role="alert">
            <p class="text-base font-semibold text-slate-900">{{ error }}</p>
            <p class="mt-1 text-sm text-slate-700">Periksa koneksi, lalu coba lagi.</p>
            <button type="button" class="btn btn-primary mt-3" @click="load(true)">Coba lagi</button>
          </div>

          <article v-else-if="data" class="recap-paper space-y-8 p-4 transition-opacity sm:p-6" :class="{ 'opacity-60': loading }">
            <header class="space-y-1 border-b-2 border-brand-brown pb-4">
              <p class="text-sm font-semibold text-brand-gradation">Rekap {{ data.period.type === 'week' ? 'mingguan' : 'bulanan' }} · {{ kotaLabel(data.scope) }}</p>
              <h3 class="text-2xl font-bold text-slate-900">{{ data.period.label }}</h3>
              <p class="text-sm text-slate-700">{{ data.period.sublabel }}. Dibuat oleh {{ data.generated_by }}, {{ fmtDateTime(data.generated_at) }}.</p>
              <p v-if="data.period.is_current" class="pt-1">
                <span class="badge badge-amber"><Clock class="size-4" aria-hidden="true" /> Periode berjalan, angka dapat bertambah</span>
              </p>
            </header>

            <!-- 1. Jadwal -->
            <section class="recap-avoid-break space-y-4" aria-labelledby="rc-jadwal">
              <div>
                <h4 id="rc-jadwal" class="text-base font-semibold text-slate-900">Jadwal</h4>
                <p class="mt-1 text-sm text-slate-800">
                  <template v-if="schedule.due > 0">
                    <span class="font-bold">{{ fmtInt(schedule.on_time + schedule.late) }} dari {{ fmtInt(schedule.due) }}</span> jadwal yang jatuh tempo sudah diisi,
                    <span class="font-bold">{{ fmtInt(schedule.on_time) }}</span> di antaranya tepat waktu.
                  </template>
                  <template v-else>Belum ada jadwal yang jatuh tempo pada periode ini.</template>
                  <template v-if="schedule.upcoming > 0"> {{ fmtInt(schedule.upcoming) }} jadwal lain belum jatuh tempo.</template>
                </p>
              </div>

              <ul class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <li v-for="k in scheduleTiles" :key="k.key" class="rounded-lg border border-slate-300 p-3" :class="k.key === 'due' ? 'bg-brand-cream' : 'bg-white'">
                  <p class="flex items-center gap-1.5 text-sm font-medium text-slate-800">
                    <span v-if="k.color" class="size-3 shrink-0 rounded-sm" :style="{ backgroundColor: k.color }" aria-hidden="true"></span>{{ k.label }}
                  </p>
                  <p class="mt-1 text-3xl font-bold leading-none text-slate-900">{{ fmtInt(k.value) }}</p>
                  <p class="mt-1.5 text-sm text-slate-700">{{ k.hint }}</p>
                </li>
              </ul>

              <SegmentedBar v-if="schedule.due > 0" :parts="scheduleParts" :legend="false" />

              <div v-if="showKotaTable" class="overflow-x-auto rounded-lg border border-slate-300">
                <table class="w-full min-w-80 border-collapse text-left text-sm">
                  <caption class="sr-only">Jadwal per kota</caption>
                  <thead class="bg-slate-100 font-semibold text-slate-900">
                    <tr>
                      <th scope="col" class="px-3 py-2">Kota</th>
                      <th scope="col" class="px-3 py-2 text-right">Jatuh tempo</th>
                      <th scope="col" class="px-3 py-2 text-right">Tepat waktu</th>
                      <th scope="col" class="px-3 py-2 text-right">Terlambat</th>
                      <th scope="col" class="px-3 py-2 text-right">Belum diisi</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-slate-200 tabular-nums">
                    <tr v-for="k in data.schedule_by_kota" :key="k.kota">
                      <th scope="row" class="px-3 py-2 font-medium text-slate-900">{{ kotaLabel(k.kota) }}</th>
                      <td class="px-3 py-2 text-right">{{ fmtInt(k.due) }}</td>
                      <td class="px-3 py-2 text-right">{{ fmtInt(k.on_time) }}</td>
                      <td class="px-3 py-2 text-right">{{ fmtInt(k.late) }}</td>
                      <td class="px-3 py-2 text-right" :class="k.missed ? 'font-semibold text-red-800' : ''">{{ fmtInt(k.missed) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </section>

            <!-- 2. Jadwal yang belum diisi: daftar tindakan -->
            <section v-if="schedule.due > 0" class="space-y-2" aria-labelledby="rc-missed">
              <h4 id="rc-missed" class="text-base font-semibold text-slate-900">
                Jadwal belum diisi <span class="font-normal text-slate-700">({{ fmtInt(data.missed.total) }})</span>
              </h4>
              <ul v-if="data.missed.items.length" class="divide-y divide-slate-200 rounded-lg border border-slate-300">
                <li
                  v-for="(m, i) in data.missed.items" :key="i"
                  class="flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2.5 text-sm"
                  :class="expandMissed || i < LIST_LIMIT ? 'flex' : 'hidden print:flex'"
                >
                  <span class="w-full min-w-0 truncate font-semibold text-slate-900 sm:w-auto sm:flex-1" :title="m.name">{{ m.name }}</span>
                  <span class="text-slate-700">{{ kotaLabel(m.kota) }} · jatuh tempo {{ fmtDate(m.due_date) }}</span>
                  <span class="badge badge-red shrink-0">Telat {{ fmtInt(m.days_late) }} hari</span>
                </li>
              </ul>
              <p v-else class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-3 text-sm font-semibold text-emerald-900">Semua jadwal yang jatuh tempo sudah diisi.</p>
              <p v-if="data.missed.total > data.missed.items.length" class="text-sm text-slate-700">
                Daftar menampilkan {{ fmtInt(data.missed.items.length) }} jadwal yang paling lama terlewat dari {{ fmtInt(data.missed.total) }}.
              </p>
              <button v-if="data.missed.items.length > LIST_LIMIT" type="button" class="no-print btn btn-secondary" :aria-expanded="expandMissed" @click="expandMissed = !expandMissed">
                {{ expandMissed ? 'Tampilkan lebih sedikit' : `Tampilkan semua (${data.missed.items.length})` }}
              </button>
            </section>

            <!-- 3. Approval -->
            <section class="grid gap-6 md:grid-cols-2" aria-label="Approval">
              <div class="recap-avoid-break space-y-2">
                <h4 class="text-base font-semibold text-slate-900">Posisi approval laporan</h4>
                <p class="text-sm text-slate-700">
                  <template v-if="approvalTotal > 0">{{ fmtInt(approvalTotal) }} laporan dibuat pada periode ini.</template>
                  <template v-else>Belum ada laporan pada periode ini.</template>
                </p>
                <ul v-if="approvalTotal > 0" class="space-y-3 pt-1">
                  <li v-for="r in approvalRows" :key="r.key">
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                      <span class="min-w-0 truncate font-medium text-slate-900" :title="r.label">{{ r.label }}</span>
                      <span class="shrink-0 font-bold text-slate-900">{{ fmtInt(r.count) }}</span>
                    </div>
                    <div class="mt-1 h-2.5 overflow-hidden rounded-sm bg-slate-100" aria-hidden="true">
                      <div class="h-full rounded-sm" :style="{ width: barPct(r.count) + '%', backgroundColor: r.color }"></div>
                    </div>
                  </li>
                </ul>
              </div>

              <div class="recap-avoid-break space-y-2">
                <h4 class="text-base font-semibold text-slate-900">Keputusan approver</h4>
                <p class="text-sm text-slate-700">Setuju dan permintaan revisi yang dibuat pada periode ini.</p>
                <div v-if="data.approvers.length" class="overflow-x-auto rounded-lg border border-slate-300">
                  <table class="w-full border-collapse text-left text-sm">
                    <caption class="sr-only">Keputusan per approver</caption>
                    <thead class="bg-slate-100 font-semibold text-slate-900">
                      <tr><th scope="col" class="px-3 py-2">Approver</th><th scope="col" class="px-3 py-2 text-right">Setuju</th><th scope="col" class="px-3 py-2 text-right">Revisi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 tabular-nums">
                      <tr v-for="a in data.approvers" :key="a.name">
                        <th scope="row" class="px-3 py-2 font-medium text-slate-900">{{ a.name }}</th>
                        <td class="px-3 py-2 text-right font-bold text-slate-900">{{ fmtInt(a.approved) }}</td>
                        <td class="px-3 py-2 text-right" :class="a.revisions ? 'font-semibold text-orange-800' : 'text-slate-700'">{{ fmtInt(a.revisions) }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <p v-else class="rounded-lg border border-dashed border-slate-400 px-3 py-4 text-center text-sm text-slate-700">Belum ada keputusan approval pada periode ini.</p>
              </div>
            </section>

            <!-- 4. Teknisi dan stok -->
            <section class="grid gap-6 md:grid-cols-2" aria-label="Teknisi dan stok">
              <div class="recap-avoid-break space-y-2">
                <h4 class="text-base font-semibold text-slate-900">Laporan per teknisi</h4>
                <p class="text-sm text-slate-700">Laporan yang dikirim dan jumlah mesin yang dikerjakan.</p>
                <div v-if="data.technicians.length" class="overflow-x-auto rounded-lg border border-slate-300">
                  <table class="w-full border-collapse text-left text-sm">
                    <caption class="sr-only">Laporan per teknisi</caption>
                    <thead class="bg-slate-100 font-semibold text-slate-900">
                      <tr><th scope="col" class="px-3 py-2">Teknisi</th><th scope="col" class="px-3 py-2 text-right">Laporan</th><th scope="col" class="px-3 py-2 text-right">Mesin</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 tabular-nums">
                      <tr v-for="t in data.technicians" :key="t.name">
                        <th scope="row" class="px-3 py-2 font-medium text-slate-900">{{ t.name }}</th>
                        <td class="px-3 py-2 text-right font-bold text-slate-900">{{ fmtInt(t.reports) }}</td>
                        <td class="px-3 py-2 text-right">{{ fmtInt(t.machines) }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <p v-else class="rounded-lg border border-dashed border-slate-400 px-3 py-4 text-center text-sm text-slate-700">Belum ada laporan pada periode ini.</p>
              </div>

              <div class="recap-avoid-break space-y-2">
                <h4 class="text-base font-semibold text-slate-900">Pemakaian stok</h4>
                <p class="text-sm text-slate-700">
                  <span class="font-bold text-slate-900">{{ fmtInt(data.stock.used_qty) }}</span> unit dari {{ fmtInt(data.stock.used_items) }} item.
                  <span :class="data.stock.low_count ? 'font-semibold text-orange-800' : ''">{{ fmtInt(data.stock.low_count) }} item menipis saat ini.</span>
                </p>
                <ul v-if="data.stock.top.length" class="divide-y divide-slate-200 rounded-lg border border-slate-300">
                  <li v-for="i in data.stock.top" :key="i.code" class="flex items-center gap-3 px-3 py-2">
                    <div class="min-w-0 flex-1">
                      <p class="truncate text-sm font-semibold text-slate-900" :title="i.name">{{ i.name }}</p>
                      <p class="text-sm text-slate-700">{{ i.code }}</p>
                    </div>
                    <span class="shrink-0 text-sm font-bold text-slate-900">{{ fmtInt(i.qty) }}<span class="font-normal text-slate-700"> {{ i.unit }}</span></span>
                  </li>
                </ul>
                <p v-else class="rounded-lg border border-dashed border-slate-400 px-3 py-4 text-center text-sm text-slate-700">Tidak ada pemakaian stok pada periode ini.</p>
              </div>
            </section>

            <footer class="space-y-1 border-t border-slate-300 pt-3 text-sm text-slate-700">
              <p><span class="font-semibold text-slate-900">Tepat waktu:</span> laporan masuk paling lambat pada tanggal jatuh tempo. <span class="font-semibold text-slate-900">Terlambat:</span> laporan masuk setelahnya. <span class="font-semibold text-slate-900">Belum diisi:</span> belum ada laporan sampai hari ini.</p>
              <p>Laporan di luar jadwal tidak dihitung sebagai jadwal. Laporan yang diminta revisi tetap dihitung sebagai sudah diisi.</p>
            </footer>
          </article>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, nextTick, onBeforeUnmount } from 'vue';
import axios from 'axios';
import { Printer, X, Clock } from 'lucide-vue-next';
import SegmentedBar from './SegmentedBar.vue';
import InsightFilterBar from './InsightFilterBar.vue';
import { COLORS, fmtInt, fmtPct, fmtDate, fmtDateTime, kotaLabel } from '../../lib/insightFormat.js';
import { periodKey, periodParams } from '../../lib/insightFilters.js';

const props = defineProps({ show: { type: Boolean, required: true } });
const emit = defineEmits(['close']);

const LIST_LIMIT = 8;

const data = ref(null);
const loading = ref(false);
const error = ref('');
const expandMissed = ref(false);
const sheet = ref(null);
const closeBtn = ref(null);
let requestId = 0;
let previousFocus = null;

const schedule = computed(() => data.value.schedule);
const approval = computed(() => data.value.approval);

const pctOfDue = (n) => (schedule.value.due ? fmtPct((n / schedule.value.due) * 100) + ' dari jatuh tempo' : 'belum ada yang jatuh tempo');
const scheduleTiles = computed(() => {
  const x = schedule.value;
  return [
    { key: 'due', label: 'Jatuh tempo', value: x.due, color: null, hint: 'jadwal sampai hari ini' },
    { key: 'on_time', label: 'Tepat waktu', value: x.on_time, color: COLORS.onTime, hint: pctOfDue(x.on_time) },
    { key: 'late', label: 'Terlambat', value: x.late, color: COLORS.late, hint: pctOfDue(x.late) },
    { key: 'missed', label: 'Belum diisi', value: x.missed, color: COLORS.missed, hint: pctOfDue(x.missed) },
  ];
});
const scheduleParts = computed(() => [
  { key: 'on_time', label: 'Tepat waktu', value: schedule.value.on_time, color: COLORS.onTime },
  { key: 'late', label: 'Terlambat', value: schedule.value.late, color: COLORS.late, textColor: '#0b0b0b' },
  { key: 'missed', label: 'Belum diisi', value: schedule.value.missed, color: COLORS.missed },
]);
const showKotaTable = computed(() => data.value.scope === 'both' && data.value.schedule_by_kota.length > 1);

const approvalRows = computed(() => {
  const a = approval.value;
  const rows = [{ key: 'approved', label: 'Disetujui penuh', count: a.approved, color: COLORS.onTime }];
  for (const st of a.stages) rows.push({ key: 'st-' + st.role, label: `Menunggu ${st.label}`, count: st.count, color: COLORS.seriesA });
  rows.push({ key: 'revision', label: 'Perlu revisi', count: a.revision, color: COLORS.late });
  if (a.revision_expired > 0) rows.push({ key: 'revision_expired', label: 'Revisi lewat batas waktu', count: a.revision_expired, color: COLORS.missed });
  if (a.rejected > 0) rows.push({ key: 'rejected', label: 'Ditolak (data lama)', count: a.rejected, color: COLORS.missed });
  return rows;
});
const approvalTotal = computed(() => approvalRows.value.reduce((sum, r) => sum + r.count, 0));
const barPct = (n) => (n > 0 ? Math.max((n / (approvalTotal.value || 1)) * 100, 3) : 0);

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
      expandMissed.value = false;
    }
  } catch (e) {
    if (id === requestId) error.value = e.response?.data?.message || 'Rekap gagal dimuat.';
  } finally {
    if (id === requestId) loading.value = false;
  }
};

const close = () => emit('close');
const onKey = (e) => { if (e.key === 'Escape') close(); };

// Filter berubah (dari dashboard atau dari modal ini): rekap dimuat ulang selama modal terbuka
watch(periodKey, () => { if (props.show) load(); });

watch(() => props.show, async (open) => {
  document.body.style.overflow = open ? 'hidden' : '';
  if (open) {
    previousFocus = document.activeElement;
    window.addEventListener('keydown', onKey);
    load();
    await nextTick();
    (closeBtn.value ?? sheet.value)?.focus();
  } else {
    window.removeEventListener('keydown', onKey);
    previousFocus?.focus?.();
  }
}, { immediate: true });

onBeforeUnmount(() => {
  document.body.style.overflow = '';
  window.removeEventListener('keydown', onKey);
});

const doPrint = () => {
  const previous = document.title;
  document.title = `Rekap Maintenance ${data.value.period.type === 'week' ? 'Mingguan' : 'Bulanan'} - ${data.value.period.label}`;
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

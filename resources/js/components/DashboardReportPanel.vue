<template>
  <div class="space-y-4">
    <!-- Periode dan aksi -->
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <div class="min-w-0">
        <h2 class="text-lg font-semibold text-slate-900">Laporan Maintenance {{ reportTitle }}</h2>
        <p class="mt-0.5 text-sm text-slate-700">Ringkasan laporan dari seluruh mesin untuk {{ periodName }}.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <InsightFilterBar />
        <button v-if="canSeeSummary" type="button" class="btn btn-primary" @click="showRecap = true">
          <FileText aria-hidden="true" />
          Buat Rekap
        </button>
      </div>
    </div>

    <!-- Ringkasan: baris atas = pengecekan komponen, baris bawah = ketepatan waktu dan penggantian. Tiap kotak menyaring daftar mesin. -->
    <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan laporan, ketuk untuk menyaring daftar mesin">
      <li v-for="box in statBoxes" :key="box.key">
        <button
          type="button"
          class="relative flex min-h-20 w-full flex-col items-start rounded-lg border p-3 text-left transition-colors hover:brightness-95"
          :class="[box.tone.box, activeStatFilter === box.key ? box.tone.active : '']"
          :aria-pressed="box.key === 'replacement' ? undefined : activeStatFilter === box.key"
          @click="openStat(box.key)"
        >
          <span class="pr-5 text-sm font-medium" :class="box.tone.label">{{ box.label }}</span>
          <span v-if="refreshing" class="mt-1.5 block h-7 w-14 animate-pulse rounded bg-slate-300/60" aria-hidden="true"></span>
          <span v-else class="mt-1 text-2xl font-bold leading-none" :class="box.tone.value">{{ box.value }}</span>
          <Check v-if="activeStatFilter === box.key" class="absolute right-2 top-2 size-4" :class="box.tone.label" aria-hidden="true" />
          <ChevronRight v-else-if="box.key === 'replacement'" class="absolute right-2 top-2 size-4" :class="box.tone.label" aria-hidden="true" />
        </button>
      </li>
    </ul>

    <ReportStatModal
      :show="statModal.show"
      :title="statModal.title"
      :mode="statModal.mode"
      :records="statModal.records"
      :replacements="statModal.replacements"
      show-machine
      @close="statModal.show = false"
    />
    <RecapModal :show="showRecap" @close="showRecap = false" />
    <MachineSummaryModal
      :show="summaryModal.show"
      :machine="summaryModal.machine"
      @close="summaryModal.show = false"
    />

    <!-- Detail per mesin -->
    <section class="panel" aria-labelledby="detail-mesin-title">
      <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
        <h3 id="detail-mesin-title" class="flex items-center gap-2 text-base font-semibold text-slate-900">
          <ClipboardList class="size-5 shrink-0 text-brand-gradation" aria-hidden="true" />
          Detail per Mesin
        </h3>
        <p v-if="!refreshing" class="text-sm text-slate-700" aria-live="polite">
          <span class="font-semibold text-slate-900">{{ machineRows.length }}</span> mesin
        </p>
      </header>

      <div class="space-y-3 border-b border-slate-200 p-4">
        <DashboardFilters
          id-prefix="dash-report"
          v-model:search="search"
          v-model:location="location"
          :selected-location="selectedLocation"
          :locations="locations"
          :has-both-cities="false"
          :show-sort="false"
          @select-location="$emit('select-location', $event)"
          @clear-location="$emit('clear-location')"
        />
        <div role="group" aria-label="Saring berdasarkan masalah" class="flex flex-wrap items-center gap-2">
          <span class="text-sm font-medium text-slate-700">Masalah:</span>
          <button
            v-for="filter in issueFilters"
            :key="filter.key"
            type="button"
            class="btn px-3"
            :class="activeIssueFilters.includes(filter.key) ? filter.activeClass : 'btn-secondary'"
            :aria-pressed="activeIssueFilters.includes(filter.key)"
            @click="toggleIssueFilter(filter.key)"
          >
            <Check v-if="activeIssueFilters.includes(filter.key)" aria-hidden="true" />
            {{ filter.label }}
          </button>
          <button
            v-if="activeStatFilter"
            type="button"
            class="btn btn-ghost px-3 underline"
            @click="activeStatFilter = null"
          >Hapus filter ringkasan</button>
        </div>
      </div>

      <div v-if="refreshing" class="grid grid-cols-[repeat(auto-fill,minmax(18rem,1fr))] gap-4 p-4" role="status" aria-live="polite">
        <span class="sr-only">Memuat laporan bulan terpilih</span>
        <div v-for="i in 6" :key="i" class="h-52 animate-pulse rounded-lg bg-slate-100"></div>
      </div>

      <div v-else-if="machineRows.length === 0" class="px-4 py-12 text-center">
        <SearchX class="mx-auto size-8 text-slate-500" aria-hidden="true" />
        <p class="mt-3 text-base font-semibold text-slate-900">Tidak ada laporan untuk periode ini</p>
        <p class="mt-1 text-sm text-slate-600">Ganti bulan atau minggu, atau hapus filter masalah di atas.</p>
      </div>

      <ul v-else class="grid grid-cols-[repeat(auto-fill,minmax(18rem,1fr))] gap-4 p-4">
        <li v-for="row in paginatedMachineRows" :key="row.machine.id" class="min-w-0">
          <article class="flex h-full flex-col rounded-lg border border-slate-200 bg-white p-4">
            <!-- Kepala kartu: nama, lokasi, kondisi -->
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <h4 class="text-base font-semibold leading-snug">
                  <button
                    type="button"
                    class="block max-w-full truncate text-left text-slate-900 hover:text-brand-gradation hover:underline"
                    @click="router.visit(`/machine/${row.machine.id}`)"
                  >{{ row.machine.name }}</button>
                </h4>
                <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-sm text-slate-700">
                  <MapPin class="size-4 shrink-0 text-slate-600" aria-hidden="true" />
                  <span class="truncate">{{ row.machine.location ?? '-' }}</span>
                </p>
              </div>
              <div class="shrink-0 text-right">
                <p class="text-xl font-bold leading-none" :class="getColorTheme(row.machine.condition_pct).textClass">{{ row.machine.condition_pct ?? 0 }}%</p>
                <p class="mt-1 text-xs text-slate-700">kondisi</p>
              </div>
            </div>

            <!-- Metrik -->
            <div class="mt-4 grid grid-cols-2 gap-2">
              <div class="rounded-md bg-slate-100 px-3 py-2">
                <p class="text-xs font-medium text-slate-700">Laporan</p>
                <p class="text-lg font-bold text-slate-900">{{ row.total }}</p>
              </div>
              <div class="rounded-md bg-slate-100 px-3 py-2">
                <p class="text-xs font-medium text-slate-700">Komponen dicek</p>
                <p class="text-lg font-bold text-slate-900">{{ row.checked }}<span class="text-sm font-semibold text-slate-700">/{{ row.totalComponents }}</span></p>
              </div>
            </div>
            <div class="mt-2 h-2 w-full overflow-hidden rounded-sm bg-slate-200" role="img" :aria-label="`${row.checked} dari ${row.totalComponents} komponen sudah dicek`">
              <div class="h-full rounded-sm transition-[width]" :class="row.checkBarClass" :style="{ width: row.checkPct + '%' }"></div>
            </div>

            <!-- Status approval -->
            <div class="mt-3 flex min-h-6 flex-wrap items-center gap-1.5">
              <span v-if="row.approved" class="badge badge-green">{{ row.approved }} disetujui</span>
              <span v-if="row.pending" class="badge badge-amber">{{ row.pending }} menunggu</span>
              <span v-if="row.rejected" class="badge badge-red">{{ row.rejected }} ditolak</span>
              <span v-if="!row.approved && !row.pending && !row.rejected" class="text-sm text-slate-600">Belum ada approval</span>
            </div>

            <!-- Masalah -->
            <div v-if="row.issues.length" class="mt-2 flex flex-wrap gap-1.5">
              <span v-for="(issue, idx) in row.issues" :key="idx" class="badge" :class="issue.class">{{ issue.label }}</span>
            </div>

            <!-- Aksi -->
            <div class="mt-auto pt-4">
              <button type="button" class="btn btn-secondary w-full" @click="openSummary(row.machine)">
                <Eye aria-hidden="true" />
                Lihat detail
              </button>
            </div>
          </article>
        </li>
      </ul>

      <TablePagination
        class="rounded-b-lg"
        :model-value="currentPage"
        @update:model-value="currentPage = $event"
        :total="machineRows.length"
        :per-page="perPage"
        :show-per-page-selector="true"
        :per-page-options="[5, 10, 15, 20, 30, 50]"
        @update:per-page="perPage = $event"
      />
    </section>

    <!-- Ringkasan operasional: di bawah detail mesin, selebar penuh -->
    <ComplianceCard v-if="canSeeSummary" />
    <StockSummaryCard v-if="canSeeSummary" />
    <UserActivityCard v-if="canSeeSummary" />
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import ReportStatModal from './ReportStatModal.vue';
import TablePagination from './TablePagination.vue';
import DashboardFilters from './DashboardFilters.vue';
import MachineSummaryModal from './MachineSummaryModal.vue';
import ComplianceCard from './insights/ComplianceCard.vue';
import StockSummaryCard from './insights/StockSummaryCard.vue';
import UserActivityCard from './insights/UserActivityCard.vue';
import RecapModal from './insights/RecapModal.vue';
import InsightFilterBar from './insights/InsightFilterBar.vue';
import { FileText, Check, ChevronRight, ClipboardList, SearchX, MapPin, Eye } from 'lucide-vue-next';
import { filters, dateRange, inWeek, periodText } from '../lib/insightFilters.js';

const showRecap = ref(false);

const props = defineProps({
  machines: { type: Array, default: () => [] },
  refreshing: { type: Boolean, default: false },
  search: { type: String, default: '' },
  city: { type: String, default: '' },
  location: { type: String, default: '' },
  selectedLocation: { type: String, default: '' },
  locations: { type: Array, default: () => [] },
  hasBothCities: { type: Boolean, default: false },
  selectedMonth: { type: String, default: '' },
  canSeeSummary: { type: Boolean, default: false },
});

const emit = defineEmits(['update:search', 'update:city', 'update:location', 'update:selectedMonth', 'select-location', 'clear-location']);

const today = new Date();
const currentMonth = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;

const selectedMonth = computed({
  get: () => props.selectedMonth || currentMonth,
  set: (v) => emit('update:selectedMonth', v),
});

const search = computed({
  get: () => props.search,
  set: (v) => emit('update:search', v),
});
const city = computed({
  get: () => props.city,
  set: (v) => emit('update:city', v),
});
const location = computed({
  get: () => props.location,
  set: (v) => emit('update:location', v),
});
const activeIssueFilters = ref([]);
const currentPage = ref(1);
const perPage = ref(10);
const statModal = ref({ show: false, title: '', mode: 'records', records: [], replacements: [] });
const summaryModal = ref({ show: false, machine: null });

const openSummary = (machine) => {
  summaryModal.value = { show: true, machine };
};

const issueFilters = [
  { key: 'late', label: 'Terlambat', activeClass: 'border-rose-500 bg-rose-50 text-rose-800' },
  { key: 'unscheduled', label: 'Luar Jadwal', activeClass: 'border-blue-700 bg-blue-50 text-blue-800' },
  { key: 'rejected', label: 'Ditolak', activeClass: 'border-red-500 bg-red-50 text-red-800' },
  { key: 'replacement', label: 'Ganti Komponen', activeClass: 'border-orange-500 bg-orange-50 text-orange-800' },
  { key: 'incomplete', label: 'Cek Tidak Lengkap', activeClass: 'border-amber-500 bg-amber-50 text-amber-800' },
];

const toggleIssueFilter = (key) => {
  const set = new Set(activeIssueFilters.value);
  if (set.has(key)) set.delete(key);
  else set.add(key);
  activeIssueFilters.value = Array.from(set);
};

const monthOptions = computed(() => {
  const options = [];
  const now = new Date();
  for (let i = 0; i < 12; i++) {
    const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
    const value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    const label = d.toLocaleString('id-ID', { month: 'long', year: 'numeric' });
    options.push({ value, label });
  }
  return options;
});

const selectedMonthLabel = computed(() => {
  const option = monthOptions.value.find(m => m.value === selectedMonth.value);
  return option ? option.label : selectedMonth.value;
});

// Judul ikut periode: "Bulan Oktober 2026" atau "Minggu 5–10 Okt 2026"
const reportTitle = computed(() => (filters.week ? `Minggu ${periodText().replace(/^Minggu /, '')}` : `Bulan ${selectedMonthLabel.value}`));
const periodName = computed(() => (filters.week ? 'minggu terpilih (Senin–Sabtu)' : 'bulan terpilih'));

const getStatus = (record) => {
  if (record.latest_approval?.decision === 'rejected') return 'rejected';
  if (record.latest_approval?.decision === 'approved') return 'approved';
  return 'pending';
};

// Data bulan terpilih, dipersempit ke minggu bila filter minggu aktif.
// Kotak angka dan kartu mesin sama-sama membaca daftar ini.
const recordsInMonth = computed(() => {
  const range = dateRange();
  const list = [];
  for (const machine of props.machines) {
    for (const record of machine.records ?? []) {
      if (record.maintenance_date && record.maintenance_date.startsWith(selectedMonth.value) && inWeek(record.maintenance_date, range)) {
        list.push({ machine, record });
      }
    }
  }
  return list.sort((a, b) => new Date(b.record.maintenance_date) - new Date(a.record.maintenance_date));
});

const stats = computed(() => {
  let total = 0, approved = 0, pending = 0, rejected = 0, onTime = 0, late = 0, unscheduled = 0, replacements = 0;
  const machineIds = new Set();
  for (const { machine, record } of recordsInMonth.value) {
    total++;
    machineIds.add(machine.id);
    const status = getStatus(record);
    if (status === 'approved') approved++;
    else if (status === 'rejected') rejected++;
    else pending++;
    if (record.is_unscheduled) unscheduled++;
    else if (record.is_late) late++;
    else onTime++;
    replacements += (record.actions ?? []).filter(a => a.action_type === 'replace').length;
  }
  return {
    total,
    machinesWithReports: machineIds.size,
    approved,
    pending,
    rejected,
    onTime,
    late,
    unscheduled,
    replacements,
  };
});

const statusArcs = computed(() => {
  const { approved, pending, rejected, total } = stats.value;
  if (!total) return [];
  const pct = v => (v / total) * 100;
  let offset = 264;
  const arcs = [];
  [
    { value: approved, color: '#22c55e' },
    { value: pending, color: '#f59e0b' },
    { value: rejected, color: '#ef4444' },
  ].forEach(({ value, color }) => {
    if (!value) return;
    const dash = 264 * (pct(value) / 100);
    arcs.push({ color, offset: offset - dash });
    offset -= dash;
  });
  return arcs;
});

const timelinessPct = computed(() => {
  const { onTime, late, unscheduled, total } = stats.value;
  if (!total) return { onTime: 0, late: 0, unscheduled: 0 };
  return {
    onTime: Math.round((onTime / total) * 100),
    late: Math.round((late / total) * 100),
    unscheduled: Math.round((unscheduled / total) * 100),
  };
});

const componentCheckSummary = computed(() => {
  let totalComponents = 0, checkedComponents = 0;
  for (const machine of props.machines) {
    const compCount = machine.components_count ?? machine.components?.length ?? 0;
    if (!compCount) continue;
    const checkedIds = new Set();
    for (const record of machine.records ?? []) {
      if (!record.maintenance_date || !record.maintenance_date.startsWith(selectedMonth.value)) continue;
      if (record.status !== 'completed') continue;
      if (getStatus(record) === 'rejected') continue;
      for (const action of record.actions ?? []) {
        if (action.machine_component_id) checkedIds.add(action.machine_component_id);
      }
    }
    totalComponents += compCount;
    checkedComponents += Math.min(checkedIds.size, compCount);
  }
  return { totalComponents, checkedComponents, pct: totalComponents ? Math.round((checkedComponents / totalComponents) * 100) : 0 };
});

const componentCheckPct = computed(() => componentCheckSummary.value.pct);

const dashboardReplacementItems = computed(() => {
  const items = [];
  for (const { machine, record } of recordsInMonth.value) {
    for (const action of record.actions ?? []) {
      if (action.action_type === 'replace') {
        const compName = action.component?.name ??
          machine.components?.find(c => c.id === action.machine_component_id)?.name ??
          '-';
        items.push({
          machine_name: machine.name ?? '-',
          date: record.maintenance_date,
          component: compName,
          technician: record.technician?.full_name ?? record.technician?.name ?? '-',
          notes: record.notes ?? action.notes ?? '',
        });
      }
    }
  }
  return items.sort((a, b) => new Date(b.date) - new Date(a.date));
});

const machineSummary = computed(() => {
  const byMachine = {};
  for (const { machine, record } of recordsInMonth.value) {
    if (!byMachine[machine.id]) {
      byMachine[machine.id] = { records: [], latest: null, latestCompleted: null };
    }
    const entry = byMachine[machine.id];
    entry.records.push(record);
    if (!entry.latest || new Date(record.maintenance_date) > new Date(entry.latest.maintenance_date)) {
      entry.latest = record;
    }
    // Track latest completed & approved record for timeliness
    if (record.status === 'completed' && getStatus(record) !== 'rejected') {
      if (!entry.latestCompleted || new Date(record.maintenance_date) > new Date(entry.latestCompleted.maintenance_date)) {
        entry.latestCompleted = record;
      }
    }
  }

  // Cakupan mesin: sebulan penuh = semua mesin (sama seperti sebelumnya).
  // Minggu tertentu = hanya mesin yang punya jadwal di minggu itu, atau yang sudah punya laporan di minggu itu.
  const range = dateRange();
  const scoped = props.machines.filter(machine => {
    if (!range) return true;
    if (byMachine[machine.id]) return true;
    return (machine.schedules ?? []).some(s =>
      s.is_active && (s.occurrences ?? []).some(o => inWeek(o.due_date, range))
    );
  });

  return scoped.map(machine => {
    const entry = byMachine[machine.id];
    const latest = entry?.latest ?? null;
    const latestCompleted = entry?.latestCompleted ?? null;
    const totalComponents = machine.components_count ?? machine.components?.length ?? 0;
    const checkedIds = new Set();
    let replacements = 0;

    if (entry) {
      for (const record of entry.records) {
        replacements += (record.actions ?? []).filter(a => a.action_type === 'replace').length;
        if (record.status === 'completed' && getStatus(record) !== 'rejected' && !record.is_unscheduled) {
          for (const action of record.actions ?? []) {
            if (action.machine_component_id) checkedIds.add(action.machine_component_id);
          }
        }
      }
    }

    const checked = Math.min(checkedIds.size, totalComponents);
    let checkState = 'none';
    if (totalComponents && checked === totalComponents) checkState = 'full';
    else if (checked > 0) checkState = 'partial';

    // Timeliness: only categorize when all components are checked (full progress)
    // Check ALL completed & non-rejected records, if any is late, machine is late
    let isOnTime = false;
    let isLate = false;
    let isUnscheduled = false;

    if (entry) {
      // Unscheduled is independent of checkState
      const unscheduledRecords = entry.records.filter(r =>
        r.status === 'completed' && getStatus(r) !== 'rejected' && r.is_unscheduled
      );
      isUnscheduled = unscheduledRecords.length > 0;

      // Timeliness only for scheduled records when fully checked
      if (checkState === 'full') {
        const completedRecords = entry.records.filter(r =>
          r.status === 'completed' && getStatus(r) !== 'rejected' && !r.is_unscheduled
        );
        if (completedRecords.length > 0) {
          const hasLate = completedRecords.some(r => r.is_late);
          isLate = hasLate;
          isOnTime = !hasLate;
        }
      }
    }

    return {
      machine,
      latest,
      latestCompleted,
      checkState,
      isOnTime,
      isLate,
      isUnscheduled,
      hasReplacement: replacements > 0,
      replacementCount: replacements,
    };
  });
});

// Warna kotak ringkasan: latar tint lembut, teks 800+ (lolos 4.5:1), cincin aktif 600 (3:1 di atas putih).
// Status aktif juga ditandai ikon centang dan aria-pressed, bukan hanya warna.
const tones = {
  slate:   { box: 'border-slate-300 bg-slate-50',     label: 'text-slate-700',   value: 'text-slate-900',   active: 'ring-2 ring-slate-600 ring-offset-1' },
  emerald: { box: 'border-emerald-200 bg-emerald-50', label: 'text-emerald-800', value: 'text-emerald-900', active: 'ring-2 ring-emerald-600 ring-offset-1' },
  amber:   { box: 'border-amber-200 bg-amber-50',     label: 'text-amber-800',   value: 'text-amber-900',   active: 'ring-2 ring-amber-600 ring-offset-1' },
  rose:    { box: 'border-rose-200 bg-rose-50',       label: 'text-rose-800',    value: 'text-rose-900',    active: 'ring-2 ring-rose-600 ring-offset-1' },
  indigo:  { box: 'border-blue-200 bg-blue-50',   label: 'text-blue-800',  value: 'text-blue-900',  active: 'ring-2 ring-blue-700 ring-offset-1' },
  orange:  { box: 'border-orange-200 bg-orange-50',   label: 'text-orange-800',  value: 'text-orange-900',  active: 'ring-2 ring-orange-600 ring-offset-1' },
};

const statBoxes = computed(() => {
  const total = machineSummary.value.length;
  const withProgress = machineSummary.value.filter(s => s.checkState === 'full' || s.checkState === 'partial').length;
  const full = machineSummary.value.filter(s => s.checkState === 'full').length;
  const partial = machineSummary.value.filter(s => s.checkState === 'partial').length;
  const none = machineSummary.value.filter(s => s.checkState === 'none').length;
  const onTime = machineSummary.value.filter(s => s.isOnTime).length;
  const late = machineSummary.value.filter(s => s.isLate).length;
  const unscheduled = machineSummary.value.filter(s => s.isUnscheduled).length;
  const replacementCount = machineSummary.value.reduce((sum, s) => sum + s.replacementCount, 0);

  return [
    { key: 'totalMachines', label: filters.week ? 'Mesin Terjadwal' : 'Mesin', value: `${withProgress} / ${total}`, tone: tones.slate },
    { key: 'fullyChecked', label: 'Dicek Semua', value: full, tone: tones.emerald },
    { key: 'partialChecked', label: 'Dicek Sebagian', value: partial, tone: tones.amber },
    { key: 'notChecked', label: 'Tidak Dicek', value: none, tone: tones.rose },
    { key: 'onTime', label: 'Tepat Waktu', value: onTime, tone: tones.emerald },
    { key: 'late', label: 'Terlambat', value: late, tone: tones.rose },
    { key: 'unscheduled', label: 'Diluar Jadwal', value: unscheduled, tone: tones.indigo },
    { key: 'replacement', label: 'Ganti Komponen', value: replacementCount, tone: tones.orange },
  ];
});

const dashboardRecordToModal = ({ machine, record }, statusOverride) => ({
  machine_name: machine.name ?? '-',
  maintenance_date: record.maintenance_date,
  technician_name: record.technician?.full_name ?? '-',
  notes: record.notes ?? '',
  status: statusOverride ?? getStatus(record),
  is_late: record.is_late,
  is_unscheduled: record.is_unscheduled,
});

const makeModalItem = ({ machine, latest }) => {
  if (latest) return dashboardRecordToModal({ machine, record: latest });
  return {
    machine_name: machine.name ?? '-',
    maintenance_date: '',
    technician_name: '-',
    notes: '',
    status: 'no_report',
    is_late: false,
    is_unscheduled: false,
  };
};

const activeStatFilter = ref(null);

const toggleStatFilter = (key) => {
  if (key === 'replacement') {
    openReplacementModal();
    return;
  }
  activeStatFilter.value = activeStatFilter.value === key ? null : key;
};

const openReplacementModal = () => {
  const titleBase = reportTitle.value;
  statModal.value = {
    show: true,
    title: `Ganti Komponen - ${titleBase}`,
    mode: 'replacements',
    records: [],
    replacements: dashboardReplacementItems.value,
  };
};

const openStat = (key) => {
  toggleStatFilter(key);
};

const fullyCheckedMachineCount = computed(() => machineRows.value.filter(r => r.checkState === 'full').length);
const partialCheckedMachineCount = computed(() => machineRows.value.filter(r => r.checkState === 'partial').length);
const uncheckedMachineCount = computed(() => machineRows.value.filter(r => r.checkState === 'none').length);

const getColorTheme = (pct) => {
  if (!pct && pct !== 0) return { textClass: 'text-slate-700' };
  if (pct < 50) return { textClass: 'text-red-800' };
  if (pct < 80) return { textClass: 'text-amber-800' };
  return { textClass: 'text-emerald-800' };
};

const machineRows = computed(() => {
  const map = {};
  for (const { machine, record } of recordsInMonth.value) {
    if (!map[machine.id]) {
      map[machine.id] = {
        machine,
        total: 0,
        approved: 0,
        pending: 0,
        rejected: 0,
        late: 0,
        unscheduled: 0,
        replacements: 0,
        checkedIds: new Set(),
        latestRecord: null,
      };
    }
    const row = map[machine.id];
    row.total++;
    if (!row.latestRecord || new Date(record.maintenance_date) > new Date(row.latestRecord.maintenance_date)) {
      row.latestRecord = record;
    }
    const status = getStatus(record);
    if (status === 'approved') row.approved++;
    else if (status === 'rejected') row.rejected++;
    else row.pending++;
    if (record.is_unscheduled) row.unscheduled++;
    else if (record.is_late) row.late++;
    row.replacements += (record.actions ?? []).filter(a => a.action_type === 'replace').length;

    if (record.status === 'completed' && status !== 'rejected') {
      for (const action of record.actions ?? []) {
        if (action.machine_component_id) row.checkedIds.add(action.machine_component_id);
      }
    }
  }

  const rows = Object.values(map).map(row => {
    const totalComponents = row.machine.components_count ?? row.machine.components?.length ?? 0;
    const checked = Math.min(row.checkedIds.size, totalComponents);
    const pct = totalComponents ? Math.round((checked / totalComponents) * 100) : 0;
    let checkState = 'none';
    if (totalComponents && checked === totalComponents) checkState = 'full';
    else if (checked > 0) checkState = 'partial';

    const issues = [];
    if (row.late) issues.push({ label: `${row.late} Terlambat`, class: 'badge-red' });
    if (row.unscheduled) issues.push({ label: `${row.unscheduled} Luar Jadwal`, class: 'border-blue-200 bg-blue-50 text-blue-800' });
    if (row.rejected) issues.push({ label: `${row.rejected} Ditolak`, class: 'badge-red' });
    if (row.replacements) issues.push({ label: `${row.replacements} Ganti`, class: 'border-orange-200 bg-orange-50 text-orange-800' });
    if (checkState === 'partial' || checkState === 'none') {
      issues.push({ label: `Cek ${checked}/${totalComponents}`, class: 'badge-amber' });
    }

    return {
      machine: row.machine,
      total: row.total,
      approved: row.approved,
      pending: row.pending,
      rejected: row.rejected,
      totalComponents,
      checked,
      checkPct: pct,
      checkState,
      checkBarClass: checkState === 'full' ? 'bg-emerald-700' : checkState === 'partial' ? 'bg-amber-700' : 'bg-slate-500',
      issues,
      late: row.late,
      unscheduled: row.unscheduled,
      replacements: row.replacements,
      latestRecord: row.latestRecord,
    };
  });

  // Apply stat box filter
  let filteredRows = rows;
  if (activeStatFilter.value) {
    const key = activeStatFilter.value;
    const summaryMap = {};
    machineSummary.value.forEach(s => { summaryMap[s.machine.id] = s; });
    filteredRows = rows.filter(row => {
      const s = summaryMap[row.machine.id];
      if (!s) return false;
      if (key === 'totalMachines') return true;
      if (key === 'fullyChecked') return s.checkState === 'full';
      if (key === 'partialChecked') return s.checkState === 'partial';
      if (key === 'notChecked') return s.checkState === 'none';
      if (key === 'onTime') return s.isOnTime;
      if (key === 'late') return s.isLate;
      if (key === 'unscheduled') return s.isUnscheduled;
      return true;
    });
  }

  if (activeIssueFilters.value.length > 0) {
    return filteredRows.filter(row => {
      for (const key of activeIssueFilters.value) {
        if (key === 'late' && row.late) return true;
        if (key === 'unscheduled' && row.unscheduled) return true;
        if (key === 'rejected' && row.rejected) return true;
        if (key === 'replacement' && row.replacements) return true;
        if (key === 'incomplete' && row.checkState !== 'full') return true;
      }
      return false;
    });
  }

  return filteredRows.sort((a, b) => {
    const issueWeight = r => r.issues.length;
    if (issueWeight(b) !== issueWeight(a)) return issueWeight(b) - issueWeight(a);
    return a.machine.name.localeCompare(b.machine.name);
  });
});

const paginatedMachineRows = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  return machineRows.value.slice(start, start + perPage.value);
});

watch([selectedMonth, activeIssueFilters, activeStatFilter, perPage], () => {
  currentPage.value = 1;
});
</script>

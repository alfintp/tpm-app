<template>
  <div class="space-y-5">
    <!-- Month selector -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
          <svg class="w-5 h-5 text-brand-brown" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
          Laporan Maintenance {{ reportTitle }}
        </h3>
        <p class="text-xs text-slate-500 mt-0.5">Ringkasan laporan dari seluruh mesin untuk {{ periodName }}.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          v-if="canSeeSummary"
          @click="showRecap = true"
          class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-brand-brown px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-opacity hover:opacity-90"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
          Buat Rekap
        </button>
        <InsightFilterBar />
      </div>
    </div>

    <!-- Top stats -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
      <div
        v-for="box in statBoxes"
        :key="box.key"
        @click="openStat(box.key)"
        class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 cursor-pointer transition-all hover:shadow-md active:scale-95 relative overflow-hidden group"
        :class="[activeStatFilter === box.key ? 'ring-2 ring-offset-2 ' + box.ringColor : 'hover:border-slate-200']"
      >
        <p class="text-[10px] font-bold uppercase tracking-wider mb-1 truncate" :class="box.labelClass">{{ box.label }}</p>
        <div v-if="refreshing" class="h-6 w-12 rounded-md bg-slate-200/80 animate-pulse"></div>
        <p v-else class="text-xl font-bold" :class="box.valueClass">{{ box.value }}</p>
        <div
          class="absolute bottom-0 left-0 h-1 transition-all duration-300"
          :class="[box.barBg, activeStatFilter === box.key ? 'w-full' : 'w-0 group-hover:w-full']"
        ></div>
      </div>
    </div>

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

    <!-- Charts + extra info -->
    

    <!-- Detail per mesin: kartu (menggantikan tabel) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
      <!-- Satu baris: judul, pencarian & lokasi, dan chip masalah -->
      <div class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
        <div class="contents">
          <div class="flex items-center gap-2 flex-wrap">
            <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg bg-brand-cream text-brand-brown flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6 4h6"/></svg>
              </span>
              Detail per Mesin
              <span v-if="!refreshing" class="text-xs font-semibold text-slate-400">{{ machineRows.length }} mesin</span>
            </h4>
          </div>
          <DashboardFilters
            v-model:search="search"
            v-model:location="location"
            :selected-location="selectedLocation"
            :locations="locations"
            :has-both-cities="false"
            :show-sort="false"
            @select-location="$emit('select-location', $event)"
            @clear-location="$emit('clear-location')"
          />
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="filter in issueFilters"
            :key="filter.key"
            @click="toggleIssueFilter(filter.key)"
            class="text-[11px] font-bold px-3 py-1.5 rounded-full border transition-colors cursor-pointer"
            :class="activeIssueFilters.includes(filter.key) ? filter.activeClass : 'bg-white text-slate-500 border-slate-200 hover:border-slate-300'"
          >
            {{ filter.label }}
          </button>
        </div>
      </div>

      <div v-if="refreshing" class="p-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div v-for="i in 6" :key="i" class="h-44 rounded-2xl bg-slate-100 animate-pulse"></div>
      </div>

      <div v-else-if="machineRows.length === 0" class="text-center py-12 text-slate-400 text-sm">
        Tidak ada laporan untuk bulan ini.
      </div>

      <div v-else class="p-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <article
          v-for="row in paginatedMachineRows"
          :key="row.machine.id"
          class="group relative flex flex-col rounded-2xl border border-slate-100 bg-white p-4 shadow-sm transition-all hover:-translate-y-0.5 hover:border-slate-200 hover:shadow-md"
        >
          <!-- Kepala kartu: nama, lokasi, kondisi -->
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <button
                class="block max-w-full truncate text-left text-sm font-bold text-slate-800 hover:text-indigo-700 cursor-pointer"
                @click="router.visit(`/machine/${row.machine.id}`)"
              >{{ row.machine.name }}</button>
              <p class="mt-0.5 truncate text-[11px] text-slate-400">{{ row.machine.location ?? '-' }}</p>
            </div>
            <div class="shrink-0 text-right">
              <span class="text-lg font-bold leading-none" :class="getColorTheme(row.machine.condition_pct).textClass">{{ row.machine.condition_pct ?? 0 }}%</span>
              <p class="text-[10px] text-slate-400">kondisi</p>
            </div>
          </div>

          <!-- Metrik -->
          <div class="mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-slate-50 px-3 py-2">
              <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Laporan</p>
              <p class="text-base font-bold text-slate-800">{{ row.total }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 px-3 py-2">
              <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Komponen</p>
              <p class="text-base font-bold text-slate-800">{{ row.checked }}<span class="text-xs font-semibold text-slate-400">/{{ row.totalComponents }}</span></p>
            </div>
          </div>
          <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full transition-all" :class="row.checkBarClass" :style="{ width: row.checkPct + '%' }"></div>
          </div>

          <!-- Status approval -->
          <div class="mt-3 flex flex-wrap items-center gap-1.5 min-h-6">
            <span v-if="row.approved" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-green-50 text-green-700 border border-green-100">{{ row.approved }} disetujui</span>
            <span v-if="row.pending" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-100">{{ row.pending }} menunggu</span>
            <span v-if="row.rejected" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-100">{{ row.rejected }} ditolak</span>
            <span v-if="!row.approved && !row.pending && !row.rejected" class="text-[11px] text-slate-400">Belum ada approval</span>
          </div>

          <!-- Masalah -->
          <div class="mt-2 flex flex-wrap gap-1 min-h-6">
            <span v-for="(issue, idx) in row.issues" :key="idx" :class="issue.class">{{ issue.label }}</span>
          </div>

          <!-- Aksi -->
          <div class="mt-auto pt-3">
            <button
              @click="openSummary(row.machine)"
              class="w-full flex items-center justify-center gap-1.5 rounded-xl border border-indigo-100 bg-indigo-50/60 py-2 text-xs font-bold text-indigo-600 transition-colors hover:bg-indigo-100 cursor-pointer"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
              Lihat detail
            </button>
          </div>
        </article>
      </div>

      <TablePagination
        :model-value="currentPage"
        @update:model-value="currentPage = $event"
        :total="machineRows.length"
        :per-page="perPage"
        :show-per-page-selector="true"
        :per-page-options="[5, 10, 15, 20, 30, 50]"
        @update:per-page="perPage = $event"
      />
    </div>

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
  { key: 'late', label: 'Terlambat', activeClass: 'bg-rose-50 text-rose-700 border-rose-200' },
  { key: 'unscheduled', label: 'Luar Jadwal', activeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
  { key: 'rejected', label: 'Ditolak', activeClass: 'bg-red-50 text-red-700 border-red-200' },
  { key: 'replacement', label: 'Ganti Komponen', activeClass: 'bg-orange-50 text-orange-700 border-orange-200' },
  { key: 'incomplete', label: 'Cek Tidak Lengkap', activeClass: 'bg-amber-50 text-amber-700 border-amber-200' },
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
    // Check ALL completed & non-rejected records — if any is late, machine is late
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
    { key: 'totalMachines', label: filters.week ? 'Mesin Terjadwal' : 'Mesin', value: `${withProgress} / ${total}`, labelClass: 'text-slate-500', valueClass: 'text-slate-700', ringColor: 'ring-slate-400', barBg: 'bg-slate-400' },
    { key: 'fullyChecked', label: 'Dicek Semua', value: full, labelClass: 'text-emerald-600', valueClass: 'text-emerald-700', ringColor: 'ring-emerald-500', barBg: 'bg-emerald-500' },
    { key: 'partialChecked', label: 'Dicek Sebagian', value: partial, labelClass: 'text-amber-600', valueClass: 'text-amber-700', ringColor: 'ring-amber-500', barBg: 'bg-amber-500' },
    { key: 'notChecked', label: 'Tidak Dicek', value: none, labelClass: 'text-rose-600', valueClass: 'text-rose-700', ringColor: 'ring-rose-500', barBg: 'bg-rose-500' },
    { key: 'onTime', label: 'Tepat Waktu', value: onTime, labelClass: 'text-emerald-600', valueClass: 'text-emerald-700', ringColor: 'ring-emerald-500', barBg: 'bg-emerald-500' },
    { key: 'late', label: 'Terlambat', value: late, labelClass: 'text-rose-600', valueClass: 'text-rose-700', ringColor: 'ring-rose-500', barBg: 'bg-rose-500' },
    { key: 'unscheduled', label: 'Diluar Jadwal', value: unscheduled, labelClass: 'text-indigo-600', valueClass: 'text-indigo-700', ringColor: 'ring-indigo-500', barBg: 'bg-indigo-500' },
    { key: 'replacement', label: 'Ganti Komponen', value: replacementCount, labelClass: 'text-orange-600', valueClass: 'text-orange-700', ringColor: 'ring-orange-500', barBg: 'bg-orange-500' },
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
  if (!pct && pct !== 0) return { textClass: 'text-slate-400' };
  if (pct < 50) return { textClass: 'text-red-500' };
  if (pct < 80) return { textClass: 'text-amber-500' };
  return { textClass: 'text-green-500' };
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
    if (row.late) issues.push({ label: `${row.late} Terlambat`, class: 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-100' });
    if (row.unscheduled) issues.push({ label: `${row.unscheduled} Luar Jadwal`, class: 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-100' });
    if (row.rejected) issues.push({ label: `${row.rejected} Ditolak`, class: 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-50 text-red-700 border border-red-100' });
    if (row.replacements) issues.push({ label: `${row.replacements} Ganti`, class: 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-orange-50 text-orange-700 border border-orange-100' });
    if (checkState === 'partial' || checkState === 'none') {
      issues.push({ label: `Cek ${checked}/${totalComponents}`, class: 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-100' });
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
      checkBarClass: checkState === 'full' ? 'bg-emerald-500' : checkState === 'partial' ? 'bg-amber-500' : 'bg-slate-300',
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

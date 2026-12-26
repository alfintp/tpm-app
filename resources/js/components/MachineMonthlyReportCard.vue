<template>
  <section class="panel" aria-labelledby="mmr-title">
    <div class="flex flex-col gap-3 border-b border-slate-200 p-3 sm:flex-row sm:items-end sm:justify-between">
      <div class="min-w-0">
        <h2 id="mmr-title" class="flex items-center gap-2 text-base font-bold text-slate-900">
          <CalendarDays class="size-5 shrink-0 text-brand-brown" aria-hidden="true" />
          Laporan Bulan {{ selectedMonthLabel }}
        </h2>
        <p class="text-sm text-slate-700">Ketuk kotak untuk menyaring daftar laporan.</p>
      </div>
      <div class="w-full sm:w-56">
        <label for="mmr-month" class="field-label mb-1">Bulan</label>
        <ClearableField select :show="selectedMonth !== currentMonth" label="Kembali ke bulan ini" @clear="selectedMonth = currentMonth">
          <select id="mmr-month" v-model="selectedMonth" class="field">
            <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
          </select>
        </ClearableField>
      </div>
    </div>

    <ul class="grid grid-cols-2 gap-2 border-b border-slate-200 p-3 sm:grid-cols-4 lg:grid-cols-8" aria-label="Ringkasan laporan bulan ini">
      <li v-for="box in statBoxes" :key="box.key">
        <button
          type="button"
          class="relative flex min-h-16 w-full flex-col items-start rounded-lg border p-2.5 text-left transition-colors hover:brightness-95"
          :class="[box.tone.box, statFilter === box.key && box.key !== 'replacements' ? box.tone.active : '']"
          :aria-pressed="box.key === 'replacements' ? undefined : statFilter === box.key"
          @click="openStat(box.key)"
        >
          <span class="pr-4 text-sm font-medium leading-tight" :class="box.tone.label">{{ box.label }}</span>
          <span class="mt-0.5 text-xl font-bold leading-none" :class="box.tone.value">{{ box.value }}</span>
          <Check v-if="statFilter === box.key && box.key !== 'replacements'" class="absolute right-2 top-2 size-4" :class="box.tone.label" aria-hidden="true" />
          <ChevronRight v-else-if="box.key === 'replacements'" class="absolute right-2 top-2 size-4" :class="box.tone.label" aria-hidden="true" />
        </button>
      </li>
    </ul>

    <ReportStatModal
      :show="statModal.show"
      :title="statModal.title"
      :mode="statModal.mode"
      :records="statModal.records"
      :replacements="statModal.replacements"
      @close="statModal.show = false"
    />

    <div v-if="statFilter !== 'total'" class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-3 py-1.5">
      <p class="text-sm text-slate-700">Filter aktif: <span class="font-bold text-slate-900">{{ activeFilterLabel }}</span> ({{ filteredRecords.length }} laporan)</p>
      <button type="button" class="btn btn-ghost px-3 underline" @click="statFilter = 'total'">Hapus filter</button>
    </div>

    <div v-if="filteredRecords.length === 0" class="px-4 py-10 text-center text-sm text-slate-600">
      <p class="font-semibold text-slate-800">Tidak ada laporan.</p>
      <p class="mt-1">Belum ada laporan maintenance untuk bulan ini{{ statFilter !== 'total' ? ' dengan filter tersebut' : '' }}.</p>
    </div>
    <StableHeight v-else :reset-key="`${filteredRecords.length}|${perPage}`">
      <MachineHistoryTab :records="paginatedRecords" :format-date-time="formatDateTime" />
    </StableHeight>
    <TablePagination
      v-if="filteredRecords.length > perPage"
      v-model="currentPage"
      :total="filteredRecords.length"
      :per-page="perPage"
    />
  </section>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import MachineHistoryTab from './MachineHistoryTab.vue';
import TablePagination from './TablePagination.vue';
import StableHeight from './StableHeight.vue';
import ReportStatModal from './ReportStatModal.vue';
import ClearableField from './ClearableField.vue';
import { CalendarDays, Check, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
  records: { type: Array, default: () => [] },
  formatDateTime: { type: Function, required: true },
});

const today = new Date();
const currentMonth = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;
const selectedMonth = ref(currentMonth);
const currentPage = ref(1);
const perPage = 2;
const statFilter = ref('total'); // 'total', 'approved', 'pending', 'rejected', 'onTime', 'late', 'unscheduled'
const statModal = ref({ show: false, title: '', mode: 'records', records: [], replacements: [] });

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

const monthRecords = computed(() => {
  return props.records
    .filter(r => r.maintenance_date && r.maintenance_date.startsWith(selectedMonth.value))
    .sort((a, b) => new Date(b.maintenance_date) - new Date(a.maintenance_date) || new Date(b.created_at) - new Date(a.created_at));
});

const filteredRecords = computed(() => {
  const list = monthRecords.value;
  const f = statFilter.value;
  if (f === 'total') return list;
  if (f === 'approved') return list.filter(r => getStatus(r) === 'approved');
  if (f === 'pending') return list.filter(r => getStatus(r) === 'pending');
  if (f === 'rejected') return list.filter(r => getStatus(r) === 'rejected');
  if (f === 'onTime') return list.filter(r => !r.is_late && !r.is_unscheduled);
  if (f === 'late') return list.filter(r => r.is_late && !r.is_unscheduled);
  if (f === 'unscheduled') return list.filter(r => r.is_unscheduled);
  return list;
});

const paginatedRecords = computed(() => {
  const start = (currentPage.value - 1) * perPage;
  return filteredRecords.value.slice(start, start + perPage);
});

watch([selectedMonth, statFilter], () => {
  currentPage.value = 1;
});

const stats = computed(() => {
  const list = monthRecords.value;
  const total = list.length;
  const approved = list.filter(r => getStatus(r) === 'approved').length;
  const pending  = list.filter(r => getStatus(r) === 'pending').length;
  const rejected = list.filter(r => getStatus(r) === 'rejected').length;
  const onTime   = list.filter(r => !r.is_late && !r.is_unscheduled).length;
  const late     = list.filter(r => r.is_late && !r.is_unscheduled).length;
  const unscheduled = list.filter(r => r.is_unscheduled).length;
  const replacements = list.reduce((sum, r) => sum + (r.actions ?? []).filter(a => a.action_type === 'replace').length, 0);
  return { total, approved, pending, rejected, onTime, late, unscheduled, replacements };
});

const getStatus = (record) => {
  if (record.latest_approval?.decision === 'rejected') return 'rejected';
  if (record.latest_approval?.decision === 'approved') return 'approved';
  return 'pending';
};

const replacementItems = computed(() => {
  const items = [];
  for (const record of monthRecords.value) {
    for (const action of record.actions ?? []) {
      if (action.action_type === 'replace') {
        items.push({
          date: record.maintenance_date,
          component: action.component?.name ?? '-',
          technician: record.technician?.full_name ?? '-',
          notes: record.notes ?? '',
        });
      }
    }
  }
  return items.sort((a, b) => new Date(b.date) - new Date(a.date));
});

// Warna 800 untuk teks di atas latar 50; kotak aktif ditandai cincin dan ikon centang, bukan hanya warna.
const tones = {
  slate:   { box: 'border-slate-300 bg-slate-50',     label: 'text-slate-700',   value: 'text-slate-900',   active: 'ring-2 ring-slate-600 ring-offset-1' },
  emerald: { box: 'border-emerald-200 bg-emerald-50', label: 'text-emerald-800', value: 'text-emerald-900', active: 'ring-2 ring-emerald-600 ring-offset-1' },
  amber:   { box: 'border-amber-200 bg-amber-50',     label: 'text-amber-800',   value: 'text-amber-900',   active: 'ring-2 ring-amber-600 ring-offset-1' },
  red:     { box: 'border-red-200 bg-red-50',         label: 'text-red-800',     value: 'text-red-900',     active: 'ring-2 ring-red-600 ring-offset-1' },
  rose:    { box: 'border-rose-200 bg-rose-50',       label: 'text-rose-800',    value: 'text-rose-900',    active: 'ring-2 ring-rose-600 ring-offset-1' },
  indigo:  { box: 'border-indigo-200 bg-indigo-50',   label: 'text-indigo-800',  value: 'text-indigo-900',  active: 'ring-2 ring-indigo-600 ring-offset-1' },
  orange:  { box: 'border-orange-200 bg-orange-50',   label: 'text-orange-800',  value: 'text-orange-900',  active: 'ring-2 ring-orange-600 ring-offset-1' },
};

const statBoxes = computed(() => [
  { key: 'total', label: 'Total', value: stats.value.total, tone: tones.slate },
  { key: 'approved', label: 'Disetujui', value: stats.value.approved, tone: tones.emerald },
  { key: 'pending', label: 'Menunggu', value: stats.value.pending, tone: tones.amber },
  { key: 'rejected', label: 'Ditolak', value: stats.value.rejected, tone: tones.red },
  { key: 'onTime', label: 'Tepat Waktu', value: stats.value.onTime, tone: tones.emerald },
  { key: 'late', label: 'Terlambat', value: stats.value.late, tone: tones.rose },
  { key: 'unscheduled', label: 'Luar Jadwal', value: stats.value.unscheduled, tone: tones.indigo },
  { key: 'replacements', label: 'Ganti Komponen', value: stats.value.replacements, tone: tones.orange },
]);

const recordToModal = (record, statusOverride) => ({
  maintenance_date: record.maintenance_date,
  technician_name: record.technician?.full_name ?? '-',
  notes: record.notes ?? '',
  status: statusOverride ?? getStatus(record),
  is_late: record.is_late,
  is_unscheduled: record.is_unscheduled,
});

const openStat = (key) => {
  if (key === 'replacements') {
    statModal.value = {
      show: true,
      title: `Ganti Komponen - ${selectedMonthLabel.value}`,
      mode: 'replacements',
      records: [],
      replacements: replacementItems.value,
    };
    return;
  }
  statFilter.value = key;
};

const activeFilterLabel = computed(() => {
  const box = statBoxes.value.find(b => b.key === statFilter.value);
  return box ? box.label : 'Semua';
});
</script>

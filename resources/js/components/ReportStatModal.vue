<template>
  <Teleport to="body">
    <ModalShell v-if="show" :title="title" size="xl" @close="emit('close')">
      <DataTable
        v-if="mode === 'records'"
        :columns="recordColumns"
        :rows="records"
        empty-title="Tidak ada data"
        empty-subtext="Belum ada laporan yang cocok dengan kotak yang dipilih."
        min-width="min-w-[680px]"
        mobile-cards
        :paginate="false"
      >
        <template #cell-machine_name="{ row }">
          <span class="text-sm font-semibold text-slate-900">{{ row.machine_name ?? '-' }}</span>
        </template>
        <template #cell-maintenance_date="{ row }">
          <span class="whitespace-nowrap text-sm text-slate-900">{{ formatDate(row.maintenance_date) }}</span>
        </template>
        <template #cell-technician_name="{ row }">
          <span class="text-sm text-slate-800">{{ row.technician_name ?? '-' }}</span>
        </template>
        <template #cell-status="{ row }">
          <span class="badge" :class="statusClass(row)">{{ statusLabel(row) }}</span>
        </template>
        <template #cell-notes="{ row }">
          <span class="text-sm text-slate-700">{{ row.notes || '-' }}</span>
        </template>
      </DataTable>

      <DataTable
        v-else-if="mode === 'replacements'"
        :columns="replacementColumns"
        :rows="replacements"
        empty-title="Tidak ada penggantian komponen"
        empty-subtext="Belum ada komponen yang diganti pada periode ini."
        min-width="min-w-[680px]"
        mobile-cards
        :paginate="false"
      >
        <template #cell-machine_name="{ row }">
          <span class="text-sm font-semibold text-slate-900">{{ row.machine_name ?? '-' }}</span>
        </template>
        <template #cell-date="{ row }">
          <span class="whitespace-nowrap text-sm text-slate-900">{{ formatDate(row.date) }}</span>
        </template>
        <template #cell-component="{ row }">
          <span class="text-sm font-semibold text-slate-800">{{ row.component ?? '-' }}</span>
        </template>
        <template #cell-technician="{ row }">
          <span class="text-sm text-slate-800">{{ row.technician ?? '-' }}</span>
        </template>
        <template #cell-notes="{ row }">
          <span class="text-sm text-slate-700">{{ row.notes || '-' }}</span>
        </template>
      </DataTable>

      <template #footer>
        <button type="button" class="btn btn-secondary" @click="emit('close')">Tutup</button>
      </template>
    </ModalShell>
  </Teleport>
</template>

<script setup>
import { computed } from 'vue';
import ModalShell from './ModalShell.vue';
import DataTable from './DataTable.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, default: '' },
  mode: { type: String, default: 'records' }, // 'records' | 'replacements'
  records: { type: Array, default: () => [] },
  replacements: { type: Array, default: () => [] },
  showMachine: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const recordColumns = computed(() => [
  { key: 'machine_name', label: 'Mesin', show: props.showMachine },
  { key: 'maintenance_date', label: 'Tanggal' },
  { key: 'technician_name', label: 'Teknisi' },
  { key: 'status', label: 'Status' },
  { key: 'notes', label: 'Catatan', cardFull: true },
]);

const replacementColumns = computed(() => [
  { key: 'machine_name', label: 'Mesin', show: props.showMachine },
  { key: 'date', label: 'Tanggal' },
  { key: 'component', label: 'Komponen' },
  { key: 'technician', label: 'Teknisi' },
  { key: 'notes', label: 'Catatan', cardFull: true },
]);

const formatDate = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const statusLabel = (record) => {
  if (record.status === 'no_report') return 'Belum Ada Laporan';
  if (record.status === 'approved') return 'Disetujui';
  if (record.status === 'rejected') return 'Ditolak';
  if (record.status === 'pending') return 'Menunggu';
  if (record.is_unscheduled) return 'Luar Jadwal';
  if (record.is_late) return 'Terlambat';
  return 'Tepat Waktu';
};

const statusClass = (record) => {
  if (record.status === 'no_report') return 'badge-slate';
  if (record.status === 'approved') return 'badge-green';
  if (record.status === 'rejected') return 'badge-red';
  if (record.status === 'pending') return 'badge-amber';
  if (record.is_unscheduled) return 'border-blue-200 bg-blue-50 text-blue-800';
  if (record.is_late) return 'border-rose-200 bg-rose-50 text-rose-800';
  return 'badge-green';
};
</script>

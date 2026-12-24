<template>
  <ModalShell
    size="xl"
    title="Riwayat Pemakaian"
    :subtitle="`${stock?.name ?? ''} (${stock?.code ?? ''})`"
    @close="$emit('close')"
  >
    <DataTable
      :columns="columns"
      :rows="usages"
      :loading="loading"
      loading-text="Memuat riwayat pemakaian..."
      loading-subtext="Mengambil data dari server"
      empty-title="Belum ada riwayat pemakaian"
      empty-subtext="Pemakaian akan tercatat saat item ini dipakai untuk penggantian komponen."
      min-width="min-w-[640px]"
      mobile-cards
      :paginate="false"
    >
      <template #cell-used_at="{ row }">
        <span class="text-sm font-semibold text-slate-900">{{ formatDate(row.used_at) }}</span>
      </template>
      <template #cell-machine="{ row }">
        <span class="text-sm text-slate-800">{{ row.machine?.name ?? '-' }}</span>
      </template>
      <template #cell-component="{ row }">
        <span class="text-sm text-slate-800">{{ row.machine_component?.name ?? '-' }}</span>
      </template>
      <template #cell-quantity_used="{ row }">
        <span class="text-sm font-semibold text-red-700">{{ row.quantity_used }} {{ stock?.unit }}</span>
      </template>
      <template #cell-technician="{ row }">
        <span class="text-sm text-slate-800">{{ row.technician?.full_name ?? '-' }}</span>
      </template>
    </DataTable>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Tutup</button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import ModalShell from './ModalShell.vue';
import DataTable from './DataTable.vue';

const props = defineProps({
  stock: { type: Object, default: null },
});

defineEmits(['close']);

const usages = ref([]);
const loading = ref(true);

const columns = [
  { key: 'used_at', label: 'Tanggal' },
  { key: 'machine', label: 'Mesin' },
  { key: 'component', label: 'Komponen' },
  { key: 'quantity_used', label: 'Jumlah', align: 'right' },
  { key: 'technician', label: 'Teknisi' },
];

const formatDate = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

onMounted(async () => {
  try {
    const res = await axios.get(`/api/stocks/${props.stock.id}/usages`);
    usages.value = res.data.usages;
  } catch (e) {
    console.error('Failed to load usage history:', e);
  } finally {
    loading.value = false;
  }
});
</script>

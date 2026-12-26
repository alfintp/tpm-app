<template>
  <div class="space-y-3">
    <ul class="flex flex-wrap items-center gap-2" aria-label="Ringkasan pengajuan saya">
      <li class="badge badge-amber">{{ pendingCount }} menunggu</li>
      <li class="badge badge-green">{{ approvedCount }} disetujui</li>
      <li class="badge badge-red">{{ rejectedCount }} ditolak</li>
      <li v-if="expiredCount" class="badge badge-slate">{{ expiredCount }} kedaluwarsa</li>
    </ul>

    <DataTable
      :columns="columns"
      :rows="items"
      :loading="loading"
      loading-text="Memuat pengajuan Anda..."
      loading-subtext="Mengambil data dari server"
      empty-title="Belum ada pengajuan buka kunci"
      empty-subtext="Ajukan dari halaman detail mesin saat laporan terkunci."
      min-width="min-w-[720px]"
      mobile-cards
      dense
      :paginate="false"
      row-key="unlock_request_id"
    >
      <template #cell-name="{ row }">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
          <button type="button" class="whitespace-normal break-words text-left text-base font-semibold text-slate-900 hover:text-brand-gradation hover:underline" @click.stop="$emit('go-to-machine', row.id)">{{ row.name }}</button>
          <span v-if="row.period_date || row.unlock_requested_period" class="badge badge-slate">Jadwal {{ row.period_date ? periodLabel(row.period_date) : row.unlock_requested_period }}</span>
        </div>
      </template>

      <template #cell-unlock_reason="{ row }">
        <p class="line-clamp-2 whitespace-normal break-words text-sm text-slate-900" :title="row.unlock_reason">{{ row.unlock_reason }}</p>
      </template>

      <template #cell-last_unlock_request_at="{ row }">
        <p class="text-sm text-slate-900">{{ formatDateTime(row.last_unlock_request_at) }}</p>
      </template>

      <template #cell-unlock_status="{ row }">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
          <span class="badge" :class="statusBadge(row.unlock_status)">{{ row.unlock_status_label }}</span>
          <span v-if="row.unlock_approved_at" class="text-sm text-slate-700">{{ row.approver_name }}</span>
        </div>
        <p v-if="row.unlock_approval_notes && row.unlock_status === 'rejected'" class="mt-0.5 whitespace-normal break-words text-sm font-medium text-red-800">{{ row.unlock_approval_notes }}</p>
      </template>
    </DataTable>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import DataTable from './DataTable.vue';

const props = defineProps({
  items: { type: Array, default: () => [] },
  loading: Boolean,
  formatDateTime: Function,
});

defineEmits(['refresh', 'go-to-machine']);

const columns = [
  { key: 'name', label: 'Mesin', cellClass: 'whitespace-normal' },
  { key: 'unlock_reason', label: 'Alasan', width: 'w-72', cellClass: 'whitespace-normal', cardFull: true },
  { key: 'last_unlock_request_at', label: 'Diajukan', width: 'w-40', cellClass: 'whitespace-normal' },
  { key: 'unlock_status', label: 'Status', width: 'w-56', cellClass: 'whitespace-normal' },
];

const statusBadge = (s) => ({ pending: 'badge-amber', approved: 'badge-green', rejected: 'badge-red', expired: 'badge-slate' }[s] ?? 'badge-slate');

const pendingCount  = computed(() => props.items.filter(i => i.unlock_status === 'pending').length);
const approvedCount = computed(() => props.items.filter(i => i.unlock_status === 'approved').length);
const rejectedCount = computed(() => props.items.filter(i => i.unlock_status === 'rejected').length);
const expiredCount = computed(() => props.items.filter(i => i.unlock_status === 'expired').length);
const periodLabel = (d) => new Date(d + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
</script>

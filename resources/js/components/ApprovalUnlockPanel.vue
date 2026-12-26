<template>
  <div class="space-y-3">
    <ul class="flex flex-wrap items-center gap-2" aria-label="Ringkasan pengajuan">
      <li class="badge badge-amber">{{ pendingCount }} menunggu</li>
      <li class="badge badge-green">{{ approvedCount }} disetujui</li>
      <li class="badge badge-red">{{ rejectedCount }} ditolak</li>
      <li v-if="expiredCount" class="badge badge-slate">{{ expiredCount }} kedaluwarsa</li>
    </ul>

    <DataTable
      :columns="columns"
      :rows="paginatedItems"
      :loading="loading"
      loading-text="Memuat pengajuan buka kunci..."
      loading-subtext="Mengambil data dari server"
      empty-title="Belum ada pengajuan buka kunci"
      empty-subtext="Pengajuan dari teknisi akan muncul di sini."
      min-width="min-w-[820px]"
      mobile-cards
      dense
      :paginate="false"
      stable-height
      row-key="unlock_request_id"
      :reset-key="`${items.length}|${perPage}`"
      actions-width="w-48"
    >
      <template #cell-name="{ row }">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
          <button type="button" class="whitespace-normal break-words text-left text-base font-semibold text-slate-900 hover:text-brand-gradation hover:underline" @click.stop="$emit('go-to-machine', row.id)">{{ row.name }}</button>
          <span v-if="row.period_date || row.unlock_requested_period" class="badge badge-slate">Jadwal {{ row.period_date ? periodLabel(row.period_date) : row.unlock_requested_period }}</span>
        </div>
      </template>

      <template #cell-requester_name="{ row }">
        <p class="text-sm text-slate-900">{{ row.requester_name }}</p>
      </template>

      <template #cell-unlock_reason="{ row }">
        <p class="line-clamp-2 whitespace-normal break-words text-sm text-slate-900" :title="row.unlock_reason">{{ row.unlock_reason }}</p>
      </template>

      <template #cell-last_unlock_request_at="{ row }">
        <p class="text-sm text-slate-900">{{ formatDateTime(row.last_unlock_request_at) }}</p>
      </template>

      <template #cell-unlock_status="{ row }">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5" :title="row.unlock_approval_notes || undefined">
          <span class="badge" :class="statusBadge(row.unlock_status)">{{ row.unlock_status_label }}</span>
          <span v-if="row.unlock_approved_at && row.unlock_status !== 'pending'" class="text-sm text-slate-700">{{ row.approver_name }}</span>
        </div>
      </template>

      <template #actions="{ row }">
        <div v-if="row.unlock_status === 'pending'" class="flex flex-wrap items-center gap-1.5 @3xl:justify-end">
          <button type="button" class="btn btn-success btn-sm w-24" :disabled="processingId === row.id" @click.stop="openModal(row, 'approved')">
            <Check aria-hidden="true" /> Setujui
          </button>
          <button type="button" class="btn btn-danger btn-sm w-24" :disabled="processingId === row.id" @click.stop="openModal(row, 'rejected')">
            <X aria-hidden="true" /> Tolak
          </button>
        </div>
      </template>
    </DataTable>

    <TablePagination
      v-if="!loading && items.length > 0"
      :model-value="currentPage"
      :per-page="perPage"
      :total="items.length"
      :show-per-page-selector="true"
      @update:model-value="$emit('update:currentPage', $event)"
      @update:per-page="$emit('update:perPage', $event)"
    />

    <!-- Konfirmasi keputusan -->
    <ModalShell
      v-if="modal.show"
      :title="modal.decision === 'approved' ? 'Setujui pengajuan buka kunci' : 'Tolak pengajuan buka kunci'"
      :subtitle="modal.item?.name"
      size="sm"
      as-form
      @close="closeModal"
      @submit="confirmAction"
    >
      <p v-if="modal.item" class="text-sm text-slate-900"><span class="font-semibold">{{ modal.item.requester_name }}</span>: {{ modal.item.unlock_reason }}</p>

      <div class="mt-4">
        <label :for="noteId" class="field-label">{{ modal.decision === 'approved' ? 'Catatan (opsional)' : 'Alasan penolakan (wajib)' }}</label>
        <textarea
          :id="noteId"
          v-model="modal.notes"
          rows="3"
          class="field resize-none"
          :class="modal.decision === 'rejected' && !modal.notes.trim() ? 'border-red-700' : ''"
          :aria-invalid="modal.decision === 'rejected' && !modal.notes.trim()"
          :placeholder="modal.decision === 'approved' ? 'Tambahkan catatan jika perlu' : 'Tuliskan alasan penolakan'"
        ></textarea>
        <p v-if="modal.decision === 'rejected' && !modal.notes.trim()" class="mt-1 text-sm font-medium text-red-700" role="alert">Alasan penolakan wajib diisi.</p>
      </div>

      <template #footer>
        <button type="button" class="btn btn-secondary px-4" @click="closeModal">Batal</button>
        <button type="submit" class="btn px-4" :class="modal.decision === 'approved' ? 'btn-success' : 'btn-danger'" :disabled="modal.decision === 'rejected' && !modal.notes.trim()">
          {{ modal.decision === 'approved' ? 'Setujui' : 'Tolak' }}
        </button>
      </template>
    </ModalShell>
  </div>
</template>

<script setup>
import { ref, computed, useId } from 'vue';
import { Check, X } from 'lucide-vue-next';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import TablePagination from './TablePagination.vue';
import DataTable from './DataTable.vue';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  items: { type: Array, default: () => [] },
  loading: Boolean,
  formatDateTime: Function,
  currentPage: { type: Number, default: 1 },
  perPage: { type: Number, default: 10 },
});

const emit = defineEmits(['refresh', 'go-to-machine', 'update:currentPage', 'update:perPage']);

const noteId = `unlock-note-${useId()}`;
const processingId = ref(null);
const modal = ref({ show: false, item: null, decision: 'approved', notes: '' });

// Mesin menyerap sisa lebar; kolom lain lebar tetap.
const columns = [
  { key: 'name', label: 'Mesin', cellClass: 'whitespace-normal' },
  { key: 'requester_name', label: 'Pemohon', width: 'w-36', cellClass: 'whitespace-normal' },
  { key: 'unlock_reason', label: 'Alasan', width: 'w-64', cellClass: 'whitespace-normal', cardFull: true },
  { key: 'last_unlock_request_at', label: 'Diajukan', width: 'w-40', cellClass: 'whitespace-normal' },
  { key: 'unlock_status', label: 'Status', width: 'w-44', cellClass: 'whitespace-normal' },
];

const paginatedItems = computed(() => {
  const start = (props.currentPage - 1) * props.perPage;
  return props.items.slice(start, start + props.perPage);
});

const pendingCount  = computed(() => props.items.filter(i => i.unlock_status === 'pending').length);
const approvedCount = computed(() => props.items.filter(i => i.unlock_status === 'approved').length);
const rejectedCount = computed(() => props.items.filter(i => i.unlock_status === 'rejected').length);

const statusBadge = (s) => ({ pending: 'badge-amber', approved: 'badge-green', rejected: 'badge-red', expired: 'badge-slate' }[s] ?? 'badge-slate');
const expiredCount = computed(() => props.items.filter(i => i.unlock_status === 'expired').length);
const periodLabel = (d) => new Date(d + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

const initials = (name) => {
  if (!name) return '?';
  return name.split(' ').slice(0, 2).map(n => n[0]?.toUpperCase()).join('');
};

const openModal = (item, decision) => {
  modal.value = { show: true, item, decision, notes: '' };
};

const closeModal = () => {
  modal.value = { show: false, item: null, decision: 'approved', notes: '' };
};

const confirmAction = async () => {
  const { item, decision, notes } = modal.value;
  if (decision === 'rejected' && !notes.trim()) return;
  processingId.value = item.id;
  closeModal();
  try {
    const response = await axios.post(`/api/machines/${item.id}/approve-unlock`, {
      decision: decision,
      request_id: item.unlock_request_id,
      notes: notes.trim() || null
    });
    await showAlert('success', 'Berhasil', response.data.message);
    emit('refresh');
  } catch (error) {
    const msg = error.response?.data?.message || 'Terjadi kesalahan saat memproses pengajuan.';
    const detail = error.response?.data?.errors?.notes?.[0];
    showAlert('error', 'Gagal', detail || msg);
  } finally {
    processingId.value = null;
  }
};
</script>

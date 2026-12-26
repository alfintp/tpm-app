<template>
  <ModalShell v-if="show" title="Catatan approval" :subtitle="`Mesin: ${item?.machine_name ?? '-'}`" size="md" @close="$emit('close')">
    <div v-if="!item?.approvals?.length" class="rounded-md border border-dashed border-slate-500 px-4 py-8 text-center">
      <p class="font-medium text-slate-900">Belum ada catatan approval</p>
      <p class="mt-1 text-sm text-slate-700">Catatan muncul setelah approver menyetujui atau meminta revisi laporan ini.</p>
    </div>
    <ol v-else class="space-y-3">
      <li v-for="(approval, idx) in item.approvals" :key="idx" class="rounded-md border border-slate-300 p-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="badge badge-slate">Tahap {{ approval.step_order }}</span>
            <span class="badge" :class="approval.decision === 'approved' ? 'badge-green' : approval.decision === 'revision' ? 'badge-blue' : 'badge-red'">
              {{ approval.decision === 'approved' ? 'Disetujui' : approval.decision === 'revision' ? 'Revisi' : 'Ditolak' }}
            </span>
            <span v-if="approval.decision === 'revision' && approval.resolved_at" class="badge badge-slate">Sudah direvisi</span>
          </div>
          <span class="text-sm text-slate-700">{{ formatDateTime(approval.decided_at) }}</span>
        </div>
        <p class="mt-2 text-base font-semibold text-slate-900">{{ approval.approver ?? '-' }}</p>
        <p class="mt-1 text-sm" :class="approval.notes ? 'text-slate-900' : 'italic text-slate-700'">
          {{ approval.notes || 'Tidak ada catatan' }}
        </p>
      </li>
    </ol>
    <template #footer>
      <button type="button" class="btn btn-secondary px-4" @click="$emit('close')">Tutup</button>
    </template>
  </ModalShell>
</template>

<script setup>
import ModalShell from './ModalShell.vue';

defineProps({
  show: { type: Boolean, required: true },
  item: { type: Object, default: null },
});

defineEmits(['close']);

const formatDateTime = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleString('id-ID', {
    day: 'numeric', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  });
};
</script>

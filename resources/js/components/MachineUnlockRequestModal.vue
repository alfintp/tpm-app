<template>
  <ModalShell
    v-if="show"
    title="Pengajuan buka kunci"
    :subtitle="requestedPeriod ? `${machine?.name ?? ''}, jadwal ${requestedPeriod}` : machine?.name"
    size="md"
    as-form
    @close="handleClose"
    @submit="submitRequest"
  >
    <div class="space-y-4">
      <div class="flex gap-3 rounded-md border border-amber-300 bg-amber-50 p-3">
        <Lock class="mt-0.5 size-5 shrink-0 text-amber-800" aria-hidden="true" />
        <div>
          <p class="text-sm font-semibold text-amber-900">Jadwal ini terkunci</p>
          <p class="mt-0.5 text-sm text-amber-900">
            Pengajuan hanya membuka jadwal ini. Berlaku sampai akhir bulan jadwal, dan laporan dihitung terlambat.
            Pengajuan yang belum diputuskan sampai akhir bulan kedaluwarsa sendiri.
          </p>
        </div>
      </div>

      <div>
        <label :for="reasonId" class="field-label">Alasan pengajuan</label>
        <textarea
          :id="reasonId"
          v-model="reason"
          rows="4"
          class="field resize-none"
          placeholder="Contoh: sparepart baru datang hari ini sehingga perbaikan baru selesai"
          :disabled="loading"
        ></textarea>
        <p class="field-hint">Alasan akan ditinjau oleh Factory Manager atau Admin.</p>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary px-4" :disabled="loading" @click="handleClose">Batal</button>
      <button type="submit" class="btn btn-primary px-4" :disabled="loading || !reason.trim()">
        <Loader2 v-if="loading" class="animate-spin" aria-hidden="true" />
        <Send v-else aria-hidden="true" />
        {{ loading ? 'Mengirim...' : 'Kirim pengajuan' }}
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, useId } from 'vue';
import { Lock, Send, Loader2 } from 'lucide-vue-next';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  show: Boolean,
  machine: Object,
  requestedPeriod: String,
  periodDate: String, // Y-m-d, jadwal yang ingin dibuka
});

const emit = defineEmits(['close', 'submitted']);

const reasonId = `unlock-reason-${useId()}`;
const reason = ref('');
const loading = ref(false);

const handleClose = () => {
  if (loading.value) return;
  reason.value = '';
  emit('close');
};

const submitRequest = async () => {
  if (!reason.value.trim() || !props.machine?.id || !props.periodDate) return;

  loading.value = true;
  try {
    const response = await axios.post(`/api/machines/${props.machine.id}/request-unlock`, {
      reason: reason.value.trim(),
      period_date: props.periodDate,
      requested_period: props.requestedPeriod
    });

    await showAlert('success', 'Berhasil', response.data.message);
    emit('submitted', response.data.machine);
    handleClose();
  } catch (error) {
    showAlert('error', 'Gagal', error.response?.data?.message || 'Gagal mengirim pengajuan.');
  } finally {
    loading.value = false;
  }
};
</script>

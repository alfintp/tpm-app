<template>
  <div v-if="show" class="relative z-60">
    <ModalShell
      :title="decision === 'approved' ? 'Setujui laporan' : 'Tolak laporan'"
      :subtitle="item?.machine_name"
      size="sm"
      as-form
      @close="$emit('close')"
      @submit="handleSubmit"
    >
      <p class="text-sm text-slate-700">
        Anda akan {{ decision === 'approved' ? 'menyetujui' : 'menolak' }} laporan mesin
        <span class="font-semibold text-slate-900">{{ item?.machine_name }}</span>.
      </p>

      <div class="mt-4">
        <label :for="noteId" class="field-label">
          Catatan {{ decision === 'rejected' ? '(wajib)' : '(opsional)' }}
        </label>
        <textarea
          :id="noteId"
          v-model="notes"
          rows="4"
          class="field resize-none"
          :class="invalid ? 'border-red-700' : ''"
          :aria-invalid="invalid"
          :aria-describedby="invalid ? `${noteId}-error` : undefined"
          :placeholder="decision === 'rejected' ? 'Tuliskan alasan penolakan' : 'Tambahkan catatan jika perlu'"
        ></textarea>
        <p v-if="invalid" :id="`${noteId}-error`" class="mt-1 text-sm font-medium text-red-700" role="alert">
          Alasan penolakan wajib diisi agar teknisi tahu apa yang perlu diperbaiki.
        </p>
      </div>

      <template #footer>
        <button type="button" class="btn btn-secondary px-4" @click="$emit('close')">Batal</button>
        <button type="submit" class="btn px-4" :class="decision === 'approved' ? 'btn-success' : 'btn-danger'" :disabled="loading">
          <Loader2 v-if="loading" class="animate-spin" aria-hidden="true" />
          {{ loading ? 'Menyimpan...' : (decision === 'approved' ? 'Setujui' : 'Tolak') }}
        </button>
      </template>
    </ModalShell>
  </div>
</template>

<script setup>
import { computed, ref, useId, watch } from 'vue';
import { Loader2 } from 'lucide-vue-next';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  show:     { type: Boolean, required: true },
  item:     { type: Object,  default: null },
  decision: { type: String,  default: 'approved' },
  loading:  { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'submit']);

const noteId = `decide-note-${useId()}`;
const notes = ref('');
const showError = ref(false);
const invalid = computed(() => props.decision === 'rejected' && showError.value && !notes.value.trim());

watch(() => props.show, (val) => {
  if (val) {
    notes.value = '';
    showError.value = false;
  }
});

const handleSubmit = () => {
  if (props.decision === 'rejected' && !notes.value.trim()) {
    showError.value = true;
    return;
  }
  emit('submit', notes.value.trim());
};
</script>

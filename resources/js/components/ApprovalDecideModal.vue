<template>
  <div v-if="show" class="relative z-60">
    <ModalShell
      :title="isRevision ? 'Revisi laporan' : 'Setujui laporan'"
      :subtitle="item?.machine_name"
      size="md"
      as-form
      @close="$emit('close')"
      @submit="handleSubmit"
    >
      <p v-if="!isRevision" class="text-sm text-slate-700">
        Anda menyetujui laporan mesin
        <span class="font-semibold text-slate-900">{{ item?.machine_name }}</span>.
      </p>
      <p v-else class="text-sm text-slate-700">
        Laporan dikembalikan ke <span class="font-semibold text-slate-900">{{ item?.technician_name ?? 'pelapor' }}</span>.
        Tahap yang sudah menyetujui tetap berlaku. Setelah direvisi, laporan kembali ke tahap Anda.
        Revisi bisa dikerjakan sampai akhir bulan jadwal.
      </p>

      <div class="mt-4">
        <label :for="noteId" class="field-label">
          {{ isRevision ? 'Apa yang perlu diperbaiki (wajib)' : 'Catatan (opsional)' }}
        </label>
        <textarea
          :id="noteId"
          v-model="notes"
          rows="4"
          class="field resize-none"
          :class="invalid ? 'border-red-700' : ''"
          :aria-invalid="invalid"
          :aria-describedby="invalid ? `${noteId}-error` : undefined"
          :placeholder="isRevision ? 'Contoh: kondisi bearing belum sesuai foto, cek ulang dan isi ulang nilainya' : 'Tambahkan catatan jika perlu'"
        ></textarea>
        <p v-if="invalid" :id="`${noteId}-error`" class="mt-1 text-sm font-medium text-red-700" role="alert">
          Tulis bagian yang perlu diperbaiki, minimal 3 karakter.
        </p>
      </div>

      <fieldset v-if="isRevision && components.length" class="mt-4">
        <legend class="field-label">Tandai komponen (opsional)</legend>
        <p class="field-hint mb-2">Hanya penanda untuk pelapor. Semua komponen tetap bisa diubah saat revisi.</p>
        <ul class="max-h-48 divide-y divide-slate-200 overflow-y-auto rounded-md border border-slate-300">
          <li v-for="c in components" :key="c.component_id">
            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 px-3 py-2 text-sm text-slate-900 hover:bg-slate-50">
              <input v-model="flagged" type="checkbox" :value="c.component_id" class="size-4 shrink-0 accent-brand-gradation" />
              <span class="min-w-0 break-words">{{ c.component_name }}</span>
            </label>
          </li>
        </ul>
      </fieldset>

      <template #footer>
        <button type="button" class="btn btn-secondary px-4" @click="$emit('close')">Batal</button>
        <button type="submit" class="btn px-4" :class="isRevision ? 'btn-warning' : 'btn-success'" :disabled="loading">
          <Loader2 v-if="loading" class="animate-spin" aria-hidden="true" />
          {{ loading ? 'Menyimpan...' : (isRevision ? 'Kembalikan ke teknisi' : 'Setujui') }}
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
const flagged = ref([]);
const showError = ref(false);
const isRevision = computed(() => props.decision === 'revision');
const invalid = computed(() => isRevision.value && showError.value && notes.value.trim().length < 3);

// Komponen unik dari laporan, urut seperti di laporan.
const components = computed(() => {
  const seen = new Set();
  return (props.item?.actions ?? []).filter(a => {
    if (!a.component_id || seen.has(a.component_id)) return false;
    seen.add(a.component_id);
    return true;
  });
});

watch(() => props.show, (val) => {
  if (val) {
    notes.value = '';
    flagged.value = [];
    showError.value = false;
  }
});

const handleSubmit = () => {
  if (isRevision.value && notes.value.trim().length < 3) {
    showError.value = true;
    return;
  }
  emit('submit', { notes: notes.value.trim(), flagged: isRevision.value ? flagged.value : [] });
};
</script>

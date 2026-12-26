<template>
  <div class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <h3 class="text-base font-semibold text-slate-900">Alur TPM</h3>
        <p class="mt-1 max-w-prose text-sm text-slate-700">
          Satu alur untuk semua pembuat laporan. Laporan yang sudah dikirim tetap memakai alur saat laporan itu dikirim.
        </p>
      </div>
      <button v-if="!flowEditMode" type="button" class="btn btn-secondary px-4" @click="$emit('edit')">
        <Pencil aria-hidden="true" /> Edit alur
      </button>
    </div>

    <div v-if="flowSteps.length === 0" class="rounded-md border border-dashed border-slate-500 px-4 py-8 text-center">
      <p class="font-medium text-slate-900">Belum ada tahap approval</p>
      <p v-if="!flowEditMode" class="mt-1 text-sm text-slate-700">Klik Edit alur untuk menambahkan tahap pertama.</p>
      <button v-if="flowEditMode" type="button" class="btn btn-primary mt-3 px-4" @click="$emit('addStep')">
        <Plus aria-hidden="true" /> Tambah tahap approval
      </button>
    </div>

    <div v-else class="space-y-2">
      <ol class="space-y-2">
        <li v-for="(step, index) in flowSteps" :key="index" class="flex items-end gap-3 rounded-md border border-slate-300 bg-slate-50 p-3">
          <span class="mb-1.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-700 text-sm font-bold text-white">{{ index + 1 }}</span>
          <div class="min-w-0 flex-1">
            <label :for="`flow-step-${index}`" class="field-label">Role approver tahap {{ index + 1 }}</label>
            <select :id="`flow-step-${index}`" :value="step.role" :disabled="!flowEditMode" class="field"
              @change="$emit('updateStepRole', { index, value: $event.target.value })">
              <option value="" disabled>Pilih role approver</option>
              <option v-for="r in approvableRoles" :key="r.name" :value="r.name">{{ r.display_name || r.name }}</option>
            </select>
          </div>
          <button v-if="flowEditMode && flowSteps.length > 1" type="button" class="btn btn-icon btn-icon-danger shrink-0" :aria-label="`Hapus tahap ${index + 1}`" :title="`Hapus tahap ${index + 1}`" @click="$emit('removeStep', index)">
            <Trash2 aria-hidden="true" />
          </button>
        </li>
      </ol>

      <button v-if="flowEditMode && flowSteps.length < 10" type="button" class="btn btn-secondary w-full border-dashed" @click="$emit('addStep')">
        <Plus aria-hidden="true" /> Tambah tahap approval
      </button>
    </div>

    <div v-if="flowEditMode" class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-3 sm:flex-row sm:items-center sm:justify-end">
      <p v-if="!isFlowConfigValid" class="text-sm text-red-700 sm:mr-auto" role="status">Pilih role approver di setiap tahap sebelum menyimpan.</p>
      <button type="button" class="btn btn-secondary px-4" @click="$emit('cancel')">Batal</button>
      <button type="button" class="btn btn-primary px-4" :disabled="savingFlowConfig || !isFlowConfigValid" @click="$emit('save')">
        <Loader2 v-if="savingFlowConfig" class="animate-spin" aria-hidden="true" />
        {{ savingFlowConfig ? 'Menyimpan...' : 'Simpan alur TPM' }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { Pencil, Plus, Trash2, Loader2 } from 'lucide-vue-next';

defineProps({
  flowEditMode: { type: Boolean, default: false },
  approvableRoles: { type: Array, default: () => [] },
  flowSteps: { type: Array, default: () => [] },
  isFlowConfigValid: { type: Boolean, default: false },
  savingFlowConfig: { type: Boolean, default: false },
});

defineEmits(['edit', 'cancel', 'save', 'addStep', 'removeStep', 'updateStepRole']);
</script>

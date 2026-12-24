<template>
  <div class="space-y-4">
    <div v-if="!flowEditMode" class="flex justify-end">
      <button type="button" class="btn btn-secondary px-4" @click="$emit('edit')">
        <Pencil aria-hidden="true" /> Edit alur
      </button>
    </div>

    <div class="grid gap-4 lg:grid-cols-[16rem_minmax(0,1fr)]">
      <!-- Pilih role pembuat laporan: pilihan (select) di HP/tablet, daftar tombol di laptop -->
      <div>
        <div class="lg:hidden">
          <label for="flow-reporter-role" class="field-label">Role pembuat laporan</label>
          <select id="flow-reporter-role" class="field" :value="activeReporterRole" @change="$emit('update:activeReporterRole', $event.target.value)">
            <option value="default">Default ({{ activeReporterRole === 'default' ? flowStepsForReporter.length + ' tahap' : 'semua role' }})</option>
            <option v-for="role in reporterRoles" :key="role.name" :value="role.name">{{ role.display_name || role.name }}</option>
          </select>
        </div>

        <div class="hidden lg:block">
          <p class="field-label">Role pembuat laporan</p>
          <ul class="space-y-1.5">
            <li>
              <button type="button" class="flex min-h-11 w-full items-center justify-between gap-2 rounded-md border px-3 py-2 text-left text-sm font-medium"
                :class="activeReporterRole === 'default' ? 'border-brand-brown bg-brand-brown text-white' : 'border-slate-300 bg-white text-slate-900 hover:bg-slate-50'"
                :aria-pressed="activeReporterRole === 'default'" @click="$emit('update:activeReporterRole', 'default')">
                <span>Default</span>
                <span v-if="activeReporterRole === 'default'" class="text-sm">{{ flowStepsForReporter.length }} tahap</span>
              </button>
            </li>
            <li v-for="role in reporterRoles" :key="role.name">
              <button type="button" class="flex min-h-11 w-full items-center justify-between gap-2 rounded-md border px-3 py-2 text-left text-sm font-medium"
                :class="activeReporterRole === role.name ? 'border-brand-brown bg-brand-brown text-white' : 'border-slate-300 bg-white text-slate-900 hover:bg-slate-50'"
                :aria-pressed="activeReporterRole === role.name" @click="$emit('update:activeReporterRole', role.name)">
                <span class="min-w-0 break-words">{{ role.display_name || role.name }}</span>
                <span v-if="activeReporterRole === role.name" class="shrink-0 text-sm">{{ hasCustomFlow ? 'Custom' : 'Default' }}</span>
              </button>
            </li>
          </ul>
        </div>
      </div>

      <!-- Tahap approval untuk role terpilih -->
      <div class="min-w-0 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-base font-semibold text-slate-900">
            Laporan dari <span class="capitalize">{{ activeReporterDisplayName }}</span>
          </h3>
          <span v-if="!isDefault && hasCustomFlow" class="badge badge-green">Custom</span>
        </div>

        <!-- Role memakai alur Default (belum dikustomisasi): tampil baca-saja -->
        <div v-if="!isDefault && !hasCustomFlow && flowStepsForReporter.length > 0" class="space-y-3">
          <div class="rounded-md border border-sky-300 bg-sky-50 p-3">
            <p class="text-sm font-semibold text-sky-900">Memakai alur Default.</p>
            <button v-if="!flowEditMode" type="button" class="btn btn-secondary mt-2 px-4" @click="$emit('customize')">Buat alur custom</button>
          </div>
          <ol class="space-y-2">
            <li v-for="(step, index) in flowStepsForReporter" :key="index" class="flex items-center gap-3 rounded-md border border-slate-300 bg-slate-50 p-3">
              <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-700 text-sm font-bold text-white">{{ index + 1 }}</span>
              <div class="min-w-0 flex-1">
                <label :for="`flow-ro-${index}`" class="field-label">Role approver</label>
                <select :id="`flow-ro-${index}`" :value="step.role" disabled class="field">
                  <option v-for="r in approvableRoles" :key="r.name" :value="r.name">{{ r.display_name || r.name }}</option>
                </select>
              </div>
            </li>
          </ol>
        </div>

        <!-- Belum ada tahap -->
        <div v-else-if="flowStepsForReporter.length === 0" class="rounded-md border border-dashed border-slate-500 px-4 py-8 text-center">
          <p class="font-medium text-slate-900">Belum ada alur approval untuk role ini</p>
                    <button v-if="flowEditMode" type="button" class="btn btn-primary mt-3 px-4" @click="$emit('initializeDefault')">
            <Plus aria-hidden="true" /> Buat alur baru
          </button>
                  </div>

        <!-- Daftar tahap (bisa diedit) -->
        <div v-else class="space-y-2">
          <ol class="space-y-2">
            <li v-for="(step, index) in flowStepsForReporter" :key="index" class="flex items-end gap-3 rounded-md border border-slate-300 bg-slate-50 p-3">
              <span class="mb-1.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-700 text-sm font-bold text-white">{{ index + 1 }}</span>
              <div class="min-w-0 flex-1">
                <label :for="`flow-step-${index}`" class="field-label">Role approver tahap {{ index + 1 }}</label>
                <select :id="`flow-step-${index}`" :value="step.role" :disabled="!flowEditMode" class="field"
                  @change="$emit('updateStepRole', { index, value: $event.target.value })">
                  <option value="" disabled>Pilih role approver</option>
                  <option v-for="r in approvableRoles" :key="r.name" :value="r.name">{{ r.display_name || r.name }}</option>
                </select>
              </div>
              <button v-if="flowEditMode" type="button" class="btn btn-icon btn-icon-danger shrink-0" :aria-label="`Hapus tahap ${index + 1}`" :title="`Hapus tahap ${index + 1}`" @click="$emit('removeStep', index)">
                <Trash2 aria-hidden="true" />
              </button>
            </li>
          </ol>

          <button v-if="flowEditMode && flowStepsForReporter.length < 10" type="button" class="btn btn-secondary w-full border-dashed" @click="$emit('addStep')">
            <Plus aria-hidden="true" /> Tambah tahap approval
          </button>
                  </div>

        <div v-if="flowEditMode && !isDefault && hasCustomFlow">
          <button type="button" class="btn btn-secondary px-4 text-red-700" @click="$emit('resetToDefault')">
            <RotateCcw aria-hidden="true" /> Kembalikan ke alur Default
          </button>
        </div>

        <!-- Simpan / batal -->
        <div v-if="flowEditMode" class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-3 sm:flex-row sm:items-center sm:justify-end">
          <p v-if="!isFlowConfigValid" class="text-sm text-red-700 sm:mr-auto" role="status">Pilih role approver di setiap tahap sebelum menyimpan.</p>
          <button type="button" class="btn btn-secondary px-4" @click="$emit('cancel')">Batal</button>
          <button type="button" class="btn btn-primary px-4" :disabled="savingFlowConfig || !isFlowConfigValid" @click="$emit('save')">
            <Loader2 v-if="savingFlowConfig" class="animate-spin" aria-hidden="true" />
            {{ savingFlowConfig ? 'Menyimpan...' : 'Simpan alur (semua role)' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Pencil, Plus, Trash2, RotateCcw, Loader2 } from 'lucide-vue-next';

defineProps({
  flowEditMode: { type: Boolean, default: false },
  reporterRoles: { type: Array, default: () => [] },
  approvableRoles: { type: Array, default: () => [] },
  activeReporterRole: { type: String, default: 'default' },
  flowStepsForReporter: { type: Array, default: () => [] },
  activeReporterDisplayName: { type: String, default: '' },
  isFlowConfigValid: { type: Boolean, default: false },
  savingFlowConfig: { type: Boolean, default: false },
  hasCustomFlow: { type: Boolean, default: false },
  isDefault: { type: Boolean, default: false },
});

defineEmits(['edit', 'cancel', 'save', 'addStep', 'removeStep', 'initializeDefault', 'update:activeReporterRole', 'updateStepRole', 'customize', 'resetToDefault']);
</script>

<template>
  <div>
    <!-- Edit Profil (Admin) -->
    <ModalShell
      v-if="showEditModal"
      as-form
      size="sm"
      title="Edit Profil User"
      subtitle="Ubah Nama atau Email"
      @close="$emit('closeEdit')"
      @submit="$emit('submitEdit')"
    >
      <div class="space-y-4">
        <div>
          <label for="edit-user-name" class="field-label">Nama Lengkap <span class="text-red-700">*</span></label>
          <input id="edit-user-name" type="text" :value="editForm.full_name" @input="$emit('update:editForm', { ...editForm, full_name: $event.target.value })" required class="field" placeholder="Nama lengkap">
        </div>
        <div>
          <label for="edit-user-email" class="field-label">Email <span class="text-red-700">*</span></label>
          <input id="edit-user-email" type="email" :value="editForm.email" @input="$emit('update:editForm', { ...editForm, email: $event.target.value })" required class="field" placeholder="email@example.com">
        </div>
      </div>
      <template #footer>
        <button type="button" class="btn btn-secondary" @click="$emit('closeEdit')">Batal</button>
        <button type="submit" class="btn btn-primary" :disabled="savingEdit">
          <svg v-if="savingEdit" class="animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
          Simpan Profil
        </button>
      </template>
    </ModalShell>

    <!-- Mesin yang di-PIC (Admin & Manager) -->
    <ModalShell
      v-if="showMachinesModal"
      title="Mesin yang Di-PIC"
      :subtitle="machinesTarget?.full_name"
      @close="$emit('closeMachines')"
    >
      <!-- Loading -->
      <div v-if="machinesLoading" class="flex flex-col items-center justify-center gap-2 py-10" role="status" aria-live="polite">
        <svg class="size-8 animate-spin text-brand-brown" fill="none" viewBox="0 0 24 24" aria-hidden="true">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.062 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
        </svg>
        <span class="text-base font-semibold text-slate-800">Memuat daftar mesin...</span>
      </div>

      <!-- Kosong -->
      <div v-else-if="userMachines.length === 0" class="py-10 text-center">
        <svg class="mx-auto size-10 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
        </svg>
        <p class="mt-3 text-base font-semibold text-slate-800">Tidak Ada Mesin</p>
        <p class="mt-1 text-sm text-slate-600">User ini belum ditugaskan sebagai PIC untuk mesin manapun.</p>
      </div>

      <!-- Daftar -->
      <ul v-else class="space-y-2">
        <li v-for="machine in userMachines" :key="machine.id" class="rounded-lg border border-slate-200 bg-slate-50 p-3">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
              <div class="truncate text-sm font-semibold text-brand-brown">{{ machine.name }}</div>
              <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-700">
                <span class="rounded-sm bg-slate-200 px-1.5 py-0.5 font-mono">{{ machine.kode }}</span>
                <span v-if="machine.location" class="truncate">Lokasi: {{ machine.location }}</span>
              </div>
            </div>
            <span :class="getMachineStatusClass(machine.status)" class="badge">{{ getMachineStatusLabel(machine.status) }}</span>
          </div>
          <div v-if="machine.condition_pct !== null" class="mt-2 flex items-center gap-2">
            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200" role="presentation">
              <div class="h-full rounded-full" :class="getConditionColor(machine.condition_pct)" :style="{ width: machine.condition_pct + '%' }"></div>
            </div>
            <span class="text-xs font-semibold text-slate-800">Kondisi {{ machine.condition_pct }}%</span>
          </div>
        </li>
      </ul>

      <template #footer>
        <button type="button" class="btn btn-secondary" @click="$emit('closeMachines')">Tutup</button>
      </template>
    </ModalShell>

    <!-- Ubah Password (Admin) -->
    <ModalShell
      v-if="showPasswordModal"
      as-form
      size="sm"
      title="Ubah Password"
      :subtitle="passwordTarget?.full_name"
      @close="$emit('closePassword')"
      @submit="$emit('submitPassword')"
    >
      <div>
        <label for="pw-new" class="field-label">Password Baru <span class="text-red-700">*</span></label>
        <input id="pw-new" type="password" :value="newPassword" @input="$emit('update:newPassword', $event.target.value)" required minlength="6" autocomplete="new-password" class="field" placeholder="Minimal 6 karakter">
      </div>
      <template #footer>
        <button type="button" class="btn btn-secondary" @click="$emit('closePassword')">Batal</button>
        <button type="submit" class="btn btn-primary" :disabled="savingPassword">
          <svg v-if="savingPassword" class="animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
          Simpan Password
        </button>
      </template>
    </ModalShell>

    <!-- Tambah User (Admin) -->
    <ModalShell
      v-if="showAddModal"
      as-form
      title="Tambah User Baru"
      @close="$emit('closeAdd')"
      @submit="$emit('submitAdd')"
    >
      <div class="space-y-4">
        <div>
          <label for="add-user-name" class="field-label">Nama Lengkap <span class="text-red-700">*</span></label>
          <input id="add-user-name" type="text" :value="addForm.full_name" @input="$emit('update:addForm', { ...addForm, full_name: $event.target.value })" required class="field" placeholder="Nama lengkap">
        </div>
        <div>
          <label for="add-user-email" class="field-label">Email <span class="text-red-700">*</span></label>
          <input id="add-user-email" type="email" :value="addForm.email" @input="$emit('update:addForm', { ...addForm, email: $event.target.value })" required class="field" placeholder="email@example.com">
        </div>
        <div>
          <label for="add-user-pw" class="field-label">Password <span class="text-red-700">*</span></label>
          <input id="add-user-pw" type="password" :value="addForm.password" @input="$emit('update:addForm', { ...addForm, password: $event.target.value })" required minlength="6" autocomplete="new-password" class="field" placeholder="Minimal 6 karakter">
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div>
            <label for="add-user-role" class="field-label">Role <span class="text-red-700">*</span></label>
            <select id="add-user-role" :value="addForm.role" @change="$emit('update:addForm', { ...addForm, role: $event.target.value })" required class="field">
              <option v-for="role in activeRoles" :key="role.name" :value="role.name">{{ role.display_name }}</option>
            </select>
          </div>
          <div>
            <label for="add-user-city" class="field-label">Akses Kota</label>
            <select id="add-user-city" :value="addForm.city" @change="$emit('update:addForm', { ...addForm, city: $event.target.value })" class="field" aria-describedby="add-user-city-hint">
              <option value="both">Keduanya (Pasuruan & Surabaya)</option>
              <option value="pasuruan">Pasuruan saja</option>
              <option value="sby">Surabaya saja</option>
            </select>
          </div>
        </div>
        <p id="add-user-city-hint" class="field-hint">Untuk teknisi, pembatasan kota menentukan mesin mana yang bisa dilihat.</p>
      </div>
      <template #footer>
        <button type="button" class="btn btn-secondary" @click="$emit('closeAdd')">Batal</button>
        <button type="submit" class="btn btn-primary" :disabled="saving">
          <svg v-if="saving" class="animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
          Tambah User
        </button>
      </template>
    </ModalShell>
  </div>
</template>

<script setup>
import ModalShell from './ModalShell.vue';

defineProps({
  showEditModal: { type: Boolean, default: false },
  editForm: { type: Object, default: () => ({ id: '', full_name: '', email: '' }) },
  savingEdit: { type: Boolean, default: false },
  showPasswordModal: { type: Boolean, default: false },
  passwordTarget: { type: Object, default: null },
  newPassword: { type: String, default: '' },
  savingPassword: { type: Boolean, default: false },
  showMachinesModal: { type: Boolean, default: false },
  machinesTarget: { type: Object, default: null },
  machinesLoading: { type: Boolean, default: false },
  userMachines: { type: Array, default: () => [] },
  showAddModal: { type: Boolean, default: false },
  addForm: { type: Object, default: () => ({ full_name: '', email: '', password: '', role: 'technician', city: 'both' }) },
  saving: { type: Boolean, default: false },
  activeRoles: { type: Array, default: () => [] },
  getMachineStatusClass: { type: Function, required: true },
  getMachineStatusLabel: { type: Function, required: true },
  getConditionColor: { type: Function, required: true },
});

defineEmits([
  'closeEdit', 'submitEdit', 'update:editForm',
  'closePassword', 'submitPassword', 'update:newPassword',
  'closeMachines',
  'closeAdd', 'submitAdd', 'update:addForm'
]);
</script>

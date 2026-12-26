<template>
  <div class="space-y-4">
    <div v-if="!addingRole" class="flex justify-end">
      <button type="button" class="btn btn-secondary px-4" :disabled="!!editingRoleId" @click="addingRole = true">
        <Plus aria-hidden="true" /> Tambah role
      </button>
    </div>

    <!-- Form role baru -->
    <section v-if="addingRole" class="space-y-3 rounded-md border border-slate-300 bg-slate-50 p-3 md:p-4" aria-labelledby="new-role-title">
      <h3 id="new-role-title" class="text-base font-semibold text-slate-900">Tambah role baru</h3>
      <div class="grid gap-3 sm:grid-cols-2">
        <div>
          <label for="new-role-name" class="field-label">Nama role (tanpa spasi)</label>
          <input id="new-role-name" :value="newRole.name" type="text" class="field" placeholder="contoh: supervisor" autocapitalize="none"
            @input="$emit('update:newRole', { ...newRole, name: $event.target.value })" />
        </div>
        <div>
          <label for="new-role-display" class="field-label">Nama tampilan</label>
          <input id="new-role-display" :value="newRole.display_name" type="text" class="field" placeholder="contoh: Supervisor"
            @input="$emit('update:newRole', { ...newRole, display_name: $event.target.value })" />
        </div>
      </div>

      <fieldset>
        <legend class="field-label">Hak akses</legend>
        <div class="flex flex-wrap gap-x-5">
          <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-900">
            <input :checked="newRole.can_approve" type="checkbox" class="size-5 accent-brand-brown" @change="$emit('update:newRole', { ...newRole, can_approve: $event.target.checked })" />
            Dapat approval
          </label>
          <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-900">
            <input :checked="newRole.can_report" type="checkbox" class="size-5 accent-brand-brown" @change="$emit('update:newRole', { ...newRole, can_report: $event.target.checked })" />
            Dapat membuat laporan
          </label>
          <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-slate-900">
            <input :checked="newRole.can_approve_unlock" type="checkbox" class="size-5 accent-brand-brown" @change="$emit('update:newRole', { ...newRole, can_approve_unlock: $event.target.checked })" />
            Dapat approve buka kunci
          </label>
        </div>
      </fieldset>

      <div>
        <p class="field-label">Izin data</p>
        <DataPermissionMatrix :permissions="newRole.data_permissions || []" @update="permissions => $emit('update:newRole', { ...newRole, data_permissions: permissions })" />
      </div>

      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <button type="button" class="btn btn-secondary px-4" @click="addingRole = false">Batal</button>
        <button type="button" class="btn btn-primary px-4" :disabled="!isNewRoleValid || roleConfigLoading" @click="addRole">
          <Plus aria-hidden="true" /> Simpan role baru
        </button>
      </div>
    </section>

    <!-- Daftar role: satu kartu per role (tidak ada tabel 8 kolom yang harus digeser) -->
    <p v-if="localRoles.length === 0" class="rounded-md border border-dashed border-slate-500 px-4 py-8 text-center text-sm text-slate-700">
      Belum ada role.
    </p>
    <ul v-else class="space-y-3">
      <li v-for="role in localRoles" :key="role.id" class="rounded-md border border-slate-300 bg-white">
        <div class="space-y-3 p-3 md:p-4" :class="editingRoleId === role.id ? 'rounded-md ring-2 ring-brand-brown' : ''">
          <!-- Nama -->
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div v-if="editingRoleId === role.id" class="grid min-w-0 flex-1 gap-3 sm:grid-cols-2">
              <div>
                <label :for="`role-name-${role.id}`" class="field-label">Nama role</label>
                <input :id="`role-name-${role.id}`" :value="role.name" type="text" class="field" :disabled="isCoreSystemRole(role)"
                  @input="$emit('updateRoleName', { role, value: $event.target.value })" />
              </div>
              <div>
                <label :for="`role-display-${role.id}`" class="field-label">Nama tampilan</label>
                <input :id="`role-display-${role.id}`" :value="role.display_name" type="text" class="field"
                  @input="$emit('updateRoleDisplayName', { role, value: $event.target.value })" />
              </div>
            </div>
            <div v-else class="min-w-0">
              <h3 class="break-words text-base font-semibold text-slate-900">{{ role.display_name || role.name }}</h3>
              <p v-if="role.display_name && role.display_name !== role.name" class="text-sm text-slate-700">{{ role.name }}</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
              <button v-if="editingRoleId !== role.id" type="button" class="btn btn-secondary px-3" :disabled="!!editingRoleId || roleConfigLoading" :aria-label="`Edit role ${role.display_name || role.name}`" @click="$emit('editRole', role)">
                <Pencil aria-hidden="true" /> Edit
              </button>
              <button v-else-if="!isSystemRole(role)" type="button" class="btn btn-secondary px-3 text-red-700" :disabled="roleConfigLoading" @click="$emit('deleteRole', role)">
                <Trash2 aria-hidden="true" /> Hapus role
              </button>
            </div>
          </div>

          <!-- Hak akses -->
          <fieldset :disabled="editingRoleId !== role.id" class="min-w-0">
            <legend class="field-label">Hak akses</legend>
            <div class="flex flex-wrap gap-x-5">
              <label class="flex min-h-11 items-center gap-2 text-sm text-slate-900" :class="editingRoleId === role.id ? 'cursor-pointer' : 'cursor-not-allowed'">
                <input :checked="role.can_approve" type="checkbox" class="size-5 accent-brand-brown" @change="$emit('toggleCanApprove', { role, value: $event.target.checked })" />
                Dapat approval
              </label>
              <label class="flex min-h-11 items-center gap-2 text-sm text-slate-900" :class="editingRoleId === role.id ? 'cursor-pointer' : 'cursor-not-allowed'">
                <input :checked="role.can_report" type="checkbox" class="size-5 accent-brand-brown" @change="$emit('toggleCanReport', { role, value: $event.target.checked })" />
                Dapat membuat laporan
              </label>
              <label class="flex min-h-11 items-center gap-2 text-sm text-slate-900" :class="editingRoleId === role.id ? 'cursor-pointer' : 'cursor-not-allowed'">
                <input :checked="role.can_approve_unlock" type="checkbox" class="size-5 accent-brand-brown" @change="$emit('toggleCanApproveUnlock', { role, value: $event.target.checked })" />
                Dapat approve buka kunci
              </label>
            </div>
          </fieldset>

          <!-- Izin data (dilipat agar kartu tetap pendek) -->
          <div>
            <button type="button" class="btn btn-secondary px-3" :aria-expanded="isExpanded(role.id)" :aria-controls="`role-perm-${role.id}`" @click="toggleExpand(role.id)">
              <component :is="isExpanded(role.id) ? ChevronUp : ChevronDown" aria-hidden="true" />
              Izin data: {{ (role.data_permissions || []).length }} dari {{ totalDataPermissions }}
            </button>
            <div v-if="isExpanded(role.id)" :id="`role-perm-${role.id}`" class="mt-3">
              <DataPermissionMatrix :permissions="role.data_permissions || []" :disabled="editingRoleId !== role.id"
                @update="permissions => $emit('toggleDataPermissions', { role, value: permissions })" />
            </div>
          </div>

          <!-- Simpan / batal khusus role ini -->
          <div v-if="editingRoleId === role.id" class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-3 sm:flex-row sm:items-center sm:justify-end">
            <p v-if="!isRoleValid(role)" class="text-sm text-red-700 sm:mr-auto" role="status">Nama role harus huruf kecil, angka, atau garis bawah, tidak kosong, dan belum dipakai role lain.</p>
            <button type="button" class="btn btn-secondary px-4" :disabled="roleConfigLoading" @click="$emit('cancelRole', role)">Batal</button>
            <button type="button" class="btn btn-primary px-4" :disabled="roleConfigLoading || !isRoleValid(role)" @click="$emit('saveRole', role)">
              <Loader2 v-if="roleConfigLoading" class="animate-spin" aria-hidden="true" />
              {{ roleConfigLoading ? 'Menyimpan...' : 'Simpan role ini' }}
            </button>
          </div>
        </div>
      </li>
    </ul>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { Pencil, Plus, Trash2, Loader2, ChevronDown, ChevronUp } from 'lucide-vue-next';
import DataPermissionMatrix from './DataPermissionMatrix.vue';
import { ALL_DATA_PERMISSION_KEYS } from '../lib/dataPermissions.js';

const props = defineProps({
  editingRoleId: { type: [String, Number], default: null },
  localRoles: { type: Array, default: () => [] },
  roleConfigLoading: { type: Boolean, default: false },
  newRole: { type: Object, default: () => ({ name: '', display_name: '', can_approve: true, can_report: false, can_approve_unlock: false, data_permissions: [], is_active: true }) },
  isNewRoleValid: { type: Boolean, default: false },
  isRoleValid: { type: Function, default: () => true },
  isCoreSystemRole: { type: Function, default: () => false },
  isSystemRole: { type: Function, default: () => false },
});

const emit = defineEmits(['editRole', 'cancelRole', 'saveRole', 'addRole', 'deleteRole', 'update:newRole', 'updateRoleName', 'updateRoleDisplayName', 'toggleCanApprove', 'toggleCanReport', 'toggleCanApproveUnlock', 'toggleDataPermissions']);

// Form role baru tertutup lagi setelah berhasil disimpan; kalau gagal tetap terbuka agar isian tidak hilang.
const addingRole = ref(false);
const addRole = () => emit('addRole', () => { addingRole.value = false; });

const totalDataPermissions = ALL_DATA_PERMISSION_KEYS.length;
const expandedRoleIds = ref([]);
const isExpanded = roleId => expandedRoleIds.value.includes(roleId);
const toggleExpand = roleId => {
  expandedRoleIds.value = isExpanded(roleId)
    ? expandedRoleIds.value.filter(id => id !== roleId)
    : [...expandedRoleIds.value, roleId];
};
</script>

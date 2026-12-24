<template>
  <div class="space-y-4">
    <div class="panel p-4">
      <label for="user-search" class="field-label">Cari user</label>
      <SearchInput
        input-id="user-search"
        :model-value="searchQuery"
        @update:model-value="$emit('update:searchQuery', $event)"
        placeholder="Nama, email, role..."
        wrapper-class="md:max-w-md"
      />
    </div>

    <DataTable
      :columns="userColumns"
      :rows="paginatedUsers"
      :loading="loading"
      loading-text="Memuat daftar user..."
      loading-subtext="Mengambil data dari server"
      empty-title="Tidak Ada User"
      empty-subtext="Belum ada user terdaftar di dalam sistem, atau tidak ada yang cocok dengan pencarian."
      min-width="min-w-[760px]"
      table-class="table-auto"
      mobile-cards
      :paginate="true"
      :current-page="currentPage"
      :total-rows="filteredUsers.length"
      :per-page="perPage"
      :show-per-page-selector="true"
      :per-page-options="[10, 15, 20, 30, 50]"
      @update:current-page="$emit('update:currentPage', $event)"
      @update:per-page="$emit('update:perPage', $event)"
      actions-align="right"
      actions-width="w-44"
    >
      <!-- Kolom: User (avatar + nama) -->
      <template #cell-full_name="{ row }">
        <div class="flex items-center gap-3">
          <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-brown text-sm font-bold uppercase text-brand-cream" aria-hidden="true">
            {{ getInitials(row.full_name) }}
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-1.5 text-sm font-semibold text-brand-brown">
              <span class="break-words">{{ row.full_name }}</span>
              <span v-if="row.id === currentUser?.id" class="badge badge-slate">Anda</span>
            </div>
            <div class="text-xs text-slate-600">Terdaftar {{ formatDate(row.created_at) }}</div>
            <div v-if="isAdmin" class="break-all text-xs text-slate-700">{{ row.email }}</div>
          </div>
        </div>
      </template>

      <!-- Kolom: Role badge -->
      <template #cell-role="{ row }">
        <span :class="getRoleClass(row.role)" class="badge">{{ getRoleName(row.role) }}</span>
      </template>

      <!-- Kolom: Ubah Role (Admin only) -->
      <template #cell-role_select="{ row }">
        <select
          :value="row.role"
          @change="handleRoleChange(row, $event.target.value)"
          :disabled="updatingId === row.id"
          :aria-label="`Role untuk ${row.full_name}`"
          class="field"
        >
          <option v-for="role in activeRoles" :key="role.name" :value="role.name">
            {{ role.display_name }}
          </option>
        </select>
      </template>

      <!-- Kolom: Kota -->
      <template #cell-city="{ row }">
        <select
          v-if="isAdmin"
          :value="row.city"
          @change="handleCityChange(row, $event.target.value)"
          :disabled="updatingCityId === row.id"
          :aria-label="`Kota untuk ${row.full_name}`"
          class="field"
        >
          <option value="pasuruan">Pasuruan</option>
          <option value="sby">Surabaya</option>
          <option value="both">Keduanya</option>
        </select>
        <span v-else class="text-sm font-medium text-slate-800">{{ getCityName(row.city) }}</span>
      </template>

      <!-- Kolom: Mesin PIC (Admin & Manager) -->
      <template #cell-machines_pic="{ row }">
        <button type="button" class="btn btn-secondary" @click="$emit('openMachinesModal', row)">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
          Lihat Mesin
        </button>
      </template>

      <!-- Aksi: Edit, Password, Hapus (Admin only) -->
      <template v-if="isAdmin" #actions="{ row }">
        <div class="flex flex-wrap items-center gap-2 @3xl:flex-nowrap @3xl:justify-end @3xl:gap-1">
          <RowAction label="Ubah Nama & Email" @click="$emit('openEditModal', row)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
          </RowAction>
          <RowAction label="Ubah Password" @click="$emit('openPasswordModal', row)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
          </RowAction>
          <RowAction
            :label="deletingId === row.id ? 'Menghapus...' : 'Hapus'"
            tone="danger"
            :disabled="row.id === currentUser?.id || deletingId === row.id"
            @click="$emit('deleteUser', row)"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-6a1 1 0 00-1 1v3M4 7h16"/></svg>
          </RowAction>
        </div>
      </template>
    </DataTable>
  </div>
</template>

<script setup>
import SearchInput from './SearchInput.vue';
import DataTable from './DataTable.vue';
import RowAction from './RowAction.vue';

defineProps({
  searchQuery: { type: String, default: '' },
  currentPage: { type: Number, default: 1 },
  perPage: { type: Number, default: 15 },
  loading: { type: Boolean, default: false },
  paginatedUsers: { type: Array, default: () => [] },
  filteredUsers: { type: Array, default: () => [] },
  userColumns: { type: Array, default: () => [] },
  activeRoles: { type: Array, default: () => [] },
  isAdmin: { type: Boolean, default: false },
  isManager: { type: Boolean, default: false },
  currentUser: { type: Object, default: null },
  updatingId: { type: [Number, String], default: null },
  updatingCityId: { type: [Number, String], default: null },
  deletingId: { type: [Number, String], default: null },
  getInitials: { type: Function, required: true },
  getRoleName: { type: Function, required: true },
  getCityName: { type: Function, required: true },
  getRoleClass: { type: Function, required: true },
  formatDate: { type: Function, required: true },
  handleRoleChange: { type: Function, required: true },
  handleCityChange: { type: Function, required: true },
});

defineEmits(['update:searchQuery', 'update:currentPage', 'update:perPage', 'openEditModal', 'openPasswordModal', 'openMachinesModal', 'deleteUser']);
</script>

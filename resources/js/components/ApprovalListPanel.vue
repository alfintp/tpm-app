<template>
  <div class="space-y-3">
    <!-- Ringkasan: tiap kotak juga menyaring daftar (hanya untuk approver) -->
    <ul v-if="isApproverUser" class="grid grid-cols-2 gap-2 lg:grid-cols-4" aria-label="Ringkasan approval, ketuk untuk menyaring daftar">
      <li v-for="stat in approvalStats" :key="stat.id">
        <StatTile
          compact
          interactive
          :label="stat.label"
          :value="stat.count"
          :icon-class="stat.bgClass"
          :ring-class="'ring-2 ring-offset-1 ' + stat.ringColor"
          :pressed="activeFilter === stat.id"
          @click="$emit('update:activeFilter', activeFilter === stat.id ? 'all' : stat.id)"
        >
          <template #icon><component :is="stat.icon" class="size-4" /></template>
        </StatTile>
      </li>
    </ul>

    <!-- Filter berlabel; tiap field punya X untuk dikosongkan -->
    <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-6">
      <div class="sm:col-span-2">
        <label for="ap-search" class="field-label">Cari laporan</label>
        <SearchInput :model-value="searchQuery" input-id="ap-search" placeholder="Nama mesin atau teknisi" wrapper-class="max-w-none" @update:model-value="$emit('update:searchQuery', $event)" />
      </div>
      <div>
        <label for="ap-city" class="field-label">Kota</label>
        <ClearableField select :show="cityFilter !== 'all'" label="Hapus filter kota" @clear="$emit('update:cityFilter', 'all')">
          <select id="ap-city" :value="cityFilter" class="field" @change="$emit('update:cityFilter', $event.target.value)">
            <option value="all">Semua kota</option>
            <option value="sby">Surabaya</option>
            <option value="pasuruan">Pasuruan</option>
          </select>
        </ClearableField>
      </div>
      <div>
        <label for="ap-month" class="field-label">Bulan</label>
        <ClearableField select :show="!!filterMonth" label="Hapus filter bulan" @clear="$emit('update:filterMonth', '')">
          <select id="ap-month" :value="filterMonth" class="field" @change="$emit('update:filterMonth', $event.target.value)">
            <option value="">Semua bulan</option>
            <option v-for="m in availableMonths" :key="m.value" :value="m.value">{{ m.label }}</option>
          </select>
        </ClearableField>
      </div>
      <div>
        <label for="ap-sort" class="field-label">Urutkan</label>
        <ClearableField select :show="sortOrder !== 'newest'" label="Kembalikan ke terbaru" @clear="$emit('update:sortOrder', 'newest')">
          <select id="ap-sort" :value="sortOrder" class="field" @change="$emit('update:sortOrder', $event.target.value)">
            <option value="newest">Terbaru</option>
            <option value="oldest">Terlama</option>
          </select>
        </ClearableField>
      </div>
      <div v-if="isApproverUser" class="flex items-end">
        <button type="button" class="btn w-full px-3" :class="selectMode ? 'btn-primary' : 'btn-secondary'" :aria-pressed="selectMode" @click="$emit('toggleSelectMode')">
          <ListChecks aria-hidden="true" />
          {{ selectMode ? 'Selesai memilih' : 'Pilih banyak' }}
        </button>
      </div>
    </div>
    <p class="sr-only" aria-live="polite">{{ filteredItems.length }} laporan ditampilkan</p>

    <div v-if="selectMode && selectableCount > 0" class="flex items-center gap-2 text-sm text-slate-700">
      <button type="button" class="btn btn-secondary btn-sm px-3" @click="$emit('selectAllDecidable')">Pilih semua ({{ selectableCount }})</button>
      <span>laporan yang bisa Anda proses</span>
    </div>

    <DataTable
      :columns="tableColumns"
      :rows="paginatedItems"
      :loading="loading"
      loading-text="Memuat data approval..."
      loading-subtext="Mengambil laporan dari server"
      empty-title="Tidak ada laporan ditemukan"
      empty-subtext="Ubah kata kunci atau hapus filter di atas."
      min-width="min-w-[980px]"
      mobile-cards
      dense
      :paginate="false"
      stable-height
      row-key="record_id"
      :reset-key="`${filteredItems.length}|${perPage}`"
      actions-align="right"
      actions-width="w-80"
    >
      <!-- Mesin, waktu, teknisi -->
      <template #cell-machine_name="{ row }">
        <div class="min-w-0">
          <!-- Nama dipotong dengan "..." (nama lengkap muncul saat kursor di atasnya), label tetap sebaris -->
          <div class="flex items-center gap-2">
            <button type="button" class="min-w-0 truncate text-left text-base font-semibold text-slate-900 hover:text-brand-gradation hover:underline" :title="row.machine_name" @click.stop="goToMachine(row.machine_id)">{{ row.machine_name }}</button>
            <span v-if="row.is_unscheduled" class="badge badge-amber shrink-0">Luar jadwal</span>
            <span v-else-if="row.is_late" class="badge badge-red shrink-0">Terlambat</span>
          </div>
          <p class="truncate text-sm text-slate-700" :title="`${formatDateTime(row.created_at)} \u00B7 ${row.technician_name ?? '-'}`">{{ formatDateTime(row.created_at) }} &middot; {{ row.technician_name ?? '-' }}</p>
          <p v-if="row.approval_status === 'revision' && row.revision_deadline" class="truncate text-sm font-medium text-blue-800">Batas revisi {{ formatDeadline(row.revision_deadline) }}</p>
        </div>
      </template>

      <!-- Status -->
      <template #cell-approval_status="{ row }">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 @3xl:flex-nowrap">
          <span class="badge" :class="statusBadgeClass(row.approval_status)">{{ statusLabel(row.approval_status) }}</span>
          <ApprovalProgress
            :flow-steps="row.flow_steps || []"
            :current-step="row.current_step || 1"
            :completed-steps="row.completed_steps || 0"
            :total-steps="row.total_steps || 0"
            :status="row.approval_status"
            :pending-role="row.pending_role"
            :pending-role-display="row.pending_role_display"
          />
        </div>
      </template>

      <!-- Aksi. Di tabel: Laporan dan Catatan berupa ikon; di kartu HP: ikon + teks. -->
      <template #actions="{ row }">
        <div class="flex flex-wrap items-center gap-1.5 @3xl:justify-end">
          <button type="button" class="btn btn-secondary btn-sm px-3 @3xl:w-9 @3xl:px-0 pointer-coarse:@3xl:w-11" title="Lihat laporan" aria-label="Lihat laporan" @click.stop="$emit('openDetails', row)">
            <Eye aria-hidden="true" /><span class="@3xl:hidden">Laporan</span>
          </button>
          <button type="button" class="btn btn-secondary btn-sm px-3 @3xl:w-9 @3xl:px-0 pointer-coarse:@3xl:w-11" title="Catatan approval" aria-label="Catatan approval" @click.stop="$emit('openNotes', row)">
            <MessageSquare aria-hidden="true" /><span class="@3xl:hidden">Catatan</span>
          </button>

          <label v-if="selectMode" class="flex min-h-9 items-center gap-2 px-1 text-sm font-medium text-slate-900 pointer-coarse:min-h-11" :class="canDecide(row) ? '' : 'opacity-60'">
            <input type="checkbox" class="size-5 accent-brand-brown" :checked="selectedIds.includes(row.record_id)" :disabled="!canDecide(row)" @change="$emit('toggleSelect', row)" />
            {{ canDecide(row) ? 'Pilih' : 'Tidak bisa' }}
          </label>
          <template v-else-if="canDecide(row)">
            <button type="button" class="btn btn-success btn-sm w-24" @click.stop="$emit('openDecide', { item: row, decision: 'approved' })">
              <Check aria-hidden="true" /> Setujui
            </button>
            <button type="button" class="btn btn-warning btn-sm w-24" @click.stop="$emit('openDecide', { item: row, decision: 'revision' })">
              <RotateCcw aria-hidden="true" /> Revisi
            </button>
          </template>
          <button
            v-else-if="row.approval_status === 'revision' && row.technician_id === currentUser?.id"
            type="button"
            class="btn btn-primary btn-sm"
            @click.stop="goToReport(row.machine_id, row.record_id)"
          >
            <RotateCcw aria-hidden="true" /> Revisi laporan
          </button>
          <button
            v-else-if="row.approval_status === 'rejected' && row.technician_id === currentUser?.id"
            type="button"
            class="btn btn-secondary btn-sm"
            @click.stop="goToReport(row.machine_id)"
          >
            <RotateCcw aria-hidden="true" /> Cek ulang
          </button>
        </div>
      </template>
    </DataTable>

    <TablePagination
      v-if="!loading"
      :model-value="currentPage"
      :per-page="perPage"
      :total="filteredItems.length"
      :show-per-page-selector="true"
      @update:model-value="$emit('update:currentPage', $event)"
      @update:per-page="$emit('update:perPage', $event)"
    />

    <!-- Bar aksi massal: melayang di bawah; ruang kosong disisakan agar baris terakhir tidak tertutup -->
    <template v-if="selectMode && selectedIds.length > 0">
      <div class="h-20" aria-hidden="true"></div>
      <div class="fixed inset-x-3 bottom-3 z-40 mx-auto flex max-w-xl flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white p-2.5 shadow-lg" role="region" aria-label="Aksi untuk laporan terpilih">
        <p class="pl-1 text-sm font-semibold text-slate-900">{{ selectedIds.length }} dipilih</p>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" class="btn btn-ghost px-3" @click="$emit('clearSelection')">Kosongkan</button>
          <button type="button" class="btn btn-warning px-3" @click="$emit('bulkDecide', 'revision')">Revisi</button>
          <button type="button" class="btn btn-success px-3" @click="$emit('bulkDecide', 'approved')">Setujui</button>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import SearchInput from './SearchInput.vue';
import DataTable from './DataTable.vue';
import TablePagination from './TablePagination.vue';
import ApprovalProgress from './ApprovalProgress.vue';
import StatTile from './StatTile.vue';
import ClearableField from './ClearableField.vue';
import { CircleCheck, CircleX, FileText, Clock, Check, X, Eye, MessageSquare, RotateCcw, ListChecks } from 'lucide-vue-next';

const props = defineProps({
  items: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  isApproverUser: { type: Boolean, default: false },
  currentUser: { type: Object, default: null },
  searchQuery: { type: String, default: '' },
  activeFilter: { type: String, default: 'all' },
  sortOrder: { type: String, default: 'newest' },
  filterMonth: { type: String, default: '' },
  cityFilter: { type: String, default: 'all' },
  availableMonths: { type: Array, default: () => [] },
  currentPage: { type: Number, default: 1 },
  perPage: { type: Number, default: 10 },
  filteredItems: { type: Array, default: () => [] },
  paginatedItems: { type: Array, default: () => [] },
  canDecide: { type: Function, required: true },
  formatDateTime: { type: Function, required: true },
  formatDuration: { type: Function, required: true },
  formatTime: { type: Function, required: true },
  getReplaceCount: { type: Function, required: true },
  getInspectCount: { type: Function, required: true },
  statusBadgeClass: { type: Function, required: true },
  statusLabel: { type: Function, required: true },
  initials: { type: Function, required: true },
  goToMachine: { type: Function, required: true },
  goToReport: { type: Function, required: true },
  approvalColumns: { type: Array, default: () => [] },
  pendingCount: { type: Number, default: 0 },
  approvedCount: { type: Number, default: 0 },
  rejectedCount: { type: Number, default: 0 },
  selectMode: { type: Boolean, default: false },
  selectedIds: { type: Array, default: () => [] },
});

defineEmits(['update:searchQuery', 'update:activeFilter', 'update:sortOrder', 'update:currentPage', 'update:perPage', 'update:filterMonth', 'update:cityFilter', 'openDetails', 'openNotes', 'openDecide', 'toggleSelectMode', 'toggleSelect', 'selectAllDecidable', 'clearSelection', 'bulkDecide']);

const formatDeadline = (d) => new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

const selectableCount = computed(() => props.filteredItems.filter(props.canDecide).length);

const approvalStats = computed(() => [
  { id: 'all', label: 'Semua', count: props.filteredItems.length, icon: FileText, bgClass: 'bg-slate-700', ringColor: 'ring-slate-700' },
  { id: 'pending', label: props.isApproverUser ? 'Menunggu Anda' : 'Menunggu', count: props.pendingCount, icon: Clock, bgClass: 'bg-amber-700', ringColor: 'ring-amber-700' },
  { id: 'approved', label: 'Disetujui', count: props.approvedCount, icon: CircleCheck, bgClass: 'bg-emerald-700', ringColor: 'ring-emerald-700' },
  { id: 'rejected', label: 'Perlu revisi', count: props.rejectedCount, icon: RotateCcw, bgClass: 'bg-blue-700', ringColor: 'ring-blue-700' },
]);

// Kolom tabel: Mesin menyerap sisa lebar, kolom lain lebar tetap (tidak ada kolom melebar kosong).
const tableColumns = [
  { key: 'machine_name', label: 'Mesin', width: 'w-[34%]', cellClass: 'align-middle max-w-0 @3xl:max-w-0' },
  { key: 'approval_status', label: 'Status', cellClass: 'whitespace-nowrap @3xl:whitespace-nowrap', cardFull: true, cardNoLabel: true },
];
</script>

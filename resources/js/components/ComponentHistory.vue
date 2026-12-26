<template>
  <ModalShell
    size="lg"
    title="Riwayat Komponen"
    :subtitle="`${component?.name ?? ''}${component?.category ? ' · ' + component.category : ''}`"
    @close="$emit('close')"
  >
    <div v-if="component?.machine" class="-mt-1 mb-3 flex items-center gap-2">
      <span class="text-sm font-semibold text-slate-900">{{ component.machine.name }}</span>
      <span
        v-if="component.machine.kota"
        :class="component.machine.kota === 'sby' ? 'badge-blue' : 'badge-green'"
        class="badge"
      >{{ component.machine.kota === 'sby' ? 'SBY' : 'PSN' }}</span>
    </div>

    <!-- Filter -->
    <div class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
      <div class="min-w-36 flex-1 sm:flex-none">
        <label for="ch-month" class="field-label">Bulan</label>
        <select id="ch-month" v-model="filterMonth" @change="loadHistory" class="field">
          <option value="">Semua Bulan</option>
          <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
        </select>
      </div>
      <div class="min-w-28 flex-1 sm:flex-none">
        <label for="ch-year" class="field-label">Tahun</label>
        <select id="ch-year" v-model="filterYear" @change="loadHistory" class="field">
          <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </select>
      </div>
      <button v-if="filterMonth || filterYear !== currentYear" type="button" @click="resetFilter" class="btn btn-ghost">Reset filter</button>
    </div>

    <!-- Riwayat -->
    <div v-if="loading" class="space-y-3" role="status" aria-live="polite">
      <span class="sr-only">Memuat riwayat...</span>
      <div class="h-24 animate-pulse rounded-lg bg-slate-100"></div>
      <div class="h-24 animate-pulse rounded-lg bg-slate-100"></div>
    </div>

    <div v-else-if="history.length === 0" class="py-10 text-center">
      <svg class="mx-auto mb-3 size-10 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
      <p class="text-base font-semibold text-slate-800">Tidak ada riwayat pengerjaan pada periode ini</p>
      <p class="mt-1 text-sm text-slate-600">Ubah bulan atau tahun untuk melihat periode lain.</p>
    </div>

    <ol v-else class="ml-2 space-y-4 border-l-2 border-slate-300">
      <li v-for="item in history" :key="item.id" class="relative pl-5">
        <span class="absolute -left-[7px] top-4 size-3 rounded-full border-2 border-white bg-brand-brown" aria-hidden="true"></span>

        <div class="rounded-lg border border-slate-200 bg-white p-3 sm:p-4">
          <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
              <p class="text-sm font-semibold text-slate-900">{{ formatDateTime(item.record?.created_at) }}</p>
              <p v-if="item.record?.maintenance_date" class="mt-0.5 text-xs text-slate-700">Jadwal: {{ formatDate(item.record.maintenance_date) }}</p>
              <p class="mt-0.5 text-sm text-slate-700">Teknisi: {{ item.record?.technician?.full_name ?? '-' }}</p>
              <p v-if="item.record?.duration_minutes" class="mt-1">
                <span class="badge badge-slate">Durasi: {{ formatDuration(item.record.duration_minutes) }}</span>
              </p>
            </div>

            <div class="flex flex-col items-start gap-1.5 sm:max-w-56 sm:items-end">
              <span class="badge capitalize" :class="getActionTypeClass(item.action_type)">{{ item.action_type }}</span>
              <div class="flex flex-wrap items-center gap-1 sm:justify-end">
                <span v-if="item.record?.is_unscheduled" class="badge badge-amber">Luar Jadwal</span>
                <span v-if="item.record?.is_late" class="badge badge-red">Terlambat</span>
              </div>
              <span class="badge" :class="approvalStateClass(item.record)">{{ approvalStateLabel(item.record) }}</span>
              <span v-if="item.record?.approval_status === 'pending' && item.record.pending_role" class="text-xs font-medium text-amber-800">
                Menunggu: {{ item.record.pending_role_display || item.record.pending_role }}
              </span>
              <div v-if="item.record?.approval_notes && ['rejected', 'revision', 'revision_expired'].includes(item.record.approval_status)" class="rounded-md border border-red-200 bg-red-50 px-2 py-1.5">
                <p class="text-xs font-semibold text-red-800">{{ item.record.approval_status === 'rejected' ? 'Alasan:' : 'Catatan revisi:' }}</p>
                <p class="line-clamp-3 text-xs italic text-red-800">{{ item.record.approval_notes }}</p>
              </div>
              <p v-else-if="item.record?.approval_notes" class="line-clamp-2 text-xs italic text-amber-800 sm:text-right">
                {{ item.record.approval_notes }}
              </p>
            </div>
          </div>

          <!-- Perubahan kondisi -->
          <div class="my-3 flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-2">
            <div class="flex-1 text-center">
              <p class="mb-0.5 text-xs text-slate-700">Sebelum</p>
              <span :class="getCondPctClass(item.condition_before_pct)" class="text-lg font-bold">{{ item.condition_before_pct ?? '-' }}%</span>
            </div>
            <svg class="size-5 shrink-0 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            <div class="flex-1 text-center">
              <p class="mb-0.5 text-xs text-slate-700">Sesudah</p>
              <span :class="getCondPctClass(item.condition_after_pct)" class="text-lg font-bold">{{ item.condition_after_pct ?? '-' }}%</span>
            </div>
          </div>

          <!-- Jejak approval -->
          <div v-if="item.record?.approval_state?.approvals?.length" class="mt-3">
            <p class="mb-1.5 text-sm font-semibold text-slate-800">Approval</p>
            <div class="flex flex-wrap gap-1.5">
              <span
                v-for="(ap, apIdx) in item.record.approval_state.approvals"
                :key="apIdx"
                class="rounded-sm border px-2 py-0.5 text-xs font-medium"
                :class="approvalDecisionClass(ap.decision)"
              >
                {{ ap.step_order }}. {{ ap.role_display || roleLabel(ap.role) }}: {{ ap.decision === 'approved' ? 'Setuju' : ap.decision === 'rejected' ? 'Tolak' : ap.decision === 'revision' ? 'Revisi' : 'Menunggu' }} ({{ ap.approver }})
              </span>
            </div>
            <button
              v-if="hasApprovalNotes(item.record.approval_state.approvals)"
              type="button"
              @click="openApprovalNotes(item.record.approval_state.approvals)"
              class="btn btn-ghost mt-1 -ml-3 text-brand-brown"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
              Lihat catatan approval
            </button>
          </div>

          <!-- Nilai indikator -->
          <div v-if="item.indicator_values && item.indicator_values.length > 0" class="mt-3 space-y-1.5">
            <p class="text-sm font-semibold text-slate-800">Parameter Indikator</p>
            <div
              v-for="(iv, ivIdx) in item.indicator_values"
              :key="ivIdx"
              class="flex items-center gap-2"
            >
              <span :class="iv.value ? 'badge-green' : 'badge-red'" class="badge shrink-0">{{ iv.value ? 'OK' : 'Tidak OK' }}</span>
              <span class="text-sm font-medium text-slate-800">{{ iv.indicator?.name ?? '-' }}</span>
              <span v-if="iv.indicator?.description" class="group relative shrink-0">
                <button
                  type="button"
                  class="flex size-8 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 hover:text-brand-brown pointer-coarse:size-11"
                  :aria-label="`Keterangan indikator ${iv.indicator?.name ?? ''}`"
                  :aria-expanded="activeTooltip === `${item.id}-${ivIdx}`"
                  @click.stop="toggleTooltip(item.id, ivIdx)"
                >
                  <svg class="size-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                  </svg>
                </button>
                <span class="pointer-events-none absolute bottom-full left-1/2 z-30 mb-1.5 hidden w-56 -translate-x-1/2 rounded-md bg-slate-800 px-3 py-2 text-xs leading-relaxed text-white shadow-lg group-hover:block">
                  <span class="block font-semibold">Keterangan Indikator</span>
                  <span class="block">{{ iv.indicator.description }}</span>
                </span>
                <span
                  v-if="activeTooltip === `${item.id}-${ivIdx}`"
                  class="absolute bottom-full left-1/2 z-30 mb-1.5 w-56 -translate-x-1/2 rounded-md bg-slate-800 px-3 py-2 text-xs leading-relaxed text-white shadow-lg"
                  @click.stop
                >
                  <span class="block font-semibold">Keterangan Indikator</span>
                  <span class="block">{{ iv.indicator.description }}</span>
                </span>
              </span>
            </div>
          </div>

          <p v-if="item.description" class="mt-2 text-sm italic text-slate-700">"{{ item.description }}"</p>
        </div>
      </li>
    </ol>
  </ModalShell>

  <!-- Catatan approval -->
  <Teleport to="body">
    <ModalShell
      v-if="approvalNotesModal.show"
      :title="'Catatan Approval'"
      :subtitle="`${approvalNotesModal.items.length} approval`"
      @close="approvalNotesModal.show = false"
    >
      <div class="space-y-3">
        <div
          v-for="(ap, apIdx) in approvalNotesModal.items"
          :key="apIdx"
          class="rounded-lg border p-3"
          :class="approvalDecisionClass(ap.decision)"
        >
          <div class="mb-1.5 flex items-center justify-between gap-2">
            <span class="text-sm font-semibold">Tahap {{ ap.step_order }}: {{ roleLabel(ap.role) }}</span>
            <span class="badge bg-white/70">{{ ap.decision === 'approved' ? 'Disetujui' : ap.decision === 'rejected' ? 'Ditolak' : ap.decision === 'revision' ? 'Revisi' : 'Menunggu' }}</span>
          </div>
          <p class="text-sm"><span class="font-semibold">Approver:</span> {{ ap.approver }}</p>
          <p v-if="ap.decided_at" class="mt-0.5 text-xs">{{ formatDate(ap.decided_at) }}</p>
          <p v-if="ap.notes" class="mt-2 rounded-md bg-white/70 px-3 py-2 text-sm italic text-slate-800">"{{ ap.notes }}"</p>
          <p v-else class="mt-2 text-sm italic">Tidak ada catatan.</p>
        </div>
      </div>
      <template #footer>
        <button type="button" class="btn btn-secondary" @click="approvalNotesModal.show = false">Tutup</button>
      </template>
    </ModalShell>
  </Teleport>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  component: { type: Object, required: true },
});
defineEmits(['close']);

const history = ref([]);
const loading = ref(true);
const currentYear = new Date().getFullYear();
const filterMonth = ref('');
const filterYear = ref(currentYear);
const activeTooltip = ref(null);
const approvalNotesModal = ref({ show: false, items: [] });

const toggleTooltip = (itemId, ivIdx) => {
  const key = `${itemId}-${ivIdx}`;
  activeTooltip.value = activeTooltip.value === key ? null : key;
};

const months = [
  { value: 1, label: 'Januari' }, { value: 2, label: 'Februari' }, { value: 3, label: 'Maret' },
  { value: 4, label: 'April' }, { value: 5, label: 'Mei' }, { value: 6, label: 'Juni' },
  { value: 7, label: 'Juli' }, { value: 8, label: 'Agustus' }, { value: 9, label: 'September' },
  { value: 10, label: 'Oktober' }, { value: 11, label: 'November' }, { value: 12, label: 'Desember' },
];
const years = computed(() => {
  const y = [];
  for (let i = currentYear; i >= currentYear - 3; i--) y.push(i);
  return y;
});

const loadHistory = async () => {
  loading.value = true;
  try {
    const params = {};
    if (filterMonth.value) params.month = filterMonth.value;
    if (filterYear.value) params.year = filterYear.value;
    const res = await axios.get(`/api/components/${props.component.id}/history`, { params });
    history.value = res.data.history;
  } catch (e) {
    console.error(e);
  } finally {
    loading.value = false;
  }
};

const resetFilter = () => {
  filterMonth.value = '';
  filterYear.value = currentYear;
  loadHistory();
};

onMounted(loadHistory);

const hasApprovalNotes = (approvals) => (approvals ?? []).some(a => a.notes);

const approvalDecisionClass = (decision) => {
  if (decision === 'approved') return 'bg-emerald-50 border-emerald-200 text-emerald-800';
  if (decision === 'rejected') return 'bg-red-50 border-red-200 text-red-800';
  if (decision === 'revision') return 'bg-blue-50 border-blue-200 text-blue-800';
  return 'bg-amber-50 border-amber-200 text-amber-800';
};

const roleLabel = (role) => {
  const labels = {
    karo: 'Karo',
    qc: 'QC',
    wpv: 'WPV',
    manager: 'Manager',
    admin: 'Admin',
    technician: 'Teknisi',
  };
  return labels[role] || role;
};

const openApprovalNotes = (approvals) => {
  approvalNotesModal.value = { show: true, items: approvals };
};

const formatDate = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const formatDuration = (minutes) => {
  if (minutes === null || minutes === undefined) return '-';
  if (minutes < 60) return `${minutes} menit`;
  const h = Math.floor(minutes / 60);
  const rem = minutes % 60;
  return rem ? `${h} jam ${rem} menit` : `${h} jam`;
};

const formatDateTime = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const getActionTypeClass = (type) => {
  const map = {
    replace: 'badge-red',
    repair: 'badge-amber',
    inspect: 'badge-blue',
    clean: 'badge-green',
    lubricate: 'badge-slate',
  };
  return map[type] || 'badge-slate';
};

const getCondPctClass = (pct) => {
  if (!pct && pct !== 0) return 'text-slate-600';
  if (pct < 50) return 'text-red-700';
  if (pct < 80) return 'text-amber-700';
  return 'text-emerald-700';
};

const approvalStateClass = (record) => {
  const s = record?.approval_status;
  if (s === 'approved') return 'badge-green';
  if (s === 'rejected' || s === 'revision_expired') return 'badge-red';
  if (s === 'revision') return 'badge-blue';
  return 'badge-amber';
};

const approvalStateLabel = (record) => {
  const s = record?.approval_status;
  if (s === 'approved') return 'DISETUJUI';
  if (s === 'rejected') return 'DITOLAK';
  if (s === 'revision') return 'PERLU REVISI';
  if (s === 'revision_expired') return 'REVISI TERLEWAT';
  return 'MENUNGGU';
};
</script>

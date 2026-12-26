<template>
  <div>
    <div class="p-3">
      <p v-if="records.length === 0" class="py-10 text-center text-sm text-slate-600">
        Belum ada riwayat pengerjaan.
      </p>

      <ol v-else class="relative ml-2 space-y-2 border-l-2 border-slate-300 pb-1">
        <li v-for="record in records" :key="record.id" class="relative pl-5">
          <span class="absolute -left-[9px] top-3 size-4 rounded-full border-4 border-white bg-brand-brown ring-1 ring-slate-300" aria-hidden="true"></span>
          <article class="rounded-lg border border-slate-200 bg-white px-3 py-2">
            <!-- Baris 1: kapan, status -->
            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
              <h3 class="text-sm font-bold text-slate-900">{{ formatDateTime(record.created_at) }}</h3>
              <div class="flex flex-wrap items-center gap-1.5">
                <span v-if="record.is_unscheduled" class="badge badge-amber">Luar jadwal</span>
                <span v-if="record.is_late" class="badge badge-red">Terlambat</span>
                <span class="badge" :class="getRecordApprovalState(record).class">
                  <component :is="getRecordApprovalState(record).icon" class="mr-1 size-3.5" aria-hidden="true" />
                  {{ getRecordApprovalState(record).label }}
                </span>
              </div>
            </div>

            <!-- Baris 2: teknisi, jadwal, durasi dalam satu kalimat pendek -->
            <p class="mt-0.5 text-sm text-slate-700">
              <span class="font-medium text-slate-900">{{ record.technician?.full_name ?? '-' }}</span>
              <template v-if="record.maintenance_date"> &middot; jadwal {{ formatDateTime(record.maintenance_date) }}</template>
              <template v-if="record.duration_minutes"> &middot; {{ formatDuration(record.duration_minutes) }}<template v-if="record.start_time || record.end_time"> ({{ record.start_time ?? '-' }} sampai {{ record.end_time ?? '-' }})</template></template>
            </p>

            <!-- Baris 3: tahap approval dan tombol -->
            <div class="mt-1.5 flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between">
              <ApprovalProgress
                v-if="getFlowStepsForRecord(record).length > 0"
                :flow-steps="getFlowStepsForRecord(record)"
                v-bind="getRecordProgress(record)"
              />
              <span v-else class="badge badge-amber self-start">Menunggu approval</span>
              <div class="flex shrink-0 flex-wrap gap-1.5">
                <button type="button" class="btn btn-secondary btn-sm px-3" @click="openNotesModal(record)">
                  <MessageSquare aria-hidden="true" />
                  Catatan
                </button>
                <button v-if="record.actions?.length > 0" type="button" class="btn btn-secondary btn-sm px-3" @click="openReportModal(record)">
                  <Eye aria-hidden="true" />
                  Laporan ({{ record.actions.length }})
                </button>
              </div>
            </div>

            <p v-if="record.notes" class="mt-1 line-clamp-2 text-sm text-slate-700" :title="record.notes">Catatan teknisi: {{ record.notes }}</p>
          </article>
        </li>
      </ol>
    </div>

    <!-- Detail tindakan -->
    <Teleport to="body">
      <ModalShell
        v-if="actionModal.show"
        title="Detail Laporan"
        :subtitle="'Tanggal ' + actionModal.date"
        size="xl"
        @close="actionModal.show = false"
      >
        <p v-if="actionModal.notes" class="mb-3 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-sm italic text-slate-700">Catatan: "{{ actionModal.notes }}"</p>

        <div class="mb-3 grid gap-3 sm:grid-cols-[1fr_16rem] sm:items-end">
          <div class="flex flex-wrap gap-2" role="group" aria-label="Jenis tindakan">
            <button
              v-for="tab in actionTabs" :key="tab.value"
              type="button"
              class="btn px-3"
              :class="actionActiveTab === tab.value ? 'btn-primary' : 'btn-secondary'"
              :aria-pressed="actionActiveTab === tab.value"
              @click="actionActiveTab = tab.value"
            >{{ tab.label }} ({{ tab.count }})</button>
          </div>
          <div>
            <label for="mh-action-search" class="field-label">Cari komponen</label>
            <input id="mh-action-search" v-model="actionSearch" type="search" placeholder="Nama komponen" class="field" />
          </div>
        </div>

        <ul class="space-y-2">
          <li v-for="(action, idx) in filteredActions" :key="idx" class="rounded-lg border border-slate-200 p-3">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
              <span class="min-w-0 flex-1 text-sm font-semibold text-slate-900">{{ action.component?.name ?? '-' }}</span>
              <span class="badge capitalize" :class="actionTypeClass(action.action_type)">{{ actionTypeLabel(action.action_type) }}</span>
              <span class="flex items-center gap-1.5 text-sm text-slate-700">
                {{ action.condition_before_pct ?? '-' }}%
                <ArrowRight class="size-4 text-slate-600" aria-hidden="true" />
                <span class="rounded-sm bg-brand-cream px-1.5 py-0.5 font-bold text-brand-brown">{{ action.condition_after_pct ?? '-' }}%</span>
              </span>
            </div>
            <ul v-if="action.indicator_values && action.indicator_values.length > 0" class="mt-2 space-y-1.5">
              <li v-for="(iv, ivIdx) in action.indicator_values" :key="ivIdx" class="flex items-center gap-2">
                <span class="badge shrink-0" :class="iv.value ? 'badge-green' : 'badge-red'">{{ iv.value ? 'OK' : 'Tidak OK' }}</span>
                <span class="text-sm text-slate-800">{{ iv.indicator?.name ?? '-' }}</span>
                <button
                  v-if="iv.indicator?.description"
                  type="button"
                  class="btn btn-ghost btn-icon -my-1.5 size-8 shrink-0 text-slate-600"
                  :aria-label="'Keterangan indikator ' + (iv.indicator?.name ?? '')"
                  @mouseenter="showTooltip($event, iv.indicator.description)"
                  @mouseleave="hideTooltip"
                  @focus="showTooltip($event, iv.indicator.description)"
                  @blur="hideTooltip"
                  @click.stop="toggleTooltip($event, idx, ivIdx, iv.indicator.description)"
                >
                  <Info aria-hidden="true" />
                </button>
              </li>
            </ul>
            <p v-else-if="action.description" class="mt-2 text-sm italic text-slate-700">{{ action.description }}</p>
            <p v-if="action.indicator_values?.length > 0 && action.description" class="mt-1.5 text-sm italic text-slate-700">{{ action.description }}</p>
          </li>
          <li v-if="filteredActions.length === 0" class="py-8 text-center text-sm text-slate-600">Tidak ada tindakan yang sesuai dengan filter atau pencarian.</li>
        </ul>

        <template #footer>
          <span class="mr-auto self-center text-sm text-slate-700">Menampilkan {{ filteredActions.length }} dari {{ actionModal.actions.length }} tindakan</span>
          <button type="button" class="btn btn-secondary" @click="actionModal.show = false">Tutup</button>
        </template>
      </ModalShell>
    </Teleport>

    <Teleport to="body">
      <div
        v-if="tooltip.show"
        role="tooltip"
        class="pointer-events-none fixed z-70 w-56 -translate-x-1/2 rounded-md bg-slate-900 px-3 py-2 text-xs leading-relaxed text-white shadow-lg"
        :class="tooltip.placement === 'top' ? '-translate-y-full' : ''"
        :style="{ left: `${tooltip.x}px`, top: `${tooltip.y}px` }"
      >
        <p class="mb-0.5 font-bold">Keterangan indikator</p>
        <p>{{ tooltip.description }}</p>
      </div>
    </Teleport>

    <ApprovalDetailModal
      :show="detailModal.show"
      :item="detailModal.item"
      :can-decide="false"
      @close="detailModal.show = false"
    />

    <ApprovalNotesModal
      :show="notesModal.show"
      :item="notesModal.item"
      @close="notesModal.show = false"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import ApprovalProgress from './ApprovalProgress.vue';
import ApprovalNotesModal from './ApprovalNotesModal.vue';
import ApprovalDetailModal from './ApprovalDetailModal.vue';
import ModalShell from './ModalShell.vue';
import { MessageSquare, Eye, Info, ArrowRight, CircleCheck, CircleX, Clock } from 'lucide-vue-next';

const props = defineProps({
  records: { type: Array, default: () => [] },
  formatDateTime: { type: Function, required: true },
});

const flowSteps = ref([]);

const actionModal      = ref({ show: false, date: '', notes: '', actions: [] });
const detailModal      = ref({ show: false, item: null });
const notesModal       = ref({ show: false, item: null });
const actionSearch     = ref('');
const actionActiveTab  = ref('all');
const activeTooltip    = ref(null);
const tooltip = ref({ show: false, x: 0, y: 0, description: '', placement: 'top' });

const showTooltip = (event, description) => {
  const rect = event.currentTarget.getBoundingClientRect();
  const placement = rect.top >= 104 ? 'top' : 'bottom';
  tooltip.value = {
    show: true,
    x: Math.min(Math.max(rect.left + (rect.width / 2), 128), window.innerWidth - 128),
    y: placement === 'top' ? rect.top - 8 : rect.bottom + 8,
    description,
    placement,
  };
};

const hideTooltip = () => {
  if (!activeTooltip.value) tooltip.value.show = false;
};

const toggleTooltip = (event, idx, ivIdx, description) => {
  const key = `${idx}-${ivIdx}`;
  activeTooltip.value = activeTooltip.value === key ? null : key;
  if (activeTooltip.value) showTooltip(event, description);
  else tooltip.value.show = false;
};

const openReportModal = async (record) => {
  try {
    const res = await axios.get(`/api/approvals/${record.id}`);
    detailModal.value = {
      show: true,
      item: res.data,
    };
  } catch (e) {
    console.error('Failed to load report detail:', e);
    detailModal.value = {
      show: true,
      item: {
        ...record,
        machine_name: record.machine?.name ?? '-',
        technician_name: record.technician?.full_name ?? '-',
        actions: (record.actions ?? []).map(action => ({
          ...action,
          component_name: action.component?.name ?? '-',
          component_difficulty: action.component?.difficulty ?? null,
          condition_before: action.condition_before_pct ?? '-',
          condition_after: action.condition_after_pct ?? '-',
          indicator_values: (action.indicator_values ?? []).map(value => ({
            ...value,
            indicator_name: value.indicator?.name ?? '-',
            indicator_description: value.indicator?.description ?? '',
          })),
        })),
      },
    };
  }
};

const openNotesModal = (record) => {
  notesModal.value = {
    show: true,
    item: {
      machine_name: record.machine?.name ?? '-',
      approvals: (record.approvals ?? []).map(a => ({
        step_order: a.step_order,
        decision: a.decision,
        approver: a.approver?.full_name ?? a.approver?.name ?? '-',
        decided_at: a.decided_at,
        notes: a.notes,
      })).sort((a, b) => a.step_order - b.step_order),
    },
  };
};

const actionTabs = computed(() => {
  const all     = actionModal.value.actions;
  const replace = all.filter(a => a.action_type === 'replace').length;
  const other   = all.filter(a => a.action_type !== 'replace').length;
  return [
    { value: 'all',     label: 'Semua',       count: all.length },
    { value: 'replace', label: 'Penggantian', count: replace },
    { value: 'other',   label: 'Dicek saja',  count: other },
  ];
});

const filteredActions = computed(() => {
  let list = actionModal.value.actions;
  if (actionActiveTab.value === 'replace') list = list.filter(a => a.action_type === 'replace');
  else if (actionActiveTab.value === 'other') list = list.filter(a => a.action_type !== 'replace');
  const q = actionSearch.value.trim().toLowerCase();
  if (!q) return list;
  return list.filter(a =>
    (a.component?.name ?? '').toLowerCase().includes(q) ||
    (a.action_type ?? '').toLowerCase().includes(q) ||
    (a.description ?? '').toLowerCase().includes(q)
  );
});

const loadFlowConfig = async () => {
  try {
    const res = await axios.get('/api/approval-flow');
    flowSteps.value = res.data.steps || [];
  } catch (e) {
    console.error('Failed to load approval flow:', e);
  }
};

onMounted(loadFlowConfig);

// Alur yang dipakai laporan ini: snapshot saat dikirim, bila tidak ada baru alur TPM saat ini.
const getFlowStepsForRecord = (record) => {
  const pick = (list) => {
    const role = record.technician?.role;
    const own = list.filter(s => s.reporter_role === role);
    if (own.length) return own;
    const shared = list.filter(s => s.reporter_role === 'default');
    return shared.length ? shared : list.filter(s => s.reporter_role === 'technician');
  };
  const snapshot = Array.isArray(record.approval_flow_snapshot) ? record.approval_flow_snapshot : [];
  const steps = snapshot.length ? pick(snapshot) : pick(flowSteps.value);
  return [...steps].sort((a, b) => a.step_order - b.step_order);
};

const getRecordApprovalState = (record) => {
  const progress = getRecordProgress(record);
  const s = progress.status;
  if (s === 'approved') return { label: 'Disetujui', class: 'badge-green', icon: CircleCheck };
  if (s === 'rejected') return { label: 'Ditolak', class: 'badge-red', icon: CircleX };
  if (s === 'revision') return { label: 'Perlu revisi', class: 'badge-blue', icon: Clock };
  
  const roleLabel = progress.pendingRole ? ` (${progress.pendingRole})` : '';
  return { label: `Menunggu${roleLabel}`, class: 'badge-amber', icon: Clock };
};

const getRecordProgress = (record) => {
  const latest = record.latest_approval;
  const steps = getFlowStepsForRecord(record);
  const total = steps.length;
  if (total === 0) {
    return { status: 'pending', currentStep: 1, completedSteps: 0, totalSteps: 0, pendingRole: null };
  }
  if (!latest) {
    return { status: 'pending', currentStep: 1, completedSteps: 0, totalSteps: total, pendingRole: steps[0]?.role };
  }
  if (latest.decision === 'revision') {
    // Belum direvisi: laporan menunggu pelapor. Sudah direvisi: kembali menunggu approver tahap yang sama.
    if (!latest.resolved_at) {
      return { status: 'revision', currentStep: latest.step_order, completedSteps: latest.step_order - 1, totalSteps: total, pendingRole: null };
    }
    return { status: 'pending', currentStep: latest.step_order, completedSteps: latest.step_order - 1, totalSteps: total, pendingRole: steps[latest.step_order - 1]?.role };
  }
  if (latest.decision === 'rejected') {
    return { status: 'rejected', currentStep: latest.step_order, completedSteps: latest.step_order - 1, totalSteps: total, pendingRole: null };
  }
  if (latest.decision === 'approved' && latest.step_order >= total) {
    return { status: 'approved', currentStep: total, completedSteps: total, totalSteps: total, pendingRole: null };
  }
  const currentStep = latest.step_order + 1;
  return { status: 'pending', currentStep, completedSteps: latest.step_order, totalSteps: total, pendingRole: steps[currentStep - 1]?.role };
};

const formatDuration = (minutes) => {
  if (minutes === null || minutes === undefined) return '-';
  if (minutes < 60) return `${minutes} menit`;
  const h = Math.floor(minutes / 60);
  const rem = minutes % 60;
  return rem ? `${h} jam ${rem} menit` : `${h} jam`;
};

const actionTypeLabel = (type) => ({ replace: 'Ganti', repair: 'Perbaikan', inspect: 'Dicek', clean: 'Pembersihan', lubricate: 'Pelumasan' }[type] ?? type);

const actionTypeClass = (type) => {
  const map = {
    replace:   'badge-red',
    repair:    'badge-amber',
    inspect:   'badge-blue',
    clean:     'badge-green',
    lubricate: 'badge-slate',
  };
  return map[type] || 'badge-slate';
};
</script>

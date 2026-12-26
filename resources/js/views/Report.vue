<template>
  <div class="space-y-3 pb-24">
    <PageHeader title="Laporan TPM">
      <template #actions>
        <button v-if="machine" type="button" class="btn btn-secondary px-4" @click="goToMachineDetail">
          <Info aria-hidden="true" /> Detail mesin
        </button>
      </template>
    </PageHeader>

    <ReportMachineSelector
      v-model:search="machineSearch"
      :machines="machinesList"
      :loading="machinesLoading"
      :selected="selectedMachineId"
      :machine="machine"
      :days-before="maintenanceWindow.days_before"
      :days-after="maintenanceWindow.days_after"
      @select="pickMachine"
      @clear="clearMachine"
    />

    <!-- Belum memilih mesin -->
    <p v-if="!machine && !loading && !loadError && !machinesLoading" class="panel px-4 py-8 text-center text-sm text-slate-700">
      Pilih mesin di atas untuk mulai mengisi laporan.
    </p>

    <!-- Memuat data mesin -->
    <div v-if="loading" class="panel flex flex-col items-center gap-2 px-4 py-10" role="status" aria-live="polite">
      <Loader2 class="size-7 animate-spin text-brand-brown" aria-hidden="true" />
      <p class="text-sm font-medium text-slate-900">Memuat data mesin...</p>
    </div>

    <!-- Gagal memuat -->
    <div v-else-if="loadError" class="panel flex flex-col items-center gap-3 border-red-300 px-4 py-8 text-center" role="alert">
      <p class="font-medium text-red-800">{{ loadError }}</p>
      <button type="button" class="btn btn-primary px-4" @click="loadMachineData(selectedMachineId)">Coba lagi</button>
    </div>

    <template v-else-if="machine">
      <ReportSchedulePanel
        :schedule-periods="schedulePeriods"
        :selected-period="selectedPeriod"
        :is-unscheduled="isUnscheduled"
        :machine="machine"
        :days-before="maintenanceWindow.days_before"
        @select-period="selectPeriod"
        @select-unscheduled="selectUnscheduled"
        @request-unlock="showUnlockModal = true"
      />

      <!-- Status pengajuan buka kunci untuk jadwal yang dipilih -->
      <div v-if="selectedPeriod?.unlock?.status === 'pending'" class="flex items-start gap-2 rounded-md border border-amber-300 bg-amber-50 p-3 text-amber-900" role="status">
        <Clock class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        <p class="text-sm">
          <span class="font-semibold">Pengajuan buka kunci menunggu persetujuan.</span>
          Diajukan {{ formatDateTime(selectedPeriod.unlock.requested_at) }}<template v-if="selectedPeriod.unlock.requester_name"> oleh {{ selectedPeriod.unlock.requester_name }}</template>.
          Kedaluwarsa otomatis di akhir bulan jadwal bila belum diputuskan.
          <template v-if="selectedPeriod.unlock.reason">Alasan: {{ selectedPeriod.unlock.reason }}</template>
        </p>
      </div>

      <div v-if="selectedPeriod?.unlock?.status === 'approved'" class="flex items-start gap-2 rounded-md border border-orange-300 bg-orange-50 p-3 text-orange-900" role="status">
        <Unlock class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        <p class="text-sm">
          <span class="font-semibold">Jadwal ini dibuka manual.</span>
          <template v-if="selectedPeriod.unlock.approved_at">{{ formatDateTime(selectedPeriod.unlock.approved_at) }}<template v-if="selectedPeriod.unlock.approver_name"> oleh {{ selectedPeriod.unlock.approver_name }}</template>. </template>
          <template v-if="selectedPeriod.unlock.approval_notes">Catatan: {{ selectedPeriod.unlock.approval_notes }}. </template>
          Terbuka sampai akhir bulan jadwal, laporan dihitung terlambat.
        </p>
      </div>

      <!-- Revisi: jadwal ini diminta revisi oleh approver -->
      <div v-if="revisionOffer && !revision" class="flex flex-col gap-2 rounded-md border border-blue-600 bg-blue-50 p-3 text-blue-900 sm:flex-row sm:items-center sm:justify-between" role="status">
        <div class="flex items-start gap-2">
          <RotateCcw class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
          <p class="text-sm">
            <span class="font-semibold">Laporan jadwal ini diminta direvisi.</span>
            Buka mode revisi untuk melihat catatan approver dan memperbaiki isian. Batas revisi akhir bulan jadwal.
          </p>
        </div>
        <button type="button" class="btn btn-primary shrink-0 px-4" :disabled="revisionLoading" @click="startRevision(revisionOffer.recordId)">
          <Loader2 v-if="revisionLoading" class="animate-spin" aria-hidden="true" />
          Mulai revisi
        </button>
      </div>

      <div v-if="revision" class="space-y-2 rounded-md border border-blue-600 bg-blue-50 p-3 text-blue-900" role="status">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
          <p class="flex items-start gap-2 text-sm">
            <RotateCcw class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <span>
              <span class="font-semibold">Mode revisi{{ revision.round > 1 ? `, putaran ${revision.round}` : '' }}.</span>
              Semua komponen bisa diubah. Tahap approval yang sudah menyetujui tetap berlaku.
              <span class="font-semibold">Batas revisi {{ formatDateTime(revision.deadline) }}.</span>
            </span>
          </p>
          <button type="button" class="btn btn-secondary shrink-0 px-3" @click="cancelRevision">Batalkan revisi</button>
        </div>
        <p class="rounded-md border border-blue-300 bg-white px-3 py-2 text-sm text-slate-900">
          <span class="font-semibold">Catatan approver{{ revision.approver ? ` (${revision.approver})` : '' }}:</span>
          {{ revision.notes || 'Tidak ada catatan.' }}
        </p>
      </div>

      <ReportProgressPanel
        v-model:status-filter="statusFilter"
        :total="componentsList.length"
        :done="doneCount"
        :flagged-count="revision ? revision.flaggedIds.length : 0"
        :show-requirement="canFill && !isUnscheduled"
        :panel-id="componentsPanelId"
      />

      <ReportComponentTable
        v-model:search="componentSearch"
        :components="filteredComponentsList"
        :status-filter="statusFilter"
        :panel-id="componentsPanelId"
        :flagged-ids="revision ? revision.flaggedIds : []"
        :presets="presets"
        :set-indicator="setIndicator"
        :apply-preset="applyPreset"
        :is-comp-done="isCompDone"
        :cond-class="condClass"
        :stock-list="stockList"
      />
    </template>

    <!-- Bar simpan: melayang di bawah, ruang cadangan pb-24 di atas agar komponen terakhir tidak tertutup -->
    <div
      v-if="canFill"
      class="fixed inset-x-3 bottom-3 z-40 mx-auto flex max-w-xl items-center justify-between gap-3 rounded-lg border border-slate-300 bg-white p-2.5 shadow-lg"
      role="region"
      aria-label="Simpan laporan"
    >
      <div class="min-w-0 pl-1">
        <p class="text-sm text-slate-900" aria-live="polite">
          <span class="font-bold">{{ doneCount }}</span> dari {{ componentsList.length }} komponen terisi
        </p>
        <p v-if="draftSavedAt" class="text-xs text-slate-700">Isian tersimpan di perangkat ini, {{ draftSavedAt }}</p>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <button v-if="draftSavedAt" type="button" class="btn btn-ghost px-3" @click="clearDraftAndReset">Kosongkan</button>
        <button type="button" class="btn btn-success px-4" :disabled="submitting" @click="triggerSaveReport">
          <Loader2 v-if="submitting" class="animate-spin" aria-hidden="true" />
          <Check v-else aria-hidden="true" />
          {{ revision ? 'Kirim revisi' : 'Kirim laporan' }}
        </button>
      </div>
    </div>

    <ReportSaveModal
      :show="showSaveModal"
      :machine="machine"
      :schedule-label="reportScheduleLabel"
      :schedule-status="reportScheduleStatus"
      :schedule-class="reportScheduleClass"
      :reported-count="doneCount"
      :component-count="componentsList.length"
      :is-revision="!!revision"
      v-model:start-time="startTime"
      v-model:end-time="endTime"
      :duration="calculatedDuration"
      v-model:notes="generalNotes"
      :submitting="submitting"
      @submit="submitReport"
      @close="showSaveModal = false"
    />

    <ReportAccessDeniedModal
      :show="showAccessDeniedModal"
      @close="showAccessDeniedModal = false"
      @back="router.visit('/')"
    />

    <MachineUnlockRequestModal
      :show="showUnlockModal"
      :machine="machine"
      :requested-period="selectedPeriod ? `${selectedPeriod.label} (${selectedPeriod.dateStr})` : null"
      :period-date="selectedPeriod ? dateKey(selectedPeriod.dueDate) : ''"
      @close="showUnlockModal = false"
      @submitted="m => { machine = { ...machine, ...m }; showUnlockModal = false; }"
    />
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { showAlert, showConfirm } from '../composables/useAlert.js';
import { useAuth } from '../composables/useAuth.js';
import { Info, Clock, Unlock, Loader2, Check, RotateCcw } from 'lucide-vue-next';
import PageHeader from '../components/PageHeader.vue';
import ReportMachineSelector from '../components/ReportMachineSelector.vue';
import ReportSchedulePanel from '../components/ReportSchedulePanel.vue';
import ReportProgressPanel from '../components/ReportProgressPanel.vue';
import ReportComponentTable from '../components/ReportComponentTable.vue';
import ReportSaveModal from '../components/ReportSaveModal.vue';
import ReportAccessDeniedModal from '../components/ReportAccessDeniedModal.vue';
import MachineUnlockRequestModal from '../components/MachineUnlockRequestModal.vue';
import { getMonthlyPeriods } from '../composables/useSchedulePeriods.js';

const { user, isAdmin } = useAuth();

// ── Machines list / combobox ───────────────────────────────────────────────
const machinesList = ref([]);
const machinesLoading = ref(true);
const selectedMachineId = ref('');
const machineSearch = ref('');

const pickMachine = (m) => {
  selectedMachineId.value = m.id;
  machineSearch.value = m.name;
  loadMachineData(m.id);
};

const goToMachineDetail = () => {
  if (machine.value) router.visit(`/machine/${machine.value.id}`);
};

const clearMachine = () => {
  machineSearch.value = '';
};

const loadMachinesList = async () => {
  machinesLoading.value = true;
  try {
    const res = await axios.get('/api/machines?lite=true');
    machinesList.value = res.data?.data ?? res.data ?? [];
  } catch (err) {
    console.error('Failed to load machines list:', err);
  } finally {
    machinesLoading.value = false;
  }
};

// ── Selected machine data ──────────────────────────────────────────────────
const machine = ref(null);
const loading = ref(false);
const submitting = ref(false);
const loadError = ref(null);
const componentsList = ref([]);

const machineId = computed(() => machine.value?.id ?? null);

// ── Role access check ──────────────────────────────────────────────────────
const roles = ref([]);
const rolesLoaded = ref(false);
const showAccessDeniedModal = ref(false);

const fetchRoles = async () => {
  try {
    const res = await axios.get('/api/roles');
    roles.value = res.data || [];
  } catch (e) {
    console.error('Failed to fetch roles:', e);
  } finally {
    rolesLoaded.value = true;
  }
};

const canCreateReport = computed(() => {
  if (isAdmin.value) return true;
  const role = roles.value.find(r => r.name === user.value?.role);
  return !!role?.can_report;
});

// ── Schedule selection ─────────────────────────────────────────────────────
const selectedPeriod = ref(null);
const isUnscheduled = ref(false);

// Admin-configured maintenance report window (H-x to H+y)
const maintenanceWindow = ref({ days_before: 2, days_after: 0 });
const fetchMaintenanceWindow = async () => {
  try {
    const res = await axios.get('/api/settings/maintenance-window');
    maintenanceWindow.value = {
      days_before: res.data.days_before ?? 2,
      days_after: res.data.days_after ?? 0,
    };
  } catch (e) {
    console.error('Failed to fetch maintenance window setting:', e);
  }
};

// ── Time inputs (no date , auto today) ────────────────────────────────────
const maintenanceDate = ref(new Date().toISOString().split('T')[0]);
const startTime = ref('');
const endTime = ref('');
const generalNotes = ref('');
const showSaveModal = ref(false);
const showUnlockModal = ref(false);
const presets = [
  { val: 100, label: 'OK' },
  { val: 80, label: 'Minor' },
  { val: 50, label: 'Medium' },
  { val: 0, label: 'Broken' }
];

const calculatedDuration = computed(() => {
  if (!startTime.value || !endTime.value) return 0;
  const [sh, sm] = startTime.value.split(':').map(Number);
  const [eh, em] = endTime.value.split(':').map(Number);
  let diff = (eh * 60 + em) - (sh * 60 + sm);
  if (diff < 0) diff += 1440;
  return diff;
});

// ── Helpers ────────────────────────────────────────────────────────────────
const formatTime = (date) =>
  `${String(date.getHours()).padStart(2,'0')}:${String(date.getMinutes()).padStart(2,'0')}`;

const formatDateStr = (date) =>
  date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

const dateKey = (date) => {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
};

const formatDateTime = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const condClass = (pct) => {
  if (pct < 50) return 'text-red-800';
  if (pct < 80) return 'text-amber-800';
  return 'text-emerald-800';
};

// ── Schedule Periods ───────────────────────────────────────────────────────
// Canonical due dates come from getMonthlyPeriods (backend-generated occurrences);
// this only layers progress/lock/label display fields on top.
const schedulePeriods = computed(() => {
  const today = new Date(); today.setHours(0,0,0,0);
  const rawPeriods = getMonthlyPeriods(machine.value?.schedules ?? [], today);
  if (!rawPeriods.length) return [];

  const sched = (machine.value?.schedules ?? []).find(s => s.id === rawPeriods[0].scheduleId);
  const intervalDays = Number(sched?.interval_days ?? 28);

  return rawPeriods.map((rawPeriod, idx) => {
    const due = rawPeriod.due;
    const diffDays = Math.ceil((due - today) / 86400000);
    let statusLabel, statusClass;
    if (diffDays > 1) { statusLabel = `${diffDays} hari lagi`; statusClass = 'bg-blue-50 text-blue-600'; }
    else if (diffDays === 1) { statusLabel = 'Besok'; statusClass = 'bg-amber-50 text-amber-600'; }
    else if (diffDays === 0) { statusLabel = 'Hari ini'; statusClass = 'bg-emerald-50 text-emerald-600'; }
    else { statusLabel = `Terlambat ${Math.abs(diffDays)} hari`; statusClass = 'bg-red-50 text-red-600'; }
    const periodDate = dateKey(due);
    const unlock = (machine.value?.unlock_periods ?? []).find(u => u.period_date === periodDate) ?? null;
    // Laporan jadwal ini yang sedang diminta revisi (belum dikerjakan pelapor)
    const revisionRecord = (machine.value?.records ?? []).find(record =>
      record.status === 'completed' &&
      !record.is_unscheduled &&
      record.latest_approval?.decision === 'revision' &&
      !record.latest_approval?.resolved_at &&
      String(record.schedule_id) === String(rawPeriod.scheduleId) &&
      String(record.scheduled_period_date).slice(0, 10) === periodDate
    );
    const revision = revisionRecord ? {
      recordId: revisionRecord.id,
      mine: String(revisionRecord.technician_id) === String(user.value?.id),
      // Batas revisi: akhir bulan jadwal (waktu setempat, sama dengan WIB bagi pengguna).
      expired: new Date() >= new Date(due.getFullYear(), due.getMonth() + 1, 1),
    } : null;
    const completedComponentIds = new Set(
      (machine.value?.records ?? [])
        .filter(record =>
          record.status === 'completed' &&
          !record.is_unscheduled &&
          record.latest_approval?.decision !== 'rejected' &&
          String(record.schedule_id) === String(rawPeriod.scheduleId) &&
          String(record.scheduled_period_date).slice(0, 10) === periodDate
        )
        .flatMap(record => (record.actions ?? []).map(action => String(action.machine_component_id)))
    );
    const componentCount = machine.value?.components?.length ?? 0;
    const progressCount = completedComponentIds.size;
    const progressPct = componentCount > 0 ? Math.round((progressCount / componentCount) * 100) : 0;

    // Period Locking Logic:
    // A period is LOCKED if:
    // 1. NOT within the admin-configured window (H-x to H+y)
    // 2. AND progress is 0% OR 100% (not currently being worked on)
    // 3. AND jadwal ini belum dibuka manual
    // Jadwal yang sudah punya laporan tidak ikut terkunci, isiannya tampil read-only.
    let isLocked = false;
    {
      const isWindowOpen = diffDays >= -maintenanceWindow.value.days_after && diffDays <= maintenanceWindow.value.days_before;
      // Buka kunci manual berlaku per jadwal (bukan per mesin) dan habis di akhir bulan jadwal.
      const isManuallyUnlocked = unlock?.status === 'approved';

      if (!isWindowOpen && progressCount === 0 && !isManuallyUnlocked) {
        isLocked = true;
      }
    }

    const label = intervalDays <= 14 ? `Week ${idx + 1}` : intervalDays <= 21 ? `Periode ${idx + 1}` : 'Bulan Ini';
    return {
      label,
      dateStr: formatDateStr(due),
      dueDate: due,
      scheduleId: rawPeriod.scheduleId,
      statusLabel,
      statusClass,
      diffDays,
      componentCount,
      progressCount,
      progressPct,
      unlock,
      revision,
      isLocked
    };
  });
});

const discardReportDraft = () => {
  startTime.value = '';
  endTime.value = '';
  generalNotes.value = '';
  showSaveModal.value = false;
};

const selectPeriod = async (period) => {
  const isCurrentPeriod = !isUnscheduled.value && selectedPeriod.value?.scheduleId === period.scheduleId && dateKey(selectedPeriod.value.dueDate) === dateKey(period.dueDate);
  if (isCurrentPeriod) return;
  revision.value = null;
  discardReportDraft();
  selectedPeriod.value = period;
  isUnscheduled.value = false;
  componentSearch.value = '';
  statusFilter.value = 'all';
  // Maintenance date always reflects the actual date the report is being made (today),
  // not the schedule's due date , otherwise lateness can never be detected on the backend.
  maintenanceDate.value = dateKey(new Date());
  applyPeriodProgress(period);
  restoreDraft();
};

const selectUnscheduled = async () => {
  if (isUnscheduled.value) return;
  revision.value = null;
  discardReportDraft();
  isUnscheduled.value = true;
  selectedPeriod.value = null;
  componentSearch.value = '';
  statusFilter.value = 'all';
  maintenanceDate.value = dateKey(new Date());
  resetComponentProgress();
  restoreDraft();
};

// ── Components Init ────────────────────────────────────────────────────────
const initializeComponents = () => {
  if (!machine.value) return;
  componentsList.value = (machine.value.components ?? []).map(comp => {
    const indicators = comp.indicators ?? [];
    const indicatorValues = {};
    indicators.forEach(ind => { indicatorValues[ind.id] = null; });
    return {
      id: comp.id,
      name: comp.name,
      category: comp.category,
      difficulty: comp.difficulty ?? null,
      specification: comp.specification,
      last_condition_pct: comp.last_condition_pct ?? 100,
      indicators,
      indicatorValues,
      inProgress: false,
      conditionPct: comp.last_condition_pct ?? 100,
      description: '',
      showNote: false,
      hasError: false,
      isLocked: false,
      lockStatus: '',
      is_component_replacement: false,
      stock_id: '',
      stock_qty_used: 1,
      hasStockError: false,
      _stockSearch: '',
      _stockDropdown: false,
    };
  });

  startTime.value = '';
  endTime.value = '';

  componentSearch.value = '';
  statusFilter.value = 'all';
  if (schedulePeriods.value.length > 0) {
    const urgent = schedulePeriods.value.find(p => p.diffDays <= 0) ?? schedulePeriods.value[0];
    selectPeriod(urgent);
  } else {
    selectUnscheduled();
  }
};

const resetComponentProgress = () => {
  componentsList.value.forEach(comp => {
    comp.indicatorValues = Object.fromEntries(comp.indicators.map(ind => [ind.id, null]));
    comp.inProgress = false;
    comp.conditionPct = comp.last_condition_pct;
    comp.description = '';
    comp.showNote = false;
    comp.hasError = false;
    comp.isLocked = false;
    comp.lockStatus = '';
    comp.is_component_replacement = false;
    comp.stock_id = '';
    comp.stock_qty_used = 1;
    comp.hasStockError = false;
    comp._stockSearch = '';
    comp._stockDropdown = false;
  });
};

const applyPeriodProgress = (period) => {
  resetComponentProgress();
  if (!machine.value || !period) return;

  const periodDate = dateKey(period.dueDate);
  const records = (machine.value.records ?? []).filter(record =>
    record.status === 'completed' &&
    !record.is_unscheduled &&
    record.latest_approval?.decision !== 'rejected' &&
    String(record.schedule_id) === String(period.scheduleId) &&
    String(record.scheduled_period_date).slice(0, 10) === periodDate
  );

  records.forEach(record => {
    (record.actions ?? []).forEach(action => {
      const component = componentsList.value.find(comp => String(comp.id) === String(action.machine_component_id));
      if (!component) return;

      component.inProgress = true;
      component.isLocked = true;
      const decision = record.latest_approval?.decision;
      component.lockStatus = decision === 'approved' ? 'Disetujui'
        : (decision === 'revision' && !record.latest_approval?.resolved_at) ? 'Perlu revisi'
        : 'Menunggu approval';
      component.conditionPct = action.condition_after_pct ?? component.conditionPct;
      component.description = action.description ?? component.description;
      component.is_component_replacement = action.action_type === 'replace';
      component.stock_id = action.stock_id ?? '';
      component.stock_qty_used = action.stock_qty_used ?? 1;
      (action.indicator_values ?? []).forEach(value => {
        component.indicatorValues[value.component_indicator_id] = Boolean(value.value);
      });
    });
  });

  // If the whole period is locked (outside H-2 to H-0 and no progress), lock all remaining components
  if (period.isLocked) {
    componentsList.value.forEach(comp => {
      if (!comp.isLocked) {
        comp.isLocked = true;
        comp.lockStatus = 'Jadwal Terkunci';
      }
    });
  }
};

// ── Machine load ───────────────────────────────────────────────────────────
const loadMachineData = async (id) => {
  if (!id) return;
  loading.value = true;
  loadError.value = null;
  machine.value = null;
  revision.value = null;
  componentsList.value = [];
  try {
    const res = await axios.get(`/api/machines/${id}`);
    machine.value = res.data;
    initializeComponents();
  } catch (err) {
    loadError.value = err.response?.data?.message || err.message || 'Gagal memuat data mesin.';
    showAlert('error', 'Gagal!', loadError.value);
  } finally {
    loading.value = false;
  }
};

// ── Indicator / manual actions ─────────────────────────────────────────────
const setIndicator = (comp, indId, value) => {
  // Toggle: if clicking the already-active value, clear to null
  if (comp.indicatorValues[indId] === value) {
    comp.indicatorValues[indId] = null;
  } else {
    comp.indicatorValues[indId] = value;
  }
  comp.inProgress = true;
  comp.hasError = false;
  const total = comp.indicators.length;
  const passes = comp.indicators.filter(i => comp.indicatorValues[i.id] === true).length;
  const filled = comp.indicators.filter(i => comp.indicatorValues[i.id] !== null).length;
  comp.conditionPct = total > 0 ? Math.round((passes / total) * 100) : 0;
  // If all indicators cleared, remove in-progress status
  if (filled === 0) comp.inProgress = false;
};

const applyPreset = (comp, value) => {
  comp.conditionPct = value;
  comp.inProgress = true;
  comp.hasError = false;
};

// ── isCompDone: komponen dianggap selesai jika semua indikator terisi (atau manual diisi) ──
const isCompDone = (comp) => {
  if (comp.indicators.length === 0) return comp.inProgress;
  return comp.indicators.every(ind => comp.indicatorValues[ind.id] !== null);
};

// ── Filter komponen ────────────────────────────────────────────────────────
const statusFilter = ref('all'); // all | todo | done | flagged
const componentSearch = ref('');
const componentsPanelId = 'report-components';

const filteredComponentsList = computed(() => {
  let components = componentsList.value;
  if (statusFilter.value === 'todo') components = components.filter(c => !isCompDone(c));
  if (statusFilter.value === 'done') components = components.filter(c => isCompDone(c));
  if (statusFilter.value === 'flagged') components = components.filter(c => revision.value?.flaggedIds.includes(String(c.id)));
  const q = componentSearch.value.trim().toLowerCase();
  if (q) {
    components = components.filter(c =>
      (c.name ?? '').toLowerCase().includes(q) ||
      (c.category ?? '').toLowerCase().includes(q) ||
      (c.specification ?? '').toLowerCase().includes(q)
    );
  }
  return components;
});

// ── Global stats ───────────────────────────────────────────────────────────
const doneCount = computed(() => componentsList.value.filter(c => isCompDone(c)).length);
const reportScheduleLabel = computed(() => {
  if (isUnscheduled.value) return 'Di Luar Jadwal';
  if (!selectedPeriod.value) return '-';
  return `${selectedPeriod.value.label} · ${selectedPeriod.value.dateStr}`;
});
const reportScheduleStatus = computed(() => {
  if (isUnscheduled.value) return 'Di luar jadwal';
  if (!selectedPeriod.value) return '-';
  // Status (tepat waktu / terlambat) mengikuti batas toleransi, tetapi jumlah hari
  // dihitung dari tanggal jadwal, sama dengan kartu jadwal dan daftar Machines.
  const daysPastGrace = -selectedPeriod.value.diffDays - maintenanceWindow.value.days_after;
  return daysPastGrace > 0
    ? `Terlambat ${-selectedPeriod.value.diffDays} hari`
    : 'Tepat waktu';
});
const reportScheduleClass = computed(() => {
  if (isUnscheduled.value) return 'text-slate-900';
  if (!selectedPeriod.value) return '';
  const daysPastGrace = -selectedPeriod.value.diffDays - maintenanceWindow.value.days_after;
  return daysPastGrace > 0 ? 'text-red-800' : 'text-emerald-800';
});

// ── Revisi ─────────────────────────────────────────────────────────────────
// Diisi saat pelapor membuka mode revisi untuk laporan yang diminta approver.
const revision = ref(null);
const revisionLoading = ref(false);

// Tawaran mode revisi: hanya untuk pembuat laporan, dan hanya sebelum batas akhir bulan.
const revisionOffer = computed(() => {
  const r = selectedPeriod.value?.revision;
  return r && r.mine && !r.expired ? r : null;
});

const prefillFromRecord = (record) => {
  resetComponentProgress();
  (record.actions ?? []).forEach(action => {
    const component = componentsList.value.find(comp => String(comp.id) === String(action.machine_component_id));
    if (!component) return;
    component.inProgress = true;
    component.conditionPct = action.condition_after_pct ?? component.conditionPct;
    component.description = action.description ?? '';
    component.showNote = !!action.description;
    component.is_component_replacement = action.action_type === 'replace';
    component.stock_id = action.stock_id ?? '';
    component.stock_qty_used = action.stock_qty_used ?? 1;
    (action.indicator_values ?? []).forEach(value => {
      component.indicatorValues[value.component_indicator_id] = Boolean(value.value);
    });
  });
  startTime.value = String(record.start_time ?? '').slice(0, 5);
  endTime.value = String(record.end_time ?? '').slice(0, 5);
  generalNotes.value = record.notes ?? '';
};

const startRevision = async (recordId) => {
  const record = (machine.value?.records ?? []).find(r => String(r.id) === String(recordId));
  if (!record) {
    showAlert('error', 'Laporan tidak ditemukan', 'Muat ulang halaman lalu coba lagi.');
    return;
  }
  revisionLoading.value = true;
  try {
    const { data } = await axios.get(`/api/approvals/${recordId}`);
    if (data.approval_status !== 'revision') {
      const expired = data.approval_status === 'revision_expired';
      showAlert('warning', expired ? 'Batas revisi sudah lewat' : 'Revisi tidak tersedia', expired
        ? 'Revisi hanya bisa dikerjakan sampai akhir bulan jadwal.'
        : 'Laporan ini tidak sedang diminta revisi.');
      return;
    }
    const period = schedulePeriods.value.find(p =>
      String(p.scheduleId) === String(record.schedule_id) &&
      dateKey(p.dueDate) === String(record.scheduled_period_date).slice(0, 10)
    );
    if (period) await selectPeriod(period);
    revision.value = {
      recordId,
      deadline: data.revision_deadline,
      notes: data.approval_notes,
      approver: data.approved_by,
      flaggedIds: (data.flagged_component_ids ?? []).map(String),
      round: data.revision_round ?? 1,
    };
    statusFilter.value = 'all';
    prefillFromRecord(record);
    restoreDraft();
  } catch (err) {
    showAlert('error', 'Gagal membuka revisi', err.response?.data?.message || err.message);
  } finally {
    revisionLoading.value = false;
  }
};

const cancelRevision = () => {
  revision.value = null;
  statusFilter.value = 'all';
  if (selectedPeriod.value) {
    applyPeriodProgress(selectedPeriod.value);
    discardReportDraft();
  }
  draftSavedAt.value = '';
};

// Kapan bar kirim tampil: jadwal terbuka dan belum punya laporan, di luar jadwal, atau sedang revisi.
const canFill = computed(() => {
  if (!machine.value) return false;
  if (revision.value || isUnscheduled.value) return true;
  const p = selectedPeriod.value;
  return !!p && !p.isLocked && p.progressCount === 0;
});

// ── Draf otomatis ──────────────────────────────────────────────────────────
// Isian disimpan di perangkat ini per akun, mesin, dan jadwal. Dihapus setelah laporan terkirim.
const draftSavedAt = ref('');

const draftKey = () => {
  if (!machine.value || !user.value?.id) return null;
  let scope = null;
  if (revision.value) scope = `rev:${revision.value.recordId}`;
  else if (isUnscheduled.value) scope = 'unscheduled';
  else if (selectedPeriod.value) scope = `${selectedPeriod.value.scheduleId}:${dateKey(selectedPeriod.value.dueDate)}`;
  return scope ? `tpm-report-draft:${user.value.id}:${machine.value.id}:${scope}` : null;
};

const saveDraft = () => {
  const key = draftKey();
  if (!key || !canFill.value) return;
  try {
    const comps = {};
    componentsList.value.filter(c => !c.isLocked && c.inProgress).forEach(c => {
      comps[c.id] = {
        indicatorValues: c.indicatorValues,
        conditionPct: c.conditionPct,
        description: c.description,
        showNote: c.showNote,
        replace: c.is_component_replacement,
        stockId: c.stock_id,
        stockQty: c.stock_qty_used,
      };
    });
    const hasContent = Object.keys(comps).length > 0 || startTime.value || endTime.value || generalNotes.value;
    if (!hasContent) {
      localStorage.removeItem(key);
      draftSavedAt.value = '';
      return;
    }
    localStorage.setItem(key, JSON.stringify({
      savedAt: Date.now(), comps, startTime: startTime.value, endTime: endTime.value, notes: generalNotes.value,
    }));
    draftSavedAt.value = formatTime(new Date());
  } catch (e) {
    // Penyimpanan penuh atau diblokir: laporan tetap bisa dikirim, hanya tanpa draf.
  }
};

const restoreDraft = () => {
  draftSavedAt.value = '';
  const key = draftKey();
  if (!key || !canFill.value) return;
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return;
    const draft = JSON.parse(raw);
    componentsList.value.forEach(c => {
      const d = draft.comps?.[c.id];
      if (!d || c.isLocked) return;
      Object.keys(c.indicatorValues).forEach(k => {
        if (d.indicatorValues && k in d.indicatorValues) c.indicatorValues[k] = d.indicatorValues[k];
      });
      c.conditionPct = d.conditionPct ?? c.conditionPct;
      c.description = d.description ?? '';
      c.showNote = !!d.showNote;
      c.is_component_replacement = !!d.replace;
      c.stock_id = d.stockId ?? '';
      c.stock_qty_used = d.stockQty ?? 1;
      c.inProgress = true;
    });
    startTime.value = draft.startTime ?? '';
    endTime.value = draft.endTime ?? '';
    generalNotes.value = draft.notes ?? '';
    draftSavedAt.value = formatTime(new Date(draft.savedAt));
  } catch (e) {
    localStorage.removeItem(key);
  }
};

const clearDraft = () => {
  const key = draftKey();
  if (key) localStorage.removeItem(key);
  draftSavedAt.value = '';
};

const clearDraftAndReset = async () => {
  const ok = await showConfirm('Kosongkan isian?', 'Semua isian yang belum dikirim akan dihapus dari perangkat ini.', { confirmText: 'Kosongkan', cancelText: 'Batal' });
  if (!ok) return;
  clearDraft();
  if (revision.value) {
    const record = (machine.value?.records ?? []).find(r => String(r.id) === String(revision.value.recordId));
    if (record) prefillFromRecord(record);
  } else {
    resetComponentProgress();
    discardReportDraft();
    if (selectedPeriod.value) applyPeriodProgress(selectedPeriod.value);
  }
};

let draftTimer = null;
watch([componentsList, startTime, endTime, generalNotes], () => {
  clearTimeout(draftTimer);
  draftTimer = setTimeout(saveDraft, 500);
}, { deep: true });

// ── Save / Submit ──────────────────────────────────────────────────────────
const scrollToComponent = (compId) => {
  nextTick(() => {
    const el = document.getElementById(`comp-${compId}`);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
};

const triggerSaveReport = () => {
  const open = componentsList.value.filter(c => !c.isLocked);
  const mustBeComplete = !isUnscheduled.value;
  const missing = [];
  let firstErrorId = null;

  if (mustBeComplete) {
    // Laporan terjadwal dan revisi: setiap komponen wajib terisi (OK atau Tidak OK).
    for (const comp of open) {
      const done = isCompDone(comp);
      comp.hasError = !done;
      if (!done) {
        missing.push(comp.name);
        firstErrorId ??= comp.id;
      }
    }
  } else {
    // Di luar jadwal: boleh sebagian, tetapi komponen yang sudah mulai diisi harus lengkap.
    if (!open.some(c => isCompDone(c))) {
      showAlert('warning', 'Belum ada yang diisi', 'Isi minimal satu komponen sebelum mengirim.');
      return;
    }
    for (const comp of open) {
      if (comp.indicators.length === 0) continue;
      const anyFilled = comp.indicators.some(ind => comp.indicatorValues[ind.id] !== null);
      comp.hasError = anyFilled && !isCompDone(comp);
      if (comp.hasError) {
        missing.push(comp.name);
        firstErrorId ??= comp.id;
      }
    }
  }

  if (missing.length) {
    statusFilter.value = 'all';
    componentSearch.value = '';
    scrollToComponent(firstErrorId);
    const names = missing.slice(0, 3).join(', ');
    const more = missing.length > 3 ? ` dan ${missing.length - 3} lainnya` : '';
    showAlert('warning', 'Masih ada komponen yang belum diisi', `${missing.length} komponen belum lengkap: ${names}${more}. Setiap indikator harus diisi OK atau Tidak OK.`);
    return;
  }

  // Komponen yang ditandai "Ganti" wajib punya stok pengganti
  let firstStockErrorId = null;
  for (const comp of open) {
    comp.hasStockError = comp.is_component_replacement && (!comp.stock_id || !comp.stock_qty_used || comp.stock_qty_used < 1);
    if (comp.hasStockError) firstStockErrorId ??= comp.id;
  }
  if (firstStockErrorId) {
    statusFilter.value = 'all';
    scrollToComponent(firstStockErrorId);
    showAlert('warning', 'Stok pengganti belum diisi', 'Komponen yang ditandai "Ganti" wajib memilih stok pengganti dan mengisi jumlah yang dipakai.');
    return;
  }

  showSaveModal.value = true;
};

const submitReport = async () => {
  const rows = componentsList.value.filter(c => !c.isLocked && (isUnscheduled.value ? isCompDone(c) : true));
  if (!rows.length) return;
  if (!startTime.value || !endTime.value) {
    showAlert('warning', 'Jam belum lengkap', 'Isi jam mulai dan jam selesai sebelum mengirim laporan.');
    return;
  }
  const isValidTime = (time) => /^([01]\d|2[0-3]):[0-5]\d$/.test(time);
  if (!isValidTime(startTime.value) || !isValidTime(endTime.value)) {
    showAlert('warning', 'Format jam tidak valid', 'Gunakan format 24 jam HH:MM, misalnya 08:30 atau 17:45.');
    return;
  }
  submitting.value = true;
  try {
    const actions = rows.map(row => {
      const action = {
        machine_component_id: row.id,
        action_type: row.is_component_replacement ? 'replace' : 'inspect',
        condition_before_pct: row.last_condition_pct,
        condition_after_pct: row.conditionPct,
        description: row.description || null,
      };
      if (row.is_component_replacement && row.stock_id) {
        action.stock_id = row.stock_id;
        action.stock_qty_used = row.stock_qty_used || 1;
      }
      if (row.indicators.length > 0) {
        action.indicator_values = row.indicators.map(ind => ({
          component_indicator_id: ind.id,
          value: row.indicatorValues[ind.id] === true
        }));
      }
      return action;
    });

    const timing = {
      start_time: startTime.value || null,
      end_time: endTime.value || null,
      duration_minutes: calculatedDuration.value,
      notes: generalNotes.value || null,
      actions,
    };

    let msg;
    if (revision.value) {
      await axios.put(`/api/records/${revision.value.recordId}/revise`, timing);
      msg = 'Revisi terkirim. Laporan kembali ke approver yang meminta revisi.';
    } else {
      const scheduleId = selectedPeriod.value?.scheduleId ?? null;
      await axios.post('/api/records', {
        machine_id: machineId.value,
        schedule_id: scheduleId,
        scheduled_period_date: selectedPeriod.value ? dateKey(selectedPeriod.value.dueDate) : null,
        is_unscheduled: isUnscheduled.value || !scheduleId,
        maintenance_date: maintenanceDate.value,
        status: 'completed',
        ...timing,
      });
      msg = user.value?.role === 'technician'
        ? 'Laporan terkirim. Menunggu approval manager atau admin.'
        : `Laporan tersimpan untuk ${rows.length} komponen.`;
    }
    clearDraft();
    await showAlert('success', revision.value ? 'Revisi terkirim' : 'Laporan terkirim', msg);
    showSaveModal.value = false;
    window.location.href = '/approvals';
  } catch (err) {
    const data = err.response?.data;
    const detail = data?.errors ? Object.values(data.errors).flat()[0] : null;
    showAlert('error', 'Gagal mengirim', data?.message || detail || err.message);
  } finally {
    submitting.value = false;
  }
};

// ── Stock list for component replacement ───────────────────────────────────
const stockList = ref([]);

// ── Mount ──────────────────────────────────────────────────────────────────
onMounted(async () => {
  // Load stocks in parallel (non-blocking)
  axios.get('/api/stocks').then(res => { stockList.value = res.data; }).catch(() => {});

  await loadMachinesList();
  await fetchRoles();
  await fetchMaintenanceWindow();

  if (!canCreateReport.value) {
    showAccessDeniedModal.value = true;
    return;
  }

  const params = new URLSearchParams(window.location.search);
  const queryId = params.get('machine');
  const reviseId = params.get('revise');
  if (queryId) {
    // Pre-fill combobox text from machines list or just ID
    selectedMachineId.value = String(queryId);
    await loadMachineData(queryId);
    // Set combobox display name after list loaded
    const found = machinesList.value.find(m => String(m.id) === String(queryId));
    if (found) machineSearch.value = found.name;
    if (reviseId && machine.value) await startRevision(reviseId);
  }
});

onUnmounted(() => {
  clearTimeout(draftTimer);
});
</script>

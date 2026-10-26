<template>
  <div class="w-full max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <PageHeader
    title="Approval Laporan"
      :subtitle="isApproverUser ? 'Review dan approve laporan maintenance dari teknisi' : 'Status laporan maintenance yang sudah kamu kirimkan'"
    />

    <!-- Tabs -->
    <div class="border-b border-slate-200">
      <nav class="flex gap-6 -mb-px">
        <button
          @click="currentTab = 'list'"
          :class="currentTab === 'list' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
          class="pb-3 border-b-2 text-sm font-semibold transition-all cursor-pointer bg-transparent border-0"
        >
          Approval Laporan
        </button>
        <button
          v-if="myUnlockRequests.length > 0"
          @click="currentTab = 'my-unlock'"
          :class="currentTab === 'my-unlock' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
          class="pb-3 border-b-2 text-sm font-semibold transition-all cursor-pointer bg-transparent border-0"
        >
          Pengajuan Buka Kunci
          <span v-if="myPendingUnlockCount > 0" class="ml-2 px-1.5 py-0.5 bg-amber-500 text-white text-[10px] rounded-full">{{ myPendingUnlockCount }}</span>
        </button>
        <button
          v-if="canApproveUnlock"
          @click="currentTab = 'unlock'"
          :class="currentTab === 'unlock' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
          class="pb-3 border-b-2 text-sm font-semibold transition-all cursor-pointer bg-transparent border-0"
        >
          Approval Kunci Mesin
          <span v-if="pendingUnlockCount > 0" class="ml-2 px-1.5 py-0.5 bg-red-500 text-white text-[10px] rounded-full">{{ pendingUnlockCount }}</span>
        </button>
        <button
          v-if="isAdmin"
          @click="currentTab = 'flow'"
          :class="currentTab === 'flow' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
          class="pb-3 border-b-2 text-sm font-semibold transition-all cursor-pointer bg-transparent border-0"
        >
          Alur Approval
        </button>
        <button
          v-if="isAdmin"
          @click="currentTab = 'roles'"
          :class="currentTab === 'roles' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
          class="pb-3 border-b-2 text-sm font-semibold transition-all cursor-pointer bg-transparent border-0"
        >
          Kelola Role
        </button>
      </nav>
    </div>

    <ApprovalFlowPanel
      v-if="currentTab === 'flow'"
      v-model:active-reporter-role="activeReporterRole"
      :flow-edit-mode="flowEditMode"
      :reporter-roles="reporterRoles"
      :approvable-roles="approvableRoles"
      :flow-steps-for-reporter="getFlowStepsForReporter(activeReporterRole)"
      :active-reporter-display-name="activeReporterDisplayName"
      :is-flow-config-valid="isFlowConfigValid"
      :saving-flow-config="savingFlowConfig"
      :has-custom-flow="hasCustomFlow(activeReporterRole)"
      :is-default="activeReporterRole === 'default'"
      @edit="flowEditMode = true"
      @cancel="cancelFlowEdit"
      @save="saveFlowConfig"
      @add-step="addStepForReporter(activeReporterRole)"
      @remove-step="(idx) => removeStepForReporter(activeReporterRole, idx)"
      @initialize-default="initializeWithDefaultSteps(activeReporterRole)"
      @customize="customizeFlow(activeReporterRole)"
      @reset-to-default="resetToDefault(activeReporterRole)"
      @update-step-role="({ index, value }) => getFlowStepsForReporter(activeReporterRole)[index].role = value"
    />

    <ApprovalRolesPanel
      v-else-if="currentTab === 'roles'"
      v-model:new-role="newRole"
      :role-edit-mode="roleEditMode"
      :local-roles="localRoles"
      :difficulty-options="difficultyOptions"
      :role-config-loading="roleConfigLoading"
      :is-new-role-valid="isNewRoleValid"
      :is-role-names-valid="isRoleNamesValid"
      :is-core-system-role="isCoreSystemRole"
      :is-system-role="isSystemRole"
      @edit="roleEditMode = true"
      @cancel="cancelRoleEdit"
      @save="saveAllRoles"
      @add-role="addNewRole"
      @delete-role="confirmDeleteRole"
      @toggle-difficulty="({ role, diffValue }) => toggleDifficulty(role, diffValue)"
      @update-role-name="({ role, value }) => role.name = value"
      @update-role-display-name="({ role, value }) => role.display_name = value"
      @toggle-can-approve="({ role, value }) => role.can_approve = value"
      @toggle-can-report="({ role, value }) => role.can_report = value"
      @toggle-can-approve-unlock="({ role, value }) => role.can_approve_unlock = value"
      @toggle-data-permissions="({ role, value }) => role.data_permissions = value"
    />

    <ApprovalUnlockPanel
      v-else-if="currentTab === 'unlock'"
      v-model:current-page="unlockCurrentPage"
      v-model:per-page="unlockPerPage"
      :items="unlockRequests"
      :loading="loadingUnlock"
      :format-date-time="formatDateTime"
      @refresh="loadUnlockRequests"
      @go-to-machine="goToMachine"
    />

    <MyUnlockRequestsPanel
      v-else-if="currentTab === 'my-unlock'"
      :items="myUnlockRequests"
      :loading="loadingMyUnlock"
      :format-date-time="formatDateTime"
      @refresh="loadMyUnlockRequests"
      @go-to-machine="goToMachine"
    />

    <ApprovalListPanel
      v-else
      v-model:search-query="searchQuery"
      v-model:active-filter="activeFilter"
      v-model:sort-order="sortOrder"
      v-model:current-page="currentPage"
      v-model:per-page="perPage"
      v-model:filter-month="filterMonth"
      v-model:city-filter="cityFilter"
      :items="items"
      :loading="loading"
      :is-approver-user="isApproverUser"
      :current-user="currentUser"
      :available-months="availableMonths"
      :filtered-items="filteredItems"
      :paginated-items="paginatedItems"
      :can-decide="canDecide"
      :format-date-time="formatDateTime"
      :format-duration="formatDuration"
      :format-time="formatTime"
      :get-replace-count="getReplaceCount"
      :get-inspect-count="getInspectCount"
      :status-badge-class="statusBadgeClass"
      :status-dot-class="statusDotClass"
      :status-label="statusLabel"
      :initials="initials"
      :go-to-machine="goToMachine"
      :go-to-report="goToReport"
      :approval-columns="approvalColumns"
      :pending-count="pendingCount"
      :approved-count="approvedCount"
      :rejected-count="rejectedCount"
      @open-details="openDetails"
      @open-notes="openNotes"
      @open-decide="({ item, decision }) => openDecide(item, decision)"
      :select-mode="bulkSelectMode"
      :selected-ids="selectedRecordIds"
      @toggle-select-mode="toggleBulkSelectMode"
      @toggle-select="toggleBulkSelect"
      @select-all-decidable="selectAllDecidable"
      @clear-selection="clearBulkSelection"
      @bulk-decide="openBulkDecide"
    />
  </div>

  <!-- Decide Modal -->
  <ApprovalDecideModal
    :show="decideModal.show"
    :item="decideModal.item"
    :decision="decideModal.decision"
    :loading="deciding"
    @close="decideModal.show = false"
    @submit="submitDecision"
  />

  <!-- Bulk Decide Modal -->
  <ApprovalBulkDecideModal
    :show="bulkModal.show"
    :decision="bulkModal.decision"
    :items="bulkModal.items"
    :errors="bulkModal.errors"
    :loading="bulkModal.loading"
    @close="bulkModal.show = false"
    @submit="submitBulkDecision"
    @remove="removeFromBulk"
  />

  <!-- Detail Actions Modal -->
  <ApprovalDetailModal
    :show="detailModal.show"
    :item="detailModal.item"
    :can-decide="detailCanDecide"
    @close="detailModal.show = false"
    @decide="openDecideFromDetail"
  />

  <!-- Approval Notes Modal -->
  <ApprovalNotesModal
    :show="notesModal.show"
    :item="notesModal.item"
    @close="notesModal.show = false"
  />

</template>

<script setup>
import { ref, computed, onMounted, watch, watchEffect } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { useAuth } from '../composables/useAuth.js';
import PageHeader from '../components/PageHeader.vue';
import Button from '../../views/components/ui/button/Button.vue';
import ApprovalDecideModal from '../components/ApprovalDecideModal.vue';
import ApprovalDetailModal from '../components/ApprovalDetailModal.vue';
import ApprovalBulkDecideModal from '../components/ApprovalBulkDecideModal.vue';
import ApprovalNotesModal from '../components/ApprovalNotesModal.vue';
import ApprovalListPanel from '../components/ApprovalListPanel.vue';
import ApprovalFlowPanel from '../components/ApprovalFlowPanel.vue';
import ApprovalRolesPanel from '../components/ApprovalRolesPanel.vue';
import ApprovalUnlockPanel from '../components/ApprovalUnlockPanel.vue';
import MyUnlockRequestsPanel from '../components/MyUnlockRequestsPanel.vue';
import { showAlert, showConfirm } from '../composables/useAlert.js';

const loading = ref(true);
const deciding = ref(false);
const items = ref([]);
const unlockRequests = ref([]);
const loadingUnlock = ref(false);
const myUnlockRequests = ref([]);
const loadingMyUnlock = ref(false);
const activeFilter = ref('all');
const searchQuery = ref('');
const sortOrder = ref('newest');
const currentPage = ref(1);
const perPage = ref(5);
const unlockCurrentPage = ref(1);
const unlockPerPage = ref(5);
const filterMonth = ref(''); // '' = all months, 'YYYY-MM' = specific month
const cityFilter = ref('all'); // 'all', 'sby', 'pasuruan'

const currentTab = ref('list'); // 'list', 'flow', or 'roles'
const activeReporterRole = ref('default');
const localFlowSteps = ref([]);
const savingFlowConfig = ref(false);
const flowEditMode = ref(false);
const flowStepsBackup = ref([]);

const localRoles = ref([]);
const rolesBackup = ref([]);
const newRole = ref({ name: '', display_name: '', can_approve: true, can_report: false, can_approve_unlock: false, data_permissions: [], is_active: true });
const roleConfigLoading = ref(false);
const roleEditMode = ref(false);
const cloneRole = r => ({
  ...r,
  required_difficulties: [...(r.required_difficulties || [])],
  data_permissions: [...(r.data_permissions || [])],
});

const difficultyOptions = [
  { value: 'berat', label: 'Berat' },
  { value: 'sedang', label: 'Sedang' },
  { value: 'ringan', label: 'Ringan' },
  { value: 'none', label: 'Tanpa Kategori' },
];

const approvalColumns = [
  { key: 'machine_name',     label: 'Mesin & Waktu',    width: 'w-[30%]', cellClass: 'align-top break-words' },
  { key: 'actions_summary',  label: 'Tindakan',          width: 'w-[28%]', cellClass: 'align-top break-words' },
  { key: 'approval_status',  label: 'Status',            width: 'w-[26%]', cellClass: 'align-top break-words' },
];

const { isAdmin, user: currentUser, authReady } = useAuth();

// Default city filter to user's city (one-time only, don't override user's manual selection)
const cityFilterInitialized = ref(false);
watch(() => currentUser.value?.city, (city) => {
  if (city && city !== 'both' && !cityFilterInitialized.value) {
    cityFilter.value = city;
    cityFilterInitialized.value = true;
  }
}, { immediate: true });

const decideModal = ref({ show: false, item: null, decision: 'approved', notes: '' });
const detailModal = ref({ show: false, item: null });
const notesModal = ref({ show: false, item: null });
const roles = ref([]);

const getReplaceCount = (actions) => {
  if (!actions) return 0;
  return actions.filter(a => a.action_type === 'replace').length;
};

const getInspectCount = (actions) => {
  if (!actions) return 0;
  return actions.filter(a => a.action_type !== 'replace').length;
};

const openDetails = async (item) => {
  detailModal.value = { show: true, item };
  try {
    const res = await axios.get(`/api/approvals/${item.record_id}`);
    detailModal.value = { show: true, item: { ...item, ...res.data } };
  } catch (e) {
    console.error('Failed to load detail:', e);
  }
};

const openNotes = (item) => {
  notesModal.value = { show: true, item };
};

const openDecideFromDetail = (decision) => {
  if (!detailModal.value.item) return;
  openDecide(detailModal.value.item, decision);
};

const loadData = async () => {
  loading.value = true;
  try {
    const [approvalsRes, rolesRes, flowConfigRes] = await Promise.all([
      axios.get('/api/approvals'),
      axios.get('/api/roles'),
      axios.get('/api/approval-flow'),
    ]);
    items.value = Array.isArray(approvalsRes.data) ? approvalsRes.data : [];
    roles.value = Array.isArray(rolesRes.data) ? rolesRes.data : [];
    localRoles.value = roles.value.map(cloneRole);
    rolesBackup.value = roles.value.map(cloneRole);
    localFlowSteps.value = Array.isArray(flowConfigRes.data?.steps) ? flowConfigRes.data.steps.map(s => ({ ...s })) : [];
    flowStepsBackup.value = localFlowSteps.value.map(s => ({ ...s }));
  } catch (e) {
    console.error(e);
    showAlert('error', 'Gagal Memuat', e.response?.data?.message || 'Terjadi kesalahan saat memuat data.');
    items.value = [];
    roles.value = [];
    localRoles.value = [];
    localFlowSteps.value = [];
  } finally {
    loading.value = false;
  }
};

const canApproveUnlock = computed(() => {
  if (isAdmin.value) return true;
  const role = currentUser.value?.role;
  return roles.value.some(r => r.name === role && r.can_approve_unlock);
});

const loadUnlockRequests = async () => {
  if (!canApproveUnlock.value) return;
  loadingUnlock.value = true;
  try {
    const res = await axios.get('/api/machines/unlock-history');
    unlockRequests.value = Array.isArray(res.data) ? res.data : [];
  } catch (e) {
    console.error('Failed to load unlock requests:', e);
  } finally {
    loadingUnlock.value = false;
  }
};

const pendingUnlockCount = computed(() => unlockRequests.value.filter(r => r.unlock_status === 'pending').length);
const myPendingUnlockCount = computed(() => myUnlockRequests.value.filter(r => r.unlock_status === 'pending').length);

const loadMyUnlockRequests = async () => {
  loadingMyUnlock.value = true;
  try {
    const res = await axios.get('/api/machines/my-unlock-requests');
    myUnlockRequests.value = Array.isArray(res.data) ? res.data : [];
  } catch (e) {
    console.error('Failed to load my unlock requests:', e);
  } finally {
    loadingMyUnlock.value = false;
  }
};

onMounted(() => {
  if (authReady.value) {
    loadData();
    loadMyUnlockRequests();
    if (canApproveUnlock.value) loadUnlockRequests();
  }
});

watch(canApproveUnlock, (val) => {
  if (val && unlockRequests.value.length === 0 && !loadingUnlock.value) {
    loadUnlockRequests();
  }
});

watch(authReady, (ready) => {
  if (ready && items.value.length === 0 && !loading.value) {
    loadData();
    loadMyUnlockRequests();
    if (canApproveUnlock.value) loadUnlockRequests();
  }
});

const approvingRoleNames = computed(() => roles.value.filter(r => r.can_approve).map(r => r.name));
const approvableRoles = computed(() => roles.value.filter(r => r.can_approve && r.is_active));
const isApproverUser = computed(() => {
  const role = currentUser.value?.role;
  return role === 'admin' || approvingRoleNames.value.includes(role);
});

// Base filter: city + month + search (without status tab filter) — used for stat counts
const baseFilteredItems = computed(() => {
  let list = items.value;
  if (cityFilter.value !== 'all') {
    list = list.filter(i => i.machine_kota === cityFilter.value);
  }
  if (filterMonth.value) {
    list = list.filter(i => {
      const d = new Date(i.created_at);
      const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
      return key === filterMonth.value;
    });
  }
  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter(i =>
      (i.machine_name && i.machine_name.toLowerCase().includes(q)) ||
      (i.technician_name && i.technician_name.toLowerCase().includes(q))
    );
  }
  return list;
});

const myPendingItems = computed(() => {
  const role = currentUser.value?.role;
  const base = baseFilteredItems.value;
  if (role === 'admin') return base.filter(i => i.approval_status === 'pending');
  if (!isApproverUser.value) return base.filter(i => i.approval_status === 'pending');
  return base.filter(i => i.approval_status === 'pending' && i.pending_role === role);
});
const pendingCount  = computed(() => myPendingItems.value.length);
const approvedCount = computed(() => baseFilteredItems.value.filter(i => i.approval_status === 'approved').length);
const rejectedCount = computed(() => baseFilteredItems.value.filter(i => i.approval_status === 'rejected').length);

const detailCanDecide = computed(() => canDecide(detailModal.value.item));

const availableMonths = computed(() => {
  const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const seen = new Map();
  items.value.forEach(i => {
    if (!i.created_at) return;
    const d = new Date(i.created_at);
    const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    if (!seen.has(key)) {
      seen.set(key, { value: key, label: `${monthNames[d.getMonth()]} ${d.getFullYear()}` });
    }
  });
  return Array.from(seen.values()).sort((a, b) => b.value.localeCompare(a.value));
});

const filterTabsWithCount = computed(() => [
  { value: 'all',      label: 'Semua',    count: baseFilteredItems.value.length },
  { value: 'pending',  label: isApproverUser.value ? 'Menunggu Anda' : 'Menunggu', count: pendingCount.value },
  { value: 'approved', label: 'Disetujui', count: approvedCount.value },
  { value: 'rejected', label: 'Ditolak',  count: rejectedCount.value },
]);

const filteredItems = computed(() => {
  let list = baseFilteredItems.value;
  if (activeFilter.value === 'pending') {
    list = myPendingItems.value;
  } else if (activeFilter.value !== 'all') {
    list = list.filter(i => i.approval_status === activeFilter.value);
  }

  const newestFirst = (a, b) => new Date(b.created_at ?? 0) - new Date(a.created_at ?? 0);
  if (sortOrder.value === 'oldest') {
    return [...list].sort((a, b) => -newestFirst(a, b));
  }
  if (sortOrder.value === 'pending_first') {
    return [...list].sort((a, b) => {
      const statusDiff = Number(a.approval_status !== 'pending') - Number(b.approval_status !== 'pending');
      return statusDiff || newestFirst(a, b);
    });
  }
  return [...list].sort(newestFirst);
});

const paginatedItems = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  return filteredItems.value.slice(start, start + perPage.value);
});

watch([activeFilter, searchQuery, sortOrder, perPage, filterMonth, cityFilter], () => { currentPage.value = 1; });

const openDecide = (item, decision) => {
  decideModal.value = { show: true, item, decision };
};

const submitDecision = async (notes) => {
    deciding.value = true;
    try {
      await axios.post(`/api/approvals/${decideModal.value.item.record_id}/decide`, {
        decision: decideModal.value.decision,
        notes: notes || null,
      });
      // Show success notification based on decision
      const decisionText = decideModal.value.decision === 'approved' ? 'disetujui' : 'ditolak';
      showAlert('success', 'Berhasil', `Laporan berhasil ${decisionText}.`);
      decideModal.value.show = false;
      detailModal.value.show = false;
      await loadData();
    } catch (e) {
      showAlert('error', 'Gagal Memproses', e.response?.data?.message || e.message);
    } finally {
      deciding.value = false;
    }
};

// Mode Pilih & bulk approve. State dipegang di sini, panel dan modal hanya menampilkan.
const bulkSelectMode = ref(false);
const selectedItems = ref([]);
const selectedRecordIds = computed(() => selectedItems.value.map(item => item.record_id));
const bulkModal = ref({ show: false, decision: 'approved', items: [], errors: {}, loading: false });

const toggleBulkSelectMode = () => {
  bulkSelectMode.value = !bulkSelectMode.value;
  if (!bulkSelectMode.value) selectedItems.value = [];
};

const toggleBulkSelect = (row) => {
  if (!canDecide(row)) return;
  const exists = selectedRecordIds.value.includes(row.record_id);
  selectedItems.value = exists
    ? selectedItems.value.filter(item => item.record_id !== row.record_id)
    : [...selectedItems.value, row];
};

const selectAllDecidable = () => {
  selectedItems.value = filteredItems.value.filter(canDecide);
};

const clearBulkSelection = () => {
  selectedItems.value = [];
};

const openBulkDecide = (decision) => {
  if (selectedItems.value.length === 0) return;
  bulkModal.value = { show: true, decision, items: [...selectedItems.value], errors: {}, loading: false };
};

const removeFromBulk = (recordId) => {
  bulkModal.value.items = bulkModal.value.items.filter(item => item.record_id !== recordId);
  selectedItems.value = selectedItems.value.filter(item => item.record_id !== recordId);
};

const submitBulkDecision = async ({ decision, items }) => {
  bulkModal.value.loading = true;
  try {
    const res = await axios.post('/api/approvals/bulk-decide', { decision, items });
    const { success_count, failed_count, results } = res.data;

    const succeededIds = results.filter(r => r.ok).map(r => r.record_id);
    const errors = Object.fromEntries(results.filter(r => !r.ok).map(r => [r.record_id, r.message]));

    // Yang berhasil keluar dari daftar. Yang gagal tetap terpilih agar bisa dicoba lagi.
    selectedItems.value = selectedItems.value.filter(item => !succeededIds.includes(item.record_id));
    bulkModal.value.items = bulkModal.value.items.filter(item => !succeededIds.includes(item.record_id));
    bulkModal.value.errors = errors;

    const decisionText = decision === 'approved' ? 'disetujui' : 'ditolak';
    if (failed_count === 0) {
      bulkModal.value.show = false;
      bulkSelectMode.value = false;
      showAlert('success', 'Berhasil', `${success_count} laporan berhasil ${decisionText}.`);
    } else {
      showAlert('warning', 'Sebagian Gagal', `${success_count} laporan ${decisionText}, ${failed_count} gagal. Periksa pesan di setiap laporan.`);
    }
    await loadData();
  } catch (e) {
    showAlert('error', 'Gagal Memproses', e.response?.data?.message || e.message);
  } finally {
    bulkModal.value.loading = false;
  }
};

const canDecide = (item) => {
  if (!item || !item.approval_status || !item.pending_role) return false;
  const role = currentUser.value?.role;
  if (role === 'admin') return true;
  if (!approvingRoleNames.value.includes(role)) return false;
  return item.approval_status === 'pending' && role === item.pending_role;
};

const reporterRoles = computed(() => {
  const list = roles.value.filter(r => r.is_active && r.can_report);
  return list;
});

const defaultFlowSteps = computed(() => localFlowSteps.value.filter(s => s.reporter_role === 'default'));

const hasCustomFlow = (reporterRole) => {
  if (reporterRole === 'default') return true;
  return localFlowSteps.value.some(s => s.reporter_role === reporterRole);
};

const getFlowStepsForReporter = (reporterRole) => {
  const steps = localFlowSteps.value.filter(s => s.reporter_role === reporterRole);
  if (steps.length > 0 || reporterRole === 'default') return steps;
  // Fallback to default
  return localFlowSteps.value.filter(s => s.reporter_role === 'default');
};

const addStepForReporter = (reporterRole) => {
  const steps = getFlowStepsForReporter(reporterRole);
  if (steps.length < 10) {
    localFlowSteps.value.push({
      reporter_role: reporterRole,
      role: '',
      step_order: steps.length + 1,
      is_active: true
    });
  }
};

const removeStepForReporter = (reporterRole, indexInGroup) => {
  let count = 0;
  const globalIndex = localFlowSteps.value.findIndex(s => {
    if (s.reporter_role === reporterRole) {
      if (count === indexInGroup) return true;
      count++;
    }
    return false;
  });
  
  if (globalIndex !== -1) {
    localFlowSteps.value.splice(globalIndex, 1);
    let newOrder = 1;
    localFlowSteps.value.forEach(s => {
      if (s.reporter_role === reporterRole) {
        s.step_order = newOrder++;
      }
    });
  }
};

const initializeWithDefaultSteps = (reporterRole) => {
  localFlowSteps.value.push({
    reporter_role: reporterRole,
    role: '',
    step_order: 1,
    is_active: true
  });
};

const customizeFlow = (reporterRole) => {
  // Copy default flow steps as a starting point for this role's custom flow
  const defaultSteps = localFlowSteps.value.filter(s => s.reporter_role === 'default');
  defaultSteps.forEach((s, i) => {
    localFlowSteps.value.push({
      reporter_role: reporterRole,
      role: s.role,
      step_order: i + 1,
      is_active: true
    });
  });
  flowEditMode.value = true;
};

const resetToDefault = (reporterRole) => {
  // Remove all custom steps for this role so it falls back to default
  localFlowSteps.value = localFlowSteps.value.filter(s => s.reporter_role !== reporterRole);
};

const activeReporterDisplayName = computed(() => {
  if (activeReporterRole.value === 'default') return 'Default';
  const role = roles.value.find(r => r.name === activeReporterRole.value);
  return role ? (role.display_name || role.name) : activeReporterRole.value;
});

const isFlowConfigValid = computed(() => {
  return localFlowSteps.value.length > 0 && localFlowSteps.value.every(s => s.role);
});

const cancelFlowEdit = () => {
  localFlowSteps.value = flowStepsBackup.value.map(s => ({ ...s }));
  flowEditMode.value = false;
};

const saveFlowConfig = async () => {
  if (!isFlowConfigValid.value) return;
  savingFlowConfig.value = true;
  try {
    await axios.put('/api/approval-flow', {
      steps: localFlowSteps.value.map(s => ({
        reporter_role: s.reporter_role,
        role: s.role
      }))
    });
    showAlert('success', 'Berhasil', 'Alur approval berhasil disimpan.');
    flowEditMode.value = false;
    await loadData();
  } catch (e) {
    showAlert('error', 'Gagal Menyimpan', e.response?.data?.message || e.message);
  } finally {
    savingFlowConfig.value = false;
  }
};

const isNewRoleValid = computed(() => {
  return roles.value.every(r => r.name !== newRole.value.name) &&
    /^[a-z0-9_]+$/.test(newRole.value.name) &&
    newRole.value.display_name.trim().length > 0;
});

const isCoreSystemRole = (role) => {
  return ['admin', 'technician'].includes(role.name);
};

const isSystemRole = (role) => {
  return isCoreSystemRole(role) || role.is_manager;
};

const isRoleNamesValid = computed(() => {
  const names = localRoles.value.map(r => r.name.trim().toLowerCase());
  if (new Set(names).size !== names.length) return false;
  return localRoles.value.every(r => {
    const name = r.name.trim();
    if (!name) return false;
    if (!/^[a-z0-9_]+$/.test(name)) return false;
    const originalName = rolesBackup.value.find(rb => rb.id === r.id)?.name;
    if (isCoreSystemRole(r) && name !== originalName) return false;
    return true;
  });
});

const toggleDifficulty = (role, diffValue) => {
  if (!role.required_difficulties) role.required_difficulties = [];
  const idx = role.required_difficulties.indexOf(diffValue);
  if (idx === -1) {
    role.required_difficulties.push(diffValue);
  } else {
    role.required_difficulties.splice(idx, 1);
  }
};

const addNewRole = async () => {
  if (!isNewRoleValid.value) return;
  roleConfigLoading.value = true;
  try {
    await axios.post('/api/roles', { ...newRole.value });
    newRole.value = { name: '', display_name: '', can_approve: true, can_report: false, can_approve_unlock: false, data_permissions: [], is_active: true };
    await loadData();
    showAlert('success', 'Berhasil', 'Role baru berhasil ditambahkan.');
  } catch (e) {
    showAlert('error', 'Gagal Menyimpan', e.response?.data?.message || e.message);
  } finally {
    roleConfigLoading.value = false;
  }
};

const cancelRoleEdit = () => {
  localRoles.value = rolesBackup.value.map(cloneRole);
  roleEditMode.value = false;
};

const saveAllRoles = async () => {
  roleConfigLoading.value = true;
  try {
    await axios.put('/api/roles/bulk', {
      roles: localRoles.value.map(r => ({
        id: r.id,
        name: r.name,
        display_name: r.display_name,
        can_approve: r.can_approve,
        can_report: r.can_report,
        can_approve_unlock: r.can_approve_unlock || false,
        data_permissions: r.data_permissions || [],
        required_difficulties: r.required_difficulties || [],
      }))
    });
    showAlert('success', 'Berhasil', 'Semua role berhasil disimpan.');
    roleEditMode.value = false;
    await loadData();
  } catch (e) {
    showAlert('error', 'Gagal Menyimpan', e.response?.data?.message || e.message);
  } finally {
    roleConfigLoading.value = false;
  }
};

const confirmDeleteRole = async (role) => {
  const confirmed = await showConfirm('Hapus Role?', `Yakin ingin menghapus role ${role.display_name}?`);
  if (!confirmed) return;
  roleConfigLoading.value = true;
  try {
    await axios.delete(`/api/roles/${role.id}`);
    await loadData();
    showAlert('success', 'Berhasil', `Role ${role.display_name} berhasil dihapus.`);
  } catch (e) {
    showAlert('error', 'Gagal Menghapus', e.response?.data?.message || e.message);
  } finally {
    roleConfigLoading.value = false;
  }
};

const formatDuration = (minutes) => {
  if (minutes === null || minutes === undefined) return '-';
  if (minutes < 60) return `${minutes} menit`;
  const h = Math.floor(minutes / 60);
  const rem = minutes % 60;
  return rem ? `${h} jam ${rem} menit` : `${h} jam`;
};

const formatTime = (timeStr) => {
  if (!timeStr) return '-';
  const parts = timeStr.split(':');
  if (parts.length >= 2) {
    return `${parts[0].padStart(2, '0')}:${parts[1].padStart(2, '0')}`;
  }
  return timeStr;
};

const formatDateTime = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const goToMachine = (machineId) => {
  if (machineId) router.visit(`/machine/${machineId}`);
};

const goToReport = (machineId) => {
  if (machineId) router.visit(`/report?machine=${machineId}`);
};

const initials = (name) => {
  if (!name) return '?';
  return name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
};

const statusLabel = (s) => ({ pending: 'Menunggu', approved: 'Disetujui', rejected: 'Ditolak' }[s] ?? s);

const statusBadgeClass = (s) => ({
  pending:  'bg-amber-100 text-amber-700',
  approved: 'bg-green-100 text-green-700',
  rejected: 'bg-red-100 text-red-700',
}[s] ?? 'bg-slate-100 text-slate-600');

const statusDotClass = (s) => ({
  pending:  'bg-amber-500',
  approved: 'bg-green-500',
  rejected: 'bg-red-500',
}[s] ?? 'bg-slate-400');
</script>

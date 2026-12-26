<template>
  <div class="space-y-4">
    <!-- Gagal memuat -->
    <div v-if="loadError" role="alert" class="panel flex flex-wrap items-center justify-between gap-3 border-red-300 bg-red-50 p-4">
      <p class="text-sm font-semibold text-red-800">Data dashboard gagal dimuat. Periksa koneksi, lalu coba lagi.</p>
      <button type="button" class="btn btn-secondary" @click="loadData">Coba lagi</button>
    </div>

    <!-- Hal yang perlu dikerjakan lebih dulu (alert), lalu ringkasan kondisi mesin -->
    <div class="grid gap-4 lg:grid-cols-3">
      <DashboardAlertPanel
        class="lg:col-span-2"
        :alerts="maintenanceAlerts"
        :loading="loading"
        @view-all="router.visit('/machines')"
        @click-alert="(a) => router.visit(`/machine/${a.machine_id}`)"
      />
      <div v-if="loading" class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-2" aria-hidden="true">
        <div v-for="i in 4" :key="i" class="panel h-20 animate-pulse bg-slate-100"></div>
      </div>
      <DashboardStats v-else :machines="cityFilteredMachines" />
    </div>

    <!-- Laporan / Status Mesin -->
    <section class="panel" aria-label="Laporan dan status mesin">
      <div class="border-b border-slate-200 px-4 py-3 md:px-5">
        <SegmentTabs v-model="dashboardTab" :tabs="tabs" label="Tampilan dashboard" :panel-id="panelId" />
      </div>

      <div
        :id="panelId"
        role="tabpanel"
        :aria-labelledby="`${panelId}-tab-${dashboardTab}`"
        class="min-h-[70svh] p-4 md:p-5"
      >
        <template v-if="dashboardTab === 'machines'">
          <DashboardFilters
            id-prefix="dash-machines"
            v-model:search="machineSearch"
            v-model:city="machineKota"
            v-model:location="locationSearch"
            :selected-location="selectedLocation"
            :locations="uniqueLocations"
            v-model:sort="machineSort"
            :show-sort="true"
            :has-both-cities="hasBothCities"
            @select-location="selectLocation"
            @clear-location="clearLocation"
          />
          <p v-if="!loading" class="mb-4 mt-3 text-sm text-slate-700" aria-live="polite">
            <span class="font-semibold text-slate-900">{{ filteredMachines.length }}</span> mesin ditampilkan
          </p>
          <DashboardMachineSection
            :machines="filteredMachines"
            :loading="loading"
            v-model:page="currentPage"
            v-model:per-page="perPage"
          />
        </template>

        <template v-else>
          <div v-if="loading" class="animate-pulse space-y-4" role="status" aria-live="polite">
            <span class="sr-only">Memuat laporan</span>
            <div class="h-16 w-full rounded-lg bg-slate-100"></div>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
              <div v-for="i in 4" :key="i" class="h-20 rounded-lg bg-slate-100"></div>
            </div>
            <div class="h-64 w-full rounded-lg bg-slate-100"></div>
          </div>
          <DashboardReportPanel
            v-else
            :machines="reportMachines"
            v-model:search="machineSearch"
            v-model:city="machineKota"
            v-model:location="locationSearch"
            v-model:selectedMonth="selectedMonth"
            :refreshing="refreshing"
            :can-see-summary="can('dashboard.summary')"
            :selected-location="selectedLocation"
            :locations="uniqueLocations"
            :has-both-cities="hasBothCities"
            @select-location="selectLocation"
            @clear-location="clearLocation"
          />
        </template>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { useAuth } from '../composables/useAuth.js';
import DashboardAlertPanel from '../components/DashboardAlertPanel.vue';
import DashboardReportPanel from '../components/DashboardReportPanel.vue';
import DashboardStats from '../components/DashboardStats.vue';
import DashboardFilters from '../components/DashboardFilters.vue';
import DashboardMachineSection from '../components/DashboardMachineSection.vue';
import SegmentTabs from '../components/SegmentTabs.vue';
import { ClipboardList, Cog } from 'lucide-vue-next';
import { getCurrentPeriod } from '../composables/useSchedulePeriods.js';
import { filters, dateRange, inWeek } from '../lib/insightFilters.js';
import { saveState, takeState } from '../lib/backRestore.js';

// Data terakhir disimpan di memori supaya saat kembali dari halaman mesin, daftar langsung tampil (lalu disegarkan).
let dataCache = null;

const props = defineProps({
  machines:      { type: Array, default: null },
  notifications: { type: Array, default: null },
  initialMachines: { type: Array, default: null },
  initialNotifications: { type: Array, default: null },
});

const { user, hasBothCities, can } = useAuth();

// Keadaan layar dipulihkan hanya saat pengguna kembali dari halaman lain (tombol Kembali).
const restored = takeState('dashboard');
const cached = dataCache && user.value?.id && dataCache.userId === user.value.id ? dataCache : null;

const machines      = ref(props.machines || props.initialMachines || cached?.machines || []);
const notifications = ref(props.notifications || props.initialNotifications || cached?.notifications || []);
const loading       = ref(!machines.value.length);
// Tab Laporan (kotak angka & detail mesin) umum untuk semua role.
const dashboardTab  = ref(restored?.tab ?? 'reports');
const panelId = 'dashboard-view';
const tabs = [
  { key: 'reports', label: 'Laporan', icon: ClipboardList },
  { key: 'machines', label: 'Status Mesin', icon: Cog },
];
const loadError = ref(false);
const machineSearch = ref(restored?.search ?? '');
const machineSort   = ref(restored?.sort ?? 'name');
// Kota & bulan memakai filter bersama (sama dengan seksi di bawahnya). 'both' = semua kota.
const machineKota = computed({
  get: () => (filters.kota === 'both' ? '' : filters.kota),
  set: (v) => { filters.kota = v || 'both'; },
});
const locationSearch = ref(restored?.locationSearch ?? '');
const selectedLocation = ref(restored?.selectedLocation ?? '');
const currentPage   = ref(restored?.page ?? 1);
const perPage       = ref(restored?.perPage ?? 12);
const alertDaysBefore = ref(cached?.alertDaysBefore ?? 7);
const daysBeforeSetting = ref(cached?.daysBeforeSetting ?? 2);
// YYYY-MM dari filter bersama; bulan ini = data sudah dimuat bersama halaman
const selectedMonth = computed({
  get: () => filters.month,
  set: (v) => setMonth(v),
});

const monthKey = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
const nowDate = new Date();
const currentMonthKey = monthKey(nowDate);

const loadData = async () => {
  loadError.value = false;
  if (!machines.value.length) loading.value = true; // bila sudah ada data (cache), segarkan tanpa menampilkan kerangka
  try {
    const [machinesRes, notifRes, settingsRes] = await Promise.all([
      axios.get('/api/machines'),
      axios.get('/api/schedules/notifications'),
      axios.get('/api/settings/maintenance-window')
    ]);
    machines.value = Array.isArray(machinesRes.data) ? machinesRes.data : (machinesRes.data.data || []);
    notifications.value = notifRes.data;
    alertDaysBefore.value = settingsRes.data.alert_days_before ?? 7;
    daysBeforeSetting.value = settingsRes.data.days_before ?? 2;
    dataCache = {
      userId: user.value?.id ?? null,
      machines: machines.value,
      notifications: notifications.value,
      alertDaysBefore: alertDaysBefore.value,
      daysBeforeSetting: daysBeforeSetting.value,
    };
  } catch (e) {
    console.error('Failed to load dashboard data:', e);
    loadError.value = true;
  } finally {
    loading.value = false;
  }
};

const monthRecords = ref({}); // { [machineId]: records[] } of the selected month
const refreshing = ref(false);
let monthRequestId = 0;

const loadMonthRecords = async (key) => {
  const requestId = ++monthRequestId;
  monthRecords.value = {};
  if (!key || key === currentMonthKey) {
    refreshing.value = false;
    return;
  }
  refreshing.value = true;
  try {
    const res = await axios.get('/api/machines/records', { params: { month: key } });
    if (requestId === monthRequestId) monthRecords.value = res.data ?? {};
  } catch (e) {
    console.error('Failed to load month records:', key, e);
  } finally {
    if (requestId === monthRequestId) refreshing.value = false;
  }
};

watch(selectedMonth, loadMonthRecords);

onBeforeUnmount(() => {
  saveState('dashboard', {
    tab: dashboardTab.value,
    search: machineSearch.value,
    sort: machineSort.value,
    locationSearch: locationSearch.value,
    selectedLocation: selectedLocation.value,
    page: currentPage.value,
    perPage: perPage.value,
  });
});

onMounted(() => {
  if (!props.machines && !props.initialMachines) {
    loadData();
  }
});

const cityFilteredMachines = computed(() => {
  const city = user.value?.city;
  if (city && city !== 'both') {
    return machines.value.filter(m => m.kota === city);
  }
  return machines.value;
});

const locationBaseMachines = computed(() => {
  let list = cityFilteredMachines.value;
  if (machineKota.value) {
    list = list.filter(m => m.kota === machineKota.value);
  }
  return list;
});

const uniqueLocations = computed(() => {
  const locations = new Set();
  locationBaseMachines.value.forEach(m => {
    if (m.location) locations.add(m.location);
  });
  return Array.from(locations).sort();
});

const selectLocation = (loc) => {
  locationSearch.value = loc;
  selectedLocation.value = loc;
};

const clearLocation = () => {
  locationSearch.value = '';
  selectedLocation.value = '';
};

watch(machineKota, () => {
  clearLocation();
});

const filteredMachines = computed(() => {
  let list = cityFilteredMachines.value;
  if (machineKota.value) {
    list = list.filter(m => m.kota === machineKota.value);
  }
  if (selectedLocation.value) {
    list = list.filter(m => m.location === selectedLocation.value);
  }
  if (machineSearch.value) {
    const q = machineSearch.value.toLowerCase();
    list = list.filter(m =>
      m.name.toLowerCase().includes(q) ||
      (m.location ?? '').toLowerCase().includes(q)
    );
  }
  if (machineSort.value === 'name')           list = [...list].sort((a, b) => a.name.localeCompare(b.name));
  if (machineSort.value === 'condition_asc')  list = [...list].sort((a, b) => a.condition_pct - b.condition_pct);
  if (machineSort.value === 'condition_desc') list = [...list].sort((a, b) => b.condition_pct - a.condition_pct);
  return list;
});

// Data per mesin untuk tab Laporan: bulan terpilih, lalu dipersempit ke minggu bila dipilih.
const reportMachines = computed(() => {
  const key = selectedMonth.value;
  const base = (!key || key === currentMonthKey)
    ? filteredMachines.value
    : filteredMachines.value.map(m => ({ ...m, records: monthRecords.value[m.id] ?? [] }));

  const range = dateRange();
  if (!range) return base;
  return base.map(m => ({
    ...m,
    records: (m.records ?? []).filter(r => inWeek(r.maintenance_date, range)),
  }));
});

watch([machineSearch, machineSort, machineKota, selectedLocation, perPage], () => { currentPage.value = 1; });

const maintenanceAlerts = computed(() => {
  const today = new Date(); today.setHours(0,0,0,0);
  const isSameDay = (d1, d2) => {
    const a = new Date(d1), b = new Date(d2);
    return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
  };

  return notifications.value.map(notif => {
    const machine = cityFilteredMachines.value.find(m => m.id === notif.machine_id);
    if (!machine) return null;

    // Use the canonical current-period due date (same source as MachineDetail page)
    // instead of the raw schedule's next_due_date.
    const period = getCurrentPeriod(machine.schedules ?? []);
    const dueDate = period ? period.due : (() => { const d = new Date(notif.next_due_date); d.setHours(0,0,0,0); return d; })();
    const daysUntil = period ? period.diffDays : Math.ceil((dueDate - today) / 86400000);

    // Alert window: H-[alertDaysBefore] up to H (today). Overdue and far-future schedules are hidden here.
    if (daysUntil < 0 || daysUntil > alertDaysBefore.value) return null;

    const todayRecords = (machine.records || []).filter(r => r.status === 'completed' && isSameDay(r.maintenance_date, today));
    const checkedIds = new Set();
    todayRecords.forEach(r => (r.actions || []).forEach(a => a.machine_component_id && checkedIds.add(a.machine_component_id)));

    const totalComponents = machine.components_count ?? machine.components?.length ?? 0;
    let checkedCount = 0;
    if (machine.components) {
      checkedCount = (machine.components || []).filter(c => checkedIds.has(c.id)).length;
    } else {
      checkedCount = Math.min(checkedIds.size, totalComponents);
    }
    const uncheckedCount  = totalComponents - checkedCount;
    const isFullyChecked  = totalComponents > 0 && checkedCount === totalComponents;

    return { ...notif, next_due_date: dueDate, machine, totalComponents, checkedCount, uncheckedCount, isFullyChecked, daysUntil, daysBeforeSetting: daysBeforeSetting.value };
  }).filter(Boolean)
    .sort((a, b) => a.daysUntil - b.daysUntil)
    .filter((item, index, self) => self.findIndex(i => i.machine_id === item.machine_id) === index);
});
</script>

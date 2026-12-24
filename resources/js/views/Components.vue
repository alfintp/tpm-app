<template>
  <div class="space-y-4">
    <!-- Header -->
    <PageHeader title="Daftar Komponen" />

    <!-- Ringkasan kesulitan: sekaligus tombol filter -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <StatTile
        v-for="stat in difficultyStats"
        :key="stat.id"
        interactive
        :pressed="filterDifficulty === stat.id"
        :ring-class="'ring-2 ' + stat.ringColor"
        :label="stat.label"
        :value="stat.count"
        :icon-class="stat.bgClass"
        @click="toggleDifficultyFilter(stat.id)"
      >
        <template #icon>
          <component :is="stat.icon" class="size-5" />
        </template>
      </StatTile>
    </div>

    <!-- Pencarian & filter -->
    <div class="panel space-y-3 p-4">
      <div>
        <label for="cmp-search" class="field-label">Cari komponen</label>
        <SearchInput
          input-id="cmp-search"
          v-model="search"
          placeholder="Nama komponen, spesifikasi, atau mesin..."
          wrapper-class="max-w-none"
        />
      </div>

      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div>
          <label for="cmp-difficulty" class="field-label">Kesulitan</label>
          <select id="cmp-difficulty" v-model="filterDifficulty" class="field">
            <option value="all">Semua Kesulitan</option>
            <option value="ringan">Ringan</option>
            <option value="sedang">Sedang</option>
            <option value="berat">Berat</option>
            <option value="none">Tanpa Kategori</option>
          </select>
        </div>

        <div v-if="isManagerOrAdmin || hasBothCities">
          <label for="cmp-kota" class="field-label">Kota</label>
          <select id="cmp-kota" v-model="filterKota" class="field">
            <option value="">Semua Kota</option>
            <option value="pasuruan">Pasuruan</option>
            <option value="sby">Surabaya</option>
          </select>
        </div>

        <div class="relative">
          <label for="cmp-location" class="field-label">Lokasi / Area</label>
          <input
            id="cmp-location"
            v-model="locationSearch"
            @focus="showLocationDropdown = true"
            @blur="handleLocationBlur"
            @input="handleLocationInput"
            type="text"
            autocomplete="off"
            placeholder="Ketik lokasi"
            class="field pr-11"
          />
          <button
            v-if="locationSearch"
            @click="clearLocationFilter"
            type="button"
            class="btn btn-ghost absolute bottom-0 right-0 size-10 min-h-0 px-0 pointer-coarse:size-11"
            aria-label="Hapus filter lokasi"
            title="Hapus filter lokasi"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
          <ul
            v-if="showLocationDropdown && filteredLocations.length > 0"
            class="absolute left-0 right-0 top-full z-30 mt-1 max-h-60 overflow-y-auto rounded-md border border-slate-300 bg-white py-1 shadow-lg"
          >
            <li v-for="loc in filteredLocations" :key="loc">
              <button
                type="button"
                @mousedown.prevent="selectLocation(loc)"
                @click="selectLocation(loc)"
                class="block min-h-11 w-full px-3 py-2 text-left text-sm text-slate-800 hover:bg-slate-100"
              >{{ loc }}</button>
            </li>
          </ul>
        </div>

        <div class="relative">
          <label for="cmp-machine" class="field-label">Mesin</label>
          <input
            id="cmp-machine"
            v-model="machineSearch"
            @focus="showMachineDropdown = true"
            @blur="handleMachineBlur"
            @input="handleMachineInput"
            type="text"
            autocomplete="off"
            placeholder="Pilih mesin"
            class="field pr-11"
          />
          <button
            v-if="machineSearch"
            @click="clearMachineFilter"
            type="button"
            class="btn btn-ghost absolute bottom-0 right-0 size-10 min-h-0 px-0 pointer-coarse:size-11"
            aria-label="Hapus filter mesin"
            title="Hapus filter mesin"
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
          <ul
            v-if="showMachineDropdown && filteredMachinesBySearch.length > 0"
            class="absolute left-0 right-0 top-full z-30 mt-1 max-h-60 overflow-y-auto rounded-md border border-slate-300 bg-white py-1 shadow-lg"
          >
            <li v-for="m in filteredMachinesBySearch" :key="m.id">
              <button
                type="button"
                @mousedown.prevent="selectMachine(m)"
                @click="selectMachine(m)"
                class="block min-h-11 w-full px-3 py-2 text-left text-sm text-slate-800 hover:bg-slate-100"
              >{{ m.name }}</button>
            </li>
          </ul>
        </div>

        <div>
          <label for="cmp-sort" class="field-label">Urutkan</label>
          <select id="cmp-sort" v-model="sortBy" class="field">
            <option value="name">Nama A-Z</option>
            <option value="name_desc">Nama Z-A</option>
            <option value="machine">Nama Mesin</option>
            <option value="condition_asc">Kondisi Terendah</option>
            <option value="condition_desc">Kondisi Tertinggi</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Tabel komponen -->
    <DataTable
      :columns="columns"
      :rows="paginatedComponents"
      :loading="loading"
      loading-text="Memuat data komponen..."
      loading-subtext="Mengambil data dari server"
      empty-title="Tidak ada komponen ditemukan"
      empty-subtext="Coba ubah kata kunci pencarian atau filter"
      min-width="min-w-[720px]"
      table-class="table-fixed"
      mobile-cards
      actions-width="w-[11%]"
      :paginate="true"
      :current-page="currentPage"
      :total-rows="filtered.length"
      :per-page="perPage"
      :show-per-page-selector="true"
      :per-page-options="[10, 20, 30, 50, 100]"
      @update:current-page="currentPage = $event"
      @update:per-page="perPage = $event"
    >
      <!-- Kolom: Nama Komponen -->
      <template #cell-name="{ row }">
        <div class="min-w-0">
          <p class="line-clamp-2 break-words text-sm font-semibold text-slate-900" :title="row.name">{{ row.name }}</p>
          <p class="mt-0.5 line-clamp-1 text-xs italic text-slate-600">{{ row.specification || 'Tanpa spesifikasi' }}</p>
        </div>
      </template>

      <!-- Kolom: Mesin -->
      <template #cell-machine_name="{ row }">
        <button
          type="button"
          class="block w-full text-left hover:underline"
          :aria-label="`Buka mesin ${row.machine?.name ?? ''}`"
          @click="goToMachine(row.machine_id)"
        >
          <span class="flex items-center gap-1.5">
            <span class="line-clamp-1 text-sm font-medium text-slate-900">{{ row.machine?.name }}</span>
            <span
              v-if="row.machine?.kota"
              :class="row.machine.kota === 'sby' ? 'badge-blue' : 'badge-green'"
              class="badge shrink-0"
            >{{ row.machine.kota === 'sby' ? 'SBY' : 'PSN' }}</span>
          </span>
          <span class="block text-xs text-slate-600">{{ row.machine?.location }}</span>
        </button>
      </template>

      <!-- Kolom: Kategori & Kesulitan -->
      <template #cell-category="{ row }">
        <div class="flex flex-wrap gap-1">
          <span v-if="row.category" class="badge badge-slate">{{ row.category }}</span>
          <span v-if="row.difficulty" :class="getDifficultyBadgeClass(row.difficulty)" class="badge capitalize">{{ row.difficulty }}</span>
          <span v-else class="badge badge-slate">Tanpa Kesulitan</span>
        </div>
      </template>

      <!-- Kolom: Kondisi -->
      <template #cell-last_condition_pct="{ row }">
        <div class="@3xl:text-center">
          <span :class="condClass(row.last_condition_pct)" class="text-base font-bold">{{ row.last_condition_pct }}%</span>
          <p class="mt-0.5 text-xs text-slate-600">Terakhir: {{ formatDate(row.last_replaced_at) }}</p>
        </div>
      </template>

      <!-- Kolom: Info Lain -->
      <template #cell-info="{ row }">
        <div class="space-y-0.5">
          <p class="text-sm text-slate-700">Qty: <span class="font-semibold text-slate-900">{{ row.qty || '-' }} {{ row.unit }}</span></p>
          <p class="text-xs text-slate-600">{{ row.indicators_count ?? row.indicators?.length ?? 0 }} Indikator</p>
        </div>
      </template>

      <!-- Aksi -->
      <template #actions="{ row }">
        <div class="flex flex-wrap items-center gap-2 @3xl:justify-end @3xl:gap-1">
          <RowAction v-if="isManagerOrAdmin" label="Edit Komponen" @click="editComponent(row)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
          </RowAction>
          <RowAction label="Riwayat" @click="viewHistory(row)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </RowAction>
        </div>
      </template>
    </DataTable>

    <!-- Component Form Modal -->
    <ComponentForm
      v-if="showComponentForm"
      :machine-id="editingComponent.machine_id"
      :component="editingComponent"
      @close="showComponentForm = false"
      @saved="onComponentSaved"
    />

    <!-- Component History Modal -->
    <ComponentHistory
      v-if="showComponentHistory"
      :component="historyComponent"
      @close="showComponentHistory = false"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import PageHeader from '../components/PageHeader.vue';
import SearchInput from '../components/SearchInput.vue';
import RowAction from '../components/RowAction.vue';
import StatTile from '../components/StatTile.vue';
import DataTable from '../components/DataTable.vue';
import ComponentForm from '../components/ComponentForm.vue';
import ComponentHistory from '../components/ComponentHistory.vue';
import { useAuth } from '../composables/useAuth.js';
import { showAlert } from '../composables/useAlert.js';
import {
  CheckCircle2, 
  AlertTriangle, 
  AlertCircle, 
  HelpCircle 
} from 'lucide-vue-next';

const { user, isAdmin, isManagerOrAdmin, hasBothCities } = useAuth();
const components = ref([]);
const loading = ref(true);
const search = ref('');
const filterDifficulty = ref('all');
const filterKota = ref('');
const locationSearch = ref('');
const selectedLocation = ref('');
const showLocationDropdown = ref(false);
const machineSearch = ref('');
const selectedMachineId = ref('');
const showMachineDropdown = ref(false);
const sortBy = ref('name');
const currentPage = ref(1);
const perPage = ref(20);

const showComponentForm = ref(false);
const editingComponent = ref(null);
const showComponentHistory = ref(false);
const historyComponent = ref(null);

const cityFilteredComponents = computed(() => {
  const city = user.value?.city;
  if (city && city !== 'both') {
    return components.value.filter(c => c.machine?.kota === city);
  }
  return components.value;
});

const uniqueLocations = computed(() => {
  const locations = new Set();
  let list = cityFilteredComponents.value;
  if (filterKota.value) {
    list = list.filter(c => c.machine?.kota === filterKota.value);
  }
  list.forEach(c => {
    if (c.machine?.location) locations.add(c.machine.location);
  });
  return Array.from(locations).sort();
});

const filteredLocations = computed(() => {
  if (!locationSearch.value) return uniqueLocations.value;
  const q = locationSearch.value.toLowerCase();
  return uniqueLocations.value.filter(loc => loc.toLowerCase().includes(q));
});

const uniqueMachines = computed(() => {
  const machinesMap = new Map();
  let list = cityFilteredComponents.value;
  if (filterKota.value) {
    list = list.filter(c => c.machine?.kota === filterKota.value);
  }
  if (selectedLocation.value) {
    list = list.filter(c => c.machine?.location === selectedLocation.value);
  }
  list.forEach(c => {
    if (c.machine && !machinesMap.has(c.machine.id)) {
      machinesMap.set(c.machine.id, { id: c.machine.id, name: c.machine.name });
    }
  });
  return Array.from(machinesMap.values()).sort((a, b) => a.name.localeCompare(b.name));
});

const filteredMachinesBySearch = computed(() => {
  if (!machineSearch.value) return uniqueMachines.value;
  const q = machineSearch.value.toLowerCase();
  return uniqueMachines.value.filter(m => m.name.toLowerCase().includes(q));
});

const handleLocationBlur = () => {
  setTimeout(() => { showLocationDropdown.value = false; }, 200);
};

const handleLocationInput = () => {
  showLocationDropdown.value = true;
  if (!locationSearch.value) {
    selectedLocation.value = '';
  }
};

const selectLocation = (loc) => {
  locationSearch.value = loc;
  selectedLocation.value = loc;
  showLocationDropdown.value = false;
};

const clearLocationFilter = () => {
  locationSearch.value = '';
  selectedLocation.value = '';
  showLocationDropdown.value = false;
};

const handleMachineBlur = () => {
  setTimeout(() => { showMachineDropdown.value = false; }, 200);
};

const handleMachineInput = () => {
  showMachineDropdown.value = true;
  if (!machineSearch.value) {
    selectedMachineId.value = '';
  }
};

const selectMachine = (m) => {
  machineSearch.value = m.name;
  selectedMachineId.value = m.id;
  showMachineDropdown.value = false;
};

const clearMachineFilter = () => {
  machineSearch.value = '';
  selectedMachineId.value = '';
  showMachineDropdown.value = false;
};

const clearDifficultyFilter = () => {
  filterDifficulty.value = 'all';
};

const clearKotaFilter = () => {
  filterKota.value = '';
};

const difficultyStats = computed(() => {
  const counts = {
    ringan: 0,
    sedang: 0,
    berat: 0,
    none: 0
  };

  filteredBase.value.forEach(c => {
    if (!c.difficulty) counts.none++;
    else if (counts.hasOwnProperty(c.difficulty)) counts[c.difficulty]++;
  });

  return [
    { 
      id: 'ringan', 
      label: 'Ringan', 
      count: counts.ringan, 
      icon: CheckCircle2, 
      bgClass: 'bg-emerald-700', 
      ringColor: 'ring-emerald-700' 
    },
    { 
      id: 'sedang', 
      label: 'Sedang', 
      count: counts.sedang, 
      icon: AlertTriangle, 
      bgClass: 'bg-amber-700', 
      ringColor: 'ring-amber-700' 
    },
    { 
      id: 'berat', 
      label: 'Berat', 
      count: counts.berat, 
      icon: AlertCircle, 
      bgClass: 'bg-red-700', 
      ringColor: 'ring-red-700' 
    },
    { 
      id: 'none', 
      label: 'Tanpa Kesulitan', 
      count: counts.none, 
      icon: HelpCircle, 
      bgClass: 'bg-slate-600', 
      ringColor: 'ring-slate-600' 
    },
  ];
});

const toggleDifficultyFilter = (id) => {
  if (filterDifficulty.value === id) {
    filterDifficulty.value = 'all';
  } else {
    filterDifficulty.value = id;
  }
};

const columns = [
  { key: 'name',               label: 'Nama Komponen', width: 'w-[25%]' },
  { key: 'machine_name',       label: 'Mesin',         width: 'w-[20%]' },
  { key: 'category',           label: 'Kategori',      width: 'w-[15%]' },
  { key: 'last_condition_pct', label: 'Kondisi',       width: 'w-[12%]', headerClass: 'text-center', cellClass: 'text-center' },
  { key: 'info',               label: 'Info',          width: 'w-[18%]' },
];

const loadData = async () => {
  loading.value = true;
  try {
    const res = await axios.get('/api/components');
    components.value = res.data;
  } catch (e) {
    console.error('Failed to load components:', e);
  } finally {
    loading.value = false;
  }
};

onMounted(loadData);

const filteredBase = computed(() => {
  let list = cityFilteredComponents.value;

  // Search
  if (search.value) {
    const q = search.value.toLowerCase();
    list = list.filter(c => 
      c.name.toLowerCase().includes(q) || 
      (c.specification && c.specification.toLowerCase().includes(q)) ||
      (c.machine?.name && c.machine.name.toLowerCase().includes(q))
    );
  }

  // Kota
  if (filterKota.value) {
    list = list.filter(c => c.machine?.kota === filterKota.value);
  }

  // Location
  if (selectedLocation.value) {
    list = list.filter(c => c.machine?.location === selectedLocation.value);
  }

  // Machine
  if (selectedMachineId.value) {
    list = list.filter(c => c.machine_id === selectedMachineId.value);
  }

  return list;
});

const filtered = computed(() => {
  let list = filteredBase.value;

  // Difficulty
  if (filterDifficulty.value !== 'all') {
    if (filterDifficulty.value === 'none') {
      list = list.filter(c => !c.difficulty);
    } else {
      list = list.filter(c => c.difficulty === filterDifficulty.value);
    }
  }

  // Sort
  if (sortBy.value === 'name')           list = [...list].sort((a, b) => a.name.localeCompare(b.name));
  if (sortBy.value === 'name_desc')      list = [...list].sort((a, b) => b.name.localeCompare(a.name));
  if (sortBy.value === 'machine')        list = [...list].sort((a, b) => (a.machine?.name || '').localeCompare(b.machine?.name || ''));
  if (sortBy.value === 'condition_asc')  list = [...list].sort((a, b) => a.last_condition_pct - b.last_condition_pct);
  if (sortBy.value === 'condition_desc') list = [...list].sort((a, b) => b.last_condition_pct - a.last_condition_pct);

  return list;
});

const paginatedComponents = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  return filtered.value.slice(start, start + perPage.value);
});

watch(filterKota, () => {
  clearLocationFilter();
  clearMachineFilter();
});

watch(selectedLocation, () => {
  clearMachineFilter();
});

watch([search, filterDifficulty, filterKota, selectedLocation, selectedMachineId, machineSearch, sortBy, perPage], () => { currentPage.value = 1; });

const condClass = (pct) => pct < 50 ? 'text-red-700' : pct < 80 ? 'text-amber-700' : 'text-emerald-700';

const getDifficultyBadgeClass = (difficulty) => {
  switch (difficulty) {
    case 'ringan': return 'badge-green';
    case 'sedang': return 'badge-amber';
    case 'berat':  return 'badge-red';
    default:       return 'badge-slate';
  }
};

const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';

const goToMachine = (id) => {
  if (id) router.visit(`/machine/${id}`);
};

const editComponent = (row) => {
  editingComponent.value = row;
  showComponentForm.value = true;
};

const onComponentSaved = async () => {
  showComponentForm.value = false;
  await loadData();
  showAlert('success', 'Berhasil!', 'Komponen berhasil disimpan.');
};

const viewHistory = (row) => {
  if (row) {
    historyComponent.value = row;
    showComponentHistory.value = true;
  }
};
</script>

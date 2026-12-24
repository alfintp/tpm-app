<template>
  <div class="space-y-4">
    <!-- Header -->
    <PageHeader title="Manajemen Stok">
      <template #actions>
        <button v-if="can('stock.bulk_limit')" type="button" @click="showBulkLimit = true" class="btn btn-secondary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
          Set Limit Qty
        </button>
        <button v-if="can('stock.import')" type="button" @click="showImport = true" class="btn btn-secondary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
          Import
        </button>
        <button v-if="can('stock.create')" type="button" @click="openCreate" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Tambah Stok
        </button>
      </template>
    </PageHeader>

    <!-- Ringkasan (Stok Menipis = tombol filter) -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <StatTile
        interactive
        :pressed="filterLowStock"
        ring-class="ring-2 ring-red-700"
        label="Stok Menipis"
        :value="lowStockCount"
        icon-class="bg-red-700"
        @click="filterLowStock = !filterLowStock"
      >
        <template #icon>
          <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </template>
      </StatTile>

      <StatTile label="Total Item" :value="stocks.length" icon-class="bg-blue-700">
        <template #icon>
          <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </template>
      </StatTile>

      <StatTile label="Kategori" :value="uniqueCategories.length" icon-class="bg-emerald-700">
        <template #icon>
          <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
        </template>
      </StatTile>

      <StatTile label="Pemakaian Bulan Ini" :value="monthlyUsageCount" icon-class="bg-amber-700">
        <template #icon>
          <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </template>
      </StatTile>
    </div>

    <!-- Tab segmen yang sama dengan Dashboard; hanya tab di baris ini, isi per tab ada di panel di bawahnya -->
    <SegmentTabs v-model="activeTab" :tabs="tabs" label="Bagian halaman stok" panel-id="stock-view" />

    <!-- Tab: Data Stok -->
    <div v-if="activeTab === 'data'" id="stock-view" role="tabpanel" aria-labelledby="stock-view-tab-data" class="space-y-4">
      <div class="panel p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_14rem_14rem]">
          <div>
            <label for="stk-search" class="field-label">Cari stok</label>
            <SearchInput
              input-id="stk-search"
              v-model="search"
              placeholder="Kode, nama, atau kategori stok..."
              wrapper-class="max-w-none"
            />
          </div>
          <div>
            <label for="stk-filter-cat" class="field-label">Kategori</label>
            <select id="stk-filter-cat" v-model="filterCategory" class="field">
              <option value="all">Semua Kategori</option>
              <option v-for="cat in uniqueCategories" :key="cat" :value="cat">{{ cat }}</option>
            </select>
          </div>
          <div>
            <label for="stk-sort" class="field-label">Urutkan</label>
            <select id="stk-sort" v-model="sortBy" class="field">
              <option value="name">Nama A-Z</option>
              <option value="name_desc">Nama Z-A</option>
              <option value="quantity_asc">Qty Terendah</option>
              <option value="quantity_desc">Qty Tertinggi</option>
              <option value="code">Kode</option>
            </select>
          </div>
        </div>
      </div>

      <DataTable
        :columns="stockColumns"
        :rows="paginatedStocks"
        :loading="loading"
        loading-text="Memuat data stok..."
        loading-subtext="Mengambil data dari server"
        empty-title="Tidak ada stok ditemukan"
        empty-subtext="Coba ubah kata kunci pencarian atau filter"
        min-width="min-w-[720px]"
        table-class="table-fixed"
        mobile-cards
        actions-label=""
        actions-width="w-48"
        :paginate="true"
        :current-page="currentPage"
        :total-rows="filteredStocks.length"
        :per-page="perPage"
        :show-per-page-selector="true"
        :per-page-options="[10, 20, 30, 50, 100]"
        @update:current-page="currentPage = $event"
        @update:per-page="perPage = $event"
      >
        <template #cell-code="{ row }">
          <span class="font-mono text-sm font-semibold text-slate-900">{{ row.code }}</span>
        </template>

        <template #cell-name="{ row }">
          <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-slate-900" :title="row.name">{{ row.name }}</p>
            <span v-if="row.category" class="badge badge-slate mt-1">{{ row.category }}</span>
          </div>
        </template>

        <template #cell-quantity="{ row }">
          <div class="@3xl:text-center">
            <span class="text-base font-semibold" :class="row.is_low_stock ? 'text-red-700' : 'text-slate-900'">{{ row.quantity }}</span>
            <span class="ml-1 text-xs text-slate-700">{{ row.unit }}</span>
          </div>
        </template>

        <template #cell-limit_qty="{ row }">
          <div class="@3xl:text-center">
            <span class="text-sm font-semibold text-slate-800">{{ row.limit_qty }}</span>
            <span class="ml-1 text-xs text-slate-700">min</span>
          </div>
        </template>

        <template #cell-status="{ row }">
          <span v-if="row.quantity <= 0" class="badge badge-red">Habis</span>
          <span v-else-if="row.is_low_stock" class="badge badge-amber">Menipis</span>
          <span v-else class="badge badge-green">Normal</span>
        </template>

        <template #actions="{ row }">
          <div class="flex flex-wrap items-center gap-2 @3xl:justify-end @3xl:gap-1">
            <RowAction v-if="can('stock.restock')" label="Restock" @click="openRestock(row)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </RowAction>
            <RowAction label="Riwayat Pemakaian" @click="viewUsageHistory(row)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </RowAction>
            <RowAction v-if="can('stock.edit')" label="Edit Stok" @click="openEdit(row)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </RowAction>
            <RowAction v-if="can('stock.delete')" label="Hapus Stok" tone="danger" @click="deleteStock(row)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </RowAction>
          </div>
        </template>
      </DataTable>
    </div>

    <!-- Tab: Laporan Pemakaian -->
    <div v-if="activeTab === 'usage'" id="stock-view" role="tabpanel" aria-labelledby="stock-view-tab-usage" class="space-y-4">
      <div class="panel p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto] lg:items-end">
          <div>
            <label for="use-from" class="field-label">Dari</label>
            <input id="use-from" v-model="usageFilter.from_date" type="date" class="field" />
          </div>
          <div>
            <label for="use-to" class="field-label">Sampai</label>
            <input id="use-to" v-model="usageFilter.to_date" type="date" class="field" />
          </div>

          <div class="relative">
            <label for="use-machine" class="field-label">Mesin</label>
            <input
              id="use-machine"
              v-model="machineSearch"
              @focus="showMachineDropdown = true"
              @blur="handleMachineBlur"
              @input="handleMachineInput"
              type="text"
              autocomplete="off"
              placeholder="Semua Mesin"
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
              v-if="showMachineDropdown && filteredMachines.length > 0"
              class="absolute left-0 right-0 top-full z-30 mt-1 max-h-60 overflow-y-auto rounded-md border border-slate-300 bg-white py-1 shadow-lg"
            >
              <li v-for="m in filteredMachines" :key="m.id">
                <button
                  type="button"
                  @mousedown.prevent="selectMachine(m)"
                  @click="selectMachine(m)"
                  class="block min-h-11 w-full px-3 py-2 text-left text-sm text-slate-800 hover:bg-slate-100"
                >{{ m.name }}</button>
              </li>
            </ul>
          </div>

          <div class="relative">
            <label for="use-stock" class="field-label">Stok</label>
            <input
              id="use-stock"
              v-model="stockSearch"
              @focus="showStockDropdown = true"
              @blur="handleStockBlur"
              @input="handleStockInput"
              type="text"
              autocomplete="off"
              placeholder="Semua Stok"
              class="field pr-11"
            />
            <button
              v-if="stockSearch"
              @click="clearStockFilter"
              type="button"
              class="btn btn-ghost absolute bottom-0 right-0 size-10 min-h-0 px-0 pointer-coarse:size-11"
              aria-label="Hapus filter stok"
              title="Hapus filter stok"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <ul
              v-if="showStockDropdown && filteredStocksBySearch.length > 0"
              class="absolute left-0 right-0 top-full z-30 mt-1 max-h-60 overflow-y-auto rounded-md border border-slate-300 bg-white py-1 shadow-lg"
            >
              <li v-for="s in filteredStocksBySearch" :key="s.id">
                <button
                  type="button"
                  @mousedown.prevent="selectStock(s)"
                  @click="selectStock(s)"
                  class="block min-h-11 w-full px-3 py-2 text-left text-sm text-slate-800 hover:bg-slate-100"
                >{{ s.code }} - {{ s.name }}</button>
              </li>
            </ul>
          </div>

          <button type="button" @click="loadUsages" class="btn btn-primary sm:col-span-2 lg:col-span-1">Terapkan</button>
        </div>
      </div>

      <DataTable
        :columns="usageColumns"
        :rows="paginatedUsages"
        :loading="usageLoading"
        loading-text="Memuat laporan pemakaian..."
        loading-subtext="Mengambil data dari server"
        empty-title="Tidak ada data pemakaian"
        empty-subtext="Belum ada pemakaian stok pada periode ini"
        min-width="min-w-[720px]"
        table-class="table-fixed"
        mobile-cards
        :paginate="true"
        :current-page="usagePage"
        :total-rows="filteredUsages.length"
        :per-page="usagePerPage"
        :show-per-page-selector="true"
        :per-page-options="[10, 20, 30, 50]"
        @update:current-page="usagePage = $event"
        @update:per-page="usagePerPage = $event"
      >
        <template #cell-used_at="{ row }">
          <span class="text-sm font-semibold text-slate-900">{{ formatDate(row.used_at) }}</span>
        </template>

        <template #cell-stock_name="{ row }">
          <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-slate-900">{{ row.stock?.name }}</p>
            <p class="font-mono text-xs text-slate-700">{{ row.stock?.code }}</p>
          </div>
        </template>

        <template #cell-machine_name="{ row }">
          <div class="min-w-0">
            <p class="truncate text-sm font-medium text-slate-900">{{ row.machine?.name }}</p>
            <p class="text-xs text-slate-700">{{ row.machine?.kota }} · {{ row.machine?.location }}</p>
          </div>
        </template>

        <template #cell-component_name="{ row }">
          <span class="text-sm text-slate-800">{{ row.machine_component?.name ?? '-' }}</span>
        </template>

        <template #cell-quantity_used="{ row }">
          <div class="@3xl:text-center">
            <span class="text-sm font-semibold text-red-700">{{ row.quantity_used }}</span>
            <span class="ml-1 text-xs text-slate-700">{{ row.stock?.unit }}</span>
          </div>
        </template>

        <template #cell-technician="{ row }">
          <span class="text-sm text-slate-800">{{ row.technician?.full_name ?? '-' }}</span>
        </template>
      </DataTable>
    </div>

    <!-- Stock Form Modal -->
    <StockForm
      v-if="showStockForm"
      :stock="editingStock"
      @close="showStockForm = false"
      @saved="onStockSaved"
    />

    <!-- Restock Modal -->
    <RestockModal
      v-if="showRestock"
      :stock="restockStock"
      @close="showRestock = false"
      @saved="onRestockSaved"
    />

    <!-- Import Modal -->
    <StockImport
      v-if="showImport"
      @close="showImport = false"
      @imported="onImported"
    />

    <!-- Bulk Set Limit Modal -->
    <BulkSetLimit
      v-if="showBulkLimit"
      :stocks="stocks"
      @close="showBulkLimit = false"
      @saved="onBulkLimitSaved"
    />

    <!-- Usage History Modal -->
    <StockUsageHistory
      v-if="showUsageHistory"
      :stock="historyStock"
      @close="showUsageHistory = false"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, defineAsyncComponent } from 'vue';
import axios from 'axios';
import PageHeader from '../components/PageHeader.vue';
import SearchInput from '../components/SearchInput.vue';
import DataTable from '../components/DataTable.vue';
import StatTile from '../components/StatTile.vue';
import RowAction from '../components/RowAction.vue';
import SegmentTabs from '../components/SegmentTabs.vue';
import { Package, ClipboardList } from 'lucide-vue-next';
import { useAuth } from '../composables/useAuth.js';
import { showAlert, showConfirm } from '../composables/useAlert.js';

const StockForm = defineAsyncComponent(() => import('../components/StockForm.vue'));
const RestockModal = defineAsyncComponent(() => import('../components/RestockModal.vue'));
const StockImport = defineAsyncComponent(() => import('../components/StockImport.vue'));
const BulkSetLimit = defineAsyncComponent(() => import('../components/BulkSetLimit.vue'));
const StockUsageHistory = defineAsyncComponent(() => import('../components/StockUsageHistory.vue'));

const { can } = useAuth();

const stocks = ref([]);
const machines = ref([]);
const usages = ref([]);
const loading = ref(true);
const usageLoading = ref(false);
const search = ref('');
const filterCategory = ref('all');
const filterLowStock = ref(false);
const sortBy = ref('name');
const currentPage = ref(1);
const perPage = ref(20);
const activeTab = ref('data');

const tabs = [
  { key: 'data', label: 'Data Stok', icon: Package },
  { key: 'usage', label: 'Laporan Pemakaian', icon: ClipboardList },
];

const usageFilter = ref({ from_date: '', to_date: '', machine_id: '', stock_id: '' });
const usagePage = ref(1);
const usagePerPage = ref(20);

// Usage tab: machine & stock search dropdowns
const machineSearch = ref('');
const showMachineDropdown = ref(false);
const stockSearch = ref('');
const showStockDropdown = ref(false);

const showStockForm = ref(false);
const editingStock = ref(null);
const showRestock = ref(false);
const restockStock = ref(null);
const showImport = ref(false);
const showBulkLimit = ref(false);
const showUsageHistory = ref(false);
const historyStock = ref(null);

const stockColumns = [
  { key: 'code', label: 'Kode', width: 'w-[12%]' },
  { key: 'name', label: 'Nama & Kategori', width: 'w-[28%]' },
  { key: 'quantity', label: 'Qty', width: 'w-[12%]', align: 'center' },
  { key: 'limit_qty', label: 'Limit', width: 'w-[10%]', align: 'center' },
  { key: 'status', label: 'Status', width: 'w-[12%]', align: 'center' },
];

const usageColumns = [
  { key: 'used_at', label: 'Tanggal', width: 'w-[12%]' },
  { key: 'stock_name', label: 'Stok', width: 'w-[25%]' },
  { key: 'machine_name', label: 'Mesin', width: 'w-[22%]' },
  { key: 'component_name', label: 'Komponen', width: 'w-[18%]' },
  { key: 'quantity_used', label: 'Dipakai', width: 'w-[10%]', align: 'center' },
  { key: 'technician', label: 'Teknisi', width: 'w-[13%]' },
];

const uniqueCategories = computed(() => {
  const cats = new Set();
  stocks.value.forEach(s => { if (s.category) cats.add(s.category); });
  return Array.from(cats).sort();
});

const lowStockCount = computed(() => stocks.value.filter(s => s.is_low_stock).length);

const monthlyUsageCount = computed(() => {
  const now = new Date();
  return usages.value.filter(u => {
    const d = new Date(u.used_at);
    return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
  }).length;
});

const filteredStocks = computed(() => {
  let list = stocks.value;
  if (search.value) {
    const q = search.value.toLowerCase();
    list = list.filter(s =>
      s.code.toLowerCase().includes(q) ||
      s.name.toLowerCase().includes(q) ||
      (s.category ?? '').toLowerCase().includes(q)
    );
  }
  if (filterCategory.value !== 'all') {
    list = list.filter(s => s.category === filterCategory.value);
  }
  if (filterLowStock.value) {
    list = list.filter(s => s.is_low_stock);
  }

  // Urutkan di sini (data sudah dimuat seluruhnya, jadi tidak perlu request ulang).
  const text = (a, b) => String(a ?? '').localeCompare(String(b ?? ''), 'id', { numeric: true, sensitivity: 'base' });
  const sorters = {
    name: (a, b) => text(a.name, b.name),
    name_desc: (a, b) => text(b.name, a.name),
    quantity_asc: (a, b) => (Number(a.quantity) - Number(b.quantity)) || text(a.name, b.name),
    quantity_desc: (a, b) => (Number(b.quantity) - Number(a.quantity)) || text(a.name, b.name),
    code: (a, b) => text(a.code, b.code),
  };
  return [...list].sort(sorters[sortBy.value] ?? sorters.name);
});

const paginatedStocks = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  return filteredStocks.value.slice(start, start + perPage.value);
});

const filteredUsages = computed(() => {
  let list = usages.value;
  // used_at datang sebagai ISO ("2026-10-08T00:00:00.000000Z"); bandingkan hanya bagian
  // tanggalnya (YYYY-MM-DD) supaya rentang inklusif di kedua ujung.
  const usedDate = u => String(u.used_at ?? '').slice(0, 10);
  if (usageFilter.value.from_date) {
    list = list.filter(u => usedDate(u) >= usageFilter.value.from_date);
  }
  if (usageFilter.value.to_date) {
    list = list.filter(u => usedDate(u) <= usageFilter.value.to_date);
  }
  if (usageFilter.value.machine_id) {
    list = list.filter(u => u.machine_id === usageFilter.value.machine_id);
  }
  if (usageFilter.value.stock_id) {
    list = list.filter(u => u.stock_id === usageFilter.value.stock_id);
  }
  return list;
});

const paginatedUsages = computed(() => {
  const start = (usagePage.value - 1) * usagePerPage.value;
  return filteredUsages.value.slice(start, start + usagePerPage.value);
});

const formatDate = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

// Usage tab: machine & stock dropdown filter helpers
const filteredMachines = computed(() => {
  if (!machineSearch.value) return machines.value;
  const q = machineSearch.value.toLowerCase();
  return machines.value.filter(m => m.name.toLowerCase().includes(q));
});

const filteredStocksBySearch = computed(() => {
  if (!stockSearch.value) return stocks.value;
  const q = stockSearch.value.toLowerCase();
  return stocks.value.filter(s =>
    s.code.toLowerCase().includes(q) || s.name.toLowerCase().includes(q)
  );
});

const handleMachineBlur = () => {
  setTimeout(() => { showMachineDropdown.value = false; }, 200);
};

const handleMachineInput = () => {
  showMachineDropdown.value = true;
  if (!machineSearch.value) {
    usageFilter.value.machine_id = '';
  }
};

const selectMachine = (m) => {
  machineSearch.value = m.name;
  usageFilter.value.machine_id = m.id;
  showMachineDropdown.value = false;
};

const clearMachineFilter = () => {
  machineSearch.value = '';
  usageFilter.value.machine_id = '';
  showMachineDropdown.value = false;
};

const handleStockBlur = () => {
  setTimeout(() => { showStockDropdown.value = false; }, 200);
};

const handleStockInput = () => {
  showStockDropdown.value = true;
  if (!stockSearch.value) {
    usageFilter.value.stock_id = '';
  }
};

const selectStock = (s) => {
  stockSearch.value = `${s.code} - ${s.name}`;
  usageFilter.value.stock_id = s.id;
  showStockDropdown.value = false;
};

const clearStockFilter = () => {
  stockSearch.value = '';
  usageFilter.value.stock_id = '';
  showStockDropdown.value = false;
};

const loadStocks = async () => {
  loading.value = true;
  try {
    const res = await axios.get('/api/stocks');
    stocks.value = res.data;
  } catch (e) {
    console.error('Failed to load stocks:', e);
  } finally {
    loading.value = false;
  }
};

const loadMachines = async () => {
  try {
    const res = await axios.get('/api/machines?lite=true');
    machines.value = res.data.data || res.data;
  } catch (e) {
    console.error('Failed to load machines:', e);
  }
};

const loadUsages = async () => {
  usageLoading.value = true;
  try {
    const params = {};
    if (usageFilter.value.from_date) params.from_date = usageFilter.value.from_date;
    if (usageFilter.value.to_date) params.to_date = usageFilter.value.to_date;
    if (usageFilter.value.machine_id) params.machine_id = usageFilter.value.machine_id;
    if (usageFilter.value.stock_id) params.stock_id = usageFilter.value.stock_id;
    const res = await axios.get('/api/stocks/usages', { params });
    usages.value = res.data;
  } catch (e) {
    console.error('Failed to load usages:', e);
  } finally {
    usageLoading.value = false;
  }
};

const openCreate = () => {
  editingStock.value = null;
  showStockForm.value = true;
};

const openEdit = (stock) => {
  editingStock.value = stock;
  showStockForm.value = true;
};

const openRestock = (stock) => {
  restockStock.value = stock;
  showRestock.value = true;
};

const viewUsageHistory = (stock) => {
  historyStock.value = stock;
  showUsageHistory.value = true;
};

const deleteStock = async (stock) => {
  const ok = await showConfirm('Hapus Stok', `Hapus stok "${stock.name}" (${stock.code})?`);
  if (!ok) return;
  try {
    await axios.delete(`/api/stocks/${stock.id}`);
    stocks.value = stocks.value.filter(s => s.id !== stock.id);
    showAlert('success', 'Berhasil', 'Stok berhasil dihapus.');
  } catch (e) {
    if (e.response?.data?.message) {
      showAlert('error', 'Gagal', e.response.data.message);
      stocks.value = stocks.value.map(s => s.id === stock.id ? { ...s, is_active: false } : s);
    }
  }
};

const onStockSaved = (stock) => {
  const idx = stocks.value.findIndex(s => s.id === stock.id);
  const isEdit = idx >= 0;
  stock.is_low_stock = stock.quantity <= stock.limit_qty;
  if (isEdit) {
    stocks.value[idx] = stock;
  } else {
    stocks.value.push(stock);
  }
  showStockForm.value = false;
  showAlert('success', 'Berhasil', isEdit ? 'Stok berhasil diperbarui.' : 'Stok baru berhasil ditambahkan.');
};

const onRestockSaved = (stock) => {
  const idx = stocks.value.findIndex(s => s.id === stock.id);
  if (idx >= 0) {
    stock.is_low_stock = stock.quantity <= stock.limit_qty;
    stocks.value[idx] = stock;
  }
  showRestock.value = false;
  showAlert('success', 'Berhasil', 'Restock stok berhasil.');
};

const onImported = () => {
  showImport.value = false;
  loadStocks();
};

const onBulkLimitSaved = () => {
  showBulkLimit.value = false;
  loadStocks();
};

watch([search, filterCategory, filterLowStock, sortBy], () => { currentPage.value = 1; });
watch(activeTab, (tab) => {
  if (tab === 'usage' && usages.value.length === 0) {
    loadUsages();
  }
});

onMounted(() => {
  loadStocks();
  loadMachines();
});
</script>

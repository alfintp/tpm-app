<template>
  <div>
    <!-- Judul + aksi. Impor dikelompokkan dalam satu menu agar tombol tidak menumpuk. -->
    <div class="flex flex-col gap-2 border-b border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="min-w-0">
        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
          <Boxes class="size-5 shrink-0 text-brand-brown" aria-hidden="true" />
          Daftar Komponen
          <span class="text-sm font-normal text-slate-700">({{ filteredComponents.length }} dari {{ components.length }})</span>
        </h2>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <ActionMenu v-if="canImportComponent" label="Impor Data">
          <template #icon><Upload aria-hidden="true" /></template>
          <button type="button" role="menuitem" class="menu-item" @click="$emit('import')">
            <Boxes aria-hidden="true" /> Import Komponen
          </button>
          <button type="button" role="menuitem" class="menu-item" @click="$emit('import-indicators')">
            <ClipboardList aria-hidden="true" /> Import Indikator
          </button>
        </ActionMenu>
        <button v-if="canCreateComponent" type="button" class="btn btn-primary" @click="$emit('add')">
          <Plus aria-hidden="true" />
          Tambah Komponen
        </button>
      </div>
    </div>

    <!-- Filter berlabel, tiap field punya tombol X untuk mengosongkan -->
    <div class="grid gap-2 border-b border-slate-200 bg-slate-50 p-3 sm:grid-cols-2 xl:grid-cols-4">
      <div>
        <label for="mc-comp-search" class="field-label mb-1">Cari komponen</label>
        <ClearableField :show="!!search" label="Hapus pencarian" @clear="search = ''">
          <input id="mc-comp-search" v-model="search" type="text" class="field" placeholder="Nama komponen" autocomplete="off" />
        </ClearableField>
      </div>
      <div>
        <label for="mc-comp-cat" class="field-label mb-1">Kategori</label>
        <ClearableField select :show="categoryFilter !== 'all'" label="Hapus filter kategori" @clear="categoryFilter = 'all'">
          <select id="mc-comp-cat" v-model="categoryFilter" class="field">
            <option v-for="opt in categoryOptions" :key="opt.value" :value="opt.value">{{ opt.label }} ({{ opt.count }})</option>
          </select>
        </ClearableField>
      </div>
      <div>
        <label for="mc-comp-diff" class="field-label mb-1">Kesulitan</label>
        <ClearableField select :show="difficultyFilter !== 'all'" label="Hapus filter kesulitan" @clear="difficultyFilter = 'all'">
          <select id="mc-comp-diff" v-model="difficultyFilter" class="field">
            <option value="all">Semua kesulitan</option>
            <option value="ringan">Ringan</option>
            <option value="sedang">Sedang</option>
            <option value="berat">Berat</option>
            <option value="none">Tanpa kesulitan</option>
          </select>
        </ClearableField>
      </div>
      <div>
        <label for="mc-comp-sort" class="field-label mb-1">Urutkan</label>
        <ClearableField select :show="conditionSort !== 'default'" label="Kembalikan urutan bawaan" @clear="conditionSort = 'default'">
          <select id="mc-comp-sort" v-model="conditionSort" class="field">
            <option value="default">Urutan bawaan</option>
            <option value="lowest">Kondisi terendah</option>
            <option value="highest">Kondisi tertinggi</option>
          </select>
        </ClearableField>
      </div>
    </div>

    <!-- Kosong -->
    <div v-if="components.length === 0" class="px-4 py-8 text-center text-sm text-slate-600">
      <p class="font-semibold text-slate-800">Belum ada komponen pada mesin ini.</p>
      <p v-if="canCreateComponent" class="mt-1">Gunakan "Tambah Komponen" atau impor dari Excel.</p>
    </div>
    <div v-else-if="filteredComponents.length === 0" class="px-4 py-8 text-center text-sm text-slate-600">
      <p class="font-semibold text-slate-800">Tidak ada komponen untuk filter ini.</p>
      <p class="mt-1">Ubah kata kunci atau hapus filter di atas.</p>
    </div>

    <!-- Kartu komponen: padat, 3 kolom di laptop -->
    <StableHeight v-else :reset-key="`${filteredComponents.length}|${perPage}`">
    <ul class="grid gap-2 p-3 md:grid-cols-2 xl:grid-cols-3">
      <li v-for="comp in paginatedComponents" :key="comp.id" class="flex flex-col rounded-lg border border-slate-200 bg-white p-3">
        <div class="flex items-start gap-2">
          <div class="min-w-0 flex-1">
            <div class="mb-1 flex flex-wrap gap-1">
              <span v-if="comp.category" class="badge badge-slate">{{ comp.category }}</span>
              <span v-if="comp.difficulty" class="badge" :class="difficultyClass(comp.difficulty)">{{ difficultyLabel(comp.difficulty) }}</span>
              <span class="badge" :class="comp.indicators?.length ? 'badge-blue' : 'badge-slate'">{{ comp.indicators?.length ?? 0 }} indikator</span>
            </div>
            <h3 class="text-sm font-bold leading-snug text-slate-900">{{ comp.name }}</h3>
            <p v-if="comp.specification" class="line-clamp-1 text-sm text-slate-700" :title="comp.specification">{{ comp.specification }}</p>
          </div>

          <div class="relative shrink-0" :title="comp.last_condition_pct != null ? 'Kondisi ' + comp.last_condition_pct + '%' : 'Kondisi belum ada'">
            <svg class="size-12" viewBox="0 0 50 50" style="transform: rotate(-90deg)" aria-hidden="true">
              <circle class="stroke-slate-200" stroke-width="6" cx="25" cy="25" r="20" fill="transparent" />
              <circle
                v-if="comp.last_condition_pct != null"
                :class="colorTheme(comp.last_condition_pct).textClass"
                class="stroke-current"
                stroke-width="6" stroke-linecap="round" cx="25" cy="25" r="20" fill="transparent"
                :stroke-dasharray="125.7" :stroke-dashoffset="125.7 - (comp.last_condition_pct / 100) * 125.7"
              />
            </svg>
            <span class="absolute inset-0 flex items-center justify-center text-xs font-bold" :class="colorTheme(comp.last_condition_pct).textClass">{{ comp.last_condition_pct != null ? comp.last_condition_pct + '%' : '-' }}</span>
          </div>
        </div>

        <dl class="mt-2 grid grid-cols-3 gap-2 border-t border-slate-200 pt-2">
          <div>
            <dt class="text-xs text-slate-600">Jumlah</dt>
            <dd class="text-sm font-medium text-slate-900">{{ comp.qty }} {{ comp.unit }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-600">Ganti terakhir</dt>
            <dd class="text-sm font-medium text-slate-900">{{ formatDate(getLastReplacement(comp.id)) }}</dd>
          </div>
          <div>
            <dt class="text-xs text-slate-600">Maintenance</dt>
            <dd class="text-sm font-medium" :class="getLastMaintenance(comp.id) ? 'text-slate-900' : 'text-slate-600'">{{ getLastMaintenance(comp.id) ? formatDate(getLastMaintenance(comp.id)) : 'Belum ada' }}</dd>
          </div>
        </dl>

        <div class="mt-2 flex items-center gap-1.5">
          <button type="button" class="btn btn-secondary btn-sm flex-1" @click="$emit('view-history', comp)">
            <History aria-hidden="true" />
            Riwayat
          </button>
          <button v-if="canEditComponent" type="button" class="btn btn-secondary btn-icon-sm" :aria-label="'Edit ' + comp.name" title="Edit" @click="$emit('edit', comp)">
            <Pencil aria-hidden="true" />
          </button>
          <button v-if="canDeleteComponent" type="button" class="btn btn-secondary btn-icon-sm btn-icon-danger" :aria-label="'Hapus ' + comp.name" title="Hapus" @click="$emit('delete', comp)">
            <Trash2 aria-hidden="true" />
          </button>
        </div>
      </li>
    </ul>
    </StableHeight>

    <TablePagination
      v-if="filteredComponents.length > 0"
      v-model="currentPage"
      :total="filteredComponents.length"
      v-model:per-page="perPage"
      :show-per-page-selector="true"
      :per-page-options="[3, 6, 9, 12, 18]"
    />
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import ActionMenu from './ActionMenu.vue';
import ClearableField from './ClearableField.vue';
import { Boxes, ClipboardList, Upload, Plus, History, Pencil, Trash2 } from 'lucide-vue-next';
import TablePagination from './TablePagination.vue';
import StableHeight from './StableHeight.vue';

const props = defineProps({
  components: { type: Array, default: () => [] },
  isManagerOrAdmin: { type: Boolean, default: false },
  canCreateComponent: { type: Boolean, default: false },
  canEditComponent: { type: Boolean, default: false },
  canDeleteComponent: { type: Boolean, default: false },
  canImportComponent: { type: Boolean, default: false },
  colorTheme: { type: Function, required: true },
  formatDate: { type: Function, required: true },
  getLastReplacement: { type: Function, required: true },
  getLastMaintenance: { type: Function, required: true },
});

defineEmits(['add', 'import', 'import-indicators', 'edit', 'delete', 'view-history']);

const search = ref('');
const categoryFilter = ref('all');
const difficultyFilter = ref('all');
const conditionSort = ref('default');
const currentPage = ref(1);
const perPage = ref(6);

const difficultyClass = (diff) => {
  const map = {
    ringan: 'badge-green',
    sedang: 'badge-amber',
    berat: 'badge-red',
  };
  return map[diff] || 'badge-slate';
};

const difficultyLabel = (diff) => {
  const map = {
    ringan: 'Ringan',
    sedang: 'Sedang',
    berat: 'Berat',
  };
  return map[diff] || diff;
};

const categoryOptions = computed(() => {
  const cats = new Set(props.components.map(c => c.category));
  const opts = [{ value: 'all', label: 'Semua', count: props.components.length }];
  cats.forEach(cat => {
    opts.push({ value: cat, label: cat, count: props.components.filter(c => c.category === cat).length });
  });
  return opts;
});

const filteredComponents = computed(() => {
  let list = props.components;
  if (categoryFilter.value !== 'all') list = list.filter(c => c.category === categoryFilter.value);
  if (difficultyFilter.value !== 'all') {
    if (difficultyFilter.value === 'none') {
      list = list.filter(c => !c.difficulty);
    } else {
      list = list.filter(c => c.difficulty === difficultyFilter.value);
    }
  }
  if (search.value) {
    const q = search.value.toLowerCase();
    list = list.filter(c => c.name.toLowerCase().includes(q));
  }
  if (conditionSort.value === 'lowest') {
    list = [...list].sort((a, b) => {
      if (a.last_condition_pct == null) return 1;
      if (b.last_condition_pct == null) return -1;
      return a.last_condition_pct - b.last_condition_pct;
    });
  } else if (conditionSort.value === 'highest') {
    list = [...list].sort((a, b) => {
      if (a.last_condition_pct == null) return 1;
      if (b.last_condition_pct == null) return -1;
      return b.last_condition_pct - a.last_condition_pct;
    });
  }
  return list;
});

const paginatedComponents = computed(() => {
  const start = (currentPage.value - 1) * perPage.value;
  return filteredComponents.value.slice(start, start + perPage.value);
});

watch([search, categoryFilter, difficultyFilter, conditionSort, perPage], () => {
  currentPage.value = 1;
});
</script>

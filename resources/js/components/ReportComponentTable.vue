<template>
  <section :id="panelId" role="tabpanel" :aria-labelledby="`${panelId}-tab-${statusFilter}`" class="space-y-2">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
      <h2 class="text-base font-semibold text-slate-900">
        Komponen
        <span class="text-sm font-normal text-slate-700">({{ components.length }} ditampilkan)</span>
      </h2>
      <div class="sm:w-72">
        <label for="rc-search" class="sr-only">Cari komponen</label>
        <SearchInput :model-value="search" input-id="rc-search" placeholder="Cari komponen" wrapper-class="max-w-none" @update:model-value="$emit('update:search', $event)" />
      </div>
    </div>

    <!-- Kosong -->
    <div v-if="components.length === 0" class="panel px-4 py-10 text-center">
      <p class="font-medium text-slate-900">
        <template v-if="search">Tidak ada komponen yang cocok dengan "{{ search }}"</template>
        <template v-else-if="statusFilter === 'todo'">Semua komponen sudah terisi</template>
        <template v-else-if="statusFilter === 'done'">Belum ada komponen yang terisi</template>
        <template v-else-if="statusFilter === 'flagged'">Tidak ada komponen yang ditandai approver</template>
        <template v-else>Mesin ini belum punya komponen</template>
      </p>
      <p class="mt-1 text-sm text-slate-700">Pilih "Semua komponen" di atas atau hapus kata pencarian.</p>
    </div>

    <ul v-else class="space-y-2">
      <li v-for="comp in components" :key="comp.id">
        <article
          :id="`comp-${comp.id}`"
          class="panel scroll-mt-20 overflow-hidden"
          :class="comp.hasError || comp.hasStockError ? 'border-2 border-red-700' : (comp.isLocked ? 'bg-slate-50' : '')"
        >
          <!-- Kepala komponen: satu baris nama dan status, tombol di kanan -->
          <div class="flex flex-wrap items-center gap-x-2 gap-y-1.5 px-3 py-2">
            <span class="flex size-6 shrink-0 items-center justify-center rounded-full" :class="stateIconClass(comp)" aria-hidden="true">
              <Check v-if="isCompDone(comp)" class="size-4" />
              <CircleAlert v-else-if="comp.hasError" class="size-4" />
              <Pencil v-else-if="comp.inProgress" class="size-3.5" />
            </span>
            <div class="min-w-0 flex-1 basis-48">
              <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <h3 class="break-words text-base font-semibold text-slate-900">{{ comp.name }}</h3>
                <span v-if="isCompDone(comp)" class="text-sm font-semibold" :class="condClass(comp.conditionPct)">{{ comp.conditionPct }}%</span>
                <span v-if="comp.difficulty" class="badge capitalize" :class="difficultyBadge(comp.difficulty)">{{ comp.difficulty }}</span>
                <span v-if="comp.hasError" class="badge badge-red">Belum diisi</span>
                <span v-if="flaggedIds.includes(String(comp.id))" class="badge badge-amber">Ditandai approver</span>
                <span v-if="comp.isLocked" class="badge badge-blue"><Lock class="mr-1 size-3.5" aria-hidden="true" />{{ comp.lockStatus }}</span>
                <span v-if="comp.isLocked && comp.is_component_replacement" class="badge badge-amber">Diganti</span>
              </div>
              <p v-if="comp.specification || comp.category" class="break-words text-sm text-slate-700">
                {{ [comp.specification, comp.category].filter(Boolean).join(' \u00B7 ') }}
              </p>
            </div>

            <div v-if="!comp.isLocked" class="flex shrink-0 items-center gap-1.5">
              <button
                type="button"
                class="btn btn-sm px-2.5"
                :class="comp.is_component_replacement ? 'border-amber-700 bg-amber-700 text-white hover:bg-amber-800' : 'btn-secondary'"
                :aria-pressed="comp.is_component_replacement"
                @click="comp.is_component_replacement = !comp.is_component_replacement"
              >
                <RefreshCw aria-hidden="true" /> {{ comp.is_component_replacement ? 'Diganti' : 'Ganti?' }}
              </button>
              <button
                type="button"
                class="btn btn-sm px-2.5"
                :class="comp.showNote || comp.description ? 'border-brand-brown bg-brand-cream text-brand-brown' : 'btn-secondary'"
                :aria-pressed="!!(comp.showNote || comp.description)"
                @click="comp.showNote = !comp.showNote"
              >
                <MessageSquare aria-hidden="true" /> Catatan
              </button>
            </div>
          </div>

          <!-- Catatan -->
          <div v-if="!comp.isLocked && (comp.showNote || comp.description)" class="px-3 pb-2">
            <label :for="`note-${comp.id}`" class="field-label">Catatan komponen</label>
            <textarea :id="`note-${comp.id}`" v-model="comp.description" rows="2" class="field resize-none" placeholder="Temuan, tindakan perbaikan, nomor seri komponen pengganti"></textarea>
          </div>
          <p v-else-if="comp.isLocked && comp.description" class="px-3 pb-2 text-sm text-slate-900"><span class="font-medium">Catatan:</span> {{ comp.description }}</p>

          <!-- Stok pengganti -->
          <div v-if="comp.is_component_replacement && !comp.isLocked" class="mx-3 mb-2 rounded-md border border-amber-300 bg-amber-50 p-3">
            <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
              <div class="relative">
                <label :for="`stock-${comp.id}`" class="field-label">Stok pengganti</label>
                <div class="relative">
                  <input
                    :id="`stock-${comp.id}`"
                    :value="comp.stock_id ? getStockDisplay(comp.stock_id) : comp._stockSearch"
                    type="text"
                    role="combobox"
                    aria-autocomplete="list"
                    :aria-expanded="!!(comp._stockDropdown && !comp.stock_id && filteredStocks(comp).length > 0)"
                    autocomplete="off"
                    class="field pr-12"
                    :class="comp.hasStockError ? 'border-red-700' : ''"
                    :aria-invalid="!!comp.hasStockError"
                    :placeholder="comp.stock_id ? '' : 'Ketik kode atau nama stok'"
                    @focus="comp._stockDropdown = true; if (!comp.stock_id) comp._stockSearch = ''"
                    @blur="handleStockBlur(comp)"
                    @input="handleStockInput(comp, $event.target.value)"
                  />
                  <button
                    v-if="comp.stock_id"
                    type="button"
                    class="btn btn-ghost btn-icon-sm absolute right-1 top-1/2 -translate-y-1/2"
                    aria-label="Hapus pilihan stok"
                    title="Hapus pilihan stok"
                    @click="clearStock(comp)"
                  >
                    <X aria-hidden="true" />
                  </button>
                  <ul
                    v-if="comp._stockDropdown && !comp.stock_id && filteredStocks(comp).length > 0"
                    role="listbox"
                    class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-md border border-slate-300 bg-white shadow-lg"
                  >
                    <li v-for="s in filteredStocks(comp)" :key="s.id" role="presentation">
                      <button
                        type="button"
                        role="option"
                        class="menu-item flex-col items-start gap-0 py-1.5 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="s.quantity <= 0"
                        @mousedown.prevent="selectStock(comp, s)"
                      >
                        <span class="font-semibold text-slate-900">{{ s.code }}, {{ s.name }}</span>
                        <span class="text-sm font-normal text-slate-700">{{ s.quantity }} {{ s.unit }}{{ s.quantity <= 0 ? ', habis' : s.quantity <= s.limit_qty ? ', menipis' : '' }}</span>
                      </button>
                    </li>
                  </ul>
                </div>
              </div>

              <div>
                <label :for="`qty-${comp.id}`" class="field-label">Jumlah dipakai</label>
                <div class="flex items-center gap-1">
                  <button type="button" class="btn btn-secondary btn-icon" aria-label="Kurangi jumlah" :disabled="!comp.stock_id || comp.stock_qty_used <= 1" @click="decrementQty(comp)"><Minus aria-hidden="true" /></button>
                  <input :id="`qty-${comp.id}`" v-model.number="comp.stock_qty_used" type="number" inputmode="numeric" min="1" :max="comp.stock_id ? getStockQty(comp.stock_id) : 999" :disabled="!comp.stock_id" class="field w-16 px-1 text-center" />
                  <button type="button" class="btn btn-secondary btn-icon" aria-label="Tambah jumlah" :disabled="!comp.stock_id || (comp.stock_id && comp.stock_qty_used >= getStockQty(comp.stock_id))" @click="incrementQty(comp)"><Plus aria-hidden="true" /></button>
                </div>
              </div>
            </div>

            <p v-if="comp.stock_id" class="mt-2 text-sm text-slate-900">
              Tersedia:
              <span class="font-semibold" :class="getStockQty(comp.stock_id) <= 0 ? 'text-red-800' : ''">{{ getStockQty(comp.stock_id) }} {{ getStockUnit(comp.stock_id) }}</span>
              <span v-if="getStockQty(comp.stock_id) <= getStockLimit(comp.stock_id)" class="ml-2 font-semibold text-amber-900">Stok menipis</span>
            </p>
            <p v-if="comp.hasStockError" class="mt-1 text-sm font-medium text-red-800" role="alert">Pilih stok pengganti dan isi jumlah yang dipakai.</p>
          </div>

          <!-- Indikator -->
          <ul v-if="comp.indicators.length > 0" class="divide-y divide-slate-200 border-t border-slate-200">
            <li v-for="ind in comp.indicators" :key="ind.id" class="flex flex-col gap-1.5 px-3 py-1.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
              <div class="min-w-0">
                <p class="text-sm font-medium text-slate-900">{{ ind.name }}</p>
                <p v-if="ind.description" class="text-sm text-slate-700">{{ ind.description }}</p>
                <p v-if="!comp.isLocked && comp.indicatorValues[ind.id] === null && comp.hasError" class="text-sm font-semibold text-red-800">Belum diisi</p>
              </div>

              <!-- Terkunci: hasil tampil sebagai teks -->
              <span v-if="comp.isLocked" class="badge shrink-0 self-start sm:self-center" :class="comp.indicatorValues[ind.id] === true ? 'badge-green' : comp.indicatorValues[ind.id] === false ? 'badge-red' : 'badge-slate'">
                {{ comp.indicatorValues[ind.id] === true ? 'OK' : comp.indicatorValues[ind.id] === false ? 'Tidak OK' : 'Kosong' }}
              </span>

              <div v-else role="group" :aria-label="`Hasil ${ind.name}`" class="grid shrink-0 grid-cols-2 gap-2 sm:w-52">
                <button
                  type="button"
                  class="btn"
                  :class="comp.indicatorValues[ind.id] === true ? 'border-emerald-700 bg-emerald-700 text-white hover:bg-emerald-800' : 'btn-secondary'"
                  :aria-pressed="comp.indicatorValues[ind.id] === true"
                  @click="setIndicator(comp, ind.id, true)"
                >
                  <Check aria-hidden="true" /> OK
                </button>
                <button
                  type="button"
                  class="btn"
                  :class="comp.indicatorValues[ind.id] === false ? 'border-red-700 bg-red-700 text-white hover:bg-red-800' : 'btn-secondary'"
                  :aria-pressed="comp.indicatorValues[ind.id] === false"
                  @click="setIndicator(comp, ind.id, false)"
                >
                  <X aria-hidden="true" /> Tidak OK
                </button>
              </div>
            </li>
          </ul>

          <!-- Tanpa indikator: kondisi diisi manual -->
          <div v-else class="space-y-2 border-t border-slate-200 px-3 py-2">
            <p v-if="comp.isLocked" class="text-sm text-slate-900">Kondisi: <span class="font-semibold">{{ comp.conditionPct }}%</span></p>
            <template v-else>
              <div class="flex items-center gap-3">
                <label :for="`cond-${comp.id}`" class="shrink-0 text-sm font-medium text-slate-900">Kondisi</label>
                <input
                  :id="`cond-${comp.id}`" v-model.number="comp.conditionPct" type="range" min="0" max="100" step="5"
                  class="h-8 min-w-0 flex-1 cursor-pointer accent-brand-brown"
                  @input="comp.inProgress = true; comp.hasError = false"
                />
                <div class="flex shrink-0 items-center gap-1">
                  <input v-model.number="comp.conditionPct" type="number" inputmode="numeric" min="0" max="100" step="1" class="field w-20 px-2 text-right font-semibold" :class="condClass(comp.conditionPct)" aria-label="Kondisi dalam persen" @input="comp.inProgress = true; comp.hasError = false" />
                  <span class="text-sm font-semibold text-slate-900">%</span>
                </div>
              </div>
              <div class="flex flex-wrap gap-2">
                <button
                  v-for="p in presets" :key="p.val" type="button"
                  class="btn btn-sm"
                  :class="comp.conditionPct === p.val ? 'border-brand-brown bg-brand-brown text-white hover:bg-brand-brown' : 'btn-secondary'"
                  :aria-pressed="comp.conditionPct === p.val"
                  @click="applyPreset(comp, p.val)"
                >{{ p.label }}</button>
              </div>
            </template>
          </div>
        </article>
      </li>
    </ul>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { Check, X, Lock, Plus, Minus, RefreshCw, MessageSquare, Pencil, CircleAlert } from 'lucide-vue-next';
import SearchInput from './SearchInput.vue';

const props = defineProps({
  components: { type: Array, default: () => [] },
  search: { type: String, default: '' },
  statusFilter: { type: String, default: 'all' },
  panelId: { type: String, default: 'report-components' },
  flaggedIds: { type: Array, default: () => [] },
  presets: { type: Array, default: () => [{ val: 100, label: 'OK' }, { val: 80, label: 'Minor' }, { val: 50, label: 'Medium' }, { val: 0, label: 'Broken' }] },
  setIndicator: { type: Function, required: true },
  applyPreset: { type: Function, required: true },
  isCompDone: { type: Function, required: true },
  condClass: { type: Function, required: true },
  stockList: { type: Array, default: () => [] },
});

defineEmits(['update:search']);

const availableStocks = computed(() => props.stockList.filter(s => s.is_active !== false));

// Status komponen: ikon + teks badge, tidak hanya warna.
const stateIconClass = (comp) => {
  if (props.isCompDone(comp)) return 'bg-emerald-700 text-white';
  if (comp.hasError) return 'bg-red-700 text-white';
  if (comp.inProgress) return 'bg-amber-700 text-white';
  return 'border-2 border-slate-500 bg-white';
};

const difficultyBadge = (d) => ({ ringan: 'badge-green', sedang: 'badge-amber', berat: 'badge-red' }[d] ?? 'badge-slate');

const getStockUnit = (id) => props.stockList.find(x => x.id === id)?.unit ?? '';
const getStockQty = (id) => props.stockList.find(x => x.id === id)?.quantity ?? 0;
const getStockLimit = (id) => props.stockList.find(x => x.id === id)?.limit_qty ?? 0;
const getStockDisplay = (id) => {
  const s = props.stockList.find(x => x.id === id);
  return s ? `${s.code} - ${s.name}` : '';
};

const filteredStocks = (comp) => {
  const q = (comp._stockSearch || '').toLowerCase();
  if (!q) return availableStocks.value;
  return availableStocks.value.filter(s =>
    s.code.toLowerCase().includes(q) ||
    s.name.toLowerCase().includes(q) ||
    (s.category || '').toLowerCase().includes(q)
  );
};

const handleStockInput = (comp, value) => {
  comp._stockSearch = value;
  comp._stockDropdown = true;
};

const handleStockBlur = (comp) => {
  setTimeout(() => { comp._stockDropdown = false; }, 200);
};

const selectStock = (comp, s) => {
  comp.stock_id = s.id;
  comp._stockDropdown = false;
  comp._stockSearch = '';
  comp.hasStockError = false;
  if (!comp.stock_qty_used || comp.stock_qty_used < 1) comp.stock_qty_used = 1;
};

const clearStock = (comp) => {
  comp.stock_id = '';
  comp._stockSearch = '';
  comp.stock_qty_used = 1;
};

const incrementQty = (comp) => {
  const max = comp.stock_id ? getStockQty(comp.stock_id) : 999;
  if (comp.stock_qty_used < max) comp.stock_qty_used = (comp.stock_qty_used || 1) + 1;
};

const decrementQty = (comp) => {
  if (comp.stock_qty_used > 1) comp.stock_qty_used = (comp.stock_qty_used || 1) - 1;
};
</script>

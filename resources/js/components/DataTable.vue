<template>
  <!-- @container: pindah tabel <-> kartu mengikuti lebar area konten (bukan lebar layar),
       jadi tetap benar saat sidebar terbuka/tertutup dan di tablet. -->
  <div class="panel @container overflow-hidden">

    <!-- Loading State -->
    <div v-if="loading" class="flex flex-col items-center justify-center gap-2 px-4 py-14 text-center" role="status" aria-live="polite">
      <Spinner class="size-8 text-brand-brown" />
      <p class="text-base font-semibold text-slate-800">{{ loadingText }}</p>
      <p class="text-sm text-slate-600">{{ loadingSubtext }}</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="!rows.length" class="px-4 py-14 text-center">
      <slot name="empty">
        <svg class="mx-auto mb-3 size-10 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <p class="text-base font-semibold text-slate-800">{{ emptyTitle }}</p>
        <p class="mt-1 text-sm text-slate-600">{{ emptySubtext }}</p>
      </slot>
    </div>

    <template v-else>
      <component :is="stable ? StableHeight : 'div'" v-bind="stable ? { resetKey: stableKey } : {}">
      <!-- Tampilan tabel -->
      <div :class="['overflow-x-auto', mobileCards ? 'hidden @3xl:block' : '']">
        <Table :class="['w-full border-none', minWidth, tableClass]">
          <TableHeader class="border-b border-slate-200 bg-slate-100">
            <TableRow class="border-none hover:bg-transparent">
              <TableHead
                v-for="col in visibleColumns"
                :key="col.key"
                :class="['h-auto text-sm font-semibold text-slate-800', dense ? 'px-3 py-2' : 'px-4 py-3', alignClass(col.align), col.width ?? '', col.headerClass ?? '']"
              >
                {{ col.label }}
              </TableHead>
              <TableHead
                v-if="hasActions"
                :class="['h-auto text-sm font-semibold text-slate-800', dense ? 'px-3 py-2' : 'px-4 py-3', actionsAlign === 'right' ? 'text-right' : 'text-left', actionsWidth]"
              >
                <template v-if="actionsLabel">{{ actionsLabel }}</template>
                <span v-else class="sr-only">Aksi</span>
              </TableHead>
            </TableRow>
          </TableHeader>

          <TableBody>
            <TableRow
              v-for="(row, rowIndex) in rows"
              :key="row[rowKey] ?? row.id ?? rowIndex"
              :class="['border-b border-slate-100 transition-colors last:border-0 hover:bg-slate-50', rowClickable ? 'cursor-pointer' : '']"
              @click="rowClickable ? $emit('row-click', row) : undefined"
            >
              <TableCell
                v-for="col in visibleColumns"
                :key="col.key"
                :class="['h-auto align-middle', dense ? 'px-3 py-2' : 'px-4 py-3', alignClass(col.align), col.cellClass ?? '']"
              >
                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                  <span class="text-sm text-slate-800">{{ row[col.key] ?? '-' }}</span>
                </slot>
              </TableCell>

              <TableCell v-if="hasActions" :class="['h-auto align-middle', dense ? 'px-3 py-2' : 'px-4 py-3', actionsAlign === 'right' ? 'text-right' : '']">
                <slot name="actions" :row="row" :rowIndex="rowIndex" />
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </div>

      <!-- Tampilan kartu untuk area sempit (HP / tablet tegak): satu baris data = satu kartu -->
      <ul v-if="mobileCards" class="divide-y divide-slate-200 @3xl:hidden">
        <li
          v-for="(row, rowIndex) in rows"
          :key="row[rowKey] ?? row.id ?? rowIndex"
          :class="[dense ? 'space-y-1.5 p-3' : 'space-y-3 p-4', rowClickable ? 'cursor-pointer active:bg-slate-50' : '']"
          @click="rowClickable ? $emit('row-click', row) : undefined"
        >
          <!-- Kolom pertama menjadi judul kartu -->
          <div v-if="visibleColumns[0]" class="min-w-0">
            <slot :name="`cell-${visibleColumns[0].key}`" :row="row" :value="row[visibleColumns[0].key]">
              <span class="text-base font-semibold text-slate-900">{{ row[visibleColumns[0].key] ?? '-' }}</span>
            </slot>
          </div>

          <dl v-if="visibleColumns.length > 1" class="grid grid-cols-2" :class="dense ? 'gap-x-3 gap-y-1.5' : 'gap-x-4 gap-y-3'">
            <div v-for="col in visibleColumns.slice(1)" :key="col.key" :class="['min-w-0', col.cardFull ? 'col-span-2' : '']">
              <dt v-if="!col.cardNoLabel" class="text-xs font-medium text-slate-600">{{ col.label }}</dt><dt v-else class="sr-only">{{ col.label }}</dt>
              <dd class="text-sm text-slate-900" :class="col.cardNoLabel ? '' : 'mt-0.5'">
                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                  <span>{{ row[col.key] ?? '-' }}</span>
                </slot>
              </dd>
            </div>
          </dl>

          <div v-if="hasActions" class="flex flex-wrap items-center gap-2 border-t border-slate-100" :class="dense ? 'pt-2' : 'pt-3'" @click.stop>
            <slot name="actions" :row="row" :rowIndex="rowIndex" />
          </div>
        </li>
      </ul>
      </component>

      <!-- Pagination -->
      <TablePagination
        v-if="paginate"
        :model-value="currentPage"
        @update:model-value="$emit('update:currentPage', $event)"
        :total="totalRows"
        :per-page="perPage"
        :show-per-page-selector="showPerPageSelector"
        :per-page-options="perPageOptions"
        @update:per-page="$emit('update:perPage', $event)"
      />
    </template>

  </div>
</template>

<script setup>
import { computed, useSlots } from 'vue';
import Spinner from '../../views/components/ui/spinner/Spinner.vue';
import {
  Table, TableBody, TableCell,
  TableHead, TableHeader, TableRow,
} from '../../views/components/ui/table';
import TablePagination from './TablePagination.vue';
import StableHeight from './StableHeight.vue';

const props = defineProps({
  columns: {
    type: Array,
    required: true,
  },
  rows: {
    type: Array,
    default: () => [],
  },
  loading: { type: Boolean, default: false },
  loadingText: { type: String, default: 'Memuat data...' },
  loadingSubtext: { type: String, default: 'Mengambil data dari server' },
  emptyTitle: { type: String, default: 'Tidak ada data' },
  emptySubtext: { type: String, default: 'Coba sesuaikan filter atau pencarian.' },
  minWidth: { type: String, default: 'min-w-[700px]' },
  tableClass: { type: String, default: '' },
  // Opt-in: tampilkan kartu (bukan tabel) saat area konten lebih sempit dari 768px.
  mobileCards: { type: Boolean, default: false },
  // Padding sel lebih rapat untuk tabel yang banyak barisnya.
  dense: { type: Boolean, default: false },
  paginate: { type: Boolean, default: true },
  currentPage: { type: Number, default: 1 },
  totalRows: { type: Number, default: 0 },
  perPage: { type: Number, default: 10 },
  showPerPageSelector: { type: Boolean, default: false },
  perPageOptions: { type: Array, default: () => [5, 10, 20, 50] },
  actionsLabel: { type: String, default: 'Aksi' },
  actionsAlign: { type: String, default: 'right' },
  actionsWidth: { type: String, default: 'w-[10%]' },
  rowClickable: { type: Boolean, default: false },
  // Kolom unik per baris untuk key. Wajib diubah bila id tidak unik (mis. id mesin dengan banyak pengajuan).
  rowKey: { type: String, default: 'id' },
  // Tinggi daftar ditahan setinggi halaman terbesar supaya pagination tidak berpindah tempat.
  // Bawaannya aktif bila tabel ini yang memegang pagination. Isi resetKey bila pagination ada di luar.
  stableHeight: { type: Boolean, default: undefined },
  resetKey: { type: [String, Number], default: '' },
});

defineEmits(['update:currentPage', 'update:perPage', 'row-click']);

const stable = computed(() => props.stableHeight ?? props.paginate);
const stableKey = computed(() => `${props.resetKey}|${props.totalRows}|${props.perPage}`);

const slots = useSlots();
const hasActions = computed(() => !!slots.actions);
const visibleColumns = computed(() => props.columns.filter(col => col.show !== false));

const alignClass = (align) => {
  if (align === 'center') return 'text-center';
  if (align === 'right') return 'text-right';
  return '';
};
</script>

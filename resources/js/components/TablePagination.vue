<template>
  <div v-if="total > 0" class="flex flex-col gap-3 border-t border-slate-200 bg-white px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
      <p class="text-sm text-slate-700">
        Menampilkan <span class="font-semibold">{{ (modelValue - 1) * perPage + 1 }}–{{ Math.min(modelValue * perPage, total) }}</span> dari <span class="font-semibold">{{ total }}</span> data
      </p>
      <label v-if="showPerPageSelector" class="flex items-center gap-2 text-sm text-slate-700">
        Baris per halaman
        <input
          :value="perPage"
          :list="perPageListId"
          @change="updatePerPage($event.target.value)"
          @keyup.enter="updatePerPage($event.target.value)"
          type="number"
          min="1"
          inputmode="numeric"
          class="field w-20 text-center"
        >
        <datalist :id="perPageListId">
          <option v-for="option in perPageOptions" :key="option" :value="option" />
        </datalist>
      </label>
    </div>

    <nav v-if="totalPages > 1" class="flex flex-wrap items-center gap-1" aria-label="Halaman data">
      <button type="button" class="btn btn-secondary btn-icon" :disabled="modelValue === 1" @click="$emit('update:modelValue', 1)" aria-label="Halaman pertama" title="Halaman pertama">«</button>
      <button type="button" class="btn btn-secondary btn-icon" :disabled="modelValue === 1" @click="$emit('update:modelValue', modelValue - 1)" aria-label="Halaman sebelumnya" title="Halaman sebelumnya">‹</button>

      <template v-for="page in visiblePages" :key="page">
        <span v-if="page === '...'" class="px-1 text-slate-600" aria-hidden="true">…</span>
        <button
          v-else
          type="button"
          @click="$emit('update:modelValue', page)"
          :aria-current="modelValue === page ? 'page' : undefined"
          :class="['btn btn-icon', modelValue === page ? 'btn-primary' : 'btn-secondary']"
        >{{ page }}</button>
      </template>

      <button type="button" class="btn btn-secondary btn-icon" :disabled="modelValue === totalPages" @click="$emit('update:modelValue', modelValue + 1)" aria-label="Halaman berikutnya" title="Halaman berikutnya">›</button>
      <button type="button" class="btn btn-secondary btn-icon" :disabled="modelValue === totalPages" @click="$emit('update:modelValue', totalPages)" aria-label="Halaman terakhir" title="Halaman terakhir">»</button>
    </nav>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: Number, required: true },
  total: { type: Number, required: true },
  perPage: { type: Number, default: 10 },
  showPerPageSelector: { type: Boolean, default: false },
  perPageOptions: { type: Array, default: () => [5, 10, 20, 50] },
});
const emit = defineEmits(['update:modelValue', 'update:perPage']);

const perPageListId = 'table-pagination-per-page-options';

const updatePerPage = (value) => {
  const pageSize = Number.parseInt(value, 10);
  if (Number.isFinite(pageSize) && pageSize > 0) {
    emit('update:perPage', pageSize);
  }
};

const totalPages = computed(() => Math.ceil(props.total / props.perPage));

const visiblePages = computed(() => {
  const total = totalPages.value;
  const current = props.modelValue;
  const pages = [];

  if (total <= 7) {
    for (let i = 1; i <= total; i++) pages.push(i);
    return pages;
  }

  pages.push(1);
  if (current > 3) pages.push('...');
  for (let i = Math.max(2, current - 1); i <= Math.min(total - 1, current + 1); i++) {
    pages.push(i);
  }
  if (current < total - 2) pages.push('...');
  pages.push(total);

  return pages;
});
</script>

<template>
  <!-- Loading -->
  <div v-if="loading" class="grid gap-4 grid-cols-[repeat(auto-fill,minmax(16rem,1fr))]" role="status" aria-live="polite">
    <span class="sr-only">Memuat daftar mesin</span>
    <div v-for="i in 6" :key="i" class="panel h-52 animate-pulse bg-slate-100"></div>
  </div>

  <!-- Empty -->
  <div v-else-if="machines.length === 0" class="rounded-lg border border-dashed border-slate-300 px-4 py-12 text-center">
    <SearchX class="mx-auto size-8 text-slate-500" aria-hidden="true" />
    <p class="mt-3 text-base font-semibold text-slate-900">Tidak ada mesin yang cocok</p>
    <p class="mt-1 text-sm text-slate-600">Ubah kata kunci, kota, atau lokasi untuk melihat mesin lain.</p>
  </div>

  <!-- Cards -->
  <StableHeight v-else :reset-key="`${machines.length}|${perPage}`">
  <ul class="grid gap-4 grid-cols-[repeat(auto-fill,minmax(16rem,1fr))]">
    <li v-for="machine in paginatedMachines" :key="machine.id" class="min-w-0">
      <DashboardMachineCard
        :machine="machine"
        class="h-full"
        @click="(m) => router.visit(`/machine/${m.id}`)"
      />
    </li>
  </ul>
  </StableHeight>

  <!-- Pagination -->
  <TablePagination
    v-if="!loading && machines.length > 0"
    class="-mx-4 -mb-4 mt-4 rounded-b-lg md:-mx-5 md:-mb-5"
    :model-value="page"
    @update:model-value="$emit('update:page', $event)"
    :total="machines.length"
    :per-page="perPage"
    :show-per-page-selector="true"
    :per-page-options="[4, 8, 12, 16, 20, 24]"
    @update:per-page="$emit('update:perPage', $event)"
  />
</template>

<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { SearchX } from 'lucide-vue-next';
import DashboardMachineCard from './DashboardMachineCard.vue';
import TablePagination from './TablePagination.vue';
import StableHeight from './StableHeight.vue';

const props = defineProps({
  machines: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  page: { type: Number, default: 1 },
  perPage: { type: Number, default: 12 },
});

const emit = defineEmits(['update:page', 'update:perPage']);

const paginatedMachines = computed(() => {
  const start = (props.page - 1) * props.perPage;
  return props.machines.slice(start, start + props.perPage);
});
</script>

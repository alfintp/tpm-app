<template>
  <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4" aria-label="Saring komponen berdasarkan kategori">
    <li v-for="summary in progressSummaries" :key="summary.key">
      <button
        type="button"
        class="flex min-h-14 w-full flex-col items-start justify-center rounded-md border px-3 py-1.5 text-left transition-colors"
        :class="difficultyFilter === summary.key ? 'border-2 border-brand-brown bg-brand-cream' : 'border-slate-500 bg-white hover:bg-slate-50'"
        :aria-pressed="difficultyFilter === summary.key"
        @click="emit('update:difficultyFilter', summary.key)"
      >
        <span class="flex w-full items-baseline justify-between gap-2">
          <span class="text-sm font-semibold text-slate-900">{{ summary.label }}</span>
          <span class="text-sm font-bold" :class="summary.total > 0 && summary.done === summary.total ? 'text-emerald-800' : 'text-slate-900'">{{ summary.done }}/{{ summary.total }}</span>
        </span>
        <span class="text-xs text-slate-700">{{ detail(summary) }}</span>
      </button>
    </li>
    <li v-if="!isUnscheduled">
      <button
        type="button"
        class="flex min-h-14 w-full flex-col items-start justify-center rounded-md border px-3 py-1.5 text-left transition-colors"
        :class="showOnlyPending ? 'border-2 border-amber-700 bg-amber-50' : 'border-slate-500 bg-white hover:bg-slate-50'"
        :aria-pressed="showOnlyPending"
        @click="emit('toggle:showOnlyPending')"
      >
        <span class="flex w-full items-baseline justify-between gap-2">
          <span class="text-sm font-semibold text-slate-900">Belum dicek</span>
          <span class="text-sm font-bold text-slate-900">{{ pendingSummary.total }}</span>
        </span>
        <span class="text-xs text-slate-700">{{ showOnlyPending ? 'Hanya yang belum' : 'Tampilkan saja' }}</span>
      </button>
    </li>
  </ul>
</template>

<script setup>
defineProps({
  progressSummaries: { type: Array, default: () => [] },
  difficultyFilter: { type: String, default: 'ringan' },
  showOnlyPending: { type: Boolean, default: false },
  pendingSummary: { type: Object, default: () => ({ total: 0, pending: 0 }) },
  isUnscheduled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:difficultyFilter', 'toggle:showOnlyPending']);

// Hanya bagian yang bernilai yang ditampilkan, supaya satu baris.
const detail = (s) => {
  const parts = [];
  if (s.pending) parts.push(`${s.pending} belum`);
  if (s.waiting) parts.push(`${s.waiting} menunggu`);
  if (s.approved) parts.push(`${s.approved} disetujui`);
  return parts.length ? parts.join(', ') : (s.total ? 'Selesai' : 'Kosong');
};
</script>

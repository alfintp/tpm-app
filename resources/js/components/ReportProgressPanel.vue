<template>
  <section class="panel space-y-2 p-3" aria-labelledby="rp-title">
    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
      <h2 id="rp-title" class="text-base font-semibold text-slate-900">
        {{ done }} dari {{ total }} komponen terisi
      </h2>
      <p v-if="showRequirement && remaining > 0" class="text-sm text-slate-700">Semua komponen wajib diisi sebelum laporan dikirim.</p>
      <p v-else-if="showRequirement && total > 0" class="text-sm font-medium text-emerald-800">Semua komponen sudah terisi.</p>
    </div>

    <div class="h-2 overflow-hidden rounded-sm bg-slate-200" role="progressbar" :aria-valuenow="done" aria-valuemin="0" :aria-valuemax="total" :aria-label="`${done} dari ${total} komponen terisi`">
      <div class="h-full bg-emerald-700 transition-[width]" :style="{ width: total ? `${Math.round((done / total) * 100)}%` : '0%' }"></div>
    </div>

    <SegmentTabs
      :model-value="statusFilter"
      :tabs="tabs"
      label="Saring komponen"
      :panel-id="panelId"
      block
      @update:model-value="emit('update:statusFilter', $event)"
    />
  </section>
</template>

<script setup>
import { computed } from 'vue';
import SegmentTabs from './SegmentTabs.vue';

const props = defineProps({
  total: { type: Number, default: 0 },
  done: { type: Number, default: 0 },
  flaggedCount: { type: Number, default: 0 },
  statusFilter: { type: String, default: 'all' },
  showRequirement: { type: Boolean, default: false },
  panelId: { type: String, default: 'report-components' },
});

const emit = defineEmits(['update:statusFilter']);

const remaining = computed(() => Math.max(props.total - props.done, 0));

// Tab pertama selalu "Semua komponen". "Ditandai" hanya muncul saat revisi.
const tabs = computed(() => {
  const list = [
    { key: 'all', label: 'Semua komponen' },
    { key: 'todo', label: 'Belum diisi', badge: remaining.value, badgeTone: 'amber' },
    { key: 'done', label: 'Sudah diisi' },
  ];
  if (props.flaggedCount > 0) list.push({ key: 'flagged', label: 'Ditandai approver', badge: props.flaggedCount, badgeTone: 'red' });
  return list;
});
</script>

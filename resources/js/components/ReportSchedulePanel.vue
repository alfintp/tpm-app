<template>
  <section class="panel" aria-labelledby="rs-title">
    <div class="space-y-3 p-3">
      <div class="flex items-baseline justify-between gap-2">
        <h2 id="rs-title" class="text-base font-semibold text-slate-900">Jadwal laporan</h2>
        <p v-if="schedulePeriods.length === 0" class="text-sm text-slate-700">Tidak ada jadwal aktif untuk mesin ini</p>
      </div>

      <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
        <li v-for="(period, idx) in schedulePeriods" :key="idx">
          <button
            type="button"
            class="flex min-h-16 w-full flex-col items-start gap-1 rounded-md border px-3 py-2 text-left transition-colors"
            :class="isSelected(period) ? 'border-2 border-brand-brown bg-brand-cream' : 'border-slate-500 bg-white hover:bg-slate-50'"
            :aria-pressed="isSelected(period)"
            @click="emit('select-period', period)"
          >
            <span class="flex w-full items-center justify-between gap-1">
              <span class="text-sm font-semibold text-slate-900">{{ period.dateStr }}</span>
              <Lock v-if="period.isLocked" class="size-4 shrink-0 text-slate-700" aria-hidden="true" />
            </span>
            <span class="flex w-full flex-wrap items-center gap-x-2 gap-y-1">
              <span class="text-sm text-slate-700">{{ period.label }}</span>
              <span v-if="period.isLocked" class="badge badge-slate">Terkunci</span>
              <span v-else class="badge" :class="statusBadge(period.diffDays)">{{ period.statusLabel }}</span>
              <span class="text-sm font-semibold" :class="period.progressPct === 100 ? 'text-emerald-800' : 'text-slate-900'">{{ period.progressCount }}/{{ period.componentCount }}</span>
            </span>
          </button>
        </li>

        <li>
          <button
            type="button"
            class="flex min-h-16 w-full flex-col items-start gap-1 rounded-md border px-3 py-2 text-left transition-colors"
            :class="isUnscheduled ? 'border-2 border-brand-brown bg-brand-cream' : 'border-slate-500 bg-white hover:bg-slate-50'"
            :aria-pressed="isUnscheduled"
            @click="emit('select-unscheduled')"
          >
            <span class="text-sm font-semibold text-slate-900">Di luar jadwal</span>
            <span class="text-sm text-slate-700">Maintenance tambahan</span>
          </button>
        </li>
      </ul>

      <!-- Jadwal terpilih terkunci -->
      <div
        v-if="selectedPeriod?.isLocked && !isUnscheduled && machine"
        class="flex flex-col gap-2 rounded-md border p-3 sm:flex-row sm:items-center sm:justify-between"
        :class="selectedPeriod.diffDays > 0 ? 'border-blue-300 bg-blue-50' : 'border-red-300 bg-red-50'"
        role="status"
      >
        <div class="flex items-start gap-2" :class="selectedPeriod.diffDays > 0 ? 'text-blue-900' : 'text-red-900'">
          <Clock class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
          <p class="text-sm">
            <template v-if="selectedPeriod.diffDays > 0">
              <span class="font-semibold">Belum waktunya.</span>
              Jadwal {{ selectedPeriod.dateStr }} ({{ selectedPeriod.diffDays }} hari lagi). Laporan bisa diisi mulai {{ daysBefore }} hari sebelumnya.
            </template>
            <template v-else>
              <span class="font-semibold">Jadwal terlewat {{ Math.abs(selectedPeriod.diffDays) }} hari</span>
              ({{ selectedPeriod.dateStr }}).
            </template>
          </p>
        </div>
        <button
          v-if="selectedPeriod.diffDays < 0 && machine.unlock_status !== 'pending' && machine.unlock_status !== 'approved'"
          type="button"
          class="btn btn-secondary shrink-0 px-4"
          @click="emit('request-unlock')"
        >
          <Unlock aria-hidden="true" /> Ajukan buka kunci
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { Lock, Unlock, Clock } from 'lucide-vue-next';

const props = defineProps({
  schedulePeriods: { type: Array, default: () => [] },
  selectedPeriod: { type: Object, default: null },
  isUnscheduled: { type: Boolean, default: false },
  machine: { type: Object, default: null },
  daysBefore: { type: Number, default: 2 },
});

const emit = defineEmits(['select-period', 'select-unscheduled', 'request-unlock']);

const isSelected = (period) => !props.isUnscheduled && props.selectedPeriod?.label === period.label;

// Badge berasal dari jumlah hari, bukan dari kelas warna lama.
const statusBadge = (diffDays) => {
  if (diffDays > 1) return 'badge-blue';
  if (diffDays === 1) return 'badge-amber';
  if (diffDays === 0) return 'badge-green';
  return 'badge-red';
};
</script>

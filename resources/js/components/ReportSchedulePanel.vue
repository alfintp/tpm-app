<template>
  <section class="panel" aria-labelledby="rs-title">
    <div class="space-y-3 p-3">
      <div class="flex items-baseline justify-between gap-2">
        <h2 id="rs-title" class="text-base font-semibold text-slate-900">Jadwal laporan</h2>
        <p v-if="schedulePeriods.length === 0" class="text-sm text-slate-700">Tidak ada jadwal aktif untuk mesin ini</p>
      </div>

      <ul class="grid grid-cols-1 gap-2 min-[420px]:grid-cols-2 lg:grid-cols-4">
        <li v-for="(period, idx) in schedulePeriods" :key="idx" class="flex">
          <button
            type="button"
            class="flex min-h-[5.5rem] w-full flex-col items-start gap-1 rounded-md border px-3 py-2 text-left transition-colors hover:brightness-95"
            :class="[state(period).box, isSelected(period) ? 'border-brand-brown ring-2 ring-brand-brown' : '']"
            :aria-pressed="isSelected(period)"
            @click="emit('select-period', period)"
          >
            <span class="flex w-full items-center justify-between gap-1">
              <span class="text-sm font-semibold text-slate-900">{{ period.dateStr }}</span>
              <component :is="state(period).icon" class="size-4 shrink-0" :class="state(period).iconClass" aria-hidden="true" />
            </span>
            <span class="block w-full truncate text-sm text-slate-800">{{ period.label }}</span>
            <span class="badge max-w-full bg-white" :class="state(period).badge"><span class="truncate">{{ state(period).label }}</span></span>
          </button>
        </li>

        <li class="flex">
          <button
            type="button"
            class="flex min-h-[5.5rem] w-full flex-col items-start gap-1 rounded-md border px-3 py-2 text-left transition-colors"
            :class="isUnscheduled ? 'border-brand-brown bg-brand-cream ring-2 ring-brand-brown' : 'border-slate-500 bg-white hover:bg-slate-50'"
            :aria-pressed="isUnscheduled"
            @click="emit('select-unscheduled')"
          >
            <span class="text-sm font-semibold text-slate-900">Di luar jadwal</span>
            <span class="text-sm text-slate-800">Maintenance tambahan</span>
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
          v-if="selectedPeriod.diffDays < 0 && !selectedPeriod.unlock"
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
import { Lock, Unlock, Clock, CircleCheck, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
  schedulePeriods: { type: Array, default: () => [] },
  selectedPeriod: { type: Object, default: null },
  isUnscheduled: { type: Boolean, default: false },
  machine: { type: Object, default: null },
  daysBefore: { type: Number, default: 2 },
});

const emit = defineEmits(['select-period', 'select-unscheduled', 'request-unlock']);

const isSelected = (period) => !props.isUnscheduled && props.selectedPeriod?.label === period.label;

// Satu jadwal punya satu dari lima keadaan, selalu ditulis dengan kata (tidak hanya warna):
// Selesai, Terbuka, Terbuka tapi terlambat, Terkunci belum waktunya, Terkunci karena terlambat.
const state = (p) => {
  const late = p.diffDays < 0 ? Math.abs(p.diffDays) : 0;
  if (p.revision?.expired) {
    return { box: 'border-red-600 bg-red-50', icon: Lock, iconClass: 'text-red-800', badge: 'border-red-300 text-red-800', label: 'Revisi terlewat' };
  }
  if (p.revision) {
    return { box: 'border-blue-600 bg-blue-50', icon: RotateCcw, iconClass: 'text-blue-800', badge: 'border-blue-300 text-blue-800', label: 'Perlu revisi' };
  }
  if (p.progressCount > 0 && p.progressPct < 100) {
    return { box: 'border-slate-500 bg-white', icon: CircleCheck, iconClass: 'text-slate-700', badge: 'border-slate-400 text-slate-800', label: 'Sebagian terisi (lama)' };
  }
  if (p.progressPct === 100) {
    return { box: 'border-slate-500 bg-white', icon: CircleCheck, iconClass: 'text-emerald-700', badge: 'border-emerald-300 text-emerald-800', label: 'Selesai' };
  }
  if (!p.isLocked) {
    if (late > 0) return { box: 'border-orange-700 bg-orange-100', icon: Unlock, iconClass: 'text-orange-900', badge: 'border-orange-400 text-orange-900', label: `Terbuka, telat ${late} hari` };
    return { box: 'border-orange-500 bg-orange-50', icon: Unlock, iconClass: 'text-orange-800', badge: 'border-orange-300 text-orange-800', label: p.diffDays === 0 ? 'Terbuka, hari ini' : 'Terbuka' };
  }
  if (late > 0) return { box: 'border-red-600 bg-red-50', icon: Lock, iconClass: 'text-red-800', badge: 'border-red-300 text-red-800', label: `Terkunci, telat ${late} hari` };
  return { box: 'border-slate-500 bg-slate-100', icon: Lock, iconClass: 'text-slate-700', badge: 'border-slate-400 text-slate-800', label: `Terkunci, ${p.diffDays} hari lagi` };
};
</script>

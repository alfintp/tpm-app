<template>
  <section v-if="alerts.length > 0" class="panel" aria-labelledby="mt-alerts-title">
    <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
      <h2 id="mt-alerts-title" class="flex items-center gap-2 text-base font-semibold text-slate-900">
        <BellRing class="size-5 shrink-0 text-brand-gradation" aria-hidden="true" />
        {{ title }}
      </h2>
      <span class="badge badge-amber">{{ alerts.length }} jadwal</span>
    </header>

    <ul class="grid grid-cols-1 gap-2 p-3 md:grid-cols-2">
      <li v-for="alert in displayedAlerts" :key="alert.id">
        <button
          type="button"
          class="flex w-full items-center gap-3 rounded-md border p-3 text-left transition-colors hover:brightness-95"
          :class="tone(alert).box"
          @click="$emit('click-alert', alert)"
        >
          <span class="flex size-9 shrink-0 items-center justify-center rounded-md" :class="tone(alert).icon" aria-hidden="true">
            <CircleCheck v-if="alert.isFullyChecked || alert.isUnlockPriority" class="size-5" />
            <TriangleAlert v-else class="size-5" />
          </span>

          <span class="min-w-0 flex-1">
            <span class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
              <span class="truncate text-sm font-semibold text-slate-900">{{ alert.machine?.name }}</span>
              <span class="badge bg-white" :class="tone(alert).badge">{{ alert.isFullyChecked ? 'Selesai' : timeText(alert) }}</span>
            </span>
            <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-700">
              <span class="capitalize">{{ alert.schedule_type }}</span>
              <span aria-hidden="true">·</span>
              <span>{{ formatDate(alert.next_due_date) }}</span>
              <template v-if="alert.machine?.pic_mesin">
                <span aria-hidden="true">·</span>
                <span>PIC: <span class="font-semibold">{{ alert.machine.pic_mesin.full_name }}</span></span>
              </template>
              <template v-if="alert.isFullyChecked">
                <span aria-hidden="true">·</span>
                <span class="font-semibold text-emerald-800">{{ alert.totalComponents }} komponen dicek</span>
              </template>
              <template v-else-if="alert.isPartiallyChecked">
                <span aria-hidden="true">·</span>
                <span class="font-semibold text-amber-800">{{ alert.uncheckedCount }} komponen tersisa</span>
              </template>
              <template v-else-if="alert.daysUntil <= 0">
                <span aria-hidden="true">·</span>
                <span class="font-semibold text-red-800">Belum dicek</span>
              </template>
            </span>
          </span>

          <ChevronRight class="size-5 shrink-0 text-slate-600" aria-hidden="true" />
        </button>
      </li>

      <li v-if="alerts.length > 4" class="md:col-span-2">
        <button type="button" class="btn btn-secondary w-full" :aria-expanded="showAll" @click="showAll = !showAll">
          <ChevronDown class="transition-transform" :class="showAll ? 'rotate-180' : ''" aria-hidden="true" />
          {{ showAll ? 'Sembunyikan' : `Tampilkan semua (${alerts.length - 4} lainnya)` }}
        </button>
      </li>
    </ul>
  </section>
</template>

<script setup>
import { ref, computed } from 'vue';
import { BellRing, CircleCheck, TriangleAlert, ChevronRight, ChevronDown } from 'lucide-vue-next';

const showAll = ref(false);

const props = defineProps({
  alerts: { type: Array, default: () => [] },
  title:  { type: String, default: 'Maintenance Alerts' },
  collapsible: { type: Boolean, default: false },
});

defineEmits(['click-alert']);

const displayedAlerts = computed(() => {
  if (showAll.value || props.alerts.length <= 4) return props.alerts;
  return props.alerts.slice(0, 4);
});

// Warna lembut per urgensi; teks 800+, dan status selalu tertulis dalam kata.
const tones = {
  unlock:  { box: 'border-emerald-400 bg-emerald-50', icon: 'bg-emerald-100 text-emerald-800', badge: 'border-emerald-300 text-emerald-800' },
  done:    { box: 'border-emerald-200 bg-emerald-50', icon: 'bg-emerald-100 text-emerald-800', badge: 'border-emerald-300 text-emerald-800' },
  partial: { box: 'border-orange-200 bg-orange-50',   icon: 'bg-orange-100 text-orange-800',   badge: 'border-orange-300 text-orange-800' },
  late:    { box: 'border-red-200 bg-red-50',         icon: 'bg-red-100 text-red-800',         badge: 'border-red-300 text-red-800' },
  today:   { box: 'border-orange-200 bg-orange-50',   icon: 'bg-orange-100 text-orange-800',   badge: 'border-orange-300 text-orange-800' },
  soon:    { box: 'border-amber-200 bg-amber-50',     icon: 'bg-amber-100 text-amber-800',     badge: 'border-amber-300 text-amber-800' },
};

const tone = (a) => {
  if (a.isUnlockPriority)   return tones.unlock;
  if (a.isFullyChecked)     return tones.done;
  if (a.isPartiallyChecked) return tones.partial;
  if (a.daysUntil < 0)      return tones.late;
  if (a.daysUntil === 0)    return tones.today;
  return tones.soon;
};

const timeText = (alert) => {
  if (alert.isUnlockPriority) return 'Unlock disetujui';
  const days = alert.daysUntil;
  if (days === 0) return 'Hari Ini';
  if (days > 0 && days <= (alert.daysBeforeSetting ?? 2)) return `H-${days}, bisa dicek`;
  if (days > 0)   return `${days} hari lagi`;
  return `Telat ${Math.abs(days)} hari`;
};

const formatDate = (d) => {
  if (!d) return '-';
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};
</script>

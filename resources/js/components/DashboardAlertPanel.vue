<template>
  <section class="panel flex h-full flex-col" aria-labelledby="alerts-title">
    <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
      <h2 id="alerts-title" class="flex items-center gap-2 text-base font-semibold text-slate-900">
        <BellRing class="size-5 shrink-0 text-brand-gradation" aria-hidden="true" />
        Maintenance Alerts
      </h2>
      <span v-if="!loading && alerts.length" class="badge badge-amber">{{ alerts.length }} jadwal</span>
    </header>

    <div class="flex-1 p-3">
      <!-- Loading -->
      <div v-if="loading" class="space-y-2" role="status" aria-live="polite">
        <span class="sr-only">Memuat pengingat maintenance</span>
        <div v-for="i in 3" :key="i" class="flex animate-pulse items-center gap-3 rounded-md bg-slate-100 p-3">
          <div class="size-9 shrink-0 rounded-md bg-slate-200"></div>
          <div class="flex-1 space-y-2">
            <div class="h-3 w-2/3 rounded bg-slate-200"></div>
            <div class="h-3 w-1/2 rounded bg-slate-200"></div>
          </div>
        </div>
      </div>

      <!-- Empty -->
      <div v-else-if="alerts.length === 0" class="flex flex-col items-center px-4 py-8 text-center">
        <span class="flex size-12 items-center justify-center rounded-md bg-emerald-50 text-emerald-700">
          <CircleCheck class="size-6" aria-hidden="true" />
        </span>
        <p class="mt-3 text-base font-semibold text-slate-900">Semua aman</p>
        <p class="mt-1 max-w-sm text-sm text-slate-600">Tidak ada jadwal maintenance yang perlu perhatian dalam waktu dekat.</p>
      </div>

      <!-- List -->
      <ul v-else class="space-y-2">
        <li v-for="alert in alerts.slice(0, 3)" :key="alert.id">
          <button
            type="button"
            class="flex w-full items-center gap-3 rounded-md border p-3 text-left transition-colors hover:brightness-95"
            :class="tone(alert).box"
            @click="$emit('click-alert', alert)"
          >
            <span class="flex size-9 shrink-0 items-center justify-center rounded-md" :class="tone(alert).icon" aria-hidden="true">
              <CircleCheck v-if="alert.isFullyChecked" class="size-5" />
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
                <template v-if="!alert.isFullyChecked && alert.daysUntil <= 0">
                  <span aria-hidden="true">·</span>
                  <span class="font-semibold" :class="alert.isPartiallyChecked ? 'text-amber-800' : 'text-red-800'">
                    {{ alert.isPartiallyChecked ? `${alert.uncheckedCount} komponen tersisa` : 'Belum dicek' }}
                  </span>
                </template>
              </span>
            </span>

            <ChevronRight class="size-5 shrink-0 text-slate-600" aria-hidden="true" />
          </button>
        </li>

        <li v-if="alerts.length > 3">
          <button type="button" class="btn btn-secondary w-full" @click="$emit('view-all')">
            Lihat semua ({{ alerts.length - 3 }} lainnya)
          </button>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup>
import { BellRing, CircleCheck, TriangleAlert, ChevronRight } from 'lucide-vue-next';

defineProps({
  alerts:  { type: Array,   default: () => [] },
  loading: { type: Boolean, default: false },
});

defineEmits(['view-all', 'click-alert']);

// Warna lembut per tingkat urgensi; teks selalu 800+ dan status selalu ada dalam kata
// (Selesai, Hari Ini, Telat n hari), jadi warna tidak menjadi satu-satunya penanda.
const tones = {
  done:    { box: 'border-emerald-200 bg-emerald-50', icon: 'bg-emerald-100 text-emerald-800', badge: 'border-emerald-300 text-emerald-800' },
  partial: { box: 'border-orange-200 bg-orange-50',   icon: 'bg-orange-100 text-orange-800',   badge: 'border-orange-300 text-orange-800' },
  late:    { box: 'border-red-200 bg-red-50',         icon: 'bg-red-100 text-red-800',         badge: 'border-red-300 text-red-800' },
  today:   { box: 'border-orange-200 bg-orange-50',   icon: 'bg-orange-100 text-orange-800',   badge: 'border-orange-300 text-orange-800' },
  soon:    { box: 'border-amber-200 bg-amber-50',     icon: 'bg-amber-100 text-amber-800',     badge: 'border-amber-300 text-amber-800' },
};

const tone = (a) => {
  if (a.isFullyChecked)     return tones.done;
  if (a.isPartiallyChecked) return tones.partial;
  if (a.daysUntil < 0)      return tones.late;
  if (a.daysUntil === 0)    return tones.today;
  return tones.soon;
};

const timeText = (alert) => {
  const days = alert.daysUntil;
  if (days === 0) return 'Hari Ini';
  if (days > 0 && days <= (alert.daysBeforeSetting ?? 2)) return `H-${days}, sudah bisa dicek`;
  if (days > 0)   return `${days} hari lagi`;
  return `Telat ${Math.abs(days)} hari`;
};

const formatDate = (d) =>
  new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
</script>

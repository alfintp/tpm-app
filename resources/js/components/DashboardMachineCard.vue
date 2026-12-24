<template>
  <article
    class="panel relative p-4 transition-colors hover:border-slate-400 hover:bg-slate-50 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-gradation"
  >
    <div class="flex items-start gap-3">
      <div class="min-w-0 flex-1">
        <h3 class="text-base font-semibold leading-snug text-slate-900">
          <!-- Tombol nama diperluas ke seluruh kartu (after:inset-0), jadi kartu bisa diketuk dan dijangkau keyboard -->
          <button
            type="button"
            class="block max-w-full truncate text-left after:absolute after:inset-0 focus-visible:outline-none"
            @click="$emit('click', machine)"
          >{{ machine.name }}</button>
        </h3>
        <p class="mt-1 flex min-w-0 items-center gap-1.5 text-sm text-slate-700">
          <MapPin class="size-4 shrink-0 text-slate-600" aria-hidden="true" />
          <span class="truncate">{{ machine.location ?? '-' }}</span>
        </p>
      </div>
      <ChevronRight class="mt-0.5 size-5 shrink-0 text-slate-500" aria-hidden="true" />
    </div>

    <!-- Kondisi: angka + kata + bar, jadi tidak bergantung pada warna saja -->
    <div class="mt-4">
      <div class="flex items-center justify-between gap-2">
        <p class="flex items-center gap-2 text-sm text-slate-700">
          Kondisi
          <span class="badge" :class="status.badge">{{ status.label }}</span>
        </p>
        <p class="text-2xl font-bold leading-none" :class="status.text">{{ pct }}%</p>
      </div>
      <div class="mt-2 h-2 overflow-hidden rounded-sm bg-slate-200" role="img" :aria-label="`Kondisi ${pct} persen, ${status.label}`">
        <div class="h-full rounded-sm transition-[width] duration-300" :class="status.bar" :style="{ width: pct + '%' }"></div>
      </div>
    </div>

    <dl class="mt-4 space-y-2 border-t border-slate-200 pt-3 text-sm">
      <div class="flex items-center justify-between gap-3">
        <dt class="text-slate-700">PIC</dt>
        <dd v-if="machine.pic_mesin" class="min-w-0 truncate text-right font-semibold text-slate-900">{{ machine.pic_mesin.full_name }}</dd>
        <dd v-else class="text-slate-700">-</dd>
      </div>
      <div v-if="schedule" class="flex items-center justify-between gap-3">
        <dt class="text-slate-700">Jadwal</dt>
        <dd><span class="badge" :class="urgency.badge">{{ urgency.label }}</span></dd>
      </div>
      <div v-if="machine.kota" class="flex items-center justify-between gap-3">
        <dt class="text-slate-700">Kota</dt>
        <dd class="font-semibold text-slate-900">{{ machine.kota === 'sby' ? 'Surabaya' : 'Pasuruan' }}</dd>
      </div>
    </dl>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import { MapPin, ChevronRight } from 'lucide-vue-next';

const props = defineProps({
  machine: { type: Object, required: true },
});

defineEmits(['click']);

const pct = computed(() => Math.min(100, Math.max(0, Math.round(Number(props.machine.condition_pct) || 0))));

// Ambang sama seperti sebelumnya: <50 kritis, <80 perlu perhatian. Teks 800, bar 700 (>= 3:1 di atas jalur slate-200).
const status = computed(() => {
  if (pct.value < 50) return { label: 'Kritis', text: 'text-red-800', bar: 'bg-red-700', badge: 'badge-red' };
  if (pct.value < 80) return { label: 'Perlu perhatian', text: 'text-amber-800', bar: 'bg-amber-700', badge: 'badge-amber' };
  return { label: 'Baik', text: 'text-emerald-800', bar: 'bg-emerald-700', badge: 'badge-green' };
});

const schedule = computed(() => {
  const schedules = props.machine.schedules;
  if (!schedules?.length) return null;
  return [...schedules]
    .filter(s => s.is_active !== false)
    .sort((a, b) => new Date(a.next_due_date) - new Date(b.next_due_date))[0] ?? null;
});

const urgency = computed(() => {
  if (!schedule.value) return { badge: '', label: '' };
  const d = new Date(schedule.value.next_due_date); d.setHours(0,0,0,0);
  const t = new Date(); t.setHours(0,0,0,0);
  const days = Math.ceil((d - t) / 86400000);
  if (days < 0)   return { badge: 'badge-red',   label: `Telat ${Math.abs(days)} hari` };
  if (days === 0) return { badge: 'badge-amber', label: 'Hari ini' };
  if (days <= 3)  return { badge: 'badge-amber', label: `${days} hari lagi` };
  if (days <= 7)  return { badge: 'badge-blue',  label: `${days} hari lagi` };
  return                { badge: 'badge-slate', label: `${days} hari lagi` };
});
</script>

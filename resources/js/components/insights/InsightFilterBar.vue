<template>
  <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter periode dan kota">
    <div class="relative">
      <CalendarDays class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-600" aria-hidden="true" />
      <select
        :value="filters.month"
        @change="setMonth($event.target.value)"
        class="field w-auto pl-9"
        aria-label="Bulan"
      >
        <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
      </select>
    </div>

    <select v-model="filters.week" class="field w-auto" aria-label="Minggu">
      <option value="">Sebulan penuh</option>
      <option v-for="w in weeks" :key="w.value" :value="w.value">Minggu {{ w.label }}</option>
    </select>

    <select v-if="hasBothCities" v-model="filters.kota" class="field w-auto" aria-label="Kota">
      <option value="both">Semua kota</option>
      <option value="sby">Surabaya</option>
      <option value="pasuruan">Pasuruan</option>
    </select>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { CalendarDays } from 'lucide-vue-next';
import { useAuth } from '../../composables/useAuth.js';
import { filters, setMonth, monthOptions, weekOptions } from '../../lib/insightFilters.js';

const { hasBothCities } = useAuth();
const months = monthOptions();
const weeks = computed(() => weekOptions(filters.month));
</script>

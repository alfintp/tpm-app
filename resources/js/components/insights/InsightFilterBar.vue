<template>
  <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter periode dan kota">
    <div class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5">
      <CalendarDays class="h-3.5 w-3.5 text-slate-400" />
      <select
        :value="filters.month"
        @change="setMonth($event.target.value)"
        class="cursor-pointer bg-transparent text-xs font-semibold text-slate-700 focus:outline-none"
        aria-label="Bulan"
      >
        <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
      </select>
    </div>

    <select
      v-model="filters.week"
      class="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-brown/30"
      aria-label="Minggu"
    >
      <option value="">Sebulan penuh</option>
      <option v-for="w in weeks" :key="w.value" :value="w.value">Minggu {{ w.label }}</option>
    </select>

    <select
      v-if="hasBothCities"
      v-model="filters.kota"
      class="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-brown/30"
      aria-label="Kota"
    >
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

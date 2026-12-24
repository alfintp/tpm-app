<template>
  <section class="panel" aria-label="Kondisi mesin">
    <div class="grid divide-y divide-slate-200 lg:divide-x lg:divide-y-0" :class="categoryConditionStats.length === 0 ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]' : 'lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.3fr)]'">

      <!-- Kondisi keseluruhan -->
      <div class="flex items-center gap-3 p-3">
        <div class="relative shrink-0">
          <svg class="size-20" viewBox="0 0 100 100" style="transform: rotate(-90deg)" aria-hidden="true">
            <circle class="stroke-slate-200" stroke-width="10" cx="50" cy="50" r="42" fill="transparent" />
            <circle
              :class="getColorTheme(machine.condition_pct).textClass"
              class="stroke-current"
              stroke-width="10" stroke-linecap="round" cx="50" cy="50" r="42" fill="transparent"
              :stroke-dasharray="264" :stroke-dashoffset="264 - ((machine.condition_pct ?? 0) / 100) * 264"
            />
          </svg>
          <div class="absolute inset-0 flex items-center justify-center">
            <span :class="getColorTheme(machine.condition_pct).textClass" class="text-lg font-bold leading-none">{{ machine.condition_pct ?? '-' }}%</span>
          </div>
        </div>
        <div class="min-w-0">
          <p class="text-sm text-slate-700">Kondisi mesin</p>
          <p :class="getColorTheme(machine.condition_pct).textClass" class="text-lg font-bold leading-tight">{{ getConditionLabel(machine.condition_pct) }}</p>
          <p class="mt-1 text-sm text-slate-700">{{ machine.components?.length ?? 0 }} komponen</p>
          <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-700">
            <User class="size-4 shrink-0 text-slate-600" aria-hidden="true" />
            <span v-if="machine.pic_mesin" class="font-semibold text-slate-900">{{ machine.pic_mesin.full_name }}</span>
            <span v-else class="italic text-slate-600">Belum ada PIC</span>
          </p>
        </div>
      </div>

      <!-- Rata-rata per kategori -->
      <div v-if="categoryConditionStats.length > 0" class="p-3">
        <h3 class="mb-1.5 text-sm font-semibold text-slate-900">Kondisi per kategori</h3>
        <ul class="space-y-2">
          <li v-for="cat in categoryConditionStats" :key="cat.name">
            <div class="flex items-baseline justify-between gap-2 text-sm">
              <span class="min-w-0 truncate font-medium capitalize text-slate-800">{{ cat.name }}</span>
              <span class="shrink-0 font-bold" :class="getColorTheme(cat.avg).textClass">{{ cat.avg }}%</span>
            </div>
            <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-200" role="presentation">
              <div class="h-full rounded-full" :class="getColorTheme(cat.avg).barClass" :style="{ width: cat.avg + '%' }"></div>
            </div>
          </li>
        </ul>
      </div>

      <!-- Progres laporan bulan ini -->
      <div v-if="coverageStatsByPeriod && coverageStatsByPeriod.length" class="p-3">
        <h3 class="mb-1.5 text-sm font-semibold text-slate-900">Progres laporan bulan ini</h3>
        <div class="grid gap-2 sm:grid-cols-2">
          <template v-for="(periodStats, periodIdx) in coverageStatsByPeriod" :key="periodIdx">
            <div v-if="periodStats.length > 0" class="rounded-lg border" :class="getPeriodCardClass(periodIdx)">
              <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 border-b border-slate-200/70 px-2.5 py-1.5">
                <span class="text-sm font-semibold text-slate-900">{{ getPeriodCardLabel(periodIdx) }}</span>
                <span class="badge" :class="getPeriodScheduleBadgeClass(periodIdx)">{{ getPeriodScheduleLabel(periodIdx) }}</span>
                <p class="flex w-full flex-wrap items-center gap-x-1.5 text-sm" :class="getPeriodScheduleTextClass(periodIdx)">
                  <CalendarDays class="size-4 shrink-0" :class="getPeriodScheduleIconClass(periodIdx)" aria-hidden="true" />
                  <span class="font-medium">{{ getPeriodScheduleDate(periodIdx) }}</span>
                  <span v-if="getPeriodScheduleDaysLabel(periodIdx)" :class="getPeriodScheduleDaysClass(periodIdx)">{{ getPeriodScheduleDaysLabel(periodIdx) }}</span>
                </p>
              </div>
              <ul class="space-y-0.5 px-2.5 py-1.5">
                <li v-for="stat in periodStats" :key="stat.role" class="flex items-center justify-between gap-2 text-sm">
                  <span class="text-slate-800">{{ stat.bucket === 'berat' ? 'Berat' : 'Ringan' }}</span>
                  <span class="flex items-center gap-1.5 font-semibold" :class="coverageStatBadgeClass(stat)">
                    <svg class="size-4 shrink-0" :class="coverageStatIconClass(stat)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="coverageStatIcon(stat)" /></svg>
                    {{ stat.checked }}/{{ stat.total }}
                    <span class="font-normal">{{ coverageStatLabel(stat) }}</span>
                  </span>
                </li>
              </ul>
            </div>
          </template>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { User, CalendarDays } from 'lucide-vue-next';

defineProps({
  machine: { type: Object, default: null },
  categoryConditionStats: { type: Array, default: () => [] },
  coverageStatsByPeriod: { type: Array, default: () => [] },
  getColorTheme: { type: Function, required: true },
  getConditionLabel: { type: Function, required: true },
  getPeriodCardClass: { type: Function, required: true },
  getPeriodCardTextClass: { type: Function, required: true },
  getPeriodCardLabel: { type: Function, required: true },
  getPeriodScheduleBadgeClass: { type: Function, required: true },
  getPeriodScheduleLabel: { type: Function, required: true },
  getPeriodScheduleIconClass: { type: Function, required: true },
  getPeriodScheduleTextClass: { type: Function, required: true },
  getPeriodScheduleDaysClass: { type: Function, required: true },
  getPeriodScheduleDaysLabel: { type: Function, required: true },
  getPeriodScheduleDate: { type: Function, required: true },
  coverageStatIconClass: { type: Function, required: true },
  coverageStatIcon: { type: Function, required: true },
  coverageStatBadgeClass: { type: Function, required: true },
  coverageStatLabel: { type: Function, required: true },
});
</script>

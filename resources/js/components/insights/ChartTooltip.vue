<template>
  <div
    v-if="tip"
    class="pointer-events-none absolute z-30 w-max max-w-[220px] -translate-x-1/2 -translate-y-full rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-lg"
    :style="{ left: tip.x + 'px', top: tip.y - 8 + 'px' }"
    role="tooltip"
  >
    <p class="text-[11px] font-semibold text-slate-500">{{ tip.title }}</p>
    <ul class="mt-1 space-y-0.5">
      <li v-for="(row, i) in tip.rows" :key="i" class="flex items-center gap-2 text-xs">
        <!-- penanda berupa garis pendek, bukan kotak -->
        <span class="h-0.5 w-3 shrink-0 rounded-full" :style="{ backgroundColor: row.color }"></span>
        <span class="font-bold text-slate-800">{{ row.value }}</span>
        <span class="text-slate-500">{{ row.label }}</span>
      </li>
    </ul>
    <p v-if="tip.note" class="mt-1 text-[10px] italic text-slate-400">{{ tip.note }}</p>
  </div>
</template>

<script setup>
defineProps({
  tip: { type: Object, default: null },
});
</script>

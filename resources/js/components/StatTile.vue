<template>
  <component
    :is="interactive ? 'button' : 'div'"
    :type="interactive ? 'button' : undefined"
    :aria-pressed="interactive ? !!pressed : undefined"
    :class="[
      compact ? 'panel flex min-h-14 w-full items-center justify-between gap-2 px-3 py-2 text-left' : 'panel flex min-h-20 w-full items-center justify-between gap-3 p-4 text-left',
      interactive ? 'transition-colors hover:bg-slate-50' : '',
      pressed ? ringClass : '',
    ]"
  >
    <span class="min-w-0">
      <span class="block text-sm font-medium text-slate-700">{{ label }}</span>
      <span class="block font-bold text-slate-900" :class="compact ? 'text-xl leading-tight' : 'mt-0.5 text-2xl'">{{ value }}</span>
    </span>
    <span :class="[iconClass, compact ? 'size-8' : 'size-10']" class="flex shrink-0 items-center justify-center rounded-md text-white" aria-hidden="true">
      <slot name="icon" />
    </span>
  </component>
</template>

<script setup>
// Kartu ringkasan. Bila `interactive`, kartu menjadi tombol filter (aria-pressed) dan
// keadaan "aktif" ditandai cincin berwarna + atribut, bukan warna saja.
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], required: true },
  iconClass: { type: String, default: 'bg-slate-600' },
  ringClass: { type: String, default: 'ring-2 ring-brand-gradation' },
  interactive: { type: Boolean, default: false },
  pressed: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
});
</script>

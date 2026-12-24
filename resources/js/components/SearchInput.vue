<template>
  <div class="relative w-full" :class="wrapperClass">
    <span class="pointer-events-none absolute inset-y-0 left-0 z-10 flex items-center pl-3">
      <svg class="size-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
      </svg>
    </span>
    <input
      :id="inputId || undefined"
      :value="modelValue"
      @input="$emit('update:modelValue', $event.target.value)"
      type="text"
      inputmode="search"
      :placeholder="placeholder"
      :aria-label="placeholder"
      class="field pl-10 pr-10"
    />
    <button
      v-if="modelValue"
      type="button"
      class="absolute right-1.5 top-1/2 z-10 flex size-7 -translate-y-1/2 items-center justify-center rounded-md text-slate-600 hover:bg-slate-200 hover:text-slate-900 pointer-coarse:size-9"
      aria-label="Hapus pencarian"
      title="Hapus pencarian"
      @click="$emit('update:modelValue', '')"
    >
      <X class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>

<script setup>
import { X } from 'lucide-vue-next';

defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Cari...' },
  wrapperClass: { type: String, default: 'md:max-w-md' },
  inputId: { type: String, default: '' },
});
defineEmits(['update:modelValue']);
</script>

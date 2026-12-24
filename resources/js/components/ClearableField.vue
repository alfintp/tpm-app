<template>
  <div class="relative" :class="select ? '[&_select]:pr-14' : '[&_input]:pr-10'">
    <slot />
    <button
      v-if="show"
      type="button"
      class="absolute top-1/2 z-10 flex size-7 -translate-y-1/2 items-center justify-center rounded-md text-slate-600 hover:bg-slate-200 hover:text-slate-900 focus-visible:bg-slate-200 pointer-coarse:size-9"
      :class="select ? 'right-7' : 'right-1.5'"
      :aria-label="label"
      :title="label"
      @mousedown.prevent
      @click="$emit('clear')"
    >
      <X class="size-4" aria-hidden="true" />
    </button>
  </div>
</template>

<script setup>
import { X } from 'lucide-vue-next';

// Pembungkus field filter: tombol X muncul hanya saat filter terisi, agar bisa dikosongkan per field.
defineProps({
  show: { type: Boolean, default: false },
  label: { type: String, default: 'Hapus filter' },
  select: { type: Boolean, default: false },
});
defineEmits(['clear']);
</script>

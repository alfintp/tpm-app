<template>
  <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" @keydown.esc.stop="$emit('close')">
    <div class="absolute inset-0 bg-slate-900/50" aria-hidden="true" @click="$emit('close')"></div>

    <!-- HP: lembar dari bawah (mudah dijangkau ibu jari). Tablet/laptop: dialog di tengah. -->
    <component
      :is="asForm ? 'form' : 'div'"
      ref="panel"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="titleId"
      tabindex="-1"
      :class="[
        'relative flex max-h-[92dvh] w-full flex-col rounded-t-lg bg-white shadow-xl outline-none sm:max-h-[90dvh] sm:rounded-lg',
        sizeClass,
      ]"
      @submit.prevent="$emit('submit')"
    >
      <header class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3 sm:px-5">
        <div class="min-w-0">
          <h2 :id="titleId" class="text-lg font-semibold leading-snug text-slate-900">{{ title }}</h2>
          <p v-if="subtitle" class="mt-0.5 text-sm text-slate-600">{{ subtitle }}</p>
        </div>
        <button type="button" class="btn btn-ghost btn-icon -mr-2 shrink-0" aria-label="Tutup" title="Tutup" @click="$emit('close')">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </header>

      <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-5">
        <slot />
      </div>

      <footer
        v-if="$slots.footer"
        class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:justify-end sm:px-5 [&>.btn]:w-full sm:[&>.btn]:w-auto"
      >
        <slot name="footer" />
      </footer>
    </component>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, useId } from 'vue';

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  size: { type: String, default: 'md' }, // sm | md | lg | xl | full
  asForm: { type: Boolean, default: false },
});

defineEmits(['close', 'submit']);

const panel = ref(null);
const titleId = `modal-title-${useId()}`;

const sizeClass = computed(() => ({
  sm: 'sm:max-w-sm',
  md: 'sm:max-w-lg',
  lg: 'sm:max-w-2xl',
  xl: 'sm:max-w-4xl',
  full: 'sm:max-w-6xl',
}[props.size] ?? 'sm:max-w-lg'));

// Fokus masuk ke dialog agar Esc langsung bekerja dan pembaca layar membacakan judulnya.
onMounted(() => panel.value?.focus());
</script>

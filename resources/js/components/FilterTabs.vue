<template>
  <div class="scrollbar-hide -mx-1 flex w-full gap-2 overflow-x-auto px-1 py-1 md:w-auto md:flex-wrap md:overflow-visible" role="group" aria-label="Filter">
    <button
      v-for="tab in tabs"
      :key="tab.value"
      type="button"
      @click="$emit('update:modelValue', tab.value)"
      :aria-pressed="modelValue === tab.value"
      :class="[
        'btn shrink-0',
        modelValue === tab.value ? 'btn-primary' : 'btn-secondary'
      ]"
    >
      {{ tab.label }}<span v-if="tab.count !== undefined" class="ml-1 font-normal opacity-90">({{ tab.count }})</span>
    </button>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  tabs: {
    type: Array,
    default: () => [],
  },
});
defineEmits(['update:modelValue']);
</script>

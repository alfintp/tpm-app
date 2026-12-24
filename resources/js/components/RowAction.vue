<template>
  <button
    type="button"
    :title="label"
    :class="[
      'btn px-3 @3xl:size-10 @3xl:min-h-0 @3xl:border-transparent @3xl:px-0 @3xl:pointer-coarse:size-11',
      tone === 'danger'
        ? 'btn-secondary text-red-700 @3xl:bg-transparent @3xl:hover:bg-red-50'
        : 'btn-secondary @3xl:bg-transparent @3xl:hover:bg-slate-100',
    ]"
  >
    <slot />
    <!-- Di dalam DataTable: label tampil di kartu (HP), jadi ikon saja di tabel (tetap terbaca oleh screen reader). -->
    <span class="@3xl:sr-only">{{ label }}</span>
  </button>
</template>

<script setup>
defineProps({
  label: { type: String, required: true },
  tone: { type: String, default: 'default' },
});
</script>

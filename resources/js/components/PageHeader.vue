<template>
  <div
    :class="[
      'flex flex-wrap items-center justify-between gap-x-3 gap-y-2',
      card ? 'panel min-h-[4.25rem] px-4 py-2.5' : ''
    ]"
  >
    <!-- Kiri: judul & keterangan -->
    <div class="min-w-0 flex-[1_1_12rem]">
      <h1 v-if="title" class="text-xl font-bold leading-tight text-brand-brown">{{ title }}</h1>
      <p v-if="subtitle" class="mt-1 text-sm text-slate-600">{{ subtitle }}</p>
      <slot name="title-extra" />
    </div>

    <!-- Kanan: badge, tombol aksi, atau slot kustom -->
    <div v-if="$slots.actions || badge" class="flex flex-wrap items-center justify-end gap-2">
      <span v-if="badge" class="badge badge-slate text-sm">{{ badge }}</span>

      <slot name="actions" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, default: '' },
  subtitle: { type: String, default: '' },
  badge: { type: String, default: '' },
  card: { type: Boolean, default: true },
});
</script>

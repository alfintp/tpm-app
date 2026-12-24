<template>
  <div
    :class="[
      'flex flex-col gap-2 md:flex-row md:items-center md:justify-between',
      card ? 'panel px-4 py-2.5' : ''
    ]"
  >
    <!-- Kiri: judul & keterangan -->
    <div class="min-w-0">
      <h1 v-if="title" class="text-xl font-bold leading-tight text-brand-brown">{{ title }}</h1>
      <p v-if="subtitle" class="mt-1 text-sm text-slate-600">{{ subtitle }}</p>
      <slot name="title-extra" />
    </div>

    <!-- Kanan: badge, tombol aksi, atau slot kustom -->
    <div v-if="$slots.actions || badge" class="flex flex-wrap items-center gap-2 md:justify-end">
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

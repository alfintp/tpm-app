<template>
  <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
    <fieldset v-for="bab in DATA_PERMISSION_GROUPS" :key="bab.key" class="min-w-0 space-y-3 rounded-md border border-slate-300 bg-white p-3">
      <legend class="px-1 text-sm font-semibold text-slate-900">{{ bab.label }}</legend>

      <div v-for="section in sectionsOf(bab)" :key="section.title" class="space-y-1">
        <div class="flex flex-wrap items-center justify-between gap-x-2">
          <span class="text-sm font-medium text-slate-700">{{ section.title }}</span>
          <label class="flex min-h-9 items-center gap-1.5 text-sm font-medium text-brand-gradation underline-offset-2 hover:underline" :class="disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'">
            <input
              type="checkbox"
              :checked="isAllChecked(section.items)"
              :disabled="disabled"
              class="size-5 accent-brand-brown"
              @change="toggleAll(section.items, $event.target.checked)"
            />
            Pilih semua
          </label>
        </div>

        <label
          v-for="item in section.items"
          :key="item.key"
          class="flex min-h-9 items-center gap-2 text-sm text-slate-900 pointer-coarse:min-h-11"
          :class="disabled ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'"
        >
          <input
            type="checkbox"
            :checked="permissions.includes(item.key)"
            :disabled="disabled"
            class="size-5 shrink-0 accent-brand-brown"
            @change="toggle(item.key, $event.target.checked)"
          />
          {{ item.label }}
        </label>
      </div>
    </fieldset>
  </div>
</template>

<script setup>
import { DATA_PERMISSION_GROUPS } from '../lib/dataPermissions.js';

const props = defineProps({
  permissions: { type: Array, default: () => [] },
  disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update']);

// Bagian yang kosong tidak ditampilkan (mis. grup Dashboard hanya punya "Lihat")
const sectionsOf = bab => [
  { title: 'Tambah Data', items: bab.add ?? [] },
  { title: 'Hapus Data', items: bab.delete ?? [] },
  { title: 'Lihat', items: bab.view ?? [] },
].filter(section => section.items.length > 0);

const isAllChecked = items => items.every(item => props.permissions.includes(item.key));

const toggle = (key, checked) => {
  const next = checked
    ? [...new Set([...props.permissions, key])]
    : props.permissions.filter(k => k !== key);
  emit('update', next);
};

const toggleAll = (items, checked) => {
  const keys = items.map(item => item.key);
  const next = checked
    ? [...new Set([...props.permissions, ...keys])]
    : props.permissions.filter(k => !keys.includes(k));
  emit('update', next);
};
</script>

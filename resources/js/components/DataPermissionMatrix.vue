<template>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
    <div v-for="bab in DATA_PERMISSION_GROUPS" :key="bab.key" class="rounded-2xl border border-slate-200 bg-white p-3 space-y-3">
      <h5 class="text-xs font-bold text-slate-700">{{ bab.label }}</h5>

      <div v-for="section in sectionsOf(bab)" :key="section.title" class="space-y-1.5">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ section.title }}</span>
          <label class="flex items-center gap-1 text-[10px] text-indigo-600" :class="disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'">
            <input
              type="checkbox"
              :checked="isAllChecked(section.items)"
              :disabled="disabled"
              @change="toggleAll(section.items, $event.target.checked)"
              class="w-3.5 h-3.5 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500"
            />
            Pilih semua
          </label>
        </div>

        <label
          v-for="item in section.items"
          :key="item.key"
          class="flex items-center gap-2 text-xs text-slate-600"
          :class="disabled ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'"
        >
          <input
            type="checkbox"
            :checked="permissions.includes(item.key)"
            :disabled="disabled"
            @change="toggle(item.key, $event.target.checked)"
            class="w-3.5 h-3.5 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500"
          />
          {{ item.label }}
        </label>
      </div>
    </div>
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

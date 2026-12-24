<template>
  <div ref="root" class="relative min-w-0 flex-1 md:max-w-sm" @focusout="onFocusOut">
    <label for="menu-search" class="sr-only">Cari menu</label>
    <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-600" aria-hidden="true" />
    <input
      id="menu-search"
      ref="input"
      v-model="query"
      type="text"
      role="combobox"
      aria-autocomplete="list"
      aria-controls="menu-search-list"
      :aria-expanded="open"
      :aria-activedescendant="open && flat[active] ? `menu-opt-${active}` : undefined"
      autocomplete="off"
      placeholder="Cari menu"
      class="field pl-9 pr-10"
      @focus="open = true"
      @input="open = true; active = 0"
      @keydown.down.prevent="move(1)"
      @keydown.up.prevent="move(-1)"
      @keydown.enter.prevent="go(flat[active])"
      @keydown.esc="close"
    />
    <button
      v-if="query"
      type="button"
      class="absolute right-1 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-slate-600 hover:bg-slate-200 hover:text-slate-900 pointer-coarse:size-9"
      aria-label="Hapus pencarian menu"
      @mousedown.prevent
      @click="query = ''; active = 0; input.focus()"
    >
      <X class="size-4" aria-hidden="true" />
    </button>

    <div
      v-if="open"
      id="menu-search-list"
      role="listbox"
      aria-label="Menu"
      class="absolute left-0 right-0 top-full z-50 mt-1 max-h-[70svh] overflow-y-auto rounded-md border border-slate-300 bg-white py-1 shadow-lg"
    >
      <p v-if="flat.length === 0" class="px-3 py-3 text-sm text-slate-700">Menu "{{ query }}" tidak ditemukan.</p>
      <template v-for="group in visibleGroups" :key="group.label">
        <p class="px-3 pb-0.5 pt-2 text-xs font-semibold text-slate-700" role="presentation">{{ group.label }}</p>
        <a
          v-for="item in group.items"
          :id="`menu-opt-${item.index}`"
          :key="item.href"
          :href="item.href"
          role="option"
          :aria-selected="active === item.index"
          class="menu-item gap-3"
          :class="active === item.index ? 'bg-brand-cream' : ''"
          @mousedown.prevent
          @mouseenter="active = item.index"
          @click.prevent="go(item)"
        >
          <svg class="size-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path v-for="(d, i) in item.icon" :key="i" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="d" />
          </svg>
          <span class="truncate">{{ item.label }}</span>
          <span v-if="item.current" class="ml-auto text-xs font-medium text-slate-700">Sedang dibuka</span>
        </a>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Search, X } from 'lucide-vue-next';

// Pencarian menu di bilah atas: daftar menu muncul saat kolom difokuskan dan menyempit sesuai teks.
// Dipakai dengan keyboard (panah, Enter, Esc) maupun sentuhan.
const props = defineProps({
  groups: { type: Array, required: true },   // [{ label, items: [{ href, label, icon }] }]
  isCurrent: { type: Function, default: () => false },
});

const root = ref(null);
const input = ref(null);
const query = ref('');
const open = ref(false);
const active = ref(0);

const visibleGroups = computed(() => {
  const q = query.value.trim().toLowerCase();
  let index = 0;
  const out = [];
  for (const g of props.groups) {
    const items = g.items
      .filter(i => !q || i.label.toLowerCase().includes(q) || g.label.toLowerCase().includes(q))
      .map(i => ({ ...i, index: index++, current: props.isCurrent(i.href) }));
    if (items.length) out.push({ label: g.label, items });
  }
  return out;
});

const flat = computed(() => visibleGroups.value.flatMap(g => g.items));

const move = (step) => {
  open.value = true;
  if (!flat.value.length) return;
  active.value = (active.value + step + flat.value.length) % flat.value.length;
};

const close = () => { open.value = false; };

const go = (item) => {
  if (!item) return;
  close();
  query.value = '';
  active.value = 0;
  input.value?.blur();
  router.visit(item.href);
};

const onFocusOut = (e) => {
  if (!root.value?.contains(e.relatedTarget)) close();
};
</script>

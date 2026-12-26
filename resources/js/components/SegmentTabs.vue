<template>
  <div
    ref="root"
    role="tablist"
    :aria-label="label"
    class="flex gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1"
    :class="block ? 'w-full' : 'w-full sm:inline-flex sm:w-auto'"
    @keydown="onKeydown"
  >
    <button
      v-for="tab in tabs"
      :key="tab.key"
      :id="`${panelId}-tab-${tab.key}`"
      ref="buttons"
      type="button"
      role="tab"
      :aria-selected="modelValue === tab.key"
      :aria-controls="panelId"
      :tabindex="modelValue === tab.key ? 0 : -1"
      class="flex min-h-10 flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-md px-4 text-sm font-semibold transition-colors pointer-coarse:min-h-11 sm:flex-none"
      :class="modelValue === tab.key
        ? 'bg-white text-brand-brown ring-1 ring-slate-300 shadow-[inset_0_-3px_0_0_var(--color-brand-gradation),0_1px_2px_rgb(0_0_0/0.08)]'
        : 'text-slate-700 hover:bg-slate-200/70'"
      @click="select(tab.key)"
    >
      <component :is="tab.icon" v-if="tab.icon" class="size-4 shrink-0 pointer-coarse:size-5" :class="modelValue === tab.key ? 'text-brand-gradation' : 'text-slate-600'" aria-hidden="true" />
      {{ tab.label }}
      <span v-if="tab.badge" class="min-w-5 rounded-sm px-1.5 text-center text-xs font-bold leading-5 text-white" :class="tab.badgeTone === 'red' ? 'bg-red-700' : 'bg-amber-700'">{{ tab.badge }}<span class="sr-only"> {{ tab.badgeLabel ?? 'menunggu' }}</span></span>
    </button>
  </div>
</template>

<script setup>
import { ref, nextTick } from 'vue';

// Tab model segmen untuk seluruh aplikasi.
//   tabs    : [{ key, label, icon?, badge?, badgeTone?, badgeLabel? }]  badgeLabel = kata untuk pembaca layar setelah angka (bawaan "menunggu")  badge = angka menunggu (tampil bila > 0), badgeTone = amber | red  icon = komponen (mis. dari lucide-vue-next)
//   panelId : id panel konten; panel harus role="tabpanel" dengan id ini dan
//             aria-labelledby="`${panelId}-tab-${aktif}`".
// Semua tab berbobot sama (font-semibold) dan tinggi tetap, jadi lebar/tinggi bar tidak berubah
// saat tab berganti. Saat konten di bawah bar berganti tinggi, posisi bar di layar ditahan
// (select() mengoreksi scroll kontainer) supaya tab tidak "lompat" ketika user memindah tab.
const props = defineProps({
  modelValue: { type: String, required: true },
  tabs: { type: Array, required: true },
  label: { type: String, required: true },
  panelId: { type: String, required: true },
  block: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const root = ref(null);
const buttons = ref([]);

// Kontainer yang benar-benar menggulir (di aplikasi ini bukan window).
const scrollParent = (el) => {
  for (let p = el?.parentElement; p; p = p.parentElement) {
    const oy = getComputedStyle(p).overflowY;
    if ((oy === 'auto' || oy === 'scroll') && p.scrollHeight > p.clientHeight) return p;
  }
  return document.scrollingElement;
};

// Tab aktif digulirkan ke tengah bar (bar bisa digeser di layar sempit saat tab banyak). Hanya menggeser horizontal.
const centerActive = (idx) => {
  const el = root.value; const btn = buttons.value[idx];
  if (!el || !btn || el.scrollWidth <= el.clientWidth) return;
  el.scrollLeft = btn.offsetLeft - (el.clientWidth - btn.offsetWidth) / 2;
};

const select = async (key) => {
  if (key === props.modelValue) return;
  const el = root.value;
  const before = el.getBoundingClientRect().top;
  const parent = scrollParent(el);
  emit('update:modelValue', key);
  await nextTick();
  const delta = el.getBoundingClientRect().top - before;
  if (delta && parent) parent.scrollTop += delta;
  centerActive(props.tabs.findIndex((t) => t.key === key));
};

const onKeydown = (e) => {
  const keys = props.tabs.map((t) => t.key);
  const i = keys.indexOf(props.modelValue);
  let next = -1;
  if (e.key === 'ArrowRight') next = (i + 1) % keys.length;
  else if (e.key === 'ArrowLeft') next = (i - 1 + keys.length) % keys.length;
  else if (e.key === 'Home') next = 0;
  else if (e.key === 'End') next = keys.length - 1;
  if (next < 0) return;
  e.preventDefault();
  select(keys[next]).then(() => buttons.value[next]?.focus());
};
</script>

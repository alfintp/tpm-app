<template>
  <div ref="root" class="relative" @keydown.esc="close(true)">
    <button
      ref="trigger"
      type="button"
      class="btn btn-secondary"
      aria-haspopup="menu"
      :aria-expanded="open"
      :aria-controls="menuId"
      @click="toggle"
    >
      <slot name="icon" />
      {{ label }}
      <svg class="transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
    </button>

    <!-- Item menu: beri <button role="menuitem" class="menu-item"> di slot default. Klik item menutup menu. -->
    <div
      v-if="open"
      :id="menuId"
      ref="menu"
      role="menu"
      :aria-label="label"
      class="absolute right-0 top-full z-50 mt-1 min-w-56 rounded-lg border border-slate-300 bg-white py-1 shadow-lg"
      @click="close(false)"
      @keydown="onMenuKeydown"
    >
      <slot />
    </div>
  </div>
</template>

<script setup>
import { ref, nextTick, onMounted, onBeforeUnmount, useId } from 'vue';

// Menu aksi sederhana: tombol pemicu + daftar item. Menutup dengan Esc, klik di luar, atau memilih item.
defineProps({
  label: { type: String, required: true },
});

const root = ref(null);
const trigger = ref(null);
const menu = ref(null);
const open = ref(false);
const menuId = `action-menu-${useId()}`;

const items = () => Array.from(menu.value?.querySelectorAll('[role="menuitem"]:not(:disabled)') ?? []);

const toggle = async () => {
  open.value = !open.value;
  if (open.value) {
    await nextTick();
    items()[0]?.focus();
  }
};

const close = (returnFocus) => {
  if (!open.value) return;
  open.value = false;
  if (returnFocus) trigger.value?.focus();
};

const onMenuKeydown = (e) => {
  const list = items();
  const i = list.indexOf(document.activeElement);
  if (e.key === 'ArrowDown') { e.preventDefault(); list[(i + 1) % list.length]?.focus(); }
  else if (e.key === 'ArrowUp') { e.preventDefault(); list[(i - 1 + list.length) % list.length]?.focus(); }
  else if (e.key === 'Home') { e.preventDefault(); list[0]?.focus(); }
  else if (e.key === 'End') { e.preventDefault(); list[list.length - 1]?.focus(); }
  else if (e.key === 'Tab') close(false);
};

const onOutside = (e) => {
  if (open.value && !root.value?.contains(e.target)) close(false);
};

onMounted(() => document.addEventListener('pointerdown', onOutside));
onBeforeUnmount(() => document.removeEventListener('pointerdown', onOutside));
</script>

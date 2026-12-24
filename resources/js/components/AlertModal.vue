<!-- Global Alert & Confirm Modal -->
<template>
  <Teleport to="body">
    <Transition name="alert-fade">
      <div v-if="visible" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 pointer-events-auto" @keydown.esc.stop="handleCancel">
        <div class="absolute inset-0 bg-slate-900/50" aria-hidden="true" @click="handleCancel"></div>
        <div
          ref="panel"
          role="alertdialog"
          aria-modal="true"
          aria-labelledby="alert-modal-title"
          aria-describedby="alert-modal-message"
          tabindex="-1"
          class="relative w-full max-w-sm overflow-hidden rounded-lg bg-white shadow-xl outline-none"
        >
          <div class="flex gap-4 p-5">
            <!-- Ikon: bentuk + warna menandai jenis pesan -->
            <div :class="iconBgClass" class="flex size-11 shrink-0 items-center justify-center rounded-md" aria-hidden="true">
              <!-- Success -->
              <svg v-if="type === 'success'" :class="iconClass" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
              <!-- Warning / Confirm -->
              <svg v-else-if="type === 'warning' || type === 'confirm'" :class="iconClass" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
              <!-- Error -->
              <svg v-else-if="type === 'error'" :class="iconClass" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              <!-- Info -->
              <svg v-else :class="iconClass" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="min-w-0 flex-1">
              <h2 id="alert-modal-title" class="text-lg font-semibold leading-snug text-slate-900">{{ title }}</h2>
              <p id="alert-modal-message" class="mt-1 text-sm leading-relaxed text-slate-700">{{ message }}</p>
            </div>
          </div>
          <div class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3 sm:flex-row sm:justify-end [&>.btn]:w-full sm:[&>.btn]:w-auto">
            <button v-if="type === 'confirm'" type="button" @click="handleCancel" class="btn btn-secondary">
              {{ cancelText }}
            </button>
            <button v-if="discardText" type="button" @click="handleDiscard" class="btn btn-secondary">
              {{ discardText }}
            </button>
            <button type="button" @click="handleConfirm" :class="confirmBtnClass" class="btn">
              {{ confirmText }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, nextTick } from 'vue';

const visible = ref(false);
const type = ref('info'); // success, error, warning, confirm, info
const title = ref('');
const message = ref('');
const confirmText = ref('OK');
const cancelText = ref('Batal');
const discardText = ref(null);
const panel = ref(null);
let resolveFn = null;

const iconBgClass = computed(() => ({
  'success': 'bg-emerald-100',
  'error': 'bg-red-100',
  'warning': 'bg-amber-100',
  'confirm': 'bg-red-100',
  'info': 'bg-blue-100',
}[type.value] ?? 'bg-slate-100'));

const iconClass = computed(() => ({
  'success': 'text-emerald-800',
  'error': 'text-red-800',
  'warning': 'text-amber-800',
  'confirm': 'text-red-800',
  'info': 'text-blue-800',
}[type.value] ?? 'text-slate-700'));

// Tombol utama: merah hanya untuk tindakan penghapusan/konfirmasi destruktif.
const confirmBtnClass = computed(() => (type.value === 'confirm' || type.value === 'error') ? 'btn-danger' : 'btn-primary');

function show(opts) {
  type.value = opts.type ?? 'info';
  title.value = opts.title ?? '';
  message.value = opts.message ?? '';
  confirmText.value = opts.confirmText ?? (opts.type === 'confirm' ? 'Ya, Hapus' : 'OK');
  cancelText.value = opts.cancelText ?? 'Batal';
  discardText.value = opts.discardText ?? null;
  visible.value = true;
  nextTick(() => panel.value?.focus());
  window.dispatchEvent(new CustomEvent('alert-modal-open'));
  return new Promise((resolve) => { resolveFn = resolve; });
}

function handleConfirm() {
  visible.value = false;
  resolveFn?.(discardText.value ? 'save' : true);
}

function handleCancel() {
  visible.value = false;
  resolveFn?.(discardText.value ? 'cancel' : false);
}

function handleDiscard() {
  visible.value = false;
  resolveFn?.('discard');
}

defineExpose({ show });
</script>

<style>
.alert-fade-enter-active, .alert-fade-leave-active {
  transition: opacity 0.15s ease;
}
.alert-fade-enter-from, .alert-fade-leave-to {
  opacity: 0;
}
</style>

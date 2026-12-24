<template>
  <ModalShell v-if="show" title="Akses ditolak" size="sm" @close="emit('close')">
    <p class="text-sm text-slate-900">Akun Anda belum diizinkan membuat laporan. Hubungi admin bila ini keliru.</p>
    <template #footer>
      <button type="button" class="btn btn-primary px-4" @click="emit('back')">Kembali ke Dashboard</button>
    </template>
  </ModalShell>
</template>

<script setup>
import ModalShell from './ModalShell.vue';

defineProps({
  show: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'back']);
</script>

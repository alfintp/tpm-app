<template>
  <ModalShell
    as-form
    size="sm"
    title="Restock"
    :subtitle="`${stock?.name ?? ''} (${stock?.code ?? ''})`"
    @close="$emit('close')"
    @submit="save"
  >
    <div class="space-y-4">
      <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
        <div>
          <p class="text-sm text-slate-700">Stok Saat Ini</p>
          <p class="text-xl font-bold text-slate-900">{{ stock?.quantity }} {{ stock?.unit }}</p>
        </div>
        <span v-if="stock?.is_low_stock" class="badge badge-amber">Menipis</span>
      </div>

      <div>
        <label for="restock-qty" class="field-label">Jumlah Penambahan</label>
        <input id="restock-qty" v-model.number="addedQty" type="number" inputmode="numeric" min="1" class="field" />
      </div>

      <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3" aria-live="polite">
        <p class="text-sm text-emerald-800">Total Setelah Restock</p>
        <p class="text-xl font-bold text-emerald-800">{{ (stock?.quantity ?? 0) + (addedQty || 0) }} {{ stock?.unit }}</p>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="submit" class="btn btn-primary" :disabled="saving || !addedQty || addedQty < 1">{{ saving ? 'Menyimpan...' : 'Restock' }}</button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref } from 'vue';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  stock: { type: Object, default: null },
});

const emit = defineEmits(['close', 'saved']);

const addedQty = ref(1);
const saving = ref(false);

const save = async () => {
  if (!addedQty.value || addedQty.value < 1) return;
  saving.value = true;
  try {
    const res = await axios.post(`/api/stocks/${props.stock.id}/restock`, {
      added_quantity: addedQty.value,
    });
    emit('saved', res.data);
  } catch (e) {
    showAlert('error', 'Gagal Restock', e.response?.data?.message ?? 'Gagal melakukan restock.');
  } finally {
    saving.value = false;
  }
};
</script>

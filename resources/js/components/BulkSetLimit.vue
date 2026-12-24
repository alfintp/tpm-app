<template>
  <ModalShell
    size="lg"
    title="Set Limit Qty Massal"
    subtitle="Atur batas bawah stok untuk beberapa item sekaligus. Peringatan restock muncul saat quantity <= limit qty."
    @close="$emit('close')"
  >
    <div class="space-y-3">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
        <div class="min-w-0 flex-1">
          <label for="bulk-search" class="field-label">Cari item</label>
          <input id="bulk-search" v-model="search" type="text" placeholder="Nama atau kode stok..." class="field" />
        </div>
        <button type="button" class="btn btn-secondary" @click="applyToAll">Terapkan ke Semua</button>
      </div>

      <div class="overflow-hidden rounded-lg border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">
          <span>Item</span>
          <span>Limit Qty</span>
        </div>

        <ul v-if="filteredItems.length" class="max-h-[50vh] divide-y divide-slate-100 overflow-y-auto">
          <li v-for="item in filteredItems" :key="item.id" class="flex items-center justify-between gap-3 px-3 py-2.5">
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-slate-900">{{ item.name }}</p>
              <p class="text-xs text-slate-700">
                <span class="font-mono">{{ item.code }}</span>
                <span class="mx-1" aria-hidden="true">·</span>
                <span :class="item.is_low_stock ? 'font-semibold text-red-700' : ''">Qty {{ item.quantity }} {{ item.unit }}<template v-if="item.is_low_stock"> (menipis)</template></span>
              </p>
            </div>
            <input
              v-model.number="item.limit_qty"
              type="number"
              inputmode="numeric"
              min="0"
              :aria-label="`Limit qty untuk ${item.name}`"
              class="field w-24 shrink-0 text-center"
            />
          </li>
        </ul>
        <p v-else class="px-3 py-8 text-center text-sm text-slate-600">Tidak ada item yang cocok dengan pencarian.</p>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="button" class="btn btn-primary" :disabled="saving" @click="save">{{ saving ? 'Menyimpan...' : 'Simpan Semua' }}</button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  stocks: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'saved']);

const search = ref('');
const saving = ref(false);

const items = ref(props.stocks.map(s => ({ id: s.id, code: s.code, name: s.name, quantity: s.quantity, unit: s.unit, is_low_stock: s.is_low_stock, limit_qty: s.limit_qty ?? 1 })));

const filteredItems = computed(() => {
  if (!search.value) return items.value;
  const q = search.value.toLowerCase();
  return items.value.filter(i => i.code.toLowerCase().includes(q) || i.name.toLowerCase().includes(q));
});

const applyToAll = () => {
  const val = items.value[0]?.limit_qty;
  if (val === undefined) return;
  items.value.forEach(i => { i.limit_qty = val; });
};

const save = async () => {
  saving.value = true;
  try {
    const payload = items.value.map(i => ({ id: i.id, limit_qty: i.limit_qty }));
    const res = await axios.put('/api/stocks/bulk-limit', { items: payload });
    await showAlert('success', 'Berhasil', res.data.message);
    emit('saved');
  } catch (e) {
    showAlert('error', 'Gagal', e.response?.data?.message ?? 'Gagal menyimpan limit qty.');
  } finally {
    saving.value = false;
  }
};
</script>

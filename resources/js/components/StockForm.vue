<template>
  <ModalShell
    as-form
    :title="stock ? 'Edit Stok' : 'Tambah Stok'"
    @close="$emit('close')"
    @submit="save"
  >
    <div class="space-y-4">
      <FormField id="stk-code" label="Kode stok" required :error="errors.code" v-slot="f">
        <input :id="f.id" v-model="form.code" type="text" placeholder="STK-001" class="field" :class="f.invalid ? 'border-red-700' : ''" :aria-describedby="f.describedby" :aria-invalid="f.invalid" autocomplete="off" @input="clear('code')" />
      </FormField>

      <FormField id="stk-category" label="Kategori">
        <input id="stk-category" v-model="form.category" type="text" placeholder="Mechanical, Electrical, ..." class="field" autocomplete="off" />
      </FormField>

      <FormField id="stk-name" label="Nama item" required :error="errors.name" v-slot="f">
        <input :id="f.id" v-model="form.name" type="text" placeholder="Nama suku cadang" class="field" :class="f.invalid ? 'border-red-700' : ''" :aria-describedby="f.describedby" :aria-invalid="f.invalid" autocomplete="off" @input="clear('name')" />
      </FormField>

      <div class="grid grid-cols-2 gap-3">
        <FormField id="stk-qty" label="Quantity" required :error="errors.quantity" v-slot="f">
          <input :id="f.id" v-model.number="form.quantity" type="number" inputmode="numeric" min="0" class="field" :class="f.invalid ? 'border-red-700' : ''" :aria-describedby="f.describedby" :aria-invalid="f.invalid" />
        </FormField>
        <FormField id="stk-unit" label="Satuan">
          <input id="stk-unit" v-model="form.unit" type="text" placeholder="pcs, set, meter" class="field" autocomplete="off" />
        </FormField>
      </div>

      <FormField id="stk-limit" label="Batas bawah (limit qty)" hint="Peringatan restock muncul saat quantity sama dengan atau di bawah batas ini." :error="errors.limit_qty" v-slot="f">
        <input :id="f.id" v-model.number="form.limit_qty" type="number" inputmode="numeric" min="0" class="field" :class="f.invalid ? 'border-red-700' : ''" :aria-describedby="f.describedby" :aria-invalid="f.invalid" />
      </FormField>

      <label v-if="stock" class="flex min-h-11 items-center gap-3 text-sm text-slate-800">
        <input v-model="form.is_active" type="checkbox" class="size-5 accent-brand-brown" />
        Aktif
      </label>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref } from 'vue';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';
import FormField from './FormField.vue';
import { useFormErrors } from '../composables/useFormErrors.js';

const props = defineProps({
  stock: { type: Object, default: null },
});

const emit = defineEmits(['close', 'saved']);

const form = ref({
  code: props.stock?.code ?? '',
  category: props.stock?.category ?? '',
  name: props.stock?.name ?? '',
  quantity: props.stock?.quantity ?? 0,
  unit: props.stock?.unit ?? 'pcs',
  limit_qty: props.stock?.limit_qty ?? 1,
  is_active: props.stock?.is_active ?? true,
});

const saving = ref(false);
const { errors, clear, setFromResponse } = useFormErrors();

const save = async () => {
  clear();
  if (!form.value.code) errors.code = 'Kode stok wajib diisi.';
  if (!form.value.name) errors.name = 'Nama item wajib diisi.';
  if (errors.code || errors.name) return;
  saving.value = true;
  try {
    if (props.stock) {
      const res = await axios.put(`/api/stocks/${props.stock.id}`, form.value);
      emit('saved', res.data);
    } else {
      const res = await axios.post('/api/stocks', form.value);
      emit('saved', res.data);
    }
  } catch (e) {
    if (!setFromResponse(e)) showAlert('error', 'Gagal Menyimpan', e.response?.data?.message ?? 'Gagal menyimpan stok.');
  } finally {
    saving.value = false;
  }
};
</script>

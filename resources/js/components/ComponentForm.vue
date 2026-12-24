<template>
  <ModalShell
    as-form
    :title="isEdit ? 'Edit Komponen' : 'Tambah Komponen'"
    @close="$emit('close')"
    @submit="submit"
  >
    <div class="space-y-3">
      <div class="grid gap-3 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label for="cf-name" class="field-label">Nama Komponen <span class="text-red-700" aria-hidden="true">*</span></label>
          <input id="cf-name" type="text" v-model="form.name" class="field" placeholder="Nama komponen">
        </div>
        <div>
          <label for="cf-category" class="field-label">Kategori</label>
          <input id="cf-category" type="text" v-model="form.category" class="field" placeholder="Mechanical, Electrical">
        </div>
        <div>
          <label for="cf-difficulty" class="field-label">Tingkat Kesulitan</label>
          <select id="cf-difficulty" v-model="form.difficulty" class="field">
            <option value="">Pilih kesulitan</option>
            <option value="ringan">Ringan</option>
            <option value="sedang">Sedang</option>
            <option value="berat">Berat</option>
          </select>
        </div>
        <div>
          <label for="cf-qty" class="field-label">Qty</label>
          <input id="cf-qty" type="text" v-model="form.qty" class="field" placeholder="6-8 atau 10">
        </div>
        <div>
          <label for="cf-unit" class="field-label">Satuan</label>
          <input id="cf-unit" type="text" v-model="form.unit" class="field" placeholder="pcs, set, meter">
        </div>
        <div class="sm:col-span-2">
          <label for="cf-spec" class="field-label">Spesifikasi</label>
          <textarea id="cf-spec" v-model="form.specification" rows="2" class="field resize-y" placeholder="Bahan, ukuran, atau tipe"></textarea>
        </div>
      </div>

      <!-- Indikator -->
      <fieldset class="space-y-2 border-t border-slate-200 pt-3">
        <div class="flex items-center justify-between gap-3">
          <legend class="text-sm font-semibold text-slate-900">Indikator Penilaian</legend>
          <span class="text-sm text-slate-700">{{ form.indicators.length }} indikator</span>
        </div>
                <div v-if="form.indicators.length === 0" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-center text-sm text-slate-700">
          Belum ada indikator. Persentase kondisi diisi manual.
        </div>

        <div v-for="(indicator, idx) in form.indicators" :key="indicator._key" class="rounded-lg border border-slate-200 bg-slate-50 p-3">
          <div class="flex items-start gap-2">
            <div class="min-w-0 flex-1 space-y-2">
              <input
                v-model="indicator.name"
                type="text"
                :aria-label="`Nama indikator ${idx + 1}`"
                placeholder="Nama Indikator (contoh: Kelistrikan)"
                class="field"
              />
              <input
                v-model="indicator.description"
                type="text"
                :aria-label="`Deskripsi indikator ${idx + 1}`"
                placeholder="Deskripsi (contoh: Tegangan input/output stabil...)"
                class="field"
              />
            </div>
            <button
              @click="removeIndicator(idx)"
              type="button"
              class="btn btn-ghost btn-icon btn-icon-danger shrink-0"
              :aria-label="`Hapus indikator ${idx + 1}`"
              title="Hapus indikator"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
          </div>
        </div>

        <button @click="addIndicator" type="button" class="btn btn-secondary w-full border-dashed">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Tambah Indikator
        </button>
      </fieldset>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="submit" class="btn btn-primary" :disabled="saving">
        <svg v-if="saving" class="animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
        {{ isEdit ? 'Simpan Perubahan' : 'Tambah Komponen' }}
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';

const props = defineProps({
  machineId: { type: String, required: true },
  component: { type: Object, default: null },
});
const emit = defineEmits(['close', 'saved']);

const isEdit = computed(() => !!props.component);
const saving = ref(false);

const indicatorKey = ref(0);

const form = ref({
  category: props.component?.category ?? '',
  name: props.component?.name ?? '',
  specification: props.component?.specification ?? '',
  qty: props.component?.qty ?? '',
  unit: props.component?.unit ?? '',
  difficulty: props.component?.difficulty ?? '',
  last_condition_pct: props.component?.last_condition_pct ?? 100,
  last_replaced_at: props.component?.last_replaced_at ? props.component.last_replaced_at.split('T')[0] : '',
  indicators: (props.component?.indicators ?? []).map((i, idx) => ({
    id: i.id,
    name: i.name,
    description: i.description ?? '',
    sort_order: i.sort_order ?? idx,
    _key: indicatorKey.value++,
  })),
});

const addIndicator = () => {
  form.value.indicators.push({
    id: null,
    name: '',
    description: '',
    sort_order: form.value.indicators.length,
    _key: indicatorKey.value++,
  });
};

const removeIndicator = (idx) => {
  form.value.indicators.splice(idx, 1);
};

const submitPayload = computed(() => {
  const payload = { ...form.value };
  payload.indicators = payload.indicators.map((i, idx) => ({
    id: i.id,
    name: i.name,
    description: i.description || null,
    sort_order: idx,
  })).filter(i => i.name.trim() !== '');
  return payload;
});

const submit = async () => {
  // Validasi hanya nama yang wajib
  if (!form.value.name || form.value.name.trim() === '') {
    showAlert('warning', 'Data Belum Lengkap', 'Nama Komponen wajib diisi!');
    return;
  }

  saving.value = true;
  try {
    if (isEdit.value) {
      await axios.put(`/api/components/${props.component.id}`, submitPayload.value);
    } else {
      await axios.post(`/api/machines/${props.machineId}/components`, submitPayload.value);
    }
    emit('saved');
  } catch (e) {
    console.error(e);
    const errorMsg = e.response?.data?.message || e.response?.data?.error || e.message;
    showAlert('error', 'Gagal Menyimpan', errorMsg);
  } finally {
    saving.value = false;
  }
};
</script>

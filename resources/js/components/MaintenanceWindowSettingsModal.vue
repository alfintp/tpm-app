<template>
  <ModalShell
    v-if="show"
    title="Periode Laporan Maintenance"
    subtitle="Atur kapan mesin bisa dilaporkan dan batas laporan dianggap tepat waktu."
    as-form
    size="md"
    @close="$emit('close')"
    @submit="save"
  >
    <p v-if="loading" class="py-8 text-center text-sm text-slate-700" role="status">Memuat pengaturan...</p>

    <div v-else class="space-y-3">
      <div class="grid gap-3 sm:grid-cols-2">
        <div>
          <label for="mw-before" class="field-label">Dibuka sejak</label>
          <select id="mw-before" v-model.number="daysBefore" class="field">
            <option v-for="n in 15" :key="'before-'+(n-1)" :value="n-1">{{ n - 1 === 0 ? 'H (hari jadwal)' : `H-${n - 1}` }}</option>
          </select>
        </div>
        <div>
          <label for="mw-after" class="field-label">Ditutup setelah</label>
          <select id="mw-after" v-model.number="daysAfter" class="field">
            <option v-for="n in 15" :key="'after-'+(n-1)" :value="n-1">{{ n - 1 === 0 ? 'H (hari jadwal)' : `H+${n - 1}` }}</option>
          </select>
        </div>
      </div>
      <div>
        <label for="mw-alert" class="field-label">Mulai munculkan notifikasi</label>
        <select id="mw-alert" v-model.number="alertDaysBefore" class="field">
          <option v-for="n in 31" :key="'alert-'+(n-1)" :value="n-1">{{ n - 1 === 0 ? 'H (hari jadwal)' : `H-${n - 1}` }}</option>
        </select>
        <p class="field-hint">Alert kuning atau merah muncul sejak H-{{ alertDaysBefore }} dari jadwal.</p>
      </div>
      <p class="rounded-md border border-slate-200 bg-slate-50 p-3 text-sm leading-relaxed text-slate-800">
        Mesin dapat dilaporkan mulai <strong>H-{{ daysBefore }}</strong> sampai <strong>H+{{ daysAfter }}</strong> dari tanggal jadwal.
        Laporan dalam periode ini tercatat <strong class="text-emerald-800">Tepat Waktu</strong>, setelahnya <strong class="text-red-800">Terlambat</strong>.
      </p>
      <p v-if="error" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-800" role="alert">{{ error }}</p>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="submit" class="btn btn-primary" :disabled="saving || loading">
        <Spinner v-if="saving" class="size-4" />
        Simpan
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';
import Spinner from '../../views/components/ui/spinner/Spinner.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'saved']);

const loading = ref(false);
const saving = ref(false);
const error = ref('');
const daysBefore = ref(2);
const daysAfter = ref(0);
const alertDaysBefore = ref(7);

const loadSettings = async () => {
  loading.value = true;
  error.value = '';
  try {
    const res = await axios.get('/api/settings/maintenance-window');
    daysBefore.value = res.data.days_before ?? 2;
    daysAfter.value = res.data.days_after ?? 0;
    alertDaysBefore.value = res.data.alert_days_before ?? 7;
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat pengaturan.';
  } finally {
    loading.value = false;
  }
};

watch(() => props.show, (val) => {
  if (val) loadSettings();
});

const save = async () => {
  saving.value = true;
  error.value = '';
  try {
    const res = await axios.put('/api/settings/maintenance-window', {
      days_before: daysBefore.value,
      days_after: daysAfter.value,
      alert_days_before: alertDaysBefore.value,
    });
    showAlert('success', 'Berhasil!', 'Konfigurasi periode laporan berhasil disimpan.');
    emit('saved', res.data);
    emit('close');
  } catch (e) {
    const msg = e.response?.data?.message || 'Gagal menyimpan pengaturan.';
    error.value = msg;
    showAlert('error', 'Gagal!', msg);
  } finally {
    saving.value = false;
  }
};
</script>

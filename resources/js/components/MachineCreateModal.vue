<template>
  <ModalShell title="Tambah Mesin Baru" as-form size="md" @close="$emit('close')" @submit="submit">
    <div class="grid gap-3 sm:grid-cols-2">
      <div>
        <label for="mcr-kode" class="field-label">Kode mesin <span class="text-red-700" aria-hidden="true">*</span></label>
        <input id="mcr-kode" v-model="form.kode" type="text" required class="field font-mono" placeholder="LL-MX-01" autocomplete="off" />
      </div>
      <div>
        <label for="mcr-kota" class="field-label">Kota <span class="text-red-700" aria-hidden="true">*</span></label>
        <select id="mcr-kota" v-model="form.kota" required class="field">
          <option value="pasuruan">Pasuruan</option>
          <option value="sby">Surabaya</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <label for="mcr-name" class="field-label">Nama mesin <span class="text-red-700" aria-hidden="true">*</span></label>
        <input id="mcr-name" v-model="form.name" type="text" required class="field" placeholder="Mixer Rice Crunch" autocomplete="off" />
      </div>
      <div class="sm:col-span-2">
        <label for="mcr-desc" class="field-label">Deskripsi</label>
        <textarea id="mcr-desc" v-model="form.description" rows="2" class="field resize-none py-2" placeholder="Deskripsi singkat mesin"></textarea>
      </div>
      <div>
        <label for="mcr-loc" class="field-label">Lokasi / area</label>
        <input id="mcr-loc" v-model="form.location" type="text" class="field" placeholder="Line 1" autocomplete="off" />
      </div>
      <div>
        <label for="mcr-pic" class="field-label">PIC mesin</label>
        <select id="mcr-pic" v-model="form.pic_mesin_id" class="field">
          <option value="">Pilih PIC</option>
          <option v-for="user in users" :key="user.id" :value="user.id">{{ user.full_name }} ({{ user.role }})</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <label for="mcr-freq" class="field-label">Frekuensi maintenance</label>
        <select id="mcr-freq" v-model="frequencyOption" class="field">
          <option value="">Tidak ada jadwal</option>
          <option v-for="opt in frequencyOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
        <p v-if="frequencyOption" class="field-hint">Interval setiap {{ form.maintenance_duration }} hari. Tanggal pasti ditentukan otomatis oleh sistem, merata setiap bulan.</p>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="submit" class="btn btn-primary" :disabled="saving">
        <Spinner v-if="saving" class="size-4" />
        Simpan Mesin
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';
import Spinner from '../../views/components/ui/spinner/Spinner.vue';

const emit = defineEmits(['close', 'saved']);
const saving = ref(false);
const users = ref([]);
const frequencyOptions = [
  { label: '4x sebulan (setiap minggu)', value: 7 },
  { label: '2x sebulan', value: 14 },
  { label: '1x sebulan', value: 28 },
  { label: '1x per 2 bulan', value: 56 },
  { label: '1x per 3 bulan', value: 84 },
];

const frequencyOption = ref('');

const form = ref({ 
  kode: '',
  name: '', 
  description: '', 
  location: '', 
  kota: 'pasuruan', 
  status: 'active', 
  condition_pct: 100,
  pic_mesin_id: '',
  maintenance_duration: null,
});

watch(frequencyOption, (val) => {
  form.value.maintenance_duration = val ? Number(val) : null;
});

const loadUsers = async () => {
  try {
    const res = await axios.get('/api/users');
    users.value = res.data;
  } catch (e) {
    console.error(e);
  }
};

onMounted(() => {
  loadUsers();
});

const submit = async () => {
  // Validasi data lengkap
  if (!form.value.kode || !form.value.name || !form.value.kota) {
    showAlert('warning', 'Data Belum Lengkap', 'Kode Mesin, Nama Mesin, dan Kota wajib diisi!');
    return;
  }

  saving.value = true;
  try {
    await axios.post('/api/machines', form.value);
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

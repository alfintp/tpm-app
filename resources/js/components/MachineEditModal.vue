<template>
  <ModalShell title="Edit Mesin" as-form size="md" @close="$emit('close')" @submit="submit">
    <div class="grid gap-3 sm:grid-cols-2">
      <div>
        <label for="med-kode" class="field-label">Kode mesin</label>
        <input id="med-kode" :value="form.kode" type="text" readonly class="field cursor-not-allowed bg-slate-100 font-mono text-slate-700" placeholder="-" aria-describedby="med-kode-hint" />
        <p id="med-kode-hint" class="field-hint">Tidak dapat diubah setelah dibuat.</p>
      </div>
      <div>
        <label for="med-kota" class="field-label">Kota <span class="text-red-700" aria-hidden="true">*</span></label>
        <select id="med-kota" v-model="form.kota" required class="field">
          <option value="pasuruan">Pasuruan</option>
          <option value="sby">Surabaya</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <label for="med-name" class="field-label">Nama mesin <span class="text-red-700" aria-hidden="true">*</span></label>
        <input id="med-name" v-model="form.name" type="text" required class="field" placeholder="Mixer Rice Crunch" autocomplete="off" />
      </div>
      <div class="sm:col-span-2">
        <label for="med-desc" class="field-label">Deskripsi</label>
        <textarea id="med-desc" v-model="form.description" rows="2" class="field resize-none py-2" placeholder="Deskripsi singkat mesin"></textarea>
      </div>
      <div>
        <label for="med-loc" class="field-label">Lokasi / area</label>
        <input id="med-loc" v-model="form.location" type="text" class="field" placeholder="Line 1" autocomplete="off" />
      </div>
      <div>
        <label for="med-pic" class="field-label">PIC mesin</label>
        <select id="med-pic" v-model="form.pic_mesin_id" class="field">
          <option value="">Pilih PIC</option>
          <option v-for="user in users" :key="user.id" :value="user.id">{{ user.full_name }} ({{ user.role }})</option>
        </select>
      </div>
      <div class="sm:col-span-2">
        <label for="med-freq" class="field-label">Frekuensi maintenance</label>
        <select id="med-freq" v-model="frequencyOption" class="field">
          <option value="">Tidak ada jadwal</option>
          <option v-for="opt in frequencyOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
        <p v-if="frequencyOption" class="field-hint">Interval setiap {{ form.maintenance_duration }} hari. Tanggal pasti ditentukan otomatis oleh sistem, merata setiap bulan.</p>
        <p v-else class="field-hint">Jadwal maintenance akan dihapus jika dikosongkan.</p>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="submit" class="btn btn-primary" :disabled="saving">
        <Spinner v-if="saving" class="size-4" />
        Simpan Perubahan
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

const props = defineProps({
  machine: { type: Object, required: true },
});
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

watch(frequencyOption, (val) => {
  form.value.maintenance_duration = val ? Number(val) : null;
});

const form = ref({ 
  kode: '',
  name: '', 
  description: '', 
  location: '', 
  kota: 'pasuruan',
  status: 'active',
  pic_mesin_id: '',
  maintenance_duration: null,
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
  if (props.machine) {
    const dur = props.machine.maintenance_duration ?? null;
    const knownValues = [7, 14, 28, 56, 84];
    frequencyOption.value = (dur && knownValues.includes(Number(dur))) ? Number(dur) : '';
    form.value = {
      kode: props.machine.kode ?? '',
      name: props.machine.name ?? '',
      description: props.machine.description ?? '',
      location: props.machine.location ?? '',
      kota: props.machine.kota ?? 'pasuruan',
      status: props.machine.status ?? 'active',
      pic_mesin_id: props.machine.pic_mesin_id ?? '',
      maintenance_duration: dur,
    };
  }
});

const submit = async () => {
  if (!form.value.name) {
    showAlert('warning', 'Data Belum Lengkap', 'Nama Mesin wajib diisi!');
    return;
  }
  saving.value = true;
  try {
    const { kode, ...payload } = form.value;
    await axios.put(`/api/machines/${props.machine.id}`, payload);
    emit('saved');
  } catch (e) {
    console.error(e);
    showAlert('error', 'Gagal Menyimpan', 'Gagal menyimpan: ' + (e.response?.data?.message || e.message));
  } finally {
    saving.value = false;
  }
};
</script>

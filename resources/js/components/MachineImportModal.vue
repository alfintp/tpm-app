<template>
  <ModalShell
    v-if="show"
    :title="type === 'machine' ? 'Import Data Mesin' : 'Import Komponen Mesin'"
    :subtitle="type === 'machine'
      ? 'Unggah file Excel untuk mengimpor data mesin secara massal.'
      : 'Unggah file Excel untuk mengimpor komponen berdasarkan Kode Mesin.'"
    size="lg"
    @close="$emit('close')"
  >
    <div class="space-y-4">
      <!-- 1. Template -->
      <section aria-labelledby="imp-step1">
        <h3 id="imp-step1" class="text-sm font-semibold text-slate-900">1. Unduh template</h3>
        <p class="mt-0.5 text-sm text-slate-700">Pakai template resmi supaya susunan kolom sesuai.</p>
        <div class="mt-2 flex flex-wrap gap-2">
          <button v-if="type === 'machine'" type="button" class="btn btn-secondary px-3" @click="$emit('download-template', 'machine')">
            <Download aria-hidden="true" /> Format Excel
          </button>
          <template v-else>
            <button type="button" class="btn btn-secondary px-3" @click="$emit('download-template', 'A')"><Download aria-hidden="true" /> Format A</button>
            <button type="button" class="btn btn-secondary px-3" @click="$emit('download-template', 'B')"><Download aria-hidden="true" /> Format B</button>
            <button type="button" class="btn btn-secondary px-3" @click="$emit('download-template', 'C')"><Download aria-hidden="true" /> Format C</button>
          </template>
        </div>

        <!-- Panduan kolom: tertutup agar modal tetap pendek -->
        <details class="mt-3 rounded-md border border-slate-300 bg-slate-50 text-sm text-slate-800">
          <summary class="flex min-h-10 cursor-pointer items-center px-3 font-medium pointer-coarse:min-h-11">Lihat panduan kolom</summary>
          <div v-if="type === 'machine'" class="space-y-2 border-t border-slate-200 px-3 py-2">
            <p>Kolom: Kode Mesin, Nama Mesin, Deskripsi, Kondisi (%), Lokasi, Kota (psn/sby), Status (active/inactive/maintenance), Email PIC, Frekuensi Maintenance.</p>
            <p class="font-semibold">Frekuensi Maintenance diisi salah satu:</p>
            <ul class="list-disc space-y-0.5 pl-5">
              <li><code>4x sebulan</code>: setiap minggu</li>
              <li><code>2x sebulan</code>: 2 minggu sekali</li>
              <li><code>1x sebulan</code>: bulanan</li>
              <li><code>1x per 2 bulan</code></li>
              <li><code>1x per 3 bulan</code></li>
              <li>Kosongkan jika tidak ada jadwal maintenance.</li>
            </ul>
          </div>
          <div v-else class="space-y-3 border-t border-slate-200 px-3 py-2">
            <div>
              <p class="font-semibold">Format A: tambah cepat</p>
              <p>Untuk menambah beberapa komponen ke mesin yang sudah ada. Kolom: Kode Mesin, Nama Komponen, Qty, Satuan.</p>
            </div>
            <div>
              <p class="font-semibold">Format B: massal lengkap</p>
              <p>Banyak mesin sekaligus, termasuk indikator. Kolom: Kode Mesin, Kategori, Nama Komponen, Spesifikasi, Jumlah (Qty), Satuan, Kesulitan (ringan/sedang/berat), Kondisi Awal (%), Indikator.</p>
              <p class="mt-1">Kolom Indikator berisi teks multi-baris berformat <code>Nama: Keterangan</code>, satu indikator per baris. Contoh: <code>Visual: Casing utuh, tidak ada keretakan.</code></p>
            </div>
            <div>
              <p class="font-semibold">Format C: detail tanpa indikator</p>
              <p>Sama seperti Format B tanpa kolom Indikator, lebih cepat.</p>
            </div>
          </div>
        </details>
      </section>

      <!-- 2. File -->
      <section aria-labelledby="imp-step2">
        <h3 id="imp-step2" class="text-sm font-semibold text-slate-900">2. Pilih file (.xlsx, .xls, .csv)</h3>
        <label
          for="imp-file"
          class="relative mt-2 flex min-h-24 cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-slate-500 bg-white px-4 py-4 text-center transition-colors hover:border-brand-brown hover:bg-brand-cream has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-gradation"
        >
          <input id="imp-file" ref="fileInput" type="file" accept=".xlsx,.xls,.csv" class="sr-only" @change="handleFileChange" />
          <FileUp class="mb-1 size-6 text-slate-700" aria-hidden="true" />
          <span class="text-sm font-semibold text-slate-900">{{ selectedFile ? selectedFile.name : 'Pilih file atau seret ke sini' }}</span>
          <span v-if="selectedFile" class="text-sm text-slate-700">{{ (selectedFile.size / 1024).toFixed(1) }} KB</span>
        </label>
      </section>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="button" class="btn btn-primary" :disabled="!selectedFile || loading" @click="$emit('import', selectedFile)">
        <Spinner v-if="loading" class="size-4" />
        {{ loading ? 'Mengimpor...' : 'Mulai Import' }}
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref } from 'vue';
import ModalShell from './ModalShell.vue';
import Spinner from '../../views/components/ui/spinner/Spinner.vue';
import { Download, FileUp } from 'lucide-vue-next';

defineProps({
  show:    { type: Boolean, required: true },
  type:    { type: String,  default: 'machine' },
  loading: { type: Boolean, default: false },
});

defineEmits(['close', 'import', 'download-template']);

const selectedFile = ref(null);
const fileInput    = ref(null);

const handleFileChange = (e) => {
  const file = e.target.files[0];
  if (file) selectedFile.value = file;
};

defineExpose({ resetFile: () => { selectedFile.value = null; } });
</script>

<template>
  <ModalShell
    size="xl"
    title="Import Stok"
    subtitle="Tambah atau perbarui stok secara massal. Kode yang sudah ada akan diperbarui."
    @close="$emit('close')"
  >
    <div class="space-y-4">
      <div class="flex flex-wrap gap-2">
        <button type="button" class="btn btn-secondary" @click="addRow">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Tambah Baris
        </button>
        <button type="button" class="btn btn-secondary" @click="pasteFromClipboard">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
          Paste dari Excel
        </button>
        <button type="button" class="btn btn-secondary" @click="triggerFileInput">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
          Upload Excel
        </button>
        <input
          ref="fileInputRef"
          type="file"
          accept=".xlsx,.xls,.csv"
          class="hidden"
          aria-label="Pilih file Excel atau CSV"
          @change="handleFileUpload"
        />
      </div>

      <!-- Grid satu DOM: kolom tabel di layar lebar, kartu berlabel di HP -->
      <div class="overflow-hidden rounded-lg border border-slate-200">
        <div :class="['hidden gap-2 border-b border-slate-200 bg-slate-100 px-2 py-2 text-sm font-semibold text-slate-800 sm:grid', gridCols]">
          <span>Kode</span>
          <span>Kategori</span>
          <span>Nama</span>
          <span class="text-right">Qty</span>
          <span>Unit</span>
          <span class="text-right">Limit</span>
          <span class="sr-only">Hapus</span>
        </div>

        <ul class="max-h-[50vh] divide-y divide-slate-100 overflow-y-auto">
          <li v-for="(row, i) in rows" :key="i" :class="['grid grid-cols-2 gap-2 p-3 sm:items-center sm:p-2', gridCols]">
            <label>
              <span class="mb-1 block text-xs font-medium text-slate-700 sm:sr-only">Kode</span>
              <input v-model="row.code" type="text" placeholder="STK-001" class="field" />
            </label>
            <label>
              <span class="mb-1 block text-xs font-medium text-slate-700 sm:sr-only">Kategori</span>
              <input v-model="row.category" type="text" placeholder="Mechanical" class="field" />
            </label>
            <label class="col-span-2 sm:col-span-1">
              <span class="mb-1 block text-xs font-medium text-slate-700 sm:sr-only">Nama</span>
              <input v-model="row.name" type="text" placeholder="Nama item" class="field" />
            </label>
            <label>
              <span class="mb-1 block text-xs font-medium text-slate-700 sm:sr-only">Qty</span>
              <input v-model.number="row.quantity" type="number" inputmode="numeric" min="0" class="field sm:text-right" />
            </label>
            <label>
              <span class="mb-1 block text-xs font-medium text-slate-700 sm:sr-only">Unit</span>
              <input v-model="row.unit" type="text" placeholder="pcs" class="field" />
            </label>
            <label>
              <span class="mb-1 block text-xs font-medium text-slate-700 sm:sr-only">Limit</span>
              <input v-model.number="row.limit_qty" type="number" inputmode="numeric" min="0" class="field sm:text-right" />
            </label>
            <button
              type="button"
              class="btn btn-ghost btn-icon btn-icon-danger col-span-2 justify-self-end sm:col-span-1 sm:justify-self-auto"
              :aria-label="`Hapus baris ${i + 1}`"
              :title="`Hapus baris ${i + 1}`"
              @click="rows.splice(i, 1)"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </li>
        </ul>
      </div>

      <div class="space-y-1 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
        <p class="font-semibold text-slate-900">Format Excel/CSV:</p>
        <p>Kolom: Kode | Kategori | Nama | Qty | Unit | Limit</p>
        <p>Wajib: Kode &amp; Nama. Opsional: Kategori, Qty (default 0), Unit (default pcs), Limit (default 1)</p>
        <p>Bisa dengan atau tanpa header row. Jika ada header berisi "Kode"/"Code", otomatis dilewati.</p>
        <p>Paste juga didukung: copy dari Excel lalu klik "Paste dari Excel".</p>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="button" class="btn btn-primary" :disabled="saving || validRows.length === 0" @click="submit">
        {{ saving ? 'Mengimpor...' : `Import ${validRows.length} Item` }}
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';
import * as XLSX from 'xlsx';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';

// Kolom grid baris input: Kode, Kategori, Nama, Qty, Unit, Limit, Hapus (hanya layar >= sm).
const gridCols = 'sm:grid-cols-[8rem_8rem_minmax(0,1fr)_5rem_5rem_5rem_2.75rem]';

const emit = defineEmits(['close', 'imported']);

const rows = ref([
  { code: '', category: '', name: '', quantity: 0, unit: 'pcs', limit_qty: 1 },
]);

const saving = ref(false);

const validRows = computed(() => rows.value.filter(r => r.code && r.name));

const fileInputRef = ref(null);

const triggerFileInput = () => {
  fileInputRef.value?.click();
};

const handleFileUpload = async (e) => {
  const file = e.target.files?.[0];
  if (!file) return;

  try {
    const data = await file.arrayBuffer();
    const workbook = XLSX.read(data);
    const sheet = workbook.Sheets[workbook.SheetNames[0]];
    const json = XLSX.utils.sheet_to_json(sheet, { header: 1 });

    const newRows = [];
    let startIdx = 0;

    // Detect header row: if first row contains 'kode' or 'code', skip it
    const firstRow = json[0];
    if (firstRow && typeof firstRow[0] === 'string' && /^(kode|code)$/i.test(firstRow[0].trim())) {
      startIdx = 1;
    }

    for (let i = startIdx; i < json.length; i++) {
      const parts = json[i];
      if (!parts || (!parts[0] && !parts[2])) continue;
      newRows.push({
        code: String(parts[0] ?? '').trim(),
        category: String(parts[1] ?? '').trim(),
        name: String(parts[2] ?? '').trim(),
        quantity: parseInt(parts[3] ?? '0') || 0,
        unit: String(parts[4] ?? 'pcs').trim() || 'pcs',
        limit_qty: parseInt(parts[5] ?? '1') || 1,
      });
    }

    if (newRows.length > 0) {
      rows.value = newRows;
    } else {
      showAlert('warning', 'Data Kosong', 'Tidak ada data valid ditemukan di file.');
    }
  } catch (err) {
    showAlert('error', 'Gagal Membaca File', 'Pastikan format sesuai: Kode, Kategori, Nama, Qty, Unit, Limit.');
  }

  // Reset input so same file can be re-uploaded
  e.target.value = '';
};

const addRow = () => {
  rows.value.push({ code: '', category: '', name: '', quantity: 0, unit: 'pcs', limit_qty: 1 });
};

const pasteFromClipboard = async () => {
  try {
    const text = await navigator.clipboard.readText();
    const lines = text.trim().split('\n').filter(l => l.trim());
    const newRows = [];
    for (const line of lines) {
      const parts = line.split('\t').length > 1 ? line.split('\t') : line.split(',');
      newRows.push({
        code: (parts[0] ?? '').trim(),
        category: (parts[1] ?? '').trim(),
        name: (parts[2] ?? '').trim(),
        quantity: parseInt(parts[3] ?? '0') || 0,
        unit: (parts[4] ?? 'pcs').trim() || 'pcs',
        limit_qty: parseInt(parts[5] ?? '1') || 1,
      });
    }
    if (newRows.length > 0) {
      rows.value = newRows;
    }
  } catch (e) {
    showAlert('error', 'Gagal Paste', 'Pastikan browser mengizinkan akses clipboard.');
  }
};

const submit = async () => {
  saving.value = true;
  try {
    const res = await axios.post('/api/stocks/import', { stocks: validRows.value });
    await showAlert('success', 'Import Berhasil', res.data.message);
    emit('imported');
  } catch (e) {
    showAlert('error', 'Gagal Import', e.response?.data?.message ?? 'Terjadi kesalahan saat mengimpor stok.');
  } finally {
    saving.value = false;
  }
};
</script>

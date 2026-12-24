<template>
  <ModalShell
    title="Import Indikator Komponen"
    subtitle="Unggah file Excel untuk mengisi indikator per komponen."
    size="lg"
    @close="$emit('close')"
  >
    <div class="space-y-3">
      <!-- Hasil deteksi format -->
      <div v-if="detectedFormat" class="flex items-start gap-2 rounded-md border px-3 py-2 text-sm" :class="detectedFormat === 'standard' ? 'border-blue-200 bg-blue-50 text-blue-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'" role="status">
        <CircleCheck class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <div>
          <p class="font-semibold">
            {{ detectedFormat === 'compact-with-machine' ? 'Format ringkas multi-mesin terdeteksi'
              : detectedFormat === 'compact' ? 'Format ringkas satu mesin terdeteksi'
              : 'Format standar terdeteksi' }}
          </p>
          <p v-if="detectedFormat === 'compact-with-machine'">Kolom Kode Mesin, Nama Komponen, dan teks parameter (<code>Nama: Keterangan</code>) dibaca otomatis.</p>
          <p v-else-if="detectedFormat === 'compact'">Isi Kode Mesin di bawah, lalu tekan Parse File.</p>
          <p v-else>Kolom: Kode Mesin, Nama Komponen, Nama Indikator, Deskripsi.</p>
        </div>
      </div>

      <!-- Panduan format: tertutup agar modal tetap pendek -->
      <details v-else class="rounded-md border border-slate-300 bg-slate-50 text-sm text-slate-800">
        <summary class="flex min-h-10 cursor-pointer items-center px-3 font-medium pointer-coarse:min-h-11">Format Excel yang didukung</summary>
        <div class="space-y-1.5 border-t border-slate-200 px-3 py-2">
          <p><strong>Format A (standar):</strong> Kode Mesin, Nama Komponen, Nama Indikator, Deskripsi Indikator. Satu baris per indikator.</p>
          <p><strong>Format B (ringkas multi-mesin):</strong> Kode Mesin, Nama Komponen, Parameter. Satu sel berisi teks <code>Nama: Keterangan</code> per baris.</p>
          <p><strong>Format C (ringkas satu mesin):</strong> Nama Komponen, Parameter. Sama seperti B tanpa kolom Kode Mesin.</p>
        </div>
      </details>

      <div>
        <button type="button" class="btn btn-secondary px-3" @click="downloadTemplate">
          <Download aria-hidden="true" /> Unduh contoh Excel
        </button>
      </div>

      <!-- Kode mesin: hanya untuk format ringkas tanpa kode mesin di file -->
      <div v-if="detectedFormat === 'compact'">
        <label for="ind-code" class="field-label">Kode mesin <span class="text-red-700" aria-hidden="true">*</span> <span class="font-normal text-slate-700">(tidak ada di file, isi manual)</span></label>
        <div class="flex gap-2">
          <input id="ind-code" v-model="excelMachineCode" type="text" placeholder="LL-PKG-01" class="field flex-1" autocomplete="off" />
          <button type="button" class="btn btn-primary shrink-0 px-3" :disabled="!excelMachineCode.trim()" @click="parseCompactFile()">
            <RefreshCw aria-hidden="true" /> Parse File
          </button>
        </div>
      </div>

      <div>
        <label for="ind-file" class="field-label">File Excel (.xlsx, .xls)</label>
        <input
          id="ind-file"
          type="file"
          accept=".xlsx,.xls"
          class="block w-full text-sm text-slate-800 file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:text-sm file:font-semibold file:text-slate-800 hover:file:bg-slate-50 pointer-coarse:file:min-h-11"
          @change="handleFile"
        />
      </div>

      <div v-if="preview.length > 0">
        <div class="mb-1.5 flex flex-wrap items-baseline justify-between gap-1">
          <h3 class="text-sm font-semibold text-slate-900">Pratinjau data</h3>
          <span class="text-sm text-slate-700">{{ preview.length }} indikator dari {{ previewGroups }} komponen</span>
        </div>
        <div class="max-h-56 overflow-auto rounded-md border border-slate-300">
          <table class="w-full min-w-[34rem] text-left text-sm">
            <thead class="sticky top-0 bg-slate-100 text-slate-800">
              <tr>
                <th scope="col" class="px-3 py-2 font-semibold">Kode Mesin</th>
                <th scope="col" class="px-3 py-2 font-semibold">Komponen</th>
                <th scope="col" class="px-3 py-2 font-semibold">Indikator</th>
                <th scope="col" class="px-3 py-2 font-semibold">Deskripsi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr v-for="(item, idx) in preview" :key="idx">
                <td class="px-3 py-1.5 text-slate-800">{{ item.machine_code }}</td>
                <td class="px-3 py-1.5 text-slate-800">{{ item.component_name }}</td>
                <td class="px-3 py-1.5 font-medium text-slate-900">{{ item.name }}</td>
                <td class="px-3 py-1.5 text-slate-700">{{ item.description || '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <template #footer>
      <button type="button" class="btn btn-secondary" @click="$emit('close')">Batal</button>
      <button type="button" class="btn btn-primary" :disabled="!canSubmit || importing" @click="submit">
        <Spinner v-if="importing" class="size-4" />
        Import Indikator
      </button>
    </template>
  </ModalShell>
</template>

<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';
import { showAlert } from '../composables/useAlert.js';
import ModalShell from './ModalShell.vue';
import Spinner from '../../views/components/ui/spinner/Spinner.vue';
import { CircleCheck, Download, RefreshCw } from 'lucide-vue-next';

const emit = defineEmits(['close', 'imported']);

const importing = ref(false);

const preview = ref([]);
const file = ref(null);
const detectedFormat = ref(''); // 'standard' | 'compact' | ''
const excelMachineCode = ref('');
const compactRawRows = ref([]); // store raw rows for compact re-parse

const previewGroups = computed(() => {
  const keys = new Set(preview.value.map(i => `${i.machine_code}|${i.component_name}`));
  return keys.size;
});

const loadSheetJS = () => {
  return new Promise((resolve) => {
    if (window.XLSX) {
      resolve(window.XLSX);
      return;
    }
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js';
    script.onload = () => resolve(window.XLSX);
    document.head.appendChild(script);
  });
};

const canSubmit = computed(() => preview.value.length > 0 && !importing.value);

const downloadTemplate = async () => {
  const XLSX = await loadSheetJS();
  const wb = XLSX.utils.book_new();

  // Sheet 1: Format A (Standar) - 4 kolom, 1 baris per indikator
  const wsA = XLSX.utils.aoa_to_sheet([
    ['Kode Mesin', 'Nama Komponen', 'Nama Indikator', 'Deskripsi Indikator'],
    ['LL-PKG-01', 'Motor Penggerak Utama', 'Kelistrikan', 'Tegangan input/output stabil sesuai spesifikasi kerja'],
    ['LL-PKG-01', 'Motor Penggerak Utama', 'Kebersihan', 'Modul bebas dari debu konduktif, jelaga, dan kelembapan'],
    ['LL-PKG-01', 'Thermostat Digital TC-40', 'Akurasi Sensor', 'Suhu terbaca sesuai dengan alat ukur standar'],
  ]);
  wsA['!cols'] = [{ wch: 15 }, { wch: 28 }, { wch: 25 }, { wch: 50 }];
  XLSX.utils.book_append_sheet(wb, wsA, 'Format A - Standar');

  // Sheet 2: Format B (Ringkas multi-mesin) - 3 kolom, 1 sel berisi teks multi-baris
  const paramInverter = 'Visual: Casing utuh, display terbaca jelas, kipas bersih.\nKelistrikan: Parameter frekuensi dan arus sesuai beban.\nTemperatur: Suhu heatsink normal, kipas internal lancar.\nKebersihan: Kisi-kisi udara bersih dari sumbatan debu.';
  const paramMotor = 'Visual: Tidak ada keretakan atau kebocoran oli.\nGetaran: Getaran dalam batas normal.\nSuhu: Suhu operasional dalam rentang yang diizinkan.';
  const wsB = XLSX.utils.aoa_to_sheet([
    ['Kode Mesin', 'Nama Komponen', 'Parameter'],
    ['LL-PKG-01', 'Inverter Utama', paramInverter],
    ['LL-PKG-01', 'Motor Penggerak', paramMotor],
    ['LL-PKG-02', 'Panel Kontrol', 'Visual: Lampu indikator menyala normal.\nSuhu: Suhu dalam panel tidak melebihi batas.'],
  ]);
  wsB['!cols'] = [{ wch: 15 }, { wch: 28 }, { wch: 60 }];
  XLSX.utils.book_append_sheet(wb, wsB, 'Format B - Ringkas Multi-Mesin');

  XLSX.writeFile(wb, 'Format_Import_Indikator_Komponen.xlsx');
};

const parseIndicatorCell = (cellText) => {
  const lines = String(cellText).split(/\n|\r\n/).map(l => l.trim()).filter(l => l);
  const result = [];
  for (const line of lines) {
    const colonIdx = line.indexOf(':');
    if (colonIdx === -1) continue;
    const name = line.substring(0, colonIdx).trim();
    const description = line.substring(colonIdx + 1).trim();
    if (name && description) result.push({ name, description });
  }
  return result;
};

const parseCompactFile = (machineCodeColIdx = -1) => {
  if (!compactRawRows.value.length) return;
  if (machineCodeColIdx === -1 && !excelMachineCode.value.trim()) return;
  const rows = compactRawRows.value;
  const headers = rows[0].map(h => String(h).toLowerCase().trim());
  const componentNameIdx = headers.findIndex(h => h.includes('komponen') || h.includes('component'));
  // find the column with the most colon-separated content (skip machine/component cols)
  let textColIdx = -1;
  let maxColons = 0;
  const skipCols = new Set([componentNameIdx, machineCodeColIdx].filter(i => i !== -1));
  for (let c = 0; c < headers.length; c++) {
    if (skipCols.has(c)) continue;
    let colons = 0;
    for (let r = 1; r < Math.min(rows.length, 6); r++) {
      colons += (String(rows[r][c] ?? '')).split(':').length - 1;
    }
    if (colons > maxColons) { maxColons = colons; textColIdx = c; }
  }
  if (textColIdx === -1) textColIdx = componentNameIdx === 0 ? 1 : 0;

  const items = [];
  for (let i = 1; i < rows.length; i++) {
    const row = rows[i];
    const machineCode = machineCodeColIdx !== -1
      ? String(row[machineCodeColIdx] ?? '').trim()
      : excelMachineCode.value.trim();
    const componentName = String(row[componentNameIdx] ?? '').trim();
    const cellText = String(row[textColIdx] ?? '').trim();
    if (!machineCode || !componentName || !cellText) continue;
    const indicators = parseIndicatorCell(cellText);
    for (const iv of indicators) {
      items.push({ machine_code: machineCode, component_name: componentName, name: iv.name, description: iv.description });
    }
  }
  preview.value = items;
  if (!items.length) showAlert('warning', 'Tidak ada data', 'Tidak ada indikator yang berhasil diparsing dari file.');
};

const handleFile = async (e) => {
  const f = e.target.files?.[0];
  if (!f) return;
  file.value = f;
  preview.value = [];
  detectedFormat.value = '';
  compactRawRows.value = [];

  const XLSX = await loadSheetJS();
  const reader = new FileReader();
  reader.onload = (event) => {
    try {
      const data = new Uint8Array(event.target.result);
      const workbook = XLSX.read(data, { type: 'array' });
      const sheet = workbook.Sheets[workbook.SheetNames[0]];
      const rows = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '' });

      if (rows.length < 2) {
        showAlert('warning', 'File Kosong', 'File Excel tidak memiliki data.');
        return;
      }

      const headers = rows[0].map(h => String(h).toLowerCase().trim());
      const machineCodeIdx = headers.findIndex(h => (h.includes('kode') && h.includes('mesin')) || h === 'machine' || h === 'kode mesin');
      const componentNameIdx = headers.findIndex(h => h.includes('komponen') || h.includes('component'));
      const indicatorNameIdx = headers.findIndex(h => h.includes('indikator') && (h.includes('nama') || h.includes('name')));
      const descriptionIdx = headers.findIndex(h => h.includes('deskripsi') || h.includes('description'));

      // Format A (Standar): Kode Mesin + Nama Komponen + Nama Indikator
      if (machineCodeIdx !== -1 && componentNameIdx !== -1 && indicatorNameIdx !== -1) {
        detectedFormat.value = 'standard';
        const items = [];
        for (let i = 1; i < rows.length; i++) {
          const row = rows[i];
          const machineCode = String(row[machineCodeIdx] ?? '').trim();
          const componentName = String(row[componentNameIdx] ?? '').trim();
          const name = String(row[indicatorNameIdx] ?? '').trim();
          const description = descriptionIdx !== -1 ? String(row[descriptionIdx] ?? '').trim() : '';
          if (!machineCode || !componentName || !name) continue;
          items.push({ machine_code: machineCode, component_name: componentName, name, description });
        }
        preview.value = items;
      } else if (machineCodeIdx !== -1 && componentNameIdx !== -1) {
        // Format B (Ringkas multi-mesin): Kode Mesin + Nama Komponen + sel teks parameter
        detectedFormat.value = 'compact-with-machine';
        compactRawRows.value = rows;
        parseCompactFile(machineCodeIdx);
      } else if (componentNameIdx !== -1) {
        // Format C (Ringkas 1 mesin): Nama Komponen + sel teks parameter
        detectedFormat.value = 'compact';
        compactRawRows.value = rows;
        if (excelMachineCode.value.trim()) parseCompactFile();
      } else {
        showAlert('warning', 'Format Tidak Dikenali', 'Pastikan ada kolom "Kode Mesin" dan/atau "Nama Komponen".');
      }
    } catch (err) {
      console.error(err);
      preview.value = [];
      showAlert('error', 'Gagal Membaca File', 'Pastikan file adalah Excel yang valid.');
    }
  };
  reader.readAsArrayBuffer(f);
};

const groupByComponent = (items) => {
  const grouped = {};
  for (const item of items) {
    const key = `${item.machine_code}|${item.component_name}`;
    if (!grouped[key]) {
      grouped[key] = { machine_code: item.machine_code, component_name: item.component_name, indicators: [] };
    }
    grouped[key].indicators.push({ name: item.name, description: item.description });
  }
  return Object.values(grouped);
};

const submit = async () => {
  const items = preview.value;
  if (!items.length) return;
  importing.value = true;
  try {
    const grouped = groupByComponent(items);
    const res = await axios.post('/api/components/import-indicators', { items: grouped });
    showAlert('success', 'Import Berhasil', res.data.message || 'Indikator berhasil diimport.');
    emit('imported');
  } catch (e) {
    console.error(e);
    const errorMsg = e.response?.data?.message || e.response?.data?.error || e.message;
    showAlert('error', 'Gagal Import', errorMsg);
  } finally {
    importing.value = false;
  }
};
</script>

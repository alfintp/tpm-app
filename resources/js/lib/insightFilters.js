import { reactive, computed } from 'vue';

/**
 * Filter periode & kota BERSAMA untuk seluruh seksi di tab Laporan dan rekap.
 * Mengubah filter di satu seksi langsung mengubah seksi lain, karena semuanya
 * membaca state yang sama.
 *
 *   month : 'YYYY-MM'         bulan yang dipilih (default bulan ini)
 *   week  : 'YYYY-MM-DD' | '' tanggal Senin dari minggu terpilih; '' = sebulan penuh
 *   kota  : 'both' | 'sby' | 'pasuruan'
 */

const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const pad = (n) => String(n).padStart(2, '0');
const ymOf = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
const isoOf = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parseIso = (s) => {
  const [y, m, d] = s.split('-').map(Number);
  return new Date(y, m - 1, d);
};
const parseYm = (s) => {
  const [y, m] = s.split('-').map(Number);
  return new Date(y, m - 1, 1);
};
const addDays = (d, n) => {
  const x = new Date(d);
  x.setDate(x.getDate() + n);
  return x;
};

/** Senin pada atau sebelum tanggal d (minggu Senin–Minggu). */
export const mondayOf = (d) => {
  const x = new Date(d.getFullYear(), d.getMonth(), d.getDate());
  return addDays(x, -((x.getDay() + 6) % 7));
};

export const filters = reactive({
  month: ymOf(new Date()),
  week: '',
  kota: 'both',
});

/** Ganti bulan dan reset pilihan minggu (minggu lama tidak lagi relevan). */
export const setMonth = (ym) => {
  filters.month = ym;
  filters.week = '';
};

/** Kunci perubahan filter; dipakai seksi untuk memuat ulang saat berubah. */
export const periodKey = computed(() => `${filters.month}|${filters.week}|${filters.kota}`);

/** Parameter API yang seragam untuk semua endpoint ringkasan. */
export const periodParams = () => ({
  period: filters.week ? 'week' : 'month',
  date: filters.week || `${filters.month}-01`,
  kota: filters.kota,
});

/** Rentang tanggal minggu terpilih (Senin–Minggu) untuk filter lokal; null = sebulan penuh. */
export const dateRange = () => {
  if (!filters.week) return null;
  const start = parseIso(filters.week);
  return { start: isoOf(start), end: isoOf(addDays(start, 6)) };
};

/** 12 bulan terakhir, terbaru dulu. */
export const monthOptions = () => {
  const now = new Date();
  return Array.from({ length: 12 }, (_, i) => {
    const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
    return { value: ymOf(d), label: d.toLocaleString('id-ID', { month: 'long', year: 'numeric' }) };
  });
};

/** Minggu-minggu yang beririsan dengan bulan itu, label hanya memuat tanggal di dalam bulan. */
export const weekOptions = (ym) => {
  const first = parseYm(ym);
  const last = new Date(first.getFullYear(), first.getMonth() + 1, 0);
  const out = [];
  for (let d = mondayOf(first); d <= last; d = addDays(d, 7)) {
    const end = addDays(d, 5); // Senin–Sabtu = hari kerja
    const from = d < first ? first : d;
    const to = end > last ? last : end;
    out.push({
      value: isoOf(d),
      label: from.getMonth() === to.getMonth()
        ? `${from.getDate()}–${to.getDate()} ${MONTHS_SHORT[to.getMonth()]}`
        : `${from.getDate()} ${MONTHS_SHORT[from.getMonth()]} – ${to.getDate()} ${MONTHS_SHORT[to.getMonth()]}`,
    });
  }
  return out;
};

/** Teks ringkas periode aktif, untuk judul atau keterangan. */
export const periodText = () => {
  const m = parseYm(filters.month).toLocaleString('id-ID', { month: 'long', year: 'numeric' });
  if (!filters.week) return `Sebulan penuh · ${m}`;
  const r = dateRange();
  const s = parseIso(r.start);
  const e = parseIso(r.end);
  const label = s.getMonth() === e.getMonth()
    ? `${s.getDate()}–${e.getDate()} ${MONTHS_SHORT[e.getMonth()]} ${e.getFullYear()}`
    : `${s.getDate()} ${MONTHS_SHORT[s.getMonth()]} – ${e.getDate()} ${MONTHS_SHORT[e.getMonth()]} ${e.getFullYear()}`;
  return `Minggu ${label}`;
};

/** Apakah tanggal (YYYY-MM-DD atau ISO) jatuh dalam rentang minggu terpilih. */
export const inWeek = (value, range) => {
  if (!range) return true;
  const d = String(value ?? '').slice(0, 10);
  return d >= range.start && d <= range.end;
};

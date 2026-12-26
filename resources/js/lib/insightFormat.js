import { ref } from 'vue';

/**
 * Warna grafik dashboard.
 * Status jadwal memakai palet status tetap (hijau/oranye/merah, masing-masing minimal 3:1
 * terhadap putih) dan SELALU dipasangkan dengan label teks; dua seri kategorikal (laporan vs keputusan) memakai slot 1–2
 * palet referensi yang sudah divalidasi (CVD ΔE 24.7).
 */
export const COLORS = {
  onTime: '#15803d',
  late: '#ea580c',
  missed: '#dc2626',
  upcoming: '#cbd5e1',
  seriesA: '#2a78d6',
  seriesB: '#eb6834',
  accent: '#A0522D',
  track: '#eceae5',
};

const nf = new Intl.NumberFormat('id-ID');
export const fmtInt = (n) => nf.format(Math.round(Number(n) || 0));

/** 72.5 → "72,5%"; null → "–" */
export const fmtPct = (v, digits = 0) =>
  v === null || v === undefined ? '–' : `${Number(v).toFixed(digits).replace('.', ',')}%`;

/** Menit → teks ringkas: "45 mnt", "3j 20m", "2h 4j". */
export const fmtMinutes = (m) => {
  if (m === null || m === undefined) return '–';
  const min = Math.round(Number(m));
  if (min < 60) return `${min} mnt`;
  if (min < 1440) {
    const h = Math.floor(min / 60);
    const r = min % 60;
    return r ? `${h}j ${r}m` : `${h}j`;
  }
  const d = Math.floor(min / 1440);
  const h = Math.floor((min % 1440) / 60);
  return h ? `${d}h ${h}j` : `${d}h`;
};

/** Total durasi untuk rekap: jam dengan satu desimal. */
export const fmtHours = (m) => `${(Number(m || 0) / 60).toFixed(1).replace('.', ',')} jam`;

const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** "2026-11-09" atau ISO → "9 Nov 2026" */
export const fmtDate = (value) => {
  if (!value) return '–';
  const d = new Date(String(value).length === 10 ? `${value}T00:00:00` : value);
  if (Number.isNaN(d.getTime())) return '–';
  return `${d.getDate()} ${MONTHS_SHORT[d.getMonth()]} ${d.getFullYear()}`;
};

export const fmtDateTime = (value) => {
  if (!value) return '–';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '–';
  const hh = String(d.getHours()).padStart(2, '0');
  const mm = String(d.getMinutes()).padStart(2, '0');
  return `${fmtDate(value)}, ${hh}.${mm}`;
};

/** ISO → "3 jam lalu" / "2 hari lalu"; kosong → "Belum pernah". */
export const relTime = (iso) => {
  if (!iso) return 'Belum pernah';
  const diff = Date.now() - new Date(iso).getTime();
  if (Number.isNaN(diff)) return '–';
  const min = Math.floor(diff / 60000);
  if (min < 1) return 'Baru saja';
  if (min < 60) return `${min} mnt lalu`;
  const hr = Math.floor(min / 60);
  if (hr < 24) return `${hr} jam lalu`;
  const day = Math.floor(hr / 24);
  if (day < 30) return `${day} hari lalu`;
  return fmtDate(iso);
};

export const kotaLabel = (k) => ({ sby: 'Surabaya', pasuruan: 'Pasuruan', both: 'Semua kota' }[k] ?? k ?? '–');

/** Batas atas sumbu yang "bulat": 7 → 10, 37 → 40, 120 → 150. */
export const niceMax = (value) => {
  const v = Math.max(1, Number(value) || 1);
  const pow = 10 ** Math.floor(Math.log10(v));
  const n = v / pow;
  const step = n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10;
  return step * pow;
};

/** Selisih dua angka sebagai teks bertanda; null bila tidak ada pembanding. */
export const delta = (current, previous) => {
  if (previous === null || previous === undefined) return null;
  const diff = Number(current) - Number(previous);
  return { diff, text: diff === 0 ? 'sama' : `${diff > 0 ? '+' : '−'}${fmtInt(Math.abs(diff))}`, dir: Math.sign(diff) };
};

/**
 * Tooltip untuk grafik berbasis elemen HTML. Posisi dihitung dari kotak elemen yang di-hover
 * relatif terhadap kontainer grafik, dan dijepit agar tidak keluar dari kontainer.
 * Bagian dari "enhance, never gate": semua nilai juga tersedia di tabel.
 */
export function useChartTip() {
  const root = ref(null);
  const tip = ref(null);

  const show = (event, payload) => {
    const box = root.value?.getBoundingClientRect();
    const el = event?.currentTarget?.getBoundingClientRect?.();
    if (!box || !el) return;
    const half = 100;
    const x = Math.min(Math.max(el.left - box.left + el.width / 2, half), Math.max(box.width - half, half));
    tip.value = { ...payload, x, y: el.top - box.top };
  };
  const hide = () => { tip.value = null; };

  return { root, tip, show, hide };
}

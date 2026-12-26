import { router } from '@inertiajs/vue3';

/**
 * Pulihkan keadaan halaman saat pengguna menekan tombol Kembali (atau Maju).
 *
 * - Posisi scroll: yang di-scroll adalah wadah di App.vue, bukan window, jadi tidak dipulihkan
 *   oleh peramban maupun Inertia. Posisi disimpan per URL lalu dipulihkan bila kedatangan halaman
 *   berasal dari Kembali/Maju. Kunjungan biasa (klik menu, klik mesin) selalu mulai dari atas.
 * - Keadaan layar (tab, filter, halaman tabel): disimpan di sessionStorage saat halaman ditinggalkan
 *   dan hanya dibaca bila kedatangan berasal dari Kembali/Maju.
 */

const POP_WINDOW_MS = 5000;
const RESTORE_TIMEOUT_MS = 2500;

let lastPop = 0;
let getEl = () => null;
let currentKey = '';
let cancelRestore = null;
const positions = new Map();

const remember = () => {
  const el = getEl();
  if (el && currentKey) positions.set(currentKey, el.scrollTop);
};

if (typeof window !== 'undefined') {
  // Didaftarkan saat modul dimuat, jadi berjalan sebelum Inertia mengganti halaman:
  // posisi yang terbaca masih milik halaman yang ditinggalkan.
  window.addEventListener('popstate', () => {
    remember();
    lastPop = Date.now();
  });
}

export const isBackNavigation = () => Date.now() - lastPop < POP_WINDOW_MS;

// Konten sering dimuat setelah halaman tampil, jadi coba lagi sampai cukup tinggi atau waktu habis.
// Berhenti bila pengguna mulai menggulir sendiri.
const restoreScroll = (top) => {
  cancelRestore?.();
  let stopped = false;
  const stop = () => { stopped = true; cancelRestore = null; };
  cancelRestore = stop;
  const el0 = getEl();
  el0?.addEventListener('wheel', stop, { once: true, passive: true });
  el0?.addEventListener('touchstart', stop, { once: true, passive: true });
  const start = performance.now();
  const tick = () => {
    const el = getEl();
    if (stopped || !el) return;
    el.scrollTop = top;
    if (Math.abs(el.scrollTop - top) <= 2 || performance.now() - start > RESTORE_TIMEOUT_MS) {
      stop();
      return;
    }
    requestAnimationFrame(tick);
  };
  requestAnimationFrame(tick);
};

/** Dipanggil sekali dari layout (App.vue) setelah wadah scroll tersedia. */
export const initScrollRestore = (elGetter) => {
  getEl = elGetter;
  currentKey = `${window.location.pathname}${window.location.search}`;

  router.on('before', remember);
  router.on('navigate', (event) => {
    const key = event.detail.page.url;
    if (key === currentKey) return;
    currentKey = key;
    if (isBackNavigation() && positions.has(key)) restoreScroll(positions.get(key));
    else {
      cancelRestore?.();
      const el = getEl();
      if (el) el.scrollTop = 0;
    }
  });
};

const KEY_PREFIX = 'tpm-ui:';

export const saveState = (name, state) => {
  try { sessionStorage.setItem(KEY_PREFIX + name, JSON.stringify(state)); } catch { /* penyimpanan penuh atau dimatikan: abaikan */ }
};

/** Keadaan tersimpan, hanya bila halaman ini dibuka lewat Kembali/Maju; selain itu null. */
export const takeState = (name) => {
  if (!isBackNavigation()) return null;
  try {
    const raw = sessionStorage.getItem(KEY_PREFIX + name);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
};

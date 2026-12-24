# Pola UI TPM App

Acuan singkat sebelum membuat atau mengubah halaman. Pengguna terbanyak memakai ponsel dan tablet, sebagian laptop. Gaya: datar, padat, warna cokelat dan krem merek. Semua yang ada di sini sudah dipakai di halaman yang ada, jadi tinggal ikuti.

## Kerangka halaman

- Pembungkus halaman hanya satu, di `App.vue` (`max-w-7xl`, padding `px-4 md:px-6`). Jangan membuat pembungkus sendiri di view.
- Isi view langsung berupa `<div class="space-y-4">`. Urutan: `PageHeader`, baris `StatTile` bila perlu, filter, lalu `DataTable` atau panel.
- Setiap data punya tiga keadaan: kosong (sebut sebabnya dan langkah berikutnya), memuat (teks, bukan spinner kosong), gagal (apa yang gagal dan apa yang dilakukan).

## Komponen

| Kebutuhan | Pakai | Catatan |
|---|---|---|
| Judul halaman dan tombol aksi utama | `PageHeader` | Tanpa subjudul. |
| Angka ringkasan | `StatTile` | `compact` untuk baris rapat. Angka harus data nyata. |
| Tab di dalam halaman | `SegmentTabs` | Model dari Dashboard. Filter jangan di baris tab. |
| Tabel | `DataTable` | `mobile-cards` agar jadi kartu di ponsel, `dense` untuk baris rapat, kolom `cardFull` / `cardNoLabel` mengatur kartu, slot `cell-<key>` dan `actions`. |
| Dialog | `ModalShell` | Ukuran `sm md lg xl full`, `as-form` untuk form. Di ponsel jadi bottom sheet. Pasang dengan `v-if`. |
| Isian form dengan label dan error | `FormField` | Lihat bagian Form. |
| Kolom cari | `SearchInput` | Sudah punya tombol hapus. |
| Isian lain yang perlu tombol hapus | `ClearableField` | `show` harus Boolean (`!!nilai`). |
| Menu aksi per baris | `ActionMenu`, `RowAction` | |
| Cari menu dari header | `MenuSearch` | Sudah terpasang di `App.vue`. |

## Kelas dari `resources/css/app.css`

- Tombol: `.btn` plus `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.btn-success`, `.btn-ghost`, `.btn-icon`, `.btn-sm`, `.btn-icon-sm`, `.btn-icon-danger`. Tinggi 40 px, 44 px di layar sentuh.
- Isian: `.field`, `.field-label`, `.field-hint`.
- Wadah: `.panel`. Lencana: `.badge` plus `-green -amber -red -blue -slate`.
- Item menu: `.menu-item`.

## Form

1. Setiap isian dibungkus `FormField` (`id`, `label`, `required`, `hint`, `error`). Label otomatis terhubung ke input, tanda wajib punya teks untuk pembaca layar, error muncul di bawah isian dengan `role="alert"`.
2. Isian memakai slot: `:id="f.id"`, `:aria-describedby="f.describedby"`, `:aria-invalid="f.invalid"`, dan `:class="f.invalid ? 'border-red-700' : ''"`.
3. Error per field dikelola `useFormErrors()` (`composables/useFormErrors.js`):
   - Validasi di klien: isi `errors.nama_field = 'Pesan'` lalu `return`.
   - Respons 422 Laravel: `if (!setFromResponse(e)) showAlert(...)`. Kalau ada pesan per field, tampil di bawah isian. Kalau bukan 422, tetap `showAlert`.
   - Hapus error saat pengguna mulai mengetik: `@input="clear('field')"`.
4. Contoh lengkap: `components/StockForm.vue`. Form lain (`UserModals`, `MachineCreateModal`, `MachineEditModal`, `ComponentForm`) belum dipindah. Pindahkan satu per satu saat file itu disentuh.

## Aturan visual

- Warna: isian dan cincin pakai tingkat 700, teks di atas latar 50 pakai 800, batas non-teks minimal `slate-500`, teks sekunder minimal `slate-600`. Teks `slate-400` gagal kontras.
- Teks minimal 12 px (`text-xs`). Jangan `text-[9px]` sampai `text-[11px]`.
- Radius maksimal `rounded-lg`. Bayangan besar hanya untuk modal dan menu mengambang (`shadow-lg`).
- Area sentuh minimal 44 px di layar sentuh (`pointer-coarse:min-h-11`), jarak antar tombol cukup.
- Jangan pakai: huruf kapital dengan tracking lebar, em dash, warna indigo, emoji, titik status dekoratif, animasi berulang.
- Tombol ikon wajib punya `aria-label`, ikonnya `aria-hidden="true"`.
- Gambar dari `public/images` di Vue ditulis `:src="'/images/...'"`. Atribut `src` statis merusak build Vite.

## shadcn-vue

- Yang masih dipakai kode aplikasi: `Spinner`, sidebar, dan primitif tabel.
- Jangan pakai `Button`, `Input`, `Card`, `Dialog`, `Select`, `Badge` dari shadcn. Gantinya `.btn`, `.field`, `.panel`, `ModalShell`, `.badge`.
- Folder shadcn lain di `resources/views/components/ui/` (button, card, input, dan seterusnya) dibiarkan ada, tetapi tidak dipakai untuk fitur baru.

## Sebelum menyerahkan halaman baru

- Buka di lebar 390, 820, dan 1366 px: tidak ada scroll horizontal, tombol bisa ditekan jempol, modal tertutup dengan Escape.
- Cek keyboard: Tab berurutan, fokus terlihat.
- Jalankan `npx vite build` (atau `npm run build`) dan pastikan lolos.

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

## Arti warna status di halaman Laporan

Hijau hanya berarti "sudah terisi atau selesai". Jangan pakai hijau untuk "bisa diisi".

- Jingga (`orange`): jadwal terbuka, bisa diisi sekarang. Jingga tua: terbuka tapi sudah terlambat. Jingga juga untuk jadwal yang dibuka manual.
- Biru: laporan diminta revisi (menunggu pelapor).
- Merah: terkunci karena terlambat, atau batas revisi terlewat.
- Abu-abu: terkunci karena belum waktunya.

## Alur laporan (aturan produk)

- Laporan terjadwal diisi sekali, semua komponen wajib terisi (OK atau Tidak OK). Laporan di luar jadwal boleh sebagian.
- Approver tidak menolak laporan, tetapi meminta revisi dengan catatan wajib. Penanda komponen hanya petunjuk. Pelapor bisa mengubah semua komponen. Batas revisi akhir bulan jadwal.
- Pengajuan buka kunci berlaku per jadwal dan kedaluwarsa otomatis di akhir bulan jadwal.
- Draf isian laporan disimpan di `localStorage` per akun, mesin, dan jadwal (tidak lintas perangkat).
- Hanya ada satu alur approval ("Alur TPM", disimpan sebagai grup `default`). Tidak ada alur per role pelapor. Setiap laporan menyimpan snapshot alurnya (`approval_flow_snapshot`), jadi mengubah alur tidak mengubah laporan yang sedang berjalan. Fitur baru di luar TPM nanti punya alurnya sendiri.

## Daftar dan pagination

- `DataTable` dengan `paginate` menjaga tinggi tabel (komponen `StableHeight`) supaya posisi pagination tidak naik turun antar halaman.
- Setiap `DataTable` memakai kunci baris yang unik. Bila `id` bisa berulang (satu mesin punya banyak pengajuan), isi `row-key` dengan kolom unik, misalnya `unlock_request_id` atau `record_id`.

## Rekap dan grafik dashboard

- Satu ukuran untuk kepatuhan: jadwal yang jatuh tempo, dengan tiga status saja (tepat waktu hijau, terlambat oranye, belum diisi merah). Jadwal yang belum jatuh tempo hanya disebut dalam kalimat, tidak jadi status. Jangan menambah status "sebagian".
- Warna status ada di `COLORS` (`lib/insightFormat.js`), masing-masing minimal 3:1 terhadap putih. Warna selalu dipasangkan dengan label teks. Teks di dalam batang berwarna hanya bila kontrasnya lolos, kalau tidak angka ditaruh di legenda atau kartu.
- Approval di rekap mengenal: disetujui penuh, menunggu per role, perlu revisi, revisi lewat batas. "Ditolak" hanya muncul untuk data lama.
- Grafik per bulan memakai rentang "Dari bulan" dan "Sampai bulan" (maksimal 12 bulan), selalu ada tabel angka di bawahnya, dan boleh digeser ke samping di layar sempit tanpa menggeser halaman.
- Rekap dan dashboard berbagi satu filter periode (`lib/insightFilters.js`). Rekap memakai `InsightFilterBar` yang sama.

## Tombol Kembali

- `lib/backRestore.js` memulihkan posisi scroll (wadah scroll ada di `App.vue`, bukan window) dan keadaan layar saat pengguna kembali dari halaman lain. Kunjungan biasa selalu mulai dari atas dan dari keadaan awal.
- Halaman yang ingin keadaannya ikut pulih: panggil `takeState('nama')` saat setup untuk nilai awal ref (tab, filter, halaman tabel), dan `saveState('nama', {...})` di `onBeforeUnmount`. Dashboard dan panel laporannya sudah memakai ini.
- Data yang dimuat lewat axios sebaiknya disimpan di variabel modul agar daftar langsung tampil saat kembali, lalu disegarkan di latar belakang (lihat `dataCache` di `Dashboard.vue`).

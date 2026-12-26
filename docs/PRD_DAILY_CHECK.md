# PRD Daily Check: Pengecekan Harian Mesin Sebelum Operasi

Status: **draft hasil diskusi, belum dieksekusi.** Dokumen ini jadi acuan saat implementasi. Bagian yang belum pasti ada di "Asumsi dan pertanyaan terbuka" di akhir.

## Konteks

TPM yang ada sekarang berbasis jadwal: sistem membuat `ScheduleOccurrence`, teknisi melapor per komponen dengan penilaian, lalu laporan melewati alur approval (`ApprovalFlowStep` per `reporter_role`).

Daily Check adalah fitur yang berbeda, bukan varian TPM:

| | TPM | Daily Check |
|---|---|---|
| Waktu | Terjadwal (due date dari generator) | Setiap shift, sebelum mesin dijalankan |
| Pemicu | Jadwal | Operator memilih sendiri mesin yang akan dipakai |
| Pelapor | Teknisi | Karu, produksi, atau operator |
| Isian | Komponen dan indikator TPM, ada penilaian | Daftar item cek sendiri, jawaban OK / Not OK + catatan |
| Terlambat / terlewat | Dihitung (late days, kepatuhan) | Tidak ada. Tidak ada jadwal, jadi tidak ada konsep terlewat |
| Approval | Alur bertingkat per role pelapor | Pelapor, QC, Protec (tetap) |
| Keluaran | Kondisi komponen, stok terpakai | Status mesin hari itu dan tindak lanjut Protec |

Karena tujuan, pelapor, penilaian, dan alurnya berbeda, **Daily Check dibuat sebagai modul terpisah**. Yang dipakai bersama hanya `Machine`, `User`, `Role`, notifikasi, dan log aktivitas.

## Tujuan

1. Operator mengisi checklist harian per mesin per shift dari tablet atau ponsel dengan cepat.
2. QC memeriksa setiap laporan dan menetapkan kondisi mesin: **Berjalan**, **Berjalan dengan catatan**, atau **Tidak jalan**.
3. Protec melihat semua laporan hari itu, dengan laporan bermasalah disorot, lalu menindaklanjuti dan memberi catatan.
4. Admin dan pengelola data bisa melihat rekap, termasuk item atau komponen yang paling sering bermasalah.

## Di luar cakupan (sengaja tidak dikerjakan)

- Jadwal Daily Check, status "belum lapor", atau penilaian terlambat. Belum ada info mesin mana yang jalan, jadi tidak bisa dinilai.
- Mengunci mesin saat status "Tidak jalan".
- Laporan dikembalikan ke operator untuk diperbaiki oleh QC. QC hanya menetapkan status.
- Pemakaian stok dari Daily Check. Pembaruan stok tetap dilakukan lewat TPM.
- Konfirmasi ulang QC setelah Protec selesai menindaklanjuti.
- Mode offline.

## Keputusan dari diskusi

| # | Keputusan |
|---|---|
| 1 | Isian item cek berbeda dari TPM, cara mengisinya sama (daftar item, jawab satu per satu). |
| 2 | Awalnya admin yang mengatur daftar item. Nanti ada user baru yang mengelola seluruh data, jadi pengelolaan item diatur lewat izin, bukan dikunci ke role admin. |
| 3 | Jawaban per item: OK / Not OK, plus catatan. Foto dan angka belum. |
| 4 | Pelapor memilih shift sendiri (Shift 1, 2, 3, masing-masing punya jam). Satu mesin hanya boleh dilaporkan **sekali per shift per tanggal**. Tanggal harus dipastikan benar. |
| 5 | Pelapor memilih mesin sendiri karena belum ada jadwal. |
| 6 | Tidak ada status "belum lapor". |
| 7 | QC wajib memeriksa **semua** laporan, termasuk yang semuanya OK. |
| 8 | Status QC: Berjalan, Berjalan dengan catatan, Tidak jalan. Mesin tidak dikunci. |
| 9 | Alur: Pelapor, QC, Protec. Alur ditampilkan di pengaturan alur approval. Tidak ada pengembalian ke operator. |
| 10 | Protec melihat semua laporan. Laporan "Berjalan dengan catatan" dan "Tidak jalan" disorot. |
| 11 | Protec umumnya hanya menyetujui. Bila ada catatan atau kerusakan, Protec mencatat tindakan perbaikan. Tanpa stok, tanpa konfirmasi ulang QC. |
| 12 | Satu halaman "Daily Check" dengan tab sendiri. Sidebar tidak boleh bertambah banyak. Submenu TPM bisa disembunyikan atau ditampilkan. |
| 13 | Izin role dipisah per modul. |
| 14 | Satu orang bisa berbeda perannya di tiap modul. Contoh: Karu menyetujui di TPM tetapi melapor di Daily Check. |
| 15 | Perlu rekap dan laporan komponen yang paling sering bermasalah, di halaman terpisah dulu (belum masuk Dashboard). |
| 16 | Notifikasi diinginkan. |
| 17 | Prioritas tampilan tablet dan ponsel. |

## Alur

```
Pelapor (Karu / produksi / operator)
  pilih mesin, tanggal (dari server), shift
  isi item: OK / Not OK + catatan
  kirim
        |
        v
QC  (wajib periksa semua laporan)
  tetapkan status: Berjalan | Berjalan dengan catatan | Tidak jalan
  catatan QC (disarankan wajib bila bukan "Berjalan")
        |
        v
Protec  (lihat semua, sorot yang bermasalah)
  laporan normal: setujui (bisa massal)
  laporan bermasalah: catat tindakan perbaikan + catatan, tandai selesai
```

Status laporan: `submitted` (menunggu QC), `qc_done` (menunggu Protec), `closed` (Protec selesai). Status QC dan hasil Protec disimpan terpisah supaya rekap tidak ambigu.

Satu mesin bisa punya sampai tiga laporan sehari (satu per shift). Tiap laporan berdiri sendiri.

## Model data

Semua tabel memakai UUID (`HasUuids`) seperti model lain. Semua perubahan lewat migration baru, tanpa menyentuh data yang ada.

### `daily_check_shifts`
| Kolom | Catatan |
|---|---|
| `id`, `name` | Shift 1, Shift 2, Shift 3 |
| `start_time`, `end_time` | Jam shift. Diatur admin |
| `crosses_midnight` | Boolean, true bila shift melewati tengah malam (umumnya Shift 3) |
| `sort_order`, `is_active` | |

Seed awal 3 shift dengan jam sementara. **Jam asli harus dikonfirmasi.**

### `daily_check_templates`
Daftar item cek yang bisa dipakai satu atau banyak mesin.
| Kolom | Catatan |
|---|---|
| `id`, `name`, `description`, `is_active` | |

`machines` mendapat kolom `daily_check_template_id` (nullable). Mesin tanpa template tidak muncul di pilihan pelapor.

### `daily_check_items`
| Kolom | Catatan |
|---|---|
| `id`, `template_id`, `sort_order`, `is_active` | |
| `label` | Contoh: "Oli cukup", "Guard terpasang" |
| `group_name` | Opsional, pengelompokan komponen atau area. Dipakai untuk rekap "komponen paling sering bermasalah" |

### `daily_check_reports`
| Kolom | Catatan |
|---|---|
| `id`, `machine_id`, `template_id`, `reporter_id` | |
| `report_date` | Tanggal shift. Diisi server, bukan input bebas |
| `shift_id` | |
| `status` | `submitted`, `qc_done`, `closed` |
| `not_ok_count` | Denormalisasi untuk filter dan sorot |
| `reporter_note` | Catatan umum, opsional |
| `qc_status` | `running`, `running_with_notes`, `not_running`, null sebelum QC |
| `qc_by`, `qc_at`, `qc_note` | |
| `protec_result` | `approved` atau `handled`, null sebelum Protec |
| `protec_by`, `protec_at`, `protec_action`, `protec_note` | `protec_action` = tindakan perbaikan |
| `created_at`, `updated_at` | |

Indeks unik: **`(machine_id, report_date, shift_id)`**. Ini yang menjamin satu mesin tidak bisa dilaporkan dua kali di shift yang sama. Tambah indeks untuk `(report_date, qc_status)`, `(status)`, dan `(machine_id, report_date)` agar rekap dan antrean cepat.

### `daily_check_report_items`
| Kolom | Catatan |
|---|---|
| `id`, `report_id`, `item_id` | |
| `label`, `group_name` | **Snapshot** dari item saat laporan dibuat, agar riwayat tidak berubah bila template diedit |
| `result` | `ok` atau `not_ok` |
| `note` | Wajib bila `not_ok` |

## Aturan bisnis

### Tanggal dan shift
- `report_date` ditentukan server (zona waktu aplikasi), tidak diketik pelapor. Zona waktu harus konsisten dengan perbaikan timezone sebelumnya.
- Pelapor memilih shift. Shift yang belum dimulai tidak bisa dipilih. Shift saat ini dipilih otomatis sebagai default.
- Shift yang melewati tengah malam: laporan setelah 00:00 tetap memakai tanggal **mulai shift**. Contoh: Shift 3 22:00 sampai 06:00, laporan 01:30 tercatat pada tanggal sebelumnya.
- Bila kombinasi mesin, tanggal, dan shift sudah ada, kirim ditolak dengan pesan yang menyebut siapa dan kapan sudah melapor. Validasi di server (indeks unik) dan di klien (cek sebelum isi form).

### Pengisian
- Semua item wajib dijawab sebelum kirim.
- `Not OK` mewajibkan catatan.
- Pelapor boleh mengubah laporannya selama QC belum menetapkan status. Setelah itu terkunci.

### QC
- Antrean QC: semua laporan `submitted`, urut terlama. Laporan dengan Not OK diberi sorotan.
- Mengisi `qc_status`. Catatan wajib untuk "Berjalan dengan catatan" dan "Tidak jalan". Usulan, bisa diubah.
- Mendukung keputusan massal untuk laporan yang semuanya OK, agar tidak memberatkan QC bila laporan banyak.

### Protec
- Melihat semua laporan, filter default: hari ini.
- Sorotan untuk `qc_status` = "Berjalan dengan catatan" dan "Tidak jalan".
- Laporan normal: setujui, dengan opsi massal.
- Laporan bermasalah: isi tindakan perbaikan dan catatan, lalu tandai selesai (`handled`).
- Tidak ada pemakaian stok dan tidak ada konfirmasi QC setelahnya.

## Izin dan role

Izin Daily Check dipisah dari izin TPM. `can_report` dan `can_approve` yang ada tetap hanya untuk TPM, dan labelnya di UI diperjelas jadi "Lapor TPM" dan "Approve TPM".

Izin baru ditambahkan ke `Role::DATA_PERMISSIONS` (sumber kebenaran tunggal, sudah punya `DataPermissionMatrix`), dengan prefiks `dailycheck.`:

| Izin | Fungsi |
|---|---|
| `dailycheck.view` | Melihat halaman Daily Check, riwayat, dan rekap |
| `dailycheck.report` | Mengisi laporan |
| `dailycheck.qc` | Menetapkan status QC |
| `dailycheck.protec` | Menyetujui dan menindaklanjuti |
| `dailycheck.manage` | Mengelola template, item, dan shift (untuk admin dan user pengelola data nanti) |

- `admin` otomatis memiliki semua izin, sesuai pola yang ada.
- Satu user tetap punya satu role. Karena izin per modul, Karu bisa punya `can_approve` (TPM) sekaligus `dailycheck.report`, tanpa perlu multi-role.
- Tab dan tombol di halaman hanya muncul sesuai izin. Server tetap memvalidasi izin di setiap endpoint.
- Menu "Pengaturan > Role" mendapat kelompok "Daily Check" pada matriks izin.

## Navigasi dan UI

### Sidebar
- Grup **TPM**: submenu yang ada sekarang (Dashboard, Mesin, Komponen, Laporan, Stok, dll) bisa diciutkan dengan satu tombol. Status buka atau tutup diingat per pengguna (localStorage). Pengguna yang hanya memakai Daily Check bisa menyembunyikannya.
- **Daily Check**: satu entri saja di sidebar. Semua submenunya ada sebagai tab di dalam halaman, supaya sidebar tidak bertambah panjang.
- Entri dan grup hanya tampil bila pengguna punya izin modul terkait.

### Halaman Daily Check (`/daily-check`)
Memakai `SegmentTabs` (pola Dashboard), filter tidak di baris tab. Tab tampil sesuai izin:

| Tab | Izin | Isi |
|---|---|---|
| Lapor | `report` | Pilih mesin, shift, isi checklist, kirim |
| Antrean QC | `qc` | Laporan menunggu QC |
| Tindak Lanjut | `protec` | Semua laporan, laporan bermasalah disorot |
| Riwayat | `view` | Semua laporan, filter tanggal, mesin, shift, status |
| Rekap | `view` | Statistik dan komponen paling sering bermasalah |
| Template | `manage` | Kelola template, item, dan penugasan ke mesin |

### Halaman Pengaturan Alur Approval (`Approval.vue`)
Dijadikan satu halaman dengan `SegmentTabs` **TPM | Daily Check**:
- Tab TPM: isi yang sekarang tidak berubah.
- Tab Daily Check: menampilkan alur tetap Pelapor, QC, Protec beserta role yang memegang tiap izin (diturunkan dari izin role, bisa dibaca saja di sini dengan tautan ke pengaturan role), serta pengaturan jam shift.

### Prioritas tablet dan ponsel
Ikuti `docs/UI_PATTERN.md`. Khusus form lapor:
- Satu item per kartu, tombol **OK** dan **Not OK** besar, lebar penuh, minimal 44 px, jarak cukup agar tidak salah tekan.
- Catatan muncul otomatis saat Not OK dipilih.
- Penghitung progres ("12 dari 20 item") dan tombol kirim yang menempel di bawah layar.
- Pemilihan mesin lewat `SearchInput` dengan daftar yang bisa difilter per kota. Mesin yang sudah dilaporkan di shift itu diberi tanda dan tidak bisa dipilih.
- Antrean QC dan Protec memakai `DataTable` dengan `mobile-cards`.
- Status memakai `.badge` (hijau Berjalan, kuning dengan catatan, merah Tidak jalan), tidak hanya warna: selalu ada teks.

## Rekap dan analisis

Halaman terpisah, belum masuk Dashboard.
- Ringkasan hari ini: jumlah laporan, jumlah per status QC, laporan menunggu QC, laporan menunggu Protec.
- Per mesin, per bulan: jumlah laporan, jumlah hari bermasalah, daftar status.
- **Item atau komponen paling sering bermasalah**: peringkat berdasarkan jumlah `not_ok` (agregasi `report_items` per `label` dan `group_name`), bisa difilter rentang tanggal, mesin, dan shift.
- Mesin paling sering "Tidak jalan" atau "dengan catatan".
- Data dimuat per bulan (lazy), sesuai pola optimasi yang sudah ada di Dashboard.

## Notifikasi

Model `AppNotification` yang ada berupa pengumuman umum (`title`, `body`, `is_active`) dengan tabel baca per user, belum bertarget user atau role. Perlu diperluas atau dibuat jalur notifikasi bertarget:

| Kejadian | Penerima |
|---|---|
| Laporan baru masuk | User dengan izin `dailycheck.qc` |
| QC menetapkan "Berjalan dengan catatan" atau "Tidak jalan" | User dengan izin `dailycheck.protec` |
| Protec menyelesaikan tindak lanjut | Pelapor dan QC yang bersangkutan (opsional) |

Notifikasi dikelompokkan agar 3 shift tidak membanjiri (mis. satu notifikasi per mesin per laporan, tanpa notifikasi untuk laporan yang semuanya OK dan QC "Berjalan").

## Endpoint (rencana, `routes/api.php`)

Semua di bawah `auth:sanctum`, izin dicek di controller.

| Method | Path | Fungsi |
|---|---|---|
| GET | `/daily-check/shifts` | Daftar shift (+ shift saat ini) |
| PUT | `/daily-check/shifts` | Ubah shift (`manage`) |
| GET/POST/PUT/DELETE | `/daily-check/templates` | Kelola template dan item (`manage`) |
| POST | `/daily-check/templates/import` | Impor item dari Excel (`manage`) |
| PUT | `/machines/{id}/daily-check-template` | Tugaskan template ke mesin (`manage`) |
| GET | `/daily-check/machines` | Mesin yang bisa dilapor + penanda sudah lapor di shift tertentu |
| GET | `/daily-check/reports` | Daftar laporan (filter tanggal, mesin, shift, status) |
| POST | `/daily-check/reports` | Kirim laporan (`report`) |
| GET | `/daily-check/reports/{id}` | Detail |
| PUT | `/daily-check/reports/{id}` | Ubah laporan sebelum QC (`report`, pemilik) |
| POST | `/daily-check/reports/{id}/qc` | Tetapkan status QC (`qc`) |
| POST | `/daily-check/reports/bulk-qc` | QC massal (`qc`) |
| POST | `/daily-check/reports/{id}/protec` | Setujui atau tindak lanjuti (`protec`) |
| POST | `/daily-check/reports/bulk-protec` | Setujui massal (`protec`) |
| GET | `/daily-check/recap` | Rekap dan peringkat item bermasalah |

## File yang akan dibuat atau diubah

Backend
- Migration baru: 5 tabel di atas, kolom `machines.daily_check_template_id`, izin `dailycheck.*` ke `roles`.
- Model: `DailyCheckShift`, `DailyCheckTemplate`, `DailyCheckItem`, `DailyCheckReport`, `DailyCheckReportItem`.
- Controller: `DailyCheckReportController`, `DailyCheckTemplateController`, `DailyCheckShiftController`, `DailyCheckRecapController`.
- `app/Models/Role.php` (tambah `DATA_PERMISSIONS`), `RoleController` (validasi), `NotificationController` (jalur bertarget), `ActivityLog` (catat kirim, QC, Protec).
- `routes/api.php`.

Frontend
- `resources/js/views/DailyCheck.vue` (tab), komponen `DailyCheck*` (form lapor, antrean QC, tindak lanjut, riwayat, rekap, template).
- `resources/js/router.js` (`/daily-check`), `App.vue` (grup sidebar dan tombol ciut TPM).
- `Approval.vue` (tab TPM | Daily Check), `DataPermissionMatrix.vue` (kelompok Daily Check).

## Tahapan implementasi

1. **Fondasi**: migration, model, izin role, shift. Matriks izin menampilkan Daily Check.
2. **Template**: kelola template dan item, penugasan ke mesin, impor Excel.
3. **Lapor**: form tablet dan ponsel, validasi tanggal, shift, dan duplikat.
4. **QC**: antrean, keputusan tunggal dan massal.
5. **Protec**: daftar semua laporan dengan sorotan, setujui, tindak lanjut.
6. **Navigasi**: sidebar (grup TPM bisa diciutkan, entri Daily Check), tab di `Approval.vue`.
7. **Rekap**: ringkasan, per mesin, peringkat item bermasalah.
8. **Notifikasi bertarget**.

Tiap tahap bisa dirilis sendiri. Tahap 1 sampai 5 sudah membentuk alur utuh.

## Deploy dan keamanan data

- Produksi di cPanel: hanya jalankan `php artisan migrate`. Jangan `migrate:fresh` atau perintah yang menghapus data.
- Data awal (3 shift, izin baru untuk role admin) diisi lewat migration atau seeder yang aman dijalankan ulang (idempotent), tidak menimpa data role yang sudah ada.
- Izin `dailycheck.*` tidak diberikan otomatis ke role selain admin. Admin mengatur sendiri lewat matriks role setelah deploy.

## Pengujian dan verifikasi

- Unit atau feature test (PHPUnit): indeks unik mesin + tanggal + shift, tanggal dari server, shift melewati tengah malam, validasi Not OK wajib catatan, perpindahan status `submitted` ke `qc_done` ke `closed`, pemeriksaan izin tiap endpoint, snapshot item tidak berubah saat template diedit.
- Rekap: peringkat item bermasalah sesuai data uji.
- UI di tablet dan ponsel: tidak menjalankan Playwright. Sediakan **prompt uji siap tempel untuk Claude web** (alur: lapor, QC, Protec, duplikat, izin per role, tampilan layar kecil).
- Build frontend (`npx vite build`) berhasil.

## Asumsi dan pertanyaan terbuka

Hal yang saya putuskan sementara. Mohon dikoreksi sebelum eksekusi:

1. **Jam shift** belum diketahui. Seed memakai jam sementara.
2. **Tanggal Shift 3 yang melewati tengah malam**: memakai tanggal mulai shift. Benar?
3. **Granularitas template**: satu template untuk banyak mesin sejenis (dipilih), atau per mesin saja? Mesin tidak punya kolom jenis, jadi penugasan manual lewat `daily_check_template_id`.
4. **Pembatasan pilihan shift**: sekarang boleh memilih shift mana pun yang sudah dimulai di hari itu. Apakah hanya shift berjalan yang boleh dipilih?
5. **Pelapor boleh edit** sebelum QC menetapkan status. Setuju?
6. **Catatan QC wajib** untuk "dengan catatan" dan "tidak jalan".
7. **Protec "menyetujui"** laporan normal: apakah wajib untuk menutup laporan, atau laporan normal otomatis tertutup setelah QC?
8. **Alur di pengaturan approval** hanya ditampilkan (peran diturunkan dari izin role), bukan urutan yang bisa diubah. Pemahaman saya dari "ditampilkan saja". Benar?
9. **Daftar mesin untuk pelapor**: semua mesin yang punya template, atau dibatasi per kota atau PIC pelapor?
10. **Hak lihat Riwayat dan Rekap** untuk Karu atau operator: hanya laporan miliknya, atau semua?

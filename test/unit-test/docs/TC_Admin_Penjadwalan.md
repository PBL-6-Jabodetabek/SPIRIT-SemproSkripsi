# Spesifikasi Test Case: Admin Penjadwalan Sidang & Seminar

- **Modul / Kategori Scrum:** Admin Penjadwalan Sidang (`controllers/admin/Penjadwalan.php`, `models/AdminPenjadwalanModel.php`)
- **Group Key (CLI Runner):** `admin-penjadwalan`
- **File Script Otomatis:** `test/unit-test/case/AdminPenjadwalanTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **10** | 2 | 6 | 2 | 7 | 3 |

---

## Daftar Skenario Pengujian

### `TC-ADM-JDW-001` — Akses modul Admin Penjadwalan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalan::__construct()` (`controllers/admin/Penjadwalan.php#L20-L24`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Instansiasi controller tanpa sesi login.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller Admin Penjadwalan dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-JDW-002` — Akses modul Admin Penjadwalan oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalan::__construct()` (`controllers/admin/Penjadwalan.php#L26-L30`)
- **Prasyarat (*Preconditions*):** Login sebagai `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `dosen` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `dosen`, instansiasi controller.
  2. Login sebagai `mahasiswa`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Dosen dan mahasiswa ditolak dengan HTTP `403` Forbidden.

### `TC-ADM-JDW-003` — Mengambil dropdown options: Tahun Akademik aktif, Master Lokasi, Dosen Penguji, dan Mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalanModel::getActiveTahunAkademik()`, `getLokasiOptions()`, `getDosenOptions()`, `getStudentOptions()`
- **Prasyarat (*Preconditions*):** Master `tahun_akademik`, `lokasi`, `dosen`, dan `tugas_akhir` + `mahasiswa` aktif tersedia.
- **Data Uji (*Test Data*):** Tabel seeder aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil keempat method helper dropdown pada `AdminPenjadwalanModel`.
  2. Verifikasi masing-masing mengembalikan data valid non-kosong.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data master valid untuk mengisi formulir penjadwalan.

### `TC-ADM-JDW-004` — Mengambil seluruh jadwal aktif (`getAll`) beserta data mahasiswa, tugas akhir, dan lokasi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalanModel::getAll()` (`models/AdminPenjadwalanModel.php#L57-L118`)
- **Prasyarat (*Preconditions*):** Minimal 1 jadwal aktif beserta relasinya ada di tabel `jadwal`.
- **Data Uji (*Test Data*):** `$search = null`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AdminPenjadwalanModel())->getAll()`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan relasi jadwal lengkap tanpa baris yang sudah di-soft delete.

### `TC-ADM-JDW-005` — Pencarian jadwal berdasarkan keyword judul atau nama mahasiswa
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminPenjadwalanModel::getAll()`
- **Prasyarat (*Preconditions*):** Data jadwal dengan judul/nama mahasiswa terindeks tersedia.
- **Data Uji (*Test Data*):** Keyword potongan nama mahasiswa atau judul tugas akhir.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getAll($keyword)` dengan keyword cocok dan keyword tidak cocok.
- **Hasil yang Diharapkan (*Expected Result*):** Menyaring daftar jadwal sesuai kata kunci pencarian.

### `TC-ADM-JDW-006` — Mengambil detail jadwal dengan ID non-UUID menghasilkan `null` / false
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminPenjadwalanModel::getById()` (`models/AdminPenjadwalanModel.php#L123-L127`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** ID `'not-a-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getById('not-a-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `null` jika ID bukan format UUID v4 valid.

### `TC-ADM-JDW-007` — `AdminPenjadwalan::store()` membuat jadwal sempro daring dengan 3 penguji, lokasi daring baru, dan `log_tugas_akhir`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Penjadwalan::store()`, `AdminPenjadwalanModel::createSchedule()` (`controllers/admin/Penjadwalan.php`, `models/AdminPenjadwalanModel.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; TA siap dijadwalkan (`seminar_proposal`) + 3 UUID dosen penguji berbeda + `tahun_akademik_id` aktif tersedia.
- **Data Uji (*Test Data*):** `tugas_akhir_id`, `tipe = 'sempro'`, `tanggal_sidang = '2026-11-25'`, `jam_mulai = '09:00'`, `jam_selesai = '10:30'`, `mode_pelaksanaan = 'daring'`, `lokasi_daring = 'https://zoom.us/j/123456'`, `penguji = [$d1, $d2, $d3]`.
- **Langkah Pengujian (*Test Steps*):**
  1. Isi `$_POST` dan panggil `store()`.
  2. Periksa tabel `lokasi`, `jadwal`, `penguji` (3 baris), dan `log_tugas_akhir`.
- **Hasil yang Diharapkan (*Expected Result*):** Lokasi daring baru terbuat, jadwal + 3 penguji tersimpan atomik, status TA menjadi `seminar_proposal`, log tercatat, dan redirect sukses.

### `TC-ADM-JDW-008` — `AdminPenjadwalan::store()` menolak duplikat jadwal aktif pada TA yang sama dan bentrok ruangan luring
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Penjadwalan::store()`, `AdminPenjadwalanModel::hasScheduleOverlap()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; jadwal `'sempro'` untuk TA1 pada ruangan luring `'1'` di jam `'09:00-10:30'` sudah aktif.
- **Data Uji (*Test Data*):**
  - Percobaan 1: Jadwal `'sempro'` kedua untuk TA1 yang sama.
  - Percobaan 2: Jadwal `'sempro'` untuk TA2 pada ruangan luring `'1'` dengan jam bertabrakan `'09:30-11:00'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` untuk duplikat TA+tipe -> cek flash error.
  2. Jalankan `store()` untuk bentrok ruangan luring -> cek flash error bentrok ruangan.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua percobaan ditolak dengan flash error dan tidak menambah baris baru pada `jadwal`.

### `TC-ADM-JDW-009` — `AdminPenjadwalan::update()` memperbarui tanggal, jam, tipe sidang skripsi, dan menolak penguji kembar
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Penjadwalan::update()`, `AdminPenjadwalanModel::updateSchedule()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; jadwal aktif ada di database.
- **Data Uji (*Test Data*):**
  - Input penguji kembar `[$d1, $d1]` (ditolak)
  - Input valid: `tipe = 'skripsi'`, `tanggal_sidang = '2026-12-01'`, `jam_mulai = '13:00'`, `jam_selesai = '14:30'`, 2 penguji berbeda.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji `update($jadwalId)` dengan penguji kembar -> flash error.
  2. Uji `update($jadwalId)` dengan payload valid `'skripsi'` -> verifikasi `jadwal` dan `penguji` diperbarui.
- **Hasil yang Diharapkan (*Expected Result*):** Penguji kembar ditolak; update valid mengubah detail jadwal, status TA (`sidang_skripsi`), dan daftar penguji.

### `TC-ADM-JDW-010` — `AdminPenjadwalan::delete()` melakukan soft-delete jadwal dan menangani ID tidak valid/tidak ditemukan
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Penjadwalan::delete()`, `AdminPenjadwalanModel::deleteSchedule()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; jadwal aktif tersedia.
- **Data Uji (*Test Data*):** ID non-UUID `'bad-id'` dan UUID jadwal aktif valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `delete('bad-id')` -> cek flash error.
  2. Panggil `delete($jadwalId)` -> verifikasi `deleted_at` terisi pada `jadwal` dan `penguji`.
- **Hasil yang Diharapkan (*Expected Result*):** ID invalid ditolak aman; jadwal valid beserta penguji terkait ter-soft delete dan redirect dengan flash `success`.

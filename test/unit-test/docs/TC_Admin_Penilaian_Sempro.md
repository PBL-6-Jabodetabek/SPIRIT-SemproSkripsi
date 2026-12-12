# Spesifikasi Test Case: Admin Penilaian Sempro

- **Modul / Kategori Scrum:** Admin Penilaian Sempro (`controllers/admin/PenilaianSempro.php`, `models/AdminPenilaianSemproModel.php`)
- **Group Key (CLI Runner):** `admin-penilaian-sempro`
- **File Script Otomatis:** `test/unit-test/case/AdminPenilaianSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 1 | 4 | 1 | 1 | 6 | 1 |

---

## Daftar Skenario Pengujian

### `TC-ADM-PNS-001` — RBAC Admin Penilaian Sempro
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenilaianSemproController::__construct()`, `index()`
- **Prasyarat (*Preconditions*):** Sesi kosong, login `dosen`/`mahasiswa`, dan login `admin`.
- **Data Uji (*Test Data*):** Sesi tamu, akun `dosen`, akun `mahasiswa`, akun `admin`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi `AdminPenilaianSemproController` tanpa sesi login.
  2. Login sebagai `dosen` dan `mahasiswa`, instansiasi controller.
  3. Login sebagai `admin`, jalankan `AdminPenilaianSemproController::index()`.
- **Hasil yang Diharapkan (*Expected Result*):** Tamu redirect `/login`; non-admin HTTP `403`; admin merender halaman indeks penilaian sempro HTTP `200`.

### `TC-ADM-PNS-002` — Guard UUID tidak valid pada `detail`/`edit`/`update`/`delete` dan validasi `jadwal_id` pada `store()`
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminPenilaianSemproController::detail()`, `edit()`, `update()`, `delete()`, `store()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `id = 'invalid-uuid'`, `$_POST['jadwal_id'] = 'bukan-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `detail()`, `edit()`, `update()`, `delete()` dengan `'invalid-uuid'`.
  2. Panggil `store()` dengan `jadwal_id` tidak valid.
- **Hasil yang Diharapkan (*Expected Result*):** `detail`/`edit`/`update`/`delete` mengembalikan HTTP `404`; `store()` menyetel flash `error` dan redirect `/admin/sempro/penilaian/create`.

### `TC-ADM-PNS-003` — Ringkasan daftar, filter pencarian/status, dan opsi jadwal creatable
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenilaianSemproModel::getSummaryAndList()`, `getCreatableScheduleOptions()`, `AdminPenilaianSemproController::index()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; terdapat jadwal sempro aktif dengan ketua penguji dan komponen rubrik.
- **Data Uji (*Test Data*):** Filter `q = 'Monitoring'`, `status = 'belum'`, `status = 'selesai'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getSummaryAndList()` tanpa filter serta dengan filter `q` dan `status`.
  2. Panggil `getCreatableScheduleOptions()` dan `index()`.
- **Hasil yang Diharapkan (*Expected Result*):** Summary menghitung `total = 1`, `belum = 1`; filter bekerja akurat; `index()` merender HTTP `200`.

### `TC-ADM-PNS-004` — Simpan penilaian mode `draft` menyimpan skor parsial & catatan revisi tanpa menutup jadwal
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenilaianSemproController::store()`, `AdminPenilaianSemproModel::saveAssessment()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; jadwal sempro aktif dan rubrik memiliki 2 komponen skala `1–5` (`max_nilai = 5`, `bobot = 0.5` -> bobot efektif `50`).
- **Data Uji (*Test Data*):** `mode = 'draft'`, komponen 1 = `'4'`, komponen 2 = `''`, catatan revisi terisi.
- **Langkah Pengujian (*Test Steps*):**
  1. Kirim `store()` dengan payload mode `draft`.
  2. Periksa `getDetailByJadwalId($jadwalId)` dan status jadwal.
- **Hasil yang Diharapkan (*Expected Result*):** Redirect ke detail penilaian dengan flash sukses draft; `assessment_key = 'draft'`, `is_closed = false`, jadwal tetap aktif (`status = true`).

### `TC-ADM-PNS-005` — Validasi batas nilai `1–5 × bobot`, kelengkapan komponen, dan finalisasi status `Diterima`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenilaianSemproController::store()`, `AdminPenilaianSemproModel::saveAssessment()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; `min_sempro = 400`, 2 komponen masing-masing `max_nilai = 5`, `bobot = 0.5`.
- **Data Uji (*Test Data*):** Skor over-limit (`'6'`), komponen kosong (`''`), dan skor lengkap (`4 × 50 + 4 × 50 = 400`).
- **Langkah Pengujian (*Test Steps*):**
  1. Uji `store()` mode `final` dengan skor `'6'` -> cek penolakan.
  2. Uji `store()` mode `final` dengan komponen kosong -> cek penolakan.
  3. Uji `store()` mode `final` dengan skor `'4'` dan `'4'` -> cek status TA dan jadwal.
- **Hasil yang Diharapkan (*Expected Result*):** Skor melebihi `max_nilai = 5` atau kosong ditolak; skor akhir `400 >= 400` mengubah status TA ke `revisi_proposal`, menutup jadwal (`status = false`), dan mencatat hasil `Diterima`.

### `TC-ADM-PNS-006` — `update()` memperbarui nilai final ke `Tidak Diterima`, mendukung reopen `final -> draft`, dan memblokir jika sudah tahap skripsi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenilaianSemproController::update()`, `AdminPenilaianSemproModel::saveAssessment()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; jadwal telah difinalisasi sebelumnya (`bimbingan_sebelum = 3`).
- **Data Uji (*Test Data*):** Mode `draft` (reopen sesi ke draft), mode `final` skor `3 × 50 + 3 × 50 = 300` (`< 400`), dan status TA `bimbingan_skripsi`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `update()` dengan `mode = 'draft'` lalu cek jadwal kembali aktif (`status = true`, `is_closed = false`).
  2. Panggil `update()` dengan `mode = 'final'` dan skor `'3'` & `'3'` (total `300`).
  3. Ubah status TA ke `bimbingan_skripsi` lalu panggil `update()`.
- **Hasil yang Diharapkan (*Expected Result*):** Mode `draft` membuka ulang jadwal secara bersih; skor `300` mengubah status TA ke `bimbingan_proposal` dengan `min_bimbingan_baru = 4`; update saat status `bimbingan_skripsi` ditolak.

### `TC-ADM-PNS-007` — `delete()` memblokir jadwal kosong/sudah tahap skripsi, dan mereset penilaian serta membuka jadwal kembali
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenilaianSemproController::delete()`, `AdminPenilaianSemproModel::deleteAssessment()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; skenario belum dinilai, sudah tahap skripsi, dan tahap `revisi_proposal`.
- **Data Uji (*Test Data*):** `$jadwalId` pada ketiga kondisi.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `delete()` saat belum ada penilaian.
  2. Finalisasi penilaian, ubah status TA ke `bimbingan_skripsi`, panggil `delete()`.
  3. Kembalikan status TA ke `revisi_proposal`, panggil `delete()`.
- **Hasil yang Diharapkan (*Expected Result*):** Dua kondisi awal ditolak dengan flash error; kondisi ketiga menghapus data penilaian, mengembalikan status TA ke `seminar_proposal`, dan mengaktifkan jadwal kembali (`status = true`).

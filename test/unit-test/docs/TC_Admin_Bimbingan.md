# Spesifikasi Test Case: Admin Bimbingan Sempro & Skripsi

- **Modul / Kategori Scrum:** Admin Bimbingan Sempro & Skripsi (`controllers/admin/BimbinganSempro.php`, `controllers/admin/BimbinganSkripsi.php`, `models/AdminBimbinganSemproModel.php`, `models/AdminBimbinganSkripsiModel.php`)
- **Group Key (CLI Runner):** `admin-bimbingan-sempro`, `admin-bimbingan-skripsi`
- **File Script Otomatis:** `test/unit-test/case/AdminBimbinganTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 |
| :---: | :---: | :---: | :---: | :---: |
| **5** | 1 | 2 | 2 | 5 |

---

## Daftar Skenario Pengujian

### `TC-ADM-BSEM-001` — Akses Admin Bimbingan Sempro tanpa login ke `/login` dan non-admin ditolak 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminBimbinganSemproController::__construct()` (`controllers/admin/BimbinganSempro.php`)
- **Prasyarat (*Preconditions*):** Session kosong atau login sebagai `dosen` / `mahasiswa`.
- **Data Uji (*Test Data*):** Sesi kosong, akun `dosen`, akun `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller tanpa login.
  2. Login sebagai `dosen` dan `mahasiswa`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Sesi kosong redirect ke `/login`; non-admin mendapat HTTP `403`.

### `TC-ADM-BSEM-002` — `store()` Admin Bimbingan Sempro memvalidasi field wajib, status valid, dan catatan wajib saat `ditolak`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminBimbinganSemproController::store()` (`controllers/admin/BimbinganSempro.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):**
  - Payload field wajib kosong
  - Payload `status = 'status_asing'`
  - Payload `status = 'ditolak'` dengan `catatan = ''`
- **Langkah Pengujian (*Test Steps*):**
  1. Uji masing-masing payload invalid pada `store()`.
  2. Periksa flash `errors` dan redirect kembali ke `/admin/sempro/bimbingan/create`.
- **Hasil yang Diharapkan (*Expected Result*):** Seluruh skenario invalid ditolak dengan pesan error validasi yang sesuai.

### `TC-ADM-BSEM-003` — Siklus lengkap `store`, `detail`, `update` (`diterima`/`ditolak`), dan `delete` Admin Bimbingan Sempro
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminBimbinganSemproController`, `AdminBimbinganSempro`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; mahasiswa, pembimbing, tugas akhir, dan tahun akademik aktif tersedia.
- **Data Uji (*Test Data*):** `tugas_akhir_id`, `tanggal_bimbingan = '2026-11-15'`, `topik_bimbingan = 'Review Bab II'`, `status = 'pending'` -> update ke `'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` -> cek baris baru di `bimbingan`.
  2. Panggil `detail($id)` -> HTTP `200` dan UUID tidak valid memicu `404`.
  3. Jalankan `update($id)` mengubah status ke `'diterima'`.
  4. Jalankan `delete($id)` -> cek `deleted_at` terisi.
- **Hasil yang Diharapkan (*Expected Result*):** Seluruh siklus CRUD + detail + soft delete Admin Bimbingan Sempro berjalan sesuai spesifikasi.

### `TC-ADM-BSKR-001` — RBAC dan siklus `store`/`update`/`delete` pada modul Admin Bimbingan Skripsi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminBimbinganSkripsiController`, `AdminBimbinganSkripsiModel` (`controllers/admin/BimbinganSkripsi.php`, `models/AdminBimbinganSkripsiModel.php`)
- **Prasyarat (*Preconditions*):** Role non-admin untuk uji RBAC, lalu login `admin` dengan tugas akhir bimbingan skripsi.
- **Data Uji (*Test Data*):** Payload bimbingan bertipe `'skripsi'` dengan `status = 'pending'`, lalu update ke `'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji RBAC non-admin (`dosen` -> 403).
  2. Jalankan `store()`, `update()`, dan `delete()` untuk tipe `'skripsi'`.
- **Hasil yang Diharapkan (*Expected Result*):** RBAC ditegakkan dan operasi CRUD tersimpan pada baris `'skripsi'` dengan soft delete yang akurat.

### `TC-ADM-BSKR-002` — Validasi `store()`, guest redirect, render `index`/`create`, dan 404 UUID tidak valid Admin Bimbingan Skripsi
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminBimbinganSkripsiController::index/create/detail/edit/store()` (`controllers/admin/BimbinganSkripsi.php`)
- **Hasil yang Diharapkan (*Expected Result*):** Tamu diarahkan ke `/login`; payload invalid pada `store()` menghasilkan 5 error validasi ke `/admin/skripsi/bimbingan/create`; `index()`/`create()` HTTP `200`; `detail()`/`edit()` UUID tidak valid HTTP `404`.

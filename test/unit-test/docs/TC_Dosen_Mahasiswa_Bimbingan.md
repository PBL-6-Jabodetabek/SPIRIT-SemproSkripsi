# Spesifikasi Test Case: Dosen Mahasiswa Bimbingan

Dokumen ini mendefinisikan skenario pengujian fungsional, isolasi data, dan keamanan filter untuk modul **Dosen Mahasiswa Bimbingan (`controllers/dosen/MahasiswaBimbingan.php`, `models/DosenMahasiswaBimbinganModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | Positif | Boundary | RBAC | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **3** | 1 | 1 | 1 | 2 | 1 |

---

## Daftar Skenario Pengujian

### `TC-DMB-001` — RBAC Dosen Mahasiswa Bimbingan dan penolakan akun dosen tanpa profil dosen
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/dosen/MahasiswaBimbingan.php` (`MahasiswaBimbingan`)
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi `MahasiswaBimbingan` tanpa sesi login.
  2. Instansiasi `MahasiswaBimbingan` dengan sesi role `admin` dan `mahasiswa`.
  3. Login dengan akun `role = 'dosen'` yang tidak memiliki baris profil terkait di tabel `dosen`, lalu panggil `index()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Tamu diarahkan ke `/login`, role `admin` dan `mahasiswa` mendapat HTTP `403`, dan akun dosen tanpa profil dosen mendapat HTTP `403`.

---

### `TC-DMB-002` — Isolasi daftar mahasiswa bimbingan per dosen dan akurasi progres sesi bimbingan
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `models/DosenMahasiswaBimbinganModel.php` (`getStudentsByDosen()`), `controllers/dosen/MahasiswaBimbingan.php` (`index()`)
- **Prasyarat (*Preconditions*):**
  - `ta1` (`'Sistem Deteksi Intrusi Berbasis CNN'`) dibimbing oleh `dosen1` dengan 3 bimbingan `sempro` diterima dan 6 bimbingan `skripsi` diterima.
  - `ta2` (`'Aplikasi Milik Dosen Lain'`) dibimbing oleh `dosen2`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `dosen1` dan panggil `getStudentsByDosen($dosen1)`.
  2. Panggil `MahasiswaBimbingan::index()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `getStudentsByDosen()` mengembalikan tepat 1 baris dengan `sempro_bimbingan_count = 3` dan `skripsi_bimbingan_count = 6`.
  - Halaman `index()` mengembalikan HTTP `200`, memuat `'Sistem Deteksi Intrusi Berbasis CNN'`, dan tidak memuat `'Aplikasi Milik Dosen Lain'`.

---

### `TC-DMB-003` — Validasi allowlist ketat filter `status` dan pencarian `q` pada `index()`
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `controllers/dosen/MahasiswaBimbingan.php` (`MahasiswaBimbingan::index()`)
- **Data Uji (*Test Data*):**
  - Filter SQLi/status ilegal: `$_GET = ['status' => "invalid' OR 1=1--", 'q' => 'CNN']`
  - Filter allowlist valid tanpa kecocokan: `$_GET = ['status' => 'lulus', 'q' => '']`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `index()` dengan parameter `status` ilegal dan keyword `'CNN'`.
  2. Panggil `index()` dengan parameter `status = 'lulus'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Status ilegal diabaikan secara aman (tetap HTTP `200` dan menampilkan data cocok dengan `q = 'CNN'`).
  - Status valid `'lulus'` memfilter hasil menjadi kosong tanpa menampilkan `ta1` (HTTP `200`).

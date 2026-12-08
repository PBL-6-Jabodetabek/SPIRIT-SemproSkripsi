# Spesifikasi Test Case: Dosen Penilaian Sempro & Mahasiswa Hasil Sempro

- **Modul / Kategori Scrum:** Dosen Penilaian Sempro & Hasil Sempro Mahasiswa (`controllers/dosen/PenilaianSempro.php`, `models/DosenPenilaianSemproModel.php`, `controllers/mahasiswa/HasilSempro.php`)
- **Group Key (CLI Runner):** `dosen-penilaian-sempro`
- **File Script Otomatis:** `test/unit-test/case/DosenPenilaianSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Keamanan | Positif | Boundary | Prioritas P0 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 1 | 1 | 3 | 2 | 7 |

---

## Daftar Skenario Pengujian

### `TC-DSN-PNS-001` — RBAC `DosenPenilaianSemproController` & `MahasiswaHasilSemproController`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::__construct()`, `MahasiswaHasilSemproController::__construct()`
- **Prasyarat (*Preconditions*):** Sesi kosong, login `admin`/`mahasiswa`/`dosen`.
- **Data Uji (*Test Data*):** Sesi tamu, akun `admin`, akun `mahasiswa`, akun `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi kedua controller tanpa sesi login.
  2. Login sebagai `admin` dan `mahasiswa`, uji akses `DosenPenilaianSemproController`.
  3. Login sebagai `dosen`, uji akses `MahasiswaHasilSemproController`.
- **Hasil yang Diharapkan (*Expected Result*):** Tamu redirect `/login`; lintas role ditolak HTTP `403`.

### `TC-DSN-PNS-002` — Anti-IDOR & otorisasi Ketua Penguji vs Anggota Penguji
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::index()`, `start()`, `saveDraft()`, `close()`
- **Prasyarat (*Preconditions*):** Jadwal sempro memiliki Ketua Penguji dan Anggota Penguji; terdapat dosen ke-3 yang bukan penguji.
- **Data Uji (*Test Data*):** Akun dosen non-penguji (`dosen3Id`) dan akun Anggota Penguji (`peran = 'anggota'`).
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai dosen non-penguji, akses `index()` dan `start()`.
  2. Login sebagai Anggota Penguji, akses `index()`, `saveDraft()`, `start()`, dan `close()`.
- **Hasil yang Diharapkan (*Expected Result*):** Non-penguji ditolak HTTP `403` pada semua aksi; Anggota Penguji dapat mengakses `index()` (`200`, `isChair = false`) dan `saveDraft()` (`302`), tetapi ditolak HTTP `403` untuk `start()` dan `close()`.

### `TC-DSN-PNS-003` — Validasi waktu mulai sesi dan larangan `start()` ulang
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::start()`, `DosenPenilaianSemproModel::startSession()`
- **Prasyarat (*Preconditions*):** Login sebagai Ketua Penguji; jadwal di masa depan (`+3 days`) lalu diubah ke masa lampau (`-1 day`).
- **Data Uji (*Test Data*):** Jadwal sebelum `waktu_mulai` dan jadwal setelah `waktu_mulai`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `start()` pada jadwal masa depan.
  2. Ubah tanggal ke masa lampau lalu panggil `start()`.
  3. Panggil `start()` kedua kalinya pada sesi yang sudah dimulai.
- **Hasil yang Diharapkan (*Expected Result*):** Start terlalu dini ditolak; start setelah waktu mulai berhasil menandai `jadwal.session_started` (`isStarted = true`); start ulang diabaikan dengan aman / tidak membuka sesi ganda.

### `TC-DSN-PNS-004` — Validasi `saveDraft()` sebelum sesi dimulai, batas skor `1–5`, dan penyimpanan draft JSONB
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::saveDraft()`, `DosenPenilaianSemproModel::saveDraft()`
- **Prasyarat (*Preconditions*):** Login sebagai Ketua Penguji; rubrik memiliki komponen `max_nilai = 5`, `bobot = 0.5`.
- **Data Uji (*Test Data*):** Draft sebelum sesi mulai, skor negatif (`'-5'`) atau `> 5` (`'6'`), dan draft valid (`'4'` + catatan revisi).
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `saveDraft()` sebelum `startSession()`.
  2. Mulai sesi lalu kirim skor `'-5'` dan `'6'`.
  3. Kirim skor valid `'4'` beserta catatan revisi, lalu periksa `getGradingSession()`.
- **Hasil yang Diharapkan (*Expected Result*):** Draft sebelum start dan skor di luar `[1, 5]` ditolak; draft valid tersimpan sebagai baris JSONB pada `nilai_sempro` dan terbaca pada sesi penilaian.

### `TC-DSN-PNS-005` — Finalisasi `close()` status `Diterima` (`1–5 × bobot`), penutupan jadwal, dan penguncian sesi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::close()`, `DosenPenilaianSemproModel::closeSession()`
- **Prasyarat (*Preconditions*):** Login sebagai Ketua Penguji; sesi sudah dimulai, `min_sempro = 375`, 2 komponen `max_nilai = 5`, `bobot = 0.5`.
- **Data Uji (*Test Data*):** Skor tidak lengkap (`'4'`, `''`) dan skor lengkap panel (`4 × 50 + 4 × 50 = 400`).
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `close()` dengan satu komponen kosong.
  2. Panggil `close()` dengan nilai lengkap `'4'` dan `'4'` untuk panel penguji.
  3. Panggil `saveDraft()` kembali setelah sesi ditutup.
- **Hasil yang Diharapkan (*Expected Result*):** Komponen kosong ditolak; skor `400 >= 375` memindahkan status TA ke `revisi_proposal`, menonaktifkan jadwal (`status = false`), dan menolak `saveDraft()` setelah penutupan.

### `TC-DSN-PNS-006` — Finalisasi `close()` status `Tidak Diterima` dan kenaikan `min_bimbingan_baru`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproModel::closeSession()`
- **Prasyarat (*Preconditions*):** Sesi dimulai oleh Ketua Penguji; mahasiswa memiliki 3 bimbingan diterima dan `min_sempro = 375`.
- **Data Uji (*Test Data*):** Skor `'3'` & `'3'` (`3 × 50 + 3 × 50 = 300 < 375`) dengan catatan revisi.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `closeSession()` dengan skor `300`.
  2. Periksa ringkasan hasil dan status TA di database.
- **Hasil yang Diharapkan (*Expected Result*):** Hasil berstatus `Tidak Diterima`, status TA kembali `bimbingan_proposal`, `bimbingan_sebelum = 3`, dan `min_bimbingan_baru = 4`.

### `TC-DSN-PNS-007` — Isolasi dan visibilitas `HasilSempro` mahasiswa sebelum vs sesudah sesi ditutup
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproModel::getStudentSemproResult()`, `HasilSempro::index()` (`controllers/mahasiswa/HasilSempro.php`)
- **Prasyarat (*Preconditions*):** Jadwal sempro aktif bagi mahasiswa; Ketua Penguji belum lalu sudah menutup sesi.
- **Data Uji (*Test Data*):** Mahasiswa `mhs1Id`, skor final `'5'` & `'3.5'` (`5 × 50 + 3.5 × 50 = 425`), catatan `'Rapikan tabel pengujian Bab III.'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getStudentSemproResult($mhs1Id)` sebelum sesi ditutup.
  2. Ketua Penguji memulai & menutup sesi dengan skor `425`.
  3. Panggil `getStudentSemproResult($mhs1Id)` dan login sebagai mahasiswa lalu panggil `HasilSempro::index()`.
- **Hasil yang Diharapkan (*Expected Result*):** Sebelum ditutup, `sessionClosed = false`, status `'Menunggu'`, total `0`; setelah ditutup, `sessionClosed = true`, status `'Diterima'`, total `425`, dan view merender catatan revisi dengan HTTP `200`.

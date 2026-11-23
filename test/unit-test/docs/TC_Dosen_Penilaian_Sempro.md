# Spesifikasi Test Case: Dosen Penilaian Sempro & Hasil Sempro/Seminar

- **Modul / Kategori Scrum:** Dosen Penilaian Sempro & Hasil Seminar/Sempro (`controllers/dosen/PenilaianSempro.php`, `models/DosenPenilaianSempro.php`, `controllers/dosen/HasilSeminar.php`, `controllers/mahasiswa/HasilSempro.php`)
- **Group Key (CLI Runner):** `dosen-penilaian-sempro`
- **File Script Otomatis:** `test/unit-test/case/DosenPenilaianSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Keamanan | Positif | Boundary | Prioritas P0 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 1 | 1 | 3 | 2 | 7 |

---

## Daftar Skenario Pengujian

### `TC-DSN-PNS-001` — RBAC `DosenPenilaianSemproController` & `DosenHasilSeminarController`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::__construct()`, `DosenHasilSeminarController::__construct()`, `index()`
- **Prasyarat (*Preconditions*):** Sesi kosong, login `admin`/`mahasiswa`, dan login `dosen`.
- **Data Uji (*Test Data*):** Sesi tamu, akun `admin`, akun `mahasiswa`, akun `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi kedua controller tanpa sesi login.
  2. Login sebagai `admin` dan `mahasiswa`, instansiasi kedua controller.
  3. Login sebagai `dosen`, jalankan `DosenHasilSeminarController::index()`.
- **Hasil yang Diharapkan (*Expected Result*):** Tamu redirect `/login`; non-dosen HTTP `403`; dosen merender pratinjau hasil seminar HTTP `200`.

### `TC-DSN-PNS-002` — Anti-IDOR & otorisasi Ketua Penguji vs Anggota Penguji
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::index()`, `start()`, `saveDraft()`, `close()`
- **Prasyarat (*Preconditions*):** Jadwal sempro memiliki Ketua Penguji dan Anggota Penguji; terdapat dosen ke-3 yang bukan penguji.
- **Data Uji (*Test Data*):** Akun dosen non-penguji (`dosen3Id`) dan akun Anggota Penguji (`peran = 'anggota'`).
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai dosen non-penguji, akses `index()` dan `start()`.
  2. Login sebagai Anggota Penguji, akses `index()`, `start()`, `saveDraft()`, dan `close()`.
- **Hasil yang Diharapkan (*Expected Result*):** Non-penguji ditolak HTTP `403` pada semua aksi; Anggota Penguji dapat melihat `index()` (`200`, `isChair = false`), tetapi ditolak HTTP `403` untuk `start()`, `saveDraft()`, dan `close()`.

### `TC-DSN-PNS-003` — Validasi waktu mulai sesi dan larangan `start()` ulang
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::start()`, `DosenPenilaianSempro::startSession()`
- **Prasyarat (*Preconditions*):** Login sebagai Ketua Penguji; jadwal di masa depan (`2099-12-31`) lalu diubah ke masa lampau (`2025-01-10`).
- **Data Uji (*Test Data*):** Jadwal sebelum `waktu_mulai` dan jadwal setelah `waktu_mulai`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `start()` pada jadwal masa depan.
  2. Ubah tanggal ke masa lampau lalu panggil `start()`.
  3. Panggil `start()` kedua kalinya pada sesi yang sudah dimulai.
- **Hasil yang Diharapkan (*Expected Result*):** Start terlalu dini ditolak; start setelah waktu mulai berhasil mencatat `EVENT_SESSION_STARTED` (`isStarted = true`); start ulang ditolak.

### `TC-DSN-PNS-004` — Validasi `saveDraft()` sebelum sesi dimulai, batas skor, dan penyimpanan draft
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::saveDraft()`, `DosenPenilaianSempro::saveDraft()`
- **Prasyarat (*Preconditions*):** Login sebagai Ketua Penguji; rubrik memiliki komponen `max_nilai = 50`.
- **Data Uji (*Test Data*):** Draft sebelum sesi mulai, skor negatif (`-5`), dan draft valid (`42.5` + catatan revisi).
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `saveDraft()` sebelum `startSession()`.
  2. Mulai sesi lalu kirim skor `-5`.
  3. Kirim skor valid `42.5` beserta catatan revisi, lalu periksa `getGradingSession()`.
- **Hasil yang Diharapkan (*Expected Result*):** Draft sebelum start dan skor di luar `[0, 50]` ditolak; draft valid tersimpan di `nilai_sempro` dan terbaca pada sesi penilaian.

### `TC-DSN-PNS-005` — Finalisasi `close()` status `Diterima`, penutupan jadwal, dan penguncian sesi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSemproController::close()`, `DosenPenilaianSempro::closeSession()`
- **Prasyarat (*Preconditions*):** Login sebagai Ketua Penguji; sesi sudah dimulai, `min_sempro = 75`.
- **Data Uji (*Test Data*):** Skor tidak lengkap (`40`, `''`) dan skor lengkap (`40 + 40 = 80`).
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `close()` dengan satu komponen kosong.
  2. Panggil `close()` dengan nilai lengkap `40` dan `40`.
  3. Panggil `saveDraft()` kembali setelah sesi ditutup.
- **Hasil yang Diharapkan (*Expected Result*):** Komponen kosong ditolak; skor `80 >= 75` memindahkan status TA ke `revisi_proposal`, menonaktifkan jadwal (`status = false`), dan menolak `saveDraft()` setelah penutupan.

### `TC-DSN-PNS-006` — Finalisasi `close()` status `Tidak Diterima` dan kenaikan `min_bimbingan_baru`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSempro::closeSession()`
- **Prasyarat (*Preconditions*):** Sesi dimulai oleh Ketua Penguji; mahasiswa memiliki 3 bimbingan diterima dan `min_sempro = 75`.
- **Data Uji (*Test Data*):** Skor `30 + 35 = 65` (`< 75`) dengan catatan revisi.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `closeSession()` dengan total skor `65`.
  2. Periksa ringkasan hasil dan status TA di database.
- **Hasil yang Diharapkan (*Expected Result*):** Hasil berstatus `Tidak Diterima`, status TA kembali `bimbingan_proposal`, `bimbingan_sebelum = 3`, dan `min_bimbingan_baru = 4`.

### `TC-DSN-PNS-007` — Isolasi dan visibilitas `HasilSempro` mahasiswa sebelum vs sesudah sesi ditutup
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenilaianSempro::getStudentSemproResult()`, `HasilSempro::index()` (`controllers/mahasiswa/HasilSempro.php`)
- **Prasyarat (*Preconditions*):** Jadwal sempro aktif bagi mahasiswa; Ketua Penguji belum lalu sudah menutup sesi.
- **Data Uji (*Test Data*):** Mahasiswa `mhs1Id`, skor final `45 + 40 = 85`, catatan `'Rapikan tabel pengujian Bab III.'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getStudentSemproResult($mhs1Id)` sebelum sesi ditutup.
  2. Ketua Penguji memulai & menutup sesi dengan skor `85`.
  3. Panggil `getStudentSemproResult($mhs1Id)` dan login sebagai mahasiswa lalu panggil `HasilSempro::index()`.
- **Hasil yang Diharapkan (*Expected Result*):** Sebelum ditutup, `sessionClosed = false`, status `'Menunggu'`, total `0`; setelah ditutup, `sessionClosed = true`, status `'Diterima'`, total `85`, dan view merender catatan revisi dengan HTTP `200`.

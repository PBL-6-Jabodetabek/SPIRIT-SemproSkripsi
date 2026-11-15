# Spesifikasi Test Case: Mahasiswa Pendaftaran Sempro

- **Modul / Kategori Scrum:** Mahasiswa Pendaftaran Sempro (`controllers/mahasiswa/PendaftaranSempro.php`, `models/MahasiswaPendaftaranSemproModel.php`)
- **Group Key (CLI Runner):** `mahasiswa-pendaftaran-sempro`
- **File Script Otomatis:** `test/unit-test/case/MahasiswaPendaftaranSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Boundary | Keamanan | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **5** | 1 | 1 | 2 | 1 | 4 | 1 |

---

## Daftar Skenario Pengujian

### `TC-MHS-PSEM-001` — Akses Pendaftaran Sempro tanpa login redirect ke `/login` dan non-mahasiswa ditolak 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::__construct()` (`controllers/mahasiswa/PendaftaranSempro.php`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`) atau login dengan role non-mahasiswa (`admin`, `dosen`).
- **Data Uji (*Test Data*):** Sesi kosong, akun `admin`, akun `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller tanpa sesi login dalam `TestRuntime::run()`.
  2. Login sebagai `admin` dan `dosen`, lalu instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Sesi kosong diarahkan ke `/login`; role `admin` dan `dosen` menerima HTTP `403` Forbidden.

### `TC-MHS-PSEM-002` — Periode pendaftaran sempro yang sudah ditutup memblokir `ajukan()` dan `daftar()`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::ajukan()`, `PendaftaranSempro::daftar()` (`controllers/mahasiswa/PendaftaranSempro.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; tahun akademik aktif memiliki `open_sempro` / `close_sempro` yang sudah lewat (closed).
- **Data Uji (*Test Data*):** `close_sempro = date('Y-m-d', strtotime('-2 days'))`, tugas akhir berstatus `bimbingan_proposal` / `pengajuan_seminar`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set periode sempro menjadi sudah tutup pada tabel `tahun_akademik`.
  2. Jalankan `ajukan()` dan `daftar()` melalui controller.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua aksi diblokir dengan redirect ke `/mahasiswa/sempro/pendaftaran` dan flash `error` bahwa periode pendaftaran sudah ditutup.

### `TC-MHS-PSEM-003` — `ajukan()` menolak jika bimbingan < 3 dan berhasil memindahkan status ke `pengajuan_seminar` jika >= 3
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::ajukan()`, `MahasiswaPendaftaranSemproModel::submitApprovalRequest()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; periode sempro terbuka; `draft_proposal` tersedia.
- **Data Uji (*Test Data*):** Kondisi 2 bimbingan `'diterima'` vs 3 bimbingan `'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `ajukan()` saat baru ada 2 bimbingan diterima -> cek flash error (`2/3`) dan status TA tetap `bimbingan_proposal`.
  2. Tambahkan bimbingan ke-3 diterima lalu jalankan ulang `ajukan()`.
- **Hasil yang Diharapkan (*Expected Result*):** Bimbingan `< 3` ditolak; dengan `>= 3` bimbingan status `tugas_akhir` berubah menjadi `'pengajuan_seminar'`.

### `TC-MHS-PSEM-004` — `[SEC-04]` `daftar()` menolak ID mahasiswa di luar kelompok/belum disetujui dan memfinalisasi peserta terverifikasi
- **Kategori:** Keamanan / Security
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::daftar()`, `MahasiswaPendaftaranSemproModel::finalizeRegistration()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; periode sempro terbuka; mahasiswa pemohon memenuhi syarat + disetujui pembimbing.
- **Data Uji (*Test Data*):** `$_POST['kelompok_mahasiswa_ids'] = [$mhsAsingId]` (mahasiswa di luar kelompok/pembimbing) vs `[$mhsKelompokDisetujuiId]`.
- **Langkah Pengujian (*Test Steps*):**
  1. Kirim ID mahasiswa luar kelompok/belum disetujui via `daftar()`.
  2. Kirim ID mahasiswa valid satu kelompok yang sudah disetujui via `daftar()`.
- **Hasil yang Diharapkan (*Expected Result*):** ID luar kelompok/belum disetujui ditolak (Anti-IDOR); peserta terverifikasi difinalisasi ke `status = 'seminar_proposal'`.

### `TC-MHS-PSEM-005` — Riwayat penolakan pembimbing menaikkan `min_bimbingan` menjadi 4 dan mewajibkan draft terbaru setelah penolakan
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaPendaftaranSemproModel::getDashboardData()` (`models/MahasiswaPendaftaranSemproModel.php`)
- **Prasyarat (*Preconditions*):** Terdapat 1 riwayat log `'Pengajuan seminar ditolak pembimbing'` di `log_tugas_akhir` dan draft lama sebelum waktu penolakan.
- **Data Uji (*Test Data*):** `bimbingan = 3`, timestamp penolakan lebih baru dari timestamp unggah draft.
- **Langkah Pengujian (*Test Steps*):**
  1. Seed riwayat penolakan pembimbing 1x dan cek `getDashboardData()`.
  2. Verifikasi `min_bimbingan`, `bimbingan_cukup`, dan `draft_terbaru`.
- **Hasil yang Diharapkan (*Expected Result*):** `min_bimbingan` naik ke `4`, `bimbingan_cukup = false` untuk 3 bimbingan, dan `draft_terbaru = false` sebelum unggah draft baru.

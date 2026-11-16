# Spesifikasi Test Case: Dosen Pengajuan Bimbingan (Advisor Selection & Decision)

- **Modul / Kategori Scrum:** Dosen Pengajuan Bimbingan (`controllers/dosen/PengajuanJudul.php`, `models/DosenPengajuanJudulModel.php`)
- **Group Key (CLI Runner):** `dosen-bimbingan`
- **File Script Otomatis:** `test/unit-test/case/DosenPengajuanJudulTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 2 | 4 | 1 | 4 | 3 |

---

## Daftar Skenario Pengujian

### `TC-DSN-BIM-001` — Akses modul Pengajuan Bimbingan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()` (`controllers/dosen/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `controllers/dosen/PengajuanJudul.php` tanpa session.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login` dengan flash `login_error`.

### `TC-DSN-BIM-002` — Akses modul Pengajuan Bimbingan oleh role non-dosen ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()` (`controllers/dosen/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `admin` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller dalam `TestRuntime::run()`.
  2. Login sebagai `mahasiswa`, instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Menghasilkan HTTP `403` Forbidden.

### `TC-DSN-BIM-003` — Mengambil daftar pengajuan bimbingan yang masuk prioritas antrean dosen
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPengajuanJudulModel::getAvailableForDosen()` (`models/DosenPengajuanJudulModel.php`)
- **Prasyarat (*Preconditions*):** Terdapat baris `tugas_akhir` (`menunggu_verifikasi`) dan `pembimbing_diajukan` dengan `prioritas = 1` berstatus aktif bagi dosen terkait.
- **Data Uji (*Test Data*):** UUID dosen pembimbing prioritas 1.
- **Langkah Pengujian (*Test Steps*):**
  1. Seed data pengajuan mahasiswa dengan 3 opsi prioritas pembimbing.
  2. Panggil `(new DosenPengajuanJudulModel())->getAvailableForDosen($dosenId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar pengajuan bimbingan di mana dosen berada pada antrean prioritas aktif saat ini.

### `TC-DSN-BIM-004` — Mengambil detail pengajuan bimbingan untuk dosen bersangkutan
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `DosenPengajuanJudulModel::getDetailForDosen()` (`models/DosenPengajuanJudulModel.php`)
- **Prasyarat (*Preconditions*):** Pengajuan bimbingan tersedia dan dosen masuk daftar pengajuan aktif.
- **Data Uji (*Test Data*):** `$tugasAkhirId` dan `$dosenId` yang cocok.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new DosenPengajuanJudulModel())->getDetailForDosen($taId, $dosenId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail pengajuan lengkap beserta profil mahasiswa dan daftar sumber referensi.

### `TC-DSN-BIM-005` — Dosen menerima (`accept`) pengajuan bimbingan mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPengajuanJudulModel::decide()` (`models/DosenPengajuanJudulModel.php`)
- **Prasyarat (*Preconditions*):** Pengajuan berstatus `menunggu_verifikasi` pada giliran prioritas dosen terkait.
- **Data Uji (*Test Data*):** `$accept = true`, `$dosenId`, `$taId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `decide($taId, $dosenId, $userId, true)`.
  2. Periksa tabel `tugas_akhir`, `pembimbing`, `pembimbing_diajukan`, dan `log_tugas_akhir`.
- **Hasil yang Diharapkan (*Expected Result*):** Status tugas akhir berubah ke `bimbingan_proposal`, dosen ditugaskan di tabel `pembimbing`, opsi prioritas lain dibatalkan, dan log tercatat.

### `TC-DSN-BIM-006` — Dosen menolak (`reject`) pengajuan bimbingan dan diteruskan ke prioritas berikutnya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPengajuanJudulModel::decide()` (`models/DosenPengajuanJudulModel.php`)
- **Prasyarat (*Preconditions*):** Pengajuan memiliki prioritas 1, 2, dan 3 pada `pembimbing_diajukan`.
- **Data Uji (*Test Data*):** `$accept = false`, `$dosenPrioritas1Id`, catatan penolakan.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `decide($taId, $dosen1Id, $userId, false, 'Topik di luar fokus riset')`.
  2. Periksa status opsi prioritas 1 dan antrean aktif untuk prioritas 2.
- **Hasil yang Diharapkan (*Expected Result*):** Status pengajuan dosen 1 menjadi `'ditolak'`, tugas akhir tetap menunggu, dan prioritas 2 otomatis tampil pada antrean dosen 2.

### `TC-DSN-BIM-007` — Detail pengajuan dengan UUID tidak valid memicu 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanJudul::detail()` (`controllers/dosen/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `dosen`.
- **Data Uji (*Test Data*):** ID `'not-a-valid-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `detail('not-a-valid-uuid')` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Respons HTTP `404` Not Found.

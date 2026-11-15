# Spesifikasi Test Case: Mahasiswa Penjadwalan (Jadwal Sidang)

- **Modul / Kategori Scrum:** Mahasiswa Penjadwalan (`controllers/mahasiswa/Penjadwalan.php`, `models/MahasiswaPenjadwalanModel.php`)
- **Group Key (CLI Runner):** `mahasiswa-penjadwalan`
- **File Script Otomatis:** `test/unit-test/case/MahasiswaPenjadwalanTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **4** | 2 | 2 | 0 | 4 | 0 |

---

## Daftar Skenario Pengujian

### `TC-MHS-JDW-001` — Akses modul Mahasiswa Penjadwalan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalan::__construct()` (`controllers/mahasiswa/Penjadwalan.php#L16-L20`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke controller Mahasiswa Penjadwalan tanpa sesi user.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-JDW-002` — Akses modul Mahasiswa Penjadwalan oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalan::__construct()` (`controllers/mahasiswa/Penjadwalan.php#L22-L26`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `dosen`.
- **Data Uji (*Test Data*):** Akun `admin` dan `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller.
  2. Login sebagai `dosen`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Admin dan dosen ditolak dengan HTTP `403` Forbidden.

### `TC-MHS-JDW-003` — Mahasiswa mengambil data profil mahasiswa berdasarkan `user_id` aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalanModel::getMahasiswaByUserId()` (`models/MahasiswaPenjadwalanModel.php#L15-L29`)
- **Prasyarat (*Preconditions*):** User mahasiswa terhubung dengan record `mahasiswa` dan `prodi`.
- **Data Uji (*Test Data*):** `$userId` mahasiswa aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaPenjadwalanModel())->getMahasiswaByUserId($userId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data mahasiswa aktif lengkap dengan prodi dan kelas.

### `TC-MHS-JDW-004` — Mahasiswa mengambil jadwal sidang sempro/skripsi miliknya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalanModel::getSchedulesForStudent()` (`models/MahasiswaPenjadwalanModel.php#L35-L100`)
- **Prasyarat (*Preconditions*):** Mahasiswa memiliki `tugas_akhir` dan minimal 1 baris `jadwal` aktif (beserta lokasi dan penguji).
- **Data Uji (*Test Data*):** `$mahasiswaId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaPenjadwalanModel())->getSchedulesForStudent($mahasiswaId)`.
  2. Verifikasi jadwal mahasiswa lain tidak muncul.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan jadwal sidang sempro/skripsi milik tugas akhir mahasiswa bersangkutan beserta detail lokasi dan penguji.

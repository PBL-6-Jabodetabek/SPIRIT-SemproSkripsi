# Spesifikasi Test Case: Mahasiswa Topik Dosen

- **Modul / Kategori Scrum:** Mahasiswa Topik (`controllers/mahasiswa/Topik.php`, `models/MahasiswaTopikModel.php`)
- **Group Key (CLI Runner):** `mahasiswa-topik`
- **File Script Otomatis:** `test/unit-test/case/MahasiswaTopikDosenTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 2 | 4 | 1 | 0 | 5 | 2 |

---

## Daftar Skenario Pengujian

### `TC-MHS-TPK-001` — Akses modul Mahasiswa Topik Dosen tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::__construct()` (`controllers/mahasiswa/Topik.php`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke controller Mahasiswa Topik tanpa login.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-TPK-002` — Akses modul Mahasiswa Topik Dosen oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::__construct()` (`controllers/mahasiswa/Topik.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `dosen`.
- **Data Uji (*Test Data*):** Akun `admin` dan `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller.
  2. Login sebagai `dosen`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** HTTP `403` Forbidden.

### `TC-MHS-TPK-003` — Mengambil tahun akademik aktif untuk modul topik dosen mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaTopikModel::getActiveTahunAkademik()` (`models/MahasiswaTopikModel.php`)
- **Prasyarat (*Preconditions*):** Terdapat satu record `tahun_akademik` aktif (`is_active = true`).
- **Data Uji (*Test Data*):** Tabel `tahun_akademik` dari seeder.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaTopikModel())->getActiveTahunAkademik()`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data tahun akademik aktif (`is_active === true`).

### `TC-MHS-TPK-004` — Mengambil daftar topik dosen yang tersedia pada tahun akademik aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::index()`, `MahasiswaTopikModel::getAvailableTopik()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; ada topik `aktif` pada tahun akademik aktif.
- **Data Uji (*Test Data*):** `$tahunAktifId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getAvailableTopik($tahunAktifId)` dan `index()`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar topik dosen aktif beserta nama dosen dan kuota.

### `TC-MHS-TPK-005` — Mengambil detail topik dosen berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::detail()`, `MahasiswaTopikModel::getById()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; topik dengan UUID valid tersedia.
- **Data Uji (*Test Data*):** UUID topik dosen valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getById($topikId)` dan `detail($topikId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail lengkap topik dosen.

### `TC-MHS-TPK-006` — Mengambil detail topik dosen dengan UUID tidak valid menghasilkan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::detail()`, `MahasiswaTopikModel::getById()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`.
- **Data Uji (*Test Data*):** String non-UUID `'not-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getById('not-uuid')` dan `detail('not-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `null` dan memicu respons `404` / redirect aman.

### `TC-MHS-TPK-007` — Pemeriksaan status `hasSubmitted()` untuk mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaTopikModel::hasSubmitted()`
- **Prasyarat (*Preconditions*):** Mahasiswa belum vs sudah memiliki pengajuan di `tugas_akhir`.
- **Data Uji (*Test Data*):** `$mhsBelumId` dan `$mhsSudahId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `hasSubmitted($mhsBelumId)` -> `false`.
  2. Panggil `hasSubmitted($mhsSudahId)` -> `true`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan boolean sesuai keberadaan pengajuan aktif mahasiswa.

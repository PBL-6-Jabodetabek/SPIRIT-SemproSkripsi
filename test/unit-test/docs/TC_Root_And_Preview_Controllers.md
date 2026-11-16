# Spesifikasi Test Case: Root & Preview Controllers

- **Modul / Kategori Scrum:** Core Navigation, Error Pages, Redirect Aliases & Preview Controllers (`controllers/Dashboard.php`, `controllers/Forbidden.php`, `controllers/Dosen.php`, `controllers/Mahasiswa.php`, `controllers/dosen/PenilaianSempro.php`, `controllers/mahasiswa/HasilSempro.php`)
- **Group Key (CLI Runner):** `root-preview-controllers`
- **File Script Otomatis:** `test/unit-test/case/RootAndPreviewControllersTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **5** | 3 | 1 | 1 | 3 | 2 |

---

## Daftar Skenario Pengujian

### `TC-SYS-DASH-001` — `Dashboard::index()` mengarahkan tamu ke `/login`, merender view sesuai role (`admin`/`dosen`/`mahasiswa`), dan menolak role tak dikenal dengan 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Dashboard::index()` (`controllers/Dashboard.php`)
- **Prasyarat (*Preconditions*):** Uji berurutan untuk tamu, akun `admin`, `dosen`, `mahasiswa`, dan sesi role invalid `'tamu'`.
- **Data Uji (*Test Data*):** Session role `null`, `'admin'`, `'dosen'`, `'mahasiswa'`, `'tamu'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new Dashboard())->index()` tanpa login -> redirect `/login`.
  2. Login sebagai `admin`, `dosen`, dan `mahasiswa` -> cek HTTP `200` + view dashboard sesuai role.
  3. Set role sesi `'tamu'` -> cek HTTP `403`.
- **Hasil yang Diharapkan (*Expected Result*):** Tamu diarahkan ke `/login`, ketiga role valid dirender dengan status `200`, dan role tak dikenal ditolak `403`.

### `TC-SYS-ERR-001` — `Forbidden::index()` mengembalikan HTTP 403 dan merender halaman error 403
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Forbidden::index()` (`controllers/Forbidden.php`)
- **Prasyarat (*Preconditions*):** Runtime test aktif.
- **Data Uji (*Test Data*):** Pemanggilan langsung `Forbidden::index()`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `(new Forbidden())->index()` di dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** HTTP status code adalah `403` dan output HTML berisi konten halaman 403.

### `TC-SYS-RDR-001` — Root redirect controller `Dosen` dan `Mahasiswa` mengarahkan ke rute `/admin/dosen` dan `/admin/mahasiswa`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Dosen::index()`, `Mahasiswa::index()` (`controllers/Dosen.php`, `controllers/Mahasiswa.php`)
- **Prasyarat (*Preconditions*):** Controller root di-load di runtime.
- **Data Uji (*Test Data*):** Pemanggilan `index()` pada alias root `Dosen` dan `Mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `(new RootDosenAlias())->index()` -> cek redirectUrl `/admin/dosen`.
  2. Jalankan `(new RootMahasiswaAlias())->index()` -> cek redirectUrl `/admin/mahasiswa`.
- **Hasil yang Diharapkan (*Expected Result*):** Masing-masing alias mengarahkan tepat ke `/admin/dosen` dan `/admin/mahasiswa`.

### `TC-DSN-PEN-001` — `PenilaianSempro` (Dosen) menegakkan RBAC (`/login` & 403) dan merender pratinjau penilaian untuk role `dosen`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PenilaianSempro::__construct()`, `PenilaianSempro::index()` (`controllers/dosen/PenilaianSempro.php`)
- **Prasyarat (*Preconditions*):** Sesi kosong, role `admin`/`mahasiswa`, dan akun `dosen`.
- **Data Uji (*Test Data*):** Tamu, `admin`, `mahasiswa`, `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi tanpa login -> redirect `/login`.
  2. Instansiasi sebagai `admin` dan `mahasiswa` -> HTTP `403`.
  3. Login sebagai `dosen` dan panggil `index()` -> HTTP `200`.
- **Hasil yang Diharapkan (*Expected Result*):** RBAC ditegakkan ketat dan dosen melihat pratinjau penilaian sempro.

### `TC-MHS-HSL-001` — `HasilSempro` (Mahasiswa) menegakkan RBAC (`/login` & 403) dan merender pratinjau hasil sempro untuk role `mahasiswa`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `HasilSempro::__construct()`, `HasilSempro::index()` (`controllers/mahasiswa/HasilSempro.php`)
- **Prasyarat (*Preconditions*):** Sesi kosong, role `admin`/`dosen`, dan akun `mahasiswa`.
- **Data Uji (*Test Data*):** Tamu, `admin`, `dosen`, `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi tanpa login -> redirect `/login`.
  2. Instansiasi sebagai `admin` dan `dosen` -> HTTP `403`.
  3. Login sebagai `mahasiswa` dan panggil `index()` -> HTTP `200`.
- **Hasil yang Diharapkan (*Expected Result*):** RBAC ditegakkan ketat dan mahasiswa melihat pratinjau hasil sempro.

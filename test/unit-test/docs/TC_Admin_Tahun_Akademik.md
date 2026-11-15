# Spesifikasi Test Case: Admin Tahun Akademik (Master Periode Akademik & Semester Aktif)

- **Modul / Kategori Scrum:** Admin Tahun Akademik (`controllers/admin/TahunAkademik.php`, `models/TahunAkademikModel.php`)
- **Group Key (CLI Runner):** `admin-tahun-akademik`
- **File Script Otomatis:** `test/unit-test/case/TahunAkademikTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **6** | 2 | 2 | 1 | 1 | 5 | 1 |

---

## Daftar Skenario Pengujian

### `TC-ADM-TAK-001` — Akses modul Admin Tahun Akademik tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademik::__construct()` (`controllers/admin/TahunAkademik.php`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `TahunAkademik::__construct()` tanpa login.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi `new TahunAkademik()` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login` dengan flash `login_error`.

### `TC-ADM-TAK-002` — Akses modul Admin Tahun Akademik oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademik::__construct()` (`controllers/admin/TahunAkademik.php`)
- **Prasyarat (*Preconditions*):** Login dengan role `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `dosen` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `dosen`, instansiasi `new TahunAkademik()`.
  2. Login sebagai `mahasiswa`, instansiasi `new TahunAkademik()`.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua akses menghasilkan HTTP `403` Forbidden.

### `TC-ADM-TAK-003` — Validasi format tahun dan semester pada form tambah
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademik::store()` (`controllers/admin/TahunAkademik.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `tahun = 'abc'` / `tahun = '202'` (bukan 4 digit valid) dan `semester = 'pendek'` (bukan `'ganjil'`/`'genap'`).
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` dengan input `tahun` dan `semester` invalid.
  2. Jalankan `(new TahunAkademik())->store()` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Simpan ditolak, flash `errors` berisi pesan error untuk `tahun` & `semester`, dan redirect ke `/admin/tahun-akademik/create`.

### `TC-ADM-TAK-004` — Menolak penambahan tahun akademik duplikat via `TahunAkademikModel::isDuplicate()` dan `store()`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademikModel::isDuplicate()`, `TahunAkademik::store()` (`models/TahunAkademikModel.php`, `controllers/admin/TahunAkademik.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; record `(tahun: '2026', semester: 'ganjil')` sudah aktif di database.
- **Data Uji (*Test Data*):** `tahun = '2026'`, `semester = 'ganjil'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new TahunAkademikModel())->isDuplicate('2026', 'ganjil')` dan uji dengan `$excludeId` miliknya sendiri.
  2. Jalankan `store()` menggunakan `tahun = '2026'` dan `semester = 'ganjil'`.
- **Hasil yang Diharapkan (*Expected Result*):** `isDuplicate()` mengembalikan `true` tanpa `excludeId` dan `false` bila `excludeId` miliknya sendiri; `store()` menolak duplikat dengan flash `errors['tahun']` dan redirect ke `/admin/tahun-akademik/create`.

### `TC-ADM-TAK-005` — Mengambil detail serta menjalankan `store`, `update`, dan `delete` tahun akademik
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademikModel::getById()`, `TahunAkademik::store()`, `TahunAkademik::update()`, `TahunAkademik::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; satu tahun akademik seeder berstatus `is_active = true`.
- **Data Uji (*Test Data*):** Tahun akademik baru `tahun = '2027'`, `semester = 'genap'`, `is_active = '1'`, lalu update menjadi `is_active = '0'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` membuat `'2027' / 'genap'` dengan `is_active = '1'` dan verifikasi tahun aktif sebelumnya otomatis menjadi nonaktif.
  2. Verifikasi `getById($newId)` mengembalikan data akurat.
  3. Ubah status aktif ke tahun lain lewat `update()`, lalu uji penolakan `delete()` pada tahun akademik yang masih aktif.
  4. Jalankan `delete($inactiveId)` pada tahun nonaktif dan verifikasi `deleted_at` terisi.
- **Hasil yang Diharapkan (*Expected Result*):** Seluruh siklus `store`, single-active switch saat `update`, proteksi hapus tahun aktif, dan soft-delete tahun nonaktif berjalan sesuai aturan bisnis.

### `TC-ADM-TAK-006` — Detail tahun akademik dengan UUID tidak valid memicu 404
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TahunAkademik::detail()` (`controllers/admin/TahunAkademik.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** ID `'not-a-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new TahunAkademik())->detail('not-a-uuid')` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan HTTP status `404` Not Found.

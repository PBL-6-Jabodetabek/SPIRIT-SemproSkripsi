# Spesifikasi Test Case: Admin Mahasiswa CRUD (Master Data Akun & Profil Mahasiswa)

- **Modul / Kategori Scrum:** Admin Mahasiswa (`controllers/admin/Mahasiswa.php`, `models/MahasiswaModel.php`)
- **Group Key (CLI Runner):** `admin-mahasiswa`
- **File Script Otomatis:** `test/unit-test/case/AdminMahasiswaTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 | Prioritas P2 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **14** | 2 | 6 | 4 | 2 | 7 | 6 | 1 |

---

## Daftar Skenario Pengujian

### `TC-ADM-MHS-001` — Akses modul Admin Mahasiswa tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::__construct()` (`controllers/admin/Mahasiswa.php`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `controllers/admin/Mahasiswa.php` tanpa session user.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi `new \AdminMahasiswaController()` / `new Mahasiswa()` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login` dengan pesan login error.

### `TC-ADM-MHS-002` — Akses modul Admin Mahasiswa oleh non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::__construct()` (`controllers/admin/Mahasiswa.php`)
- **Prasyarat (*Preconditions*):** Login dengan role `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun aktif `dosen` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `BackendTestCase::loginAs('dosen')` lalu instansiasi controller Admin Mahasiswa.
  2. Ulangi dengan `BackendTestCase::loginAs('mahasiswa')`.
- **Hasil yang Diharapkan (*Expected Result*):** Menghasilkan HTTP status code `403` Forbidden.

### `TC-ADM-MHS-003` — Mengambil daftar mahasiswa dengan pagination dan perhitungan total data
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getPaginated()`, `MahasiswaModel::countAll()` (`models/MahasiswaModel.php`)
- **Prasyarat (*Preconditions*):** Data seeder mahasiswa aktif tersedia di tabel `mahasiswa`, `users`, dan `prodi`.
- **Data Uji (*Test Data*):** `search = null`, `page = 1`, `perPage = 2`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaModel())->countAll()`.
  2. Panggil `(new MahasiswaModel())->getPaginated(null, 1, 2)`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data mahasiswa aktif, join prodi/email, dan total count yang valid.

### `TC-ADM-MHS-004` — Pencarian mahasiswa berdasarkan keyword
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getAll()` (`models/MahasiswaModel.php`)
- **Prasyarat (*Preconditions*):** Record mahasiswa bernama `Ahmad` / NIM `2207411001` tersedia.
- **Data Uji (*Test Data*):** Keyword `'Ahmad'` dan NIM `'2207411001'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaModel())->getAll('Ahmad')`.
  2. Panggil `(new MahasiswaModel())->getAll('2207411001')`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan record mahasiswa yang sesuai keyword dan mengecualikan baris lain.

### `TC-ADM-MHS-005` — Mengambil detail mahasiswa berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getById()` (`models/MahasiswaModel.php`)
- **Prasyarat (*Preconditions*):** UUID mahasiswa aktif ada pada database.
- **Data Uji (*Test Data*):** UUID mahasiswa valid dari seeder (`'55555555-5555-4555-8555-555555555501'`).
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaModel())->getById($validId)`.
  2. Verifikasi field profil (`nim`, `nama_lengkap`, `email`, `prodi_id`, `is_active`).
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array asosiatif lengkap profil mahasiswa dan akun `users`.

### `TC-ADM-MHS-006` — Mengambil detail mahasiswa dengan UUID tidak valid menghasilkan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getById()`, `Mahasiswa::detail()` (`controllers/admin/Mahasiswa.php`)
- **Prasyarat (*Preconditions*):** Session terautentikasi sebagai `admin`.
- **Data Uji (*Test Data*):** String bukan UUID `'invalid-id'` dan UUID tidak terdaftar.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `MahasiswaModel::getById('invalid-id')`.
  2. Panggil `detail('invalid-id')` melalui controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Model mengembalikan `null` dan controller memicu HTTP `404`.

### `TC-ADM-MHS-007` — Menambahkan akun mahasiswa baru secara atomik
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::store()`, `MahasiswaModel::create()` (`controllers/admin/Mahasiswa.php`, `models/MahasiswaModel.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; `prodi_id` valid tersedia.
- **Data Uji (*Test Data*):** `email = 'mhs.baru@spirit.ac.id'`, `password = 'Password123!'`, `nim = '2407411099'`, `nama_lengkap = 'Budi Santoso'`, `kelas = 'TI-4A'`, `angkatan = '2024'`, `nama_ortu = 'Slamet'`, `no_telp_ortu = '081234567890'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Isi `$_POST` dengan payload valid dan panggil `store()`.
  2. Periksa tabel `users` dan `mahasiswa` untuk record baru.
- **Hasil yang Diharapkan (*Expected Result*):** Akun `users` (`role = 'mahasiswa'`) dan baris `mahasiswa` terbuat dalam 1 transaksi atomik, lalu redirect ke `/admin/mahasiswa`.

### `TC-ADM-MHS-008` — Gagal menambah mahasiswa jika field wajib kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::store()` (`controllers/admin/Mahasiswa.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `$_POST = ['email' => '', 'password' => '', 'nim' => '', 'nama_lengkap' => '']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Kirim `$_POST` dengan field wajib kosong ke `store()`.
  2. Periksa flash `errors` dan redirect target.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan, menyimpan daftar error validasi ke session flash, dan redirect ke `/admin/mahasiswa/create`.

### `TC-ADM-MHS-009` — Gagal menambah mahasiswa jika password kurang dari 8 karakter
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `Mahasiswa::store()` (`controllers/admin/Mahasiswa.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** Payload valid dengan `password = '1234567'` (7 karakter).
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST['password'] = '1234567'` dan panggil `store()`.
  2. Periksa isi flash `errors['password']`.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan dengan pesan `'Password minimal terdiri dari 8 karakter.'`.

### `TC-ADM-MHS-010` — Gagal menambah mahasiswa jika NIM atau Email sudah terdaftar
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaModel::isNimExists()`, `MahasiswaModel::isEmailExists()`, `Mahasiswa::store()`
- **Prasyarat (*Preconditions*):** Terdapat mahasiswa aktif dengan NIM dan Email yang sudah tersimpan.
- **Data Uji (*Test Data*):** `email` duplikat dan `nim` duplikat milik mahasiswa seeder.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji `isNimExists()` dan `isEmailExists()`.
  2. Panggil `store()` menggunakan email/NIM yang sudah ada.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan dengan pesan error keunikan NIM/Email di flash session.

### `TC-ADM-MHS-011` — Memperbarui data mahasiswa tanpa mengubah password
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::update()`, `MahasiswaModel::update()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; record mahasiswa valid ada di database.
- **Data Uji (*Test Data*):** Payload update dengan `password = ''` dan perubahan `nama_lengkap` / `kelas`.
- **Langkah Pengujian (*Test Steps*):**
  1. Catat `password_hash` awal di tabel `users`.
  2. Panggil `update($id)` dengan `password` kosong.
  3. Bandingkan data profil baru dan `password_hash` lama.
- **Hasil yang Diharapkan (*Expected Result*):** Data profil mahasiswa terupdate dan `password_hash` lama tetap dipertahankan.

### `TC-ADM-MHS-012` — Memperbarui data mahasiswa sekaligus mengganti password baru & status aktif
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Mahasiswa::update()`, `MahasiswaModel::update()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; record mahasiswa aktif tersedia.
- **Data Uji (*Test Data*):** `password = 'PasswordBaru2026!'` (`>= 8` karakter) dan `is_active = '0'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `update($id)` dengan password baru dan `is_active = '0'`.
  2. Verifikasi `password_verify('PasswordBaru2026!', $user['password_hash'])` dan status `is_active`.
- **Hasil yang Diharapkan (*Expected Result*):** Hash password di `users` berganti sesuai password baru dan status `is_active` berubah ke `false`.

### `TC-ADM-MHS-013` — Gagal memperbarui jika NIM atau Email bentrok dengan mahasiswa lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaModel::isNimExists()`, `MahasiswaModel::isEmailExists()`, `Mahasiswa::update()`
- **Prasyarat (*Preconditions*):** Minimal 2 record mahasiswa aktif di database.
- **Data Uji (*Test Data*):** Edit mahasiswa #1 menggunakan `nim` dan `email` milik mahasiswa #2.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `update($mhs1Id)` dengan NIM/Email mahasiswa #2.
  2. Periksa flash `errors` dan status redirect.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak update, mempertahankan data lama mahasiswa #1, dan mengembalikan flash error bentrok.

### `TC-ADM-MHS-014` — Soft delete akun mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::delete()`, `MahasiswaModel::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; ID mahasiswa valid tersedia.
- **Data Uji (*Test Data*):** UUID mahasiswa valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `delete($id)` melalui controller Admin Mahasiswa.
  2. Cek `deleted_at` di tabel `mahasiswa` & `users`, serta status `users.is_active`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengisi timestamp `deleted_at` pada `mahasiswa` dan `users`, menonaktifkan `is_active`, serta mengarahkan ke `/admin/mahasiswa` dengan flash `success`.

# Test Cases: Dosen Profile View and Edit (`Dosen Profile`)

- **Modul / Kategori Scrum:** Dosen Profile View and Edit (`controllers/Profile.php`, `models/ProfileModel.php` untuk role `dosen`)
- **Group Key (CLI Runner):** `dosen-profile`
- **File Script Otomatis:** `test/case/DosenProfileTest.php`
- **Target Komponen Backend:**
  - `ProfileModel::getProfile(string $userId)` (cabang `role === 'dosen'`)
  - `ProfileModel::updateProfile(string $userId, array $data)` (cabang `role === 'dosen'`)
  - `ProfileModel::isEmailExists()`, `ProfileModel::isNipExists()`, `ProfileModel::isNidnExists()`, `ProfileModel::getDefaultProdiId()`
  - `Profile::__construct()`, `Profile::index()` (`GET /profile`), `Profile::edit()` (`GET /profile/edit`), `Profile::update()` (`POST /profile/update`)

---

## Ringkasan Skenario Pengujian

| ID Test Case | Judul Skenario | Kategori | Prioritas | Target Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-DSN-PRF-001` | Akses halaman profil dosen tanpa login diarahkan ke `/login` | RBAC | P0 (Critical) | `Profile::__construct()` |
| `TC-DSN-PRF-002` | Melihat profil lengkap dosen aktif beserta informasi program studi | Positif | P0 (Critical) | `GET /profile`, `ProfileModel::getProfile()` |
| `TC-DSN-PRF-003` | Melihat profil dosen yang belum memiliki baris di tabel `dosen` (Fallback) | Boundary | P2 (Medium) | `ProfileModel::getProfile()` |
| `TC-DSN-PRF-004` | Memperbarui profil dosen (nama, gelar depan/belakang, NIP, NIDN, email) tanpa ubah password | Positif | P0 (Critical) | `POST /profile/update`, `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-005` | Memperbarui profil dosen dengan mengosongkan gelar depan & gelar belakang (`NULL`) | Positif | P2 (Medium) | `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-006` | Memperbarui profil dosen sekaligus mengganti password baru (>= 6 karakter) & sinkronisasi session | Positif | P0 (Critical) | `POST /profile/update`, `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-007` | Gagal memperbarui profil dosen jika field wajib kosong (`email`, `nama_lengkap`, `nip`, `nidn`) | Negatif | P0 (Critical) | `POST /profile/update` (`Profile::update()`) |
| `TC-DSN-PRF-008` | Gagal memperbarui profil dosen jika NIP sudah digunakan oleh dosen lain | Negatif | P0 (Critical) | `ProfileModel::isNipExists()`, `Profile::update()` |
| `TC-DSN-PRF-009` | Gagal memperbarui profil dosen jika NIDN sudah digunakan oleh dosen lain | Negatif | P0 (Critical) | `ProfileModel::isNidnExists()`, `Profile::update()` |
| `TC-DSN-PRF-010` | Gagal memperbarui profil dosen jika Email sudah digunakan oleh akun lain | Negatif | P0 (Critical) | `ProfileModel::isEmailExists()`, `Profile::update()` |
| `TC-DSN-PRF-011` | Gagal memperbarui profil dosen jika panjang field melebihi batas (`nip`, `nidn`, `nama`, `gelar`) | Boundary | P1 (High) | `POST /profile/update` (`Profile::update()`) |
| `TC-DSN-PRF-012` | Pengalihan halaman kembali (`redirectBack`) berdasarkan `from_page=edit` vs `profile` saat error | Positif | P2 (Medium) | `Profile::update()` |
| `TC-DSN-PRF-013` | Auto-insert baris `dosen` baru dengan `getDefaultProdiId()` saat user dosen pertama kali update profil | Boundary | P1 (High) | `ProfileModel::updateProfile()`, `getDefaultProdiId()` |

---

## Detail Test Case

### `TC-DSN-PRF-001` — Akses halaman profil dosen tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-AUTH-GUARD`
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Request `GET /profile`
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller `Profile` tanpa login.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `login_error` berisi `'Silakan login terlebih dahulu.'` dan redirect ke `Location: /login`.

### `TC-DSN-PRF-002` — Melihat profil lengkap dosen aktif beserta informasi program studi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-VIEW`
- **Prasyarat (*Preconditions*):** Login sebagai dosen aktif yang terdaftar di tabel `users` dan `dosen` serta terhubung ke `prodi`.
- **Data Uji (*Test Data*):** `userId` dosen aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::getProfile($userId)`.
  2. Panggil `Profile::index()` dan `Profile::edit()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan array profil berisi `user_id`, `email`, `role = 'dosen'`, `dosen_id`, `nip`, `nidn`, `nama_lengkap`, `gelar_depan`, `gelar_belakang`, `prodi_id`, `nama_prodi`, `kode_prodi`, `jenjang`.

### `TC-DSN-PRF-003` — Melihat profil dosen yang belum memiliki baris di tabel `dosen` (Fallback)
- **Kategori:** Boundary
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-VIEW-FALLBACK`
- **Prasyarat (*Preconditions*):** User `dosen@spirit.ac.id` hasil `UserSeeder` hanya ada di tabel `users` tanpa baris di tabel `dosen`.
- **Data Uji (*Test Data*):** `userId` dosen tanpa baris detail di tabel `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::getProfile($userId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan fallback default: `dosen_id => null`, `nama_lengkap => 'Dosen'`, `nip => ''`, `nidn => ''`, `gelar_depan => ''`, `gelar_belakang => ''`, `prodi_id => null`, `nama_prodi => '-'`.

### `TC-DSN-PRF-004` — Memperbarui profil dosen (nama, gelar depan/belakang, NIP, NIDN, email) tanpa ubah password
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-UPDATE`
- **Prasyarat (*Preconditions*):** Login sebagai dosen aktif.
- **Data Uji (*Test Data*):**
  - `email => 'dosen.edited@spirit.ac.id'`, `password => ''`, `password_confirmation => ''`, `nama_lengkap => 'Dr. Hendro Wibowo'`, `gelar_depan => 'Dr.'`, `gelar_belakang => 'S.T., M.Kom.'`, `nip => '198203032008011005'`, `nidn => '0003038205'`, `from_page => 'edit'`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan data uji.
  2. Panggil `ProfileModel::getProfile($userId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Data di tabel `users` dan `dosen` diperbarui dalam satu transaksi PDO.
  - Flash `success` berisi `'Profil berhasil diperbarui.'` dan redirect ke `/profile`.

### `TC-DSN-PRF-005` — Memperbarui profil dosen dengan mengosongkan gelar depan & gelar belakang (`NULL`)
- **Kategori:** Positif
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-UPDATE-NULL-GELAR`
- **Prasyarat (*Preconditions*):** Dosen sebelumnya memiliki `gelar_depan` dan `gelar_belakang`.
- **Data Uji (*Test Data*):** `gelar_depan => '   '`, `gelar_belakang => ''`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::updateProfile($userId, $data)`.
  2. Ambil kembali profil dengan `ProfileModel::getProfile($userId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `gelar_depan` dan `gelar_belakang` disimpan sebagai `null` di database ketika dikosongkan.

### `TC-DSN-PRF-006` — Memperbarui profil dosen sekaligus mengganti password baru (>= 6 karakter) & sinkronisasi session
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-UPDATE-PASSWORD`
- **Prasyarat (*Preconditions*):** Login sebagai dosen aktif.
- **Data Uji (*Test Data*):** `email => 'dosen.sync@spirit.ac.id'`, `password => 'dosenpass6'`, `password_confirmation => 'dosenpass6'`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()`.
  2. Periksa `$_SESSION['auth']['email']` dan verifikasi password baru dengan `LoginModel::findActiveUserByEmail()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `$_SESSION['auth']['email']` menjadi `'dosen.sync@spirit.ac.id'`.
  - `password_verify('dosenpass6', $user['password_hash'])` bernilai `true`.

### `TC-DSN-PRF-007` — Gagal memperbarui profil dosen jika field wajib kosong (`email`, `nama_lengkap`, `nip`, `nidn`)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-VALIDATION-REQUIRED`
- **Prasyarat (*Preconditions*):** Login sebagai dosen.
- **Data Uji (*Test Data*):** `$_POST = ['email' => '', 'nama_lengkap' => '', 'nip' => '', 'nidn' => '', 'from_page' => 'edit']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()`.
  2. Ambil `Auth::pullFlash('errors')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` berisi `'Email wajib diisi.'`, `'Nama lengkap wajib diisi.'`, `'NIP wajib diisi.'`, dan `'NIDN wajib diisi.'`.
  - Redirect ke `/profile/edit`.

### `TC-DSN-PRF-008` — Gagal memperbarui profil dosen jika NIP sudah digunakan oleh dosen lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-UNIQUE-NIP`
- **Prasyarat (*Preconditions*):** Terdapat Dosen 1 dan Dosen 2 dengan NIP berbeda.
- **Data Uji (*Test Data*):** Dosen 1 mengisi `nip` dengan NIP milik Dosen 2.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` sebagai Dosen 1.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `ProfileModel::isNipExists($nipDosen2, $dosen1Id)` mengembalikan `true`.
  - Flash `errors` memuat `'NIP sudah digunakan oleh dosen lain.'`.

### `TC-DSN-PRF-009` — Gagal memperbarui profil dosen jika NIDN sudah digunakan oleh dosen lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-UNIQUE-NIDN`
- **Prasyarat (*Preconditions*):** Terdapat Dosen 1 dan Dosen 2 dengan NIDN berbeda.
- **Data Uji (*Test Data*):** Dosen 1 mengisi `nidn` dengan NIDN milik Dosen 2.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` sebagai Dosen 1.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `ProfileModel::isNidnExists($nidnDosen2, $dosen1Id)` mengembalikan `true`.
  - Flash `errors` memuat `'NIDN sudah digunakan oleh dosen lain.'`.

### `TC-DSN-PRF-010` — Gagal memperbarui profil dosen jika Email sudah digunakan oleh akun lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-UNIQUE-EMAIL`
- **Prasyarat (*Preconditions*):** Terdapat user lain dengan email `'admin@spirit.ac.id'`.
- **Data Uji (*Test Data*):** Dosen mengubah email menjadi `'admin@spirit.ac.id'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` sebagai Dosen.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat `'Email sudah digunakan oleh akun lain.'`.

### `TC-DSN-PRF-011` — Gagal memperbarui profil dosen jika panjang field melebihi batas (`nip`, `nidn`, `nama`, `gelar`)
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-MAXLENGTH`
- **Prasyarat (*Preconditions*):** Login sebagai dosen.
- **Data Uji (*Test Data*):**
  - `nama_lengkap` = 151 karakter
  - `nip` = 21 karakter
  - `nidn` = 21 karakter
  - `gelar_depan` = 51 karakter
  - `gelar_belakang` = 51 karakter
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan kelima field melampaui batas maksimum.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat:
    - `'Nama lengkap maksimal 150 karakter.'`
    - `'NIP maksimal 20 karakter.'`
    - `'NIDN maksimal 20 karakter.'`
    - `'Gelar depan maksimal 50 karakter.'`
    - `'Gelar belakang maksimal 50 karakter.'`

### `TC-DSN-PRF-012` — Pengalihan halaman kembali (`redirectBack`) berdasarkan `from_page=edit` vs `profile` saat error
- **Kategori:** Positif
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-REDIRECT-BACK`
- **Prasyarat (*Preconditions*):** Login sebagai dosen.
- **Data Uji (*Test Data*):**
  - Kasus A: `$_POST = ['from_page' => 'edit', 'email' => '']`
  - Kasus B: `$_POST = ['from_page' => 'profile', 'email' => '']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` untuk Kasus A dan Kasus B.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Kasus A mengarahkan ke `Location: /profile/edit`.
  - Kasus B mengarahkan ke `Location: /profile`.

### `TC-DSN-PRF-013` — Auto-insert baris `dosen` baru dengan `getDefaultProdiId()` saat user dosen pertama kali update profil
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PRF-FIRST-TIME-INSERT`
- **Prasyarat (*Preconditions*):** User `dosen@spirit.ac.id` belum memiliki baris di tabel `dosen`, dan tabel `prodi` memiliki minimal 1 program studi aktif.
- **Data Uji (*Test Data*):** `email => 'dosen@spirit.ac.id'`, `nama_lengkap => 'Dosen Seeder Baru'`, `nip => '199101012022031001'`, `nidn => '0001019101'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::updateProfile($userId, $data)`.
  2. Panggil `ProfileModel::getProfile($userId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `ProfileModel::updateProfile()` mengeksekusi `INSERT INTO dosen` menggunakan `prodi_id` dari `getDefaultProdiId()`.
  - `getProfile($userId)` kini memiliki `dosen_id` tidak `null` dan `prodi_id` valid.

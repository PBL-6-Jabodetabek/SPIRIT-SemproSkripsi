# Test Cases: Admin Dosen CRUD (`Dosen CRUD`)

- **Modul / Kategori Scrum:** Dosen CRUD (`controllers/admin/Dosen.php`, `controllers/Dosen.php`, `models/DosenModel.php`)
- **Group Key (CLI Runner):** `dosen-crud`
- **File Script Otomatis:** `test/case/DosenCrudTest.php`
- **Target Komponen Backend:**
  - `DosenModel::getAll()`, `DosenModel::countAll()`, `DosenModel::getPaginated()`, `DosenModel::getById()`, `DosenModel::getAllProdi()`
  - `DosenModel::isEmailExists()`, `DosenModel::isNipExists()`, `DosenModel::isNidnExists()`
  - `DosenModel::create()`, `DosenModel::update()`, `DosenModel::delete()`, `DosenModel::formatNamaGelar()`
  - `Dosen::__construct()`, `Dosen::index()`, `Dosen::detail()`, `Dosen::create()`, `Dosen::store()`, `Dosen::edit()`, `Dosen::update()`, `Dosen::delete()`

---

## Ringkasan Skenario Pengujian

| ID Test Case | Judul Skenario | Kategori | Prioritas | Target Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-DSN-001` | Akses modul Admin Dosen tanpa login ditolak dan diarahkan ke `/login` | RBAC | P0 (Critical) | `Dosen::__construct()` |
| `TC-DSN-002` | Akses modul Admin Dosen oleh role `dosen` atau `mahasiswa` ditolak dengan HTTP 403 | RBAC | P0 (Critical) | `Dosen::__construct()` (`Auth::hasRole('admin')`) |
| `TC-DSN-003` | Mengambil daftar dosen aktif dengan pagination dan perhitungan total data | Positif | P1 (High) | `DosenModel::getPaginated()`, `DosenModel::countAll()` |
| `TC-DSN-004` | Pencarian dosen berdasarkan keyword nama, NIP, NIDN, email, atau nama prodi | Positif | P1 (High) | `DosenModel::getPaginated()`, `DosenModel::getAll()` |
| `TC-DSN-005` | Validasi batas halaman pagination (`page < 1`, `page > totalPages`, `per_page > 100`) | Boundary | P2 (Medium) | `Dosen::index()`, `DosenModel::getPaginated()` |
| `TC-DSN-006` | Mengambil detail dosen berdasarkan UUID valid | Positif | P1 (High) | `DosenModel::getById()`, `GET /admin/dosen/{id}` |
| `TC-DSN-007` | Mengambil detail dosen dengan UUID tidak valid atau tidak ditemukan menghasilkan `null` / 404 | Negatif | P1 (High) | `DosenModel::getById()`, `Dosen::detail()` |
| `TC-DSN-008` | Menambahkan akun dosen baru beserta akun `users` secara atomik | Positif | P0 (Critical) | `POST /admin/dosen/store`, `DosenModel::create()` |
| `TC-DSN-009` | Gagal menambah dosen jika field wajib kosong (email, password, NIP, NIDN, nama, prodi) | Negatif | P0 (Critical) | `POST /admin/dosen/store` (`Dosen::store()`) |
| `TC-DSN-010` | Gagal menambah dosen jika password kurang dari 8 karakter | Boundary | P1 (High) | `POST /admin/dosen/store` (`Dosen::store()`) |
| `TC-DSN-011` | Gagal menambah dosen jika NIP/NIDN > 20 karakter atau nama lengkap > 150 karakter | Boundary | P1 (High) | `POST /admin/dosen/store` (`Dosen::store()`) |
| `TC-DSN-012` | Gagal menambah dosen jika Email, NIP, atau NIDN sudah terdaftar | Negatif | P0 (Critical) | `DosenModel::isEmailExists()`, `isNipExists()`, `isNidnExists()` |
| `TC-DSN-013` | Memperbarui data dosen tanpa mengubah password | Positif | P0 (Critical) | `POST /admin/dosen/{id}/update`, `DosenModel::update()` |
| `TC-DSN-014` | Memperbarui data dosen sekaligus mengganti password baru (>= 8 karakter) & status aktif | Positif | P1 (High) | `POST /admin/dosen/{id}/update`, `DosenModel::update()` |
| `TC-DSN-015` | Gagal memperbarui dosen jika Email, NIP, atau NIDN bentrok dengan dosen lain | Negatif | P0 (Critical) | `POST /admin/dosen/{id}/update` (`excludeId` check) |
| `TC-DSN-016` | Validasi panjang `gelar_depan` dan `gelar_belakang` (> 50 karakter) terhadap batas DB | Boundary | P2 (Medium) | `Dosen::store()`, `Dosen::update()` |
| `TC-DSN-017` | Soft delete akun dosen menonaktifkan `users.is_active` dan mengisi `deleted_at` | Positif | P0 (Critical) | `POST /admin/dosen/{id}/delete`, `DosenModel::delete()` |
| `TC-DSN-018` | Pemformatan nama lengkap dan gelar akademik (`DosenModel::formatNamaGelar`) | Positif | P2 (Medium) | `DosenModel::formatNamaGelar()` |

---

## Detail Test Case

### `TC-DSN-001` — Akses modul Admin Dosen tanpa login ditolak dan diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-RBAC-UNAUTH`
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Request `GET /admin/dosen`
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller `Dosen` (`controllers/admin/Dosen.php`) tanpa session login.
  2. Periksa flash message `login_error` dan header `Location`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `login_error` berisi `'Silakan login terlebih dahulu.'`.
  - Redirect menuju `Location: /login`.

### `TC-DSN-002` — Akses modul Admin Dosen oleh role `dosen` atau `mahasiswa` ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-RBAC-NONADMIN`
- **Prasyarat (*Preconditions*):** Login sebagai `role = 'dosen'` atau `role = 'mahasiswa'`.
- **Data Uji (*Test Data*):** `$_SESSION['auth'] = ['id' => '...', 'email' => 'dosen@spirit.ac.id', 'role' => 'dosen']`
- **Langkah Pengujian (*Test Steps*):**
  1. Akses controller `admin/Dosen.php` dengan sesi non-admin.
  2. Periksa HTTP status code dan output halaman error.
- **Hasil yang Diharapkan (*Expected Result*):**
  - HTTP response code adalah `403`.
  - Merender halaman `views/errors/403.php`.

### `TC-DSN-003` — Mengambil daftar dosen aktif dengan pagination dan perhitungan total data
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-LIST-PAGINATION`
- **Prasyarat (*Preconditions*):** Terdapat minimal 3 data dosen aktif dan 1 data dosen soft-deleted di database.
- **Data Uji (*Test Data*):** `page = 1`, `perPage = 2`, `search = null`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::countAll()`.
  2. Panggil `DosenModel::getPaginated(null, 1, 2)` dan `DosenModel::getPaginated(null, 2, 2)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `countAll()` hanya menghitung dosen yang `d.deleted_at IS NULL AND u.deleted_at IS NULL`.
  - Halaman 1 mengembalikan maksimal 2 baris terurut berdasarkan `nama_lengkap ASC`.

### `TC-DSN-004` — Pencarian dosen berdasarkan keyword nama, NIP, NIDN, email, atau nama prodi
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-SEARCH`
- **Prasyarat (*Preconditions*):** Terdapat dosen dengan nama `'Budi Santoso'`, NIP `'198501012010121001'`, NIDN `'0001018501'`, prodi `'Teknik Informatika'`.
- **Data Uji (*Test Data*):** Keyword `'budi'`, `'19850101'`, `'0001018501'`, `'informatika'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::getAll($keyword)` dan `DosenModel::countAll($keyword)` untuk masing-masing keyword.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Pencarian case-insensitive (`ILIKE`) menemukan data dosen yang sesuai pada kolom `nama_lengkap`, `nip`, `nidn`, `email`, maupun `nama_prodi`.

### `TC-DSN-005` — Validasi batas halaman pagination (`page < 1`, `page > totalPages`, `per_page > 100`)
- **Kategori:** Boundary
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-PAGINATION-BOUNDS`
- **Prasyarat (*Preconditions*):** Login sebagai Admin, terdapat data dosen aktif.
- **Data Uji (*Test Data*):** `$_GET = ['page' => -5, 'per_page' => 500]` dan `$_GET = ['page' => 999, 'per_page' => 10]`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::getPaginated(null, -5, 500)`.
  2. Jalankan logika normalisasi halaman pada `Dosen::index()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `page` dinormalisasi minimal `1` dan maksimal `totalPages`.
  - `perPage` dibatasi antara `1` hingga `100`.

### `TC-DSN-006` — Mengambil detail dosen berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-DETAIL`
- **Prasyarat (*Preconditions*):** Terdapat dosen aktif dengan UUID valid.
- **Data Uji (*Test Data*):** UUID dosen aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::getById($id)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan array asosiatif berisi `id`, `nip`, `nidn`, `nama_lengkap`, `gelar_depan`, `gelar_belakang`, `prodi_id`, `user_id`, `email`, `is_active`, `role`, `kode_prodi`, `nama_prodi`, `jenjang`.

### `TC-DSN-007` — Mengambil detail dosen dengan UUID tidak valid atau tidak ditemukan menghasilkan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-DETAIL-NOTFOUND`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):** ID `'bukan-uuid'` dan UUID acak `'00000000-0000-4000-8000-000000000999'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::getById('bukan-uuid')` dan `DosenModel::getById('00000000-0000-4000-8000-000000000999')`.
  2. Panggil `Dosen::detail()` dengan ID tersebut.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `DosenModel::getById()` mengembalikan `null` tanpa memicu query SQL error jika UUID tidak valid (`Uuid::isValid()`).
  - `Dosen::detail()` mengembalikan HTTP 404.

### `TC-DSN-008` — Menambahkan akun dosen baru beserta akun `users` secara atomik
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-CREATE-ATOMIC`
- **Prasyarat (*Preconditions*):** Login sebagai Admin, tersedia `prodi_id` valid.
- **Data Uji (*Test Data*):**
  - `email => 'dosen.baru@spirit.ac.id'`, `password => 'rahasia123'`, `nip => '199002022020121002'`, `nidn => '0002029002'`, `nama_lengkap => 'Siti Aminah'`, `gelar_depan => 'Dr.'`, `gelar_belakang => 'S.Kom., M.Kom.'`, `prodi_id => <valid_uuid>`, `is_active => 1`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::create($data)` atau `Dosen::store()`.
  2. Periksa data dosen baru menggunakan `DosenModel::getById($newDosenId)` dan cek `LoginModel::findActiveUserByEmail('dosen.baru@spirit.ac.id')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Baris baru terbentuk di tabel `users` (`role = 'dosen'`, password di-hash dengan bcrypt) dan tabel `dosen` dalam satu transaksi.
  - Flash `success` berisi `'Akun dosen Siti Aminah berhasil ditambahkan.'` dan redirect ke `/admin/dosen`.

### `TC-DSN-009` — Gagal menambah dosen jika field wajib kosong (email, password, NIP, NIDN, nama, prodi)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-VALIDATION-REQUIRED`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):** `$_POST = ['email' => '', 'password' => '', 'nip' => '', 'nidn' => '', 'nama_lengkap' => '', 'prodi_id' => '']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Dosen::store()` dengan seluruh field wajib dikosongkan.
  2. Periksa `Auth::pullFlash('errors')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Tidak ada data dosen baru yang tersimpan.
  - Flash `errors` memuat 6 pesan validasi: `'Email wajib diisi.'`, `'Password akun wajib diisi.'`, `'NIP wajib diisi.'`, `'NIDN wajib diisi.'`, `'Nama lengkap wajib diisi.'`, `'Program Studi wajib dipilih.'`.
  - Redirect kembali ke `/admin/dosen/create`.

### `TC-DSN-010` — Gagal menambah dosen jika password kurang dari 8 karakter
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-VALIDATION-PASSWORD-MIN`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):** `password = '1234567'` (7 karakter)
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Dosen::store()` dengan `password` 7 karakter dan field lain valid.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` berisi `'Password minimal terdiri dari 8 karakter.'`.
  - Redirect ke `/admin/dosen/create`.

### `TC-DSN-011` — Gagal menambah dosen jika NIP/NIDN > 20 karakter atau nama lengkap > 150 karakter
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-VALIDATION-MAXLENGTH`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):**
  - `nip` = 21 karakter (`str_repeat('1', 21)`)
  - `nidn` = 21 karakter (`str_repeat('2', 21)`)
  - `nama_lengkap` = 151 karakter (`str_repeat('A', 151)`)
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Dosen::store()` dengan data melebihi batas maksimum karakter.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat `'NIP maksimal 20 karakter.'`, `'NIDN maksimal 20 karakter.'`, dan `'Nama lengkap maksimal 150 karakter.'`.

### `TC-DSN-012` — Gagal menambah dosen jika Email, NIP, atau NIDN sudah terdaftar
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-VALIDATION-UNIQUE`
- **Prasyarat (*Preconditions*):** Sudah ada dosen dengan email `'dosen1@spirit.ac.id'`, NIP `'198501012010121001'`, NIDN `'0001018501'`.
- **Data Uji (*Test Data*):** Input `store()` menggunakan email, NIP, dan NIDN yang sama.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Dosen::store()` dengan email, NIP, dan NIDN duplikat.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat `'Email sudah terdaftar untuk pengguna lain.'`, `'NIP sudah terdaftar.'`, dan `'NIDN sudah terdaftar.'`.

### `TC-DSN-013` — Memperbarui data dosen tanpa mengubah password
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-UPDATE-NOPASS`
- **Prasyarat (*Preconditions*):** Terdapat dosen aktif di database.
- **Data Uji (*Test Data*):** `password = ''` (kosong), `nama_lengkap = 'Budi Santoso Updated'`, email/NIP/NIDN tetap milik dosen tersebut.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::update($id, $data)` atau `Dosen::update($id)` dengan `password` kosong.
  2. Verifikasi data dosen dan pastikan hash password lama di tabel `users` tidak berubah.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `nama_lengkap` berhasil diperbarui tanpa error keunikan pada email/NIP/NIDN miliknya sendiri.
  - Password lama tetap berlaku untuk login.

### `TC-DSN-014` — Memperbarui data dosen sekaligus mengganti password baru (>= 8 karakter) & status aktif
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-UPDATE-WITHPASS`
- **Prasyarat (*Preconditions*):** Terdapat dosen aktif di database.
- **Data Uji (*Test Data*):** `password = 'newpass888'`, `is_active = 0`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::update($id, $data)` dengan password baru dan `is_active = 0`.
  2. Periksa hash password baru dan status `is_active` di tabel `users`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `password_verify('newpass888', $user['password_hash'])` bernilai `true`.
  - Status `is_active` pada tabel `users` berubah menjadi `false`.

### `TC-DSN-015` — Gagal memperbarui dosen jika Email, NIP, atau NIDN bentrok dengan dosen lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-UPDATE-UNIQUE-CONFLICT`
- **Prasyarat (*Preconditions*):** Terdapat Dosen A dan Dosen B di database.
- **Data Uji (*Test Data*):** Update Dosen A menggunakan email, NIP, dan NIDN milik Dosen B, serta `password = 'short'` (5 karakter).
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Dosen::update($idDosenA)` dengan data milik Dosen B.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat `'Email sudah digunakan oleh akun lain.'`, `'Password baru minimal terdiri dari 8 karakter.'`, `'NIP sudah digunakan oleh dosen lain.'`, dan `'NIDN sudah digunakan oleh dosen lain.'`.
  - Redirect ke `/admin/dosen/{id}/edit`.

### `TC-DSN-016` — Validasi panjang `gelar_depan` dan `gelar_belakang` (> 50 karakter) terhadap batas DB
- **Kategori:** Boundary
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-VALIDATION-GELAR-LENGTH`
- **Prasyarat (*Preconditions*):** Kolom `gelar_depan` dan `gelar_belakang` pada tabel `dosen` bertipe `VARCHAR(50)`.
- **Data Uji (*Test Data*):** `gelar_depan = str_repeat('G', 55)`, `gelar_belakang = str_repeat('B', 55)`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Dosen::store()` dengan `gelar_depan` dan `gelar_belakang` sepanjang 55 karakter.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Controller seharusnya menolak input > 50 karakter dengan pesan validasi yang ramah pengguna (seperti pada `Profile.php`: `'Gelar depan maksimal 50 karakter.'` dan `'Gelar belakang maksimal 50 karakter.'`) sebelum mencapai query database.

### `TC-DSN-017` — Soft delete akun dosen menonaktifkan `users.is_active` dan mengisi `deleted_at`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-SOFT-DELETE`
- **Prasyarat (*Preconditions*):** Terdapat dosen aktif di database.
- **Data Uji (*Test Data*):** UUID dosen aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::delete($id)` atau `Dosen::delete($id)`.
  2. Panggil `DosenModel::getById($id)` dan `LoginModel::findActiveUserByEmail($email)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `DosenModel::getById($id)` mengembalikan `null` karena `d.deleted_at` telah terisi.
  - `LoginModel::findActiveUserByEmail($email)` mengembalikan `null` karena `u.deleted_at` terisi dan `u.is_active = FALSE`.

### `TC-DSN-018` — Pemformatan nama lengkap dan gelar akademik (`DosenModel::formatNamaGelar`)
- **Kategori:** Positif
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-DSN-FORMAT-NAMA-GELAR`
- **Prasyarat (*Preconditions*):** Class `DosenModel` tersedia.
- **Data Uji (*Test Data*):**
  - Kasus 1: `['gelar_depan' => 'Dr.', 'nama_lengkap' => 'Budi Santoso', 'gelar_belakang' => 'S.Kom., M.T.']`
  - Kasus 2: `['gelar_depan' => '', 'nama_lengkap' => 'Budi Santoso', 'gelar_belakang' => 'M.Kom.']`
  - Kasus 3: `['gelar_depan' => 'Prof.', 'nama_lengkap' => 'Budi Santoso', 'gelar_belakang' => '']`
  - Kasus 4: `['gelar_depan' => null, 'nama_lengkap' => 'Budi Santoso', 'gelar_belakang' => null]`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `DosenModel::formatNamaGelar()` untuk keempat kasus.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Kasus 1: `'Dr. Budi Santoso, S.Kom., M.T.'`
  - Kasus 2: `'Budi Santoso, M.Kom.'`
  - Kasus 3: `'Prof. Budi Santoso'`
  - Kasus 4: `'Budi Santoso'`

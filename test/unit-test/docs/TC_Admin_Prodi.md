# Test Cases: Admin Program Studi CRUD (`Prodi CRUD`)

- **Modul / Kategori Scrum:** Prodi CRUD (`controllers/admin/Prodi.php`, `models/ProdiModel.php`)
- **Group Key (CLI Runner):** `prodi-crud`
- **File Script Otomatis:** `test/case/ProdiCrudTest.php`
- **Target Komponen Backend:**
  - `ProdiModel::getAll()`, `ProdiModel::countAll()`, `ProdiModel::getPaginated()`, `ProdiModel::getById()`
  - `ProdiModel::isKodeProdiExists()`, `ProdiModel::create()`, `ProdiModel::update()`, `ProdiModel::delete()`, `ProdiModel::countRelations()`
  - `Prodi::__construct()`, `Prodi::index()`, `Prodi::detail()`, `Prodi::create()`, `Prodi::store()`, `Prodi::edit()`, `Prodi::update()`, `Prodi::delete()`

---

## Ringkasan Skenario Pengujian

| ID Test Case | Judul Skenario | Kategori | Prioritas | Target Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-PRD-001` | Akses modul Admin Prodi tanpa login diarahkan ke `/login` | RBAC | P0 (Critical) | `Prodi::__construct()` |
| `TC-PRD-002` | Akses modul Admin Prodi oleh role non-admin (`dosen`, `mahasiswa`) ditolak dengan HTTP 403 | RBAC | P0 (Critical) | `Prodi::__construct()` (`Auth::hasRole('admin')`) |
| `TC-PRD-003` | Mengambil daftar prodi aktif beserta agregasi `total_mahasiswa` & `total_dosen` | Positif | P1 (High) | `ProdiModel::getPaginated()`, `ProdiModel::countAll()` |
| `TC-PRD-004` | Pencarian prodi berdasarkan `kode_prodi`, `nama_prodi`, atau `jenjang` | Positif | P1 (High) | `ProdiModel::getPaginated()`, `ProdiModel::getAll()` |
| `TC-PRD-005` | Mengambil detail prodi berdasarkan UUID valid | Positif | P1 (High) | `ProdiModel::getById()`, `GET /admin/prodi/{id}` |
| `TC-PRD-006` | Mengambil detail prodi dengan UUID tidak valid atau tidak ditemukan menghasilkan `null` / 404 | Negatif | P1 (High) | `ProdiModel::getById()`, `Prodi::detail()` |
| `TC-PRD-007` | Menambahkan prodi baru dengan normalisasi otomatis `kode_prodi` & `jenjang` uppercase | Positif | P0 (Critical) | `POST /admin/prodi/store`, `ProdiModel::create()` |
| `TC-PRD-008` | Gagal menambah prodi jika `kode_prodi`, `nama_prodi`, atau `jenjang` kosong | Negatif | P0 (Critical) | `POST /admin/prodi/store` (`Prodi::store()`) |
| `TC-PRD-009` | Gagal menambah prodi jika melebihi batas panjang (`kode > 10`, `nama > 100`, `jenjang > 5`) | Boundary | P1 (High) | `POST /admin/prodi/store` (`Prodi::store()`) |
| `TC-PRD-010` | Gagal menambah prodi jika `kode_prodi` sudah terdaftar (case-insensitive) | Negatif | P0 (Critical) | `ProdiModel::isKodeProdiExists()`, `Prodi::store()` |
| `TC-PRD-011` | Memperbarui data prodi (`kode_prodi`, `nama_prodi`, `jenjang`) | Positif | P0 (Critical) | `POST /admin/prodi/{id}/update`, `ProdiModel::update()` |
| `TC-PRD-012` | Gagal memperbarui prodi jika `kode_prodi` bentrok dengan prodi lain (`excludeId` check) | Negatif | P0 (Critical) | `ProdiModel::isKodeProdiExists()`, `Prodi::update()` |
| `TC-PRD-013` | Soft delete prodi yang tidak memiliki relasi mahasiswa maupun dosen aktif | Positif | P0 (Critical) | `POST /admin/prodi/{id}/delete`, `ProdiModel::delete()` |
| `TC-PRD-014` | Proteksi integritas referensial: Gagal menghapus prodi yang masih digunakan mahasiswa/dosen aktif | Negatif | P0 (Critical) | `ProdiModel::countRelations()`, `Prodi::delete()` |

---

## Detail Test Case

### `TC-PRD-001` — Akses modul Admin Prodi tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-RBAC-UNAUTH`
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Request `GET /admin/prodi`
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller `Prodi` tanpa session login.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `login_error` berisi `'Silakan login terlebih dahulu.'` dan redirect ke `Location: /login`.

### `TC-PRD-002` — Akses modul Admin Prodi oleh role non-admin (`dosen`, `mahasiswa`) ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-RBAC-NONADMIN`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** `$_SESSION['auth'] = ['id' => '...', 'email' => 'mahasiswa@spirit.ac.id', 'role' => 'mahasiswa']`
- **Langkah Pengujian (*Test Steps*):**
  1. Akses controller `Prodi` sebagai non-admin.
- **Hasil yang Diharapkan (*Expected Result*):**
  - HTTP response code adalah `403` dan menampilkan halaman `views/errors/403.php`.

### `TC-PRD-003` — Mengambil daftar prodi aktif beserta agregasi `total_mahasiswa` & `total_dosen`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-LIST-PAGINATION`
- **Prasyarat (*Preconditions*):** Terdapat beberapa program studi aktif (misal dari `ProdiSeeder`: `TI`, `TMD`, `TMJ`, `RKS`, `TKJ`).
- **Data Uji (*Test Data*):** `page = 1`, `perPage = 3`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProdiModel::countAll()` dan `ProdiModel::getPaginated(null, 1, 3)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Setiap item prodi memuat `id`, `kode_prodi`, `nama_prodi`, `jenjang`, `total_mahasiswa`, dan `total_dosen`.
  - Data diurutkan berdasarkan `nama_prodi ASC`.

### `TC-PRD-004` — Pencarian prodi berdasarkan `kode_prodi`, `nama_prodi`, atau `jenjang`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-SEARCH`
- **Prasyarat (*Preconditions*):** Data prodi `TI` (`Teknik Informatika`, `D4`) dan `TKJ` (`Teknik Komputer dan Jaringan`, `D1`) tersedia.
- **Data Uji (*Test Data*):** Keyword `'informatika'`, `'TKJ'`, `'D1'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProdiModel::getAll($keyword)` dan `ProdiModel::countAll($keyword)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan baris prodi yang cocok secara case-insensitive (`ILIKE`) pada kolom `kode_prodi`, `nama_prodi`, atau `jenjang`.

### `TC-PRD-005` — Mengambil detail prodi berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-DETAIL`
- **Prasyarat (*Preconditions*):** Terdapat prodi aktif dengan UUID valid.
- **Data Uji (*Test Data*):** UUID prodi `TI`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProdiModel::getById($id)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan detail prodi beserta `total_mahasiswa` dan `total_dosen`.

### `TC-PRD-006` — Mengambil detail prodi dengan UUID tidak valid atau tidak ditemukan menghasilkan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-DETAIL-NOTFOUND`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):** `'invalid-uuid'` dan UUID yang tidak terdaftar.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProdiModel::getById('invalid-uuid')` dan `Prodi::detail('invalid-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `getById()` mengembalikan `null`; `Prodi::detail()` mengembalikan HTTP 404.

### `TC-PRD-007` — Menambahkan prodi baru dengan normalisasi otomatis `kode_prodi` & `jenjang` uppercase
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-CREATE`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):** `$_POST = ['kode_prodi' => '  ec  ', 'nama_prodi' => '  E-Commerce Logistics  ', 'jenjang' => ' d4 ']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Prodi::store()` atau `ProdiModel::create()`.
  2. Ambil data prodi yang baru dibuat.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `kode_prodi` tersimpan sebagai `'EC'` (di-trim dan di-uppercase), `nama_prodi` sebagai `'E-Commerce Logistics'`, `jenjang` sebagai `'D4'`.
  - Flash `success` berisi `'Program studi E-Commerce Logistics (EC) berhasil ditambahkan.'` dan redirect ke `/admin/prodi`.

### `TC-PRD-008` — Gagal menambah prodi jika `kode_prodi`, `nama_prodi`, atau `jenjang` kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-VALIDATION-REQUIRED`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):** `$_POST = ['kode_prodi' => '   ', 'nama_prodi' => '', 'jenjang' => '']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Prodi::store()`.
  2. Ambil `Auth::pullFlash('errors')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat `'Kode program studi wajib diisi.'`, `'Nama program studi wajib diisi.'`, dan `'Jenjang program studi wajib diisi atau dipilih.'`.
  - Redirect ke `/admin/prodi/create`.

### `TC-PRD-009` — Gagal menambah prodi jika melebihi batas panjang (`kode > 10`, `nama > 100`, `jenjang > 5`)
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-VALIDATION-MAXLENGTH`
- **Prasyarat (*Preconditions*):** Login sebagai Admin.
- **Data Uji (*Test Data*):**
  - `kode_prodi` = 11 karakter (`'KODE1234567'`)
  - `nama_prodi` = 101 karakter (`str_repeat('N', 101)`)
  - `jenjang` = 6 karakter (`'S1Terp'`)
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Prodi::store()` dengan data melebihi batas maksimum.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat `'Kode program studi maksimal 10 karakter.'`, `'Nama program studi maksimal 100 karakter.'`, dan `'Jenjang program studi maksimal 5 karakter.'`.

### `TC-PRD-010` — Gagal menambah prodi jika `kode_prodi` sudah terdaftar (case-insensitive)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-VALIDATION-UNIQUE`
- **Prasyarat (*Preconditions*):** Prodi dengan `kode_prodi = 'TI'` sudah terdaftar dan aktif.
- **Data Uji (*Test Data*):** `$_POST = ['kode_prodi' => 'ti', 'nama_prodi' => 'Teknik Industri', 'jenjang' => 'S1']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Prodi::store()` dengan `kode_prodi = 'ti'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `ProdiModel::isKodeProdiExists('TI')` mengembalikan `true`.
  - Flash `errors` memuat `'Kode program studi sudah terdaftar.'` dan redirect ke `/admin/prodi/create`.

### `TC-PRD-011` — Memperbarui data prodi (`kode_prodi`, `nama_prodi`, `jenjang`)
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-UPDATE`
- **Prasyarat (*Preconditions*):** Login sebagai Admin, terdapat prodi aktif.
- **Data Uji (*Test Data*):** `kode_prodi => 'TIF'`, `nama_prodi => 'Teknik Informatika Terapan'`, `jenjang => 'D4'`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Prodi::update($id)` atau `ProdiModel::update($id, $data)`.
  2. Periksa hasil `ProdiModel::getById($id)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Data prodi diperbarui beserta kolom `updated_at`.
  - Flash `success` berisi `'Data program studi Teknik Informatika Terapan (TIF) berhasil diperbarui.'` dan redirect ke `/admin/prodi`.

### `TC-PRD-012` — Gagal memperbarui prodi jika `kode_prodi` bentrok dengan prodi lain (`excludeId` check)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-UPDATE-UNIQUE-CONFLICT`
- **Prasyarat (*Preconditions*):** Terdapat Prodi 1 (`kode_prodi = 'TI'`) dan Prodi 2 (`kode_prodi = 'TMD'`).
- **Data Uji (*Test Data*):** Update Prodi 2 dengan `kode_prodi = 'TI'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Prodi::update($idProdi2)` dengan `kode_prodi = 'TI'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `ProdiModel::isKodeProdiExists('TI', $idProdi2)` mengembalikan `true`.
  - Flash `errors` memuat `'Kode program studi sudah terdaftar pada data lain.'` dan redirect ke `/admin/prodi/{id}/edit`.

### `TC-PRD-013` — Soft delete prodi yang tidak memiliki relasi mahasiswa maupun dosen aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-SOFT-DELETE`
- **Prasyarat (*Preconditions*):** Terdapat prodi aktif tanpa mahasiswa dan tanpa dosen aktif (`countRelations($id) === ['mahasiswa' => 0, 'dosen' => 0]`).
- **Data Uji (*Test Data*):** UUID prodi kosong relasi.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Prodi::delete($id)` atau `ProdiModel::delete($id)`.
  2. Panggil `ProdiModel::getById($id)` dan `ProdiModel::isKodeProdiExists($kodeProdi)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `getById($id)` mengembalikan `null` karena `deleted_at` telah terisi.
  - `isKodeProdiExists($kodeProdi)` mengembalikan `false` (kode prodi yang sudah di-soft-delete dapat digunakan ulang).
  - Flash `success` berisi `'Program studi ... berhasil dihapus.'`.

### `TC-PRD-014` — Proteksi integritas referensial: Gagal menghapus prodi yang masih digunakan mahasiswa/dosen aktif
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-PRD-DELETE-RELATION-GUARD`
- **Prasyarat (*Preconditions*):** Terdapat prodi yang memiliki minimal 1 mahasiswa aktif dan/atau 1 dosen aktif.
- **Data Uji (*Test Data*):** UUID prodi yang memiliki relasi aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProdiModel::countRelations($id)`.
  2. Jalankan `Prodi::delete($id)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `countRelations($id)` mengembalikan jumlah `mahasiswa > 0` atau `dosen > 0`.
  - Prodi **tidak** dihapus (`getById($id)` tetap ada).
  - Flash `error` berisi `'Program studi <nama> tidak dapat dihapus karena masih digunakan oleh <N> mahasiswa aktif dan <M> dosen aktif.'`.

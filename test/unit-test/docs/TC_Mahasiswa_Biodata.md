# Test Cases: Mahasiswa Biodata View and Edit (`Mahasiswa Biodata`)

- **Modul / Kategori Scrum:** Mahasiswa Biodata View and Edit (`controllers/Profile.php`, `models/ProfileModel.php` untuk role `mahasiswa`)
- **Group Key (CLI Runner):** `mahasiswa-biodata`
- **File Script Otomatis:** `test/case/MahasiswaBiodataTest.php`
- **Target Komponen Backend:**
  - `ProfileModel::getProfile(string $userId)` (cabang `role === 'mahasiswa'`)
  - `ProfileModel::updateProfile(string $userId, array $data)` (cabang `role === 'mahasiswa'`)
  - `ProfileModel::isEmailExists()`, `ProfileModel::isNimExists()`, `ProfileModel::getDefaultProdiId()`
  - `Profile::__construct()`, `Profile::index()` (`GET /profile`), `Profile::edit()` (`GET /profile/edit`), `Profile::update()` (`POST /profile/update`)

---

## Ringkasan Skenario Pengujian

| ID Test Case | Judul Skenario | Kategori | Prioritas | Target Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-MHS-BIO-001` | Akses halaman biodata mahasiswa tanpa login diarahkan ke `/login` | RBAC | P0 (Critical) | `Profile::__construct()` |
| `TC-MHS-BIO-002` | Melihat biodata lengkap mahasiswa aktif beserta informasi prodi | Positif | P0 (Critical) | `GET /profile`, `ProfileModel::getProfile()` |
| `TC-MHS-BIO-003` | Melihat biodata mahasiswa yang belum memiliki baris di tabel `mahasiswa` (Fallback) | Boundary | P2 (Medium) | `ProfileModel::getProfile()` |
| `TC-MHS-BIO-004` | `ProfileModel::getProfile()` mengembalikan `null` jika UUID tidak valid atau user dihapus | Negatif | P1 (High) | `ProfileModel::getProfile()`, `Profile::index()` |
| `TC-MHS-BIO-005` | Memperbarui biodata mahasiswa (NIM, nama, kelas, angkatan, ortu, email) tanpa ubah password | Positif | P0 (Critical) | `POST /profile/update`, `ProfileModel::updateProfile()` |
| `TC-MHS-BIO-006` | Memperbarui biodata mahasiswa sekaligus mengganti password baru (>= 6 karakter) | Positif | P0 (Critical) | `POST /profile/update`, `ProfileModel::updateProfile()` |
| `TC-MHS-BIO-007` | Sinkronisasi otomatis `$_SESSION['auth']['email']` setelah mahasiswa mengubah email | Positif | P1 (High) | `Profile::update()` |
| `TC-MHS-BIO-008` | Gagal memperbarui biodata mahasiswa jika field wajib dikosongkan | Negatif | P0 (Critical) | `POST /profile/update` (`Profile::update()`) |
| `TC-MHS-BIO-009` | Gagal memperbarui biodata mahasiswa jika NIM sudah digunakan mahasiswa lain | Negatif | P0 (Critical) | `ProfileModel::isNimExists()`, `Profile::update()` |
| `TC-MHS-BIO-010` | Gagal memperbarui biodata mahasiswa jika Email sudah digunakan akun lain | Negatif | P0 (Critical) | `ProfileModel::isEmailExists()`, `Profile::update()` |
| `TC-MHS-BIO-011` | Gagal memperbarui biodata mahasiswa jika panjang karakter melebihi batas maksimum | Boundary | P1 (High) | `POST /profile/update` (`Profile::update()`) |
| `TC-MHS-BIO-012` | Gagal memperbarui password mahasiswa jika password < 6 karakter atau konfirmasi tidak cocok | Negatif | P1 (High) | `POST /profile/update` (`Profile::update()`) |
| `TC-MHS-BIO-013` | Pengujian celah validasi `password_confirmation` kosong saat `password` baru diisi | Boundary | P1 (High) | `Profile::update()` (baris 123) |
| `TC-MHS-BIO-014` | Proteksi kepemilikan biodata (Anti-IDOR) dan imutabilitas `prodi_id` oleh mahasiswa | RBAC | P0 (Critical) | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-MHS-BIO-015` | Menghapus presigned URL S3 ephemeral (`url` / `X-Amz-Signature`) sebelum menyimpan `mahasiswa.sertifikat` | Keamanan | P0 (Critical) | `Profile::update()`, `ProfileModel::updateProfile()` |

---

## Detail Test Case

### `TC-MHS-BIO-001` — Akses halaman biodata mahasiswa tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-AUTH-GUARD`
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Request `GET /profile` atau `GET /profile/edit`
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller `Profile` tanpa login.
  2. Periksa flash `login_error` dan header redirect.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `login_error` berisi `'Silakan login terlebih dahulu.'`.
  - Redirect menuju `Location: /login`.

### `TC-MHS-BIO-002` — Melihat biodata lengkap mahasiswa aktif beserta informasi prodi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-VIEW`
- **Prasyarat (*Preconditions*):** Login sebagai mahasiswa yang memiliki data pada tabel `users`, `mahasiswa`, dan terhubung ke `prodi`.
- **Data Uji (*Test Data*):** `userId` mahasiswa aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::getProfile($userId)`.
  2. Panggil `Profile::index()` dan `Profile::edit()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan data lengkap: `user_id`, `email`, `role = 'mahasiswa'`, `mahasiswa_id`, `nim`, `nama_lengkap`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`, `prodi_id`, `nama_prodi`, `kode_prodi`, `jenjang`.

### `TC-MHS-BIO-003` — Melihat biodata mahasiswa yang belum memiliki baris di tabel `mahasiswa` (Fallback)
- **Kategori:** Boundary
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-VIEW-FALLBACK`
- **Prasyarat (*Preconditions*):** Akun `mahasiswa@spirit.ac.id` hasil `UserSeeder` hanya ada di tabel `users` dan belum memiliki baris di tabel `mahasiswa`.
- **Data Uji (*Test Data*):** `userId` dari user `mahasiswa` tanpa record detail.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::getProfile($userId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Tidak terjadi error; mengembalikan nilai default: `mahasiswa_id => null`, `nama_lengkap => 'Mahasiswa'`, `nim => ''`, `kelas => ''`, `angkatan => ''`, `nama_ortu => ''`, `no_telp_ortu => ''`, `prodi_id => null`, `nama_prodi => '-'`.

### `TC-MHS-BIO-004` — `ProfileModel::getProfile()` mengembalikan `null` jika UUID tidak valid atau user dihapus
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-INVALID-USER`
- **Prasyarat (*Preconditions*):** Database aktif.
- **Data Uji (*Test Data*):** `userId = 'invalid-uuid'` dan `userId` dari akun yang `deleted_at IS NOT NULL`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::getProfile('invalid-uuid')`.
  2. Panggil `ProfileModel::getProfile($deletedUserId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Keduanya mengembalikan `null`, dan controller `Profile::index()` / `Profile::edit()` merespons dengan HTTP 404.

### `TC-MHS-BIO-005` — Memperbarui biodata mahasiswa (NIM, nama, kelas, angkatan, ortu, email) tanpa ubah password
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-UPDATE`
- **Prasyarat (*Preconditions*):** Login sebagai mahasiswa aktif.
- **Data Uji (*Test Data*):**
  - `email => 'mhs.updated@spirit.ac.id'`, `password => ''`, `password_confirmation => ''`, `nama_lengkap => 'Andi Pratama'`, `nim => '2207411001'`, `kelas => 'TI-6A'`, `angkatan => '2022'`, `nama_ortu => 'Hendra Pratama'`, `no_telp_ortu => '081234567890'`, `from_page => 'edit'`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan data uji.
  2. Ambil kembali biodata melalui `ProfileModel::getProfile($userId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Data pada tabel `users` (`email`) dan tabel `mahasiswa` (`nim`, `nama_lengkap`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`) berhasil diperbarui.
  - Password lama tidak berubah.
  - Flash `success` berisi `'Profil berhasil diperbarui.'` dan redirect ke `/profile`.

### `TC-MHS-BIO-006` — Memperbarui biodata mahasiswa sekaligus mengganti password baru (>= 6 karakter)
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-UPDATE-PASSWORD`
- **Prasyarat (*Preconditions*):** Login sebagai mahasiswa aktif.
- **Data Uji (*Test Data*):** `password => 'mhsbaru6'`, `password_confirmation => 'mhsbaru6'` beserta biodata valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()`.
  2. Verifikasi hash password di tabel `users` dengan `password_verify('mhsbaru6', $hash)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Password berhasil diperbarui dengan bcrypt hash baru.

### `TC-MHS-BIO-007` — Sinkronisasi otomatis `$_SESSION['auth']['email']` setelah mahasiswa mengubah email
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-SESSION-SYNC`
- **Prasyarat (*Preconditions*):** Mahasiswa login dengan `$_SESSION['auth']['email'] = 'lama@spirit.ac.id'`.
- **Data Uji (*Test Data*):** `email => 'baru@spirit.ac.id'`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan email baru.
  2. Periksa nilai `Auth::user()['email']`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `$_SESSION['auth']['email']` langsung diperbarui menjadi `'baru@spirit.ac.id'`.

### `TC-MHS-BIO-008` — Gagal memperbarui biodata mahasiswa jika field wajib dikosongkan
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-VALIDATION-REQUIRED`
- **Prasyarat (*Preconditions*):** Login sebagai mahasiswa.
- **Data Uji (*Test Data*):** `$_POST = ['email' => '', 'nama_lengkap' => '', 'nim' => '', 'kelas' => '', 'angkatan' => '', 'nama_ortu' => '', 'no_telp_ortu' => '', 'from_page' => 'edit']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan seluruh field wajib kosong.
  2. Periksa `Auth::pullFlash('errors')` dan header redirect.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` berisi 7 pesan validasi: `'Email wajib diisi.'`, `'Nama lengkap wajib diisi.'`, `'NIM wajib diisi.'`, `'Kelas wajib diisi.'`, `'Angkatan wajib diisi.'`, `'Nama orang tua wajib diisi.'`, `'Nomor telepon orang tua wajib diisi.'`.
  - Redirect kembali ke `/profile/edit`.

### `TC-MHS-BIO-009` — Gagal memperbarui biodata mahasiswa jika NIM sudah digunakan mahasiswa lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-UNIQUE-NIM`
- **Prasyarat (*Preconditions*):** Terdapat Mahasiswa A (`nim = '2207411001'`) dan Mahasiswa B (`nim = '2207411002'`).
- **Data Uji (*Test Data*):** Mahasiswa A mengubah NIM menjadi `'2207411002'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai Mahasiswa A dan jalankan `Profile::update()` dengan `nim = '2207411002'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `ProfileModel::isNimExists('2207411002', $mhsAId)` mengembalikan `true`.
  - Flash `errors` memuat `'NIM sudah digunakan oleh mahasiswa lain.'`.

### `TC-MHS-BIO-010` — Gagal memperbarui biodata mahasiswa jika Email sudah digunakan akun lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-UNIQUE-EMAIL`
- **Prasyarat (*Preconditions*):** Email `'admin@spirit.ac.id'` sudah digunakan oleh akun Admin.
- **Data Uji (*Test Data*):** Mahasiswa mengubah email menjadi `'ADMIN@SPIRIT.AC.ID'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan email milik user lain.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `ProfileModel::isEmailExists()` mendeteksi duplikasi secara case-insensitive dan mengecualikan ID user sendiri (`id != ?`).
  - Flash `errors` memuat `'Email sudah digunakan oleh akun lain.'`.

### `TC-MHS-BIO-011` — Gagal memperbarui biodata mahasiswa jika panjang karakter melebihi batas maksimum
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-MAXLENGTH`
- **Prasyarat (*Preconditions*):** Login sebagai mahasiswa.
- **Data Uji (*Test Data*):**
  - `nama_lengkap` = 151 karakter
  - `nim` = 21 karakter
  - `kelas` = 21 karakter
  - `angkatan` = 21 karakter
  - `nama_ortu` = 151 karakter
  - `no_telp_ortu` = 21 karakter
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan keenam field melampaui batas maksimum.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat keenam pesan batas panjang karakter:
    - `'Nama lengkap maksimal 150 karakter.'`
    - `'NIM maksimal 20 karakter.'`
    - `'Kelas maksimal 20 karakter.'`
    - `'Angkatan maksimal 20 karakter.'`
    - `'Nama orang tua maksimal 150 karakter.'`
    - `'Nomor telepon orang tua maksimal 20 karakter.'`

### `TC-MHS-BIO-012` — Gagal memperbarui password mahasiswa jika password < 6 karakter atau konfirmasi tidak cocok
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-PASSWORD-VALIDATION`
- **Prasyarat (*Preconditions*):** Login sebagai mahasiswa.
- **Data Uji (*Test Data*):** `password = '12345'` (5 karakter), `password_confirmation = '54321'`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan password 5 karakter dan konfirmasi berbeda.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Flash `errors` memuat `'Password baru minimal terdiri dari 6 karakter.'` dan `'Konfirmasi password baru tidak cocok.'`.

### `TC-MHS-BIO-013` — Pengujian celah validasi `password_confirmation` kosong saat `password` baru diisi (dan sebaliknya)
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-PASSWORD-CONFIRM-REQUIRED`
- **Prasyarat (*Preconditions*):** Login sebagai mahasiswa.
- **Data Uji (*Test Data*):**
  - Sub-skenario A: `password = 'passwordBaruTanpaKonfirmasi'`, `password_confirmation = ''` (dikosongkan)
  - Sub-skenario B: `password = ''` (dikosongkan), `password_confirmation = 'konfirmasiTanpaPasswordBaru'`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update()` dengan mengisi `password` baru namun mengosongkan `password_confirmation`.
  2. Jalankan `Profile::update()` dengan mengosongkan `password` baru namun mengisi `password_confirmation`.
  3. Periksa apakah sistem menolak kedua perubahan password tersebut.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Sub-skenario A ditolak dengan pesan `'Konfirmasi password baru wajib diisi.'` (atau `'Konfirmasi password baru tidak cocok.'`).
  - Sub-skenario B ditolak dengan pesan `'Password baru wajib diisi jika konfirmasi password diisi.'` (diperbaiki pada commit `e8cd29f` di `controllers/Profile.php#L119-L131`).

### `TC-MHS-BIO-014` — Proteksi kepemilikan biodata (Anti-IDOR) dan imutabilitas `prodi_id` oleh mahasiswa
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-MHS-BIO-SECURITY-IDOR`
- **Prasyarat (*Preconditions*):** Mahasiswa A sedang login, dan mencoba mengirimkan parameter `$id` milik Mahasiswa B serta field `prodi_id` baru pada `$_POST`.
- **Data Uji (*Test Data*):** Panggil `Profile::update($idMahasiswaB)` dengan `$_POST['prodi_id'] = $prodiLainId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Profile::update($idMahasiswaB)` saat sesi adalah Mahasiswa A.
  2. Periksa data Mahasiswa B dan `prodi_id` milik Mahasiswa A.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `Profile::update()` selalu mengambil `$userId = Auth::user()['id']` dari session (mengabaikan argumen `$id`).
  - Data Mahasiswa B tidak berubah, dan `prodi_id` Mahasiswa A tetap tidak berubah karena hanya Admin yang berhak mengubah program studi.

### `TC-MHS-BIO-015` — Menghapus presigned URL S3 ephemeral (`url` / `X-Amz-Signature`) sebelum menyimpan `mahasiswa.sertifikat`
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `SEC-MED-011`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; data `mahasiswa.sertifikat` memuat metadata sertifikat beserta key sementara `'url'` yang mengandung query `X-Amz-Signature`.
- **Data Uji (*Test Data*):**
  - Payload sertifikat dengan `'key'`, `'name'`, `'size'`, `'mime'`, `'status'`, `'uploaded_at'`, dan `'url' => 'https://s3.example.test/...?X-Amz-Signature=...'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ProfileModel::updateProfile()` dengan array `sertifikat` yang memuat key `'url'`.
  2. Isi `mahasiswa.sertifikat` dengan item yang memuat `'url'` lalu jalankan `Profile::update()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Kedua jalur menghapus key `'url'` dan parameter `X-Amz-Signature` sebelum menyandi JSON ke kolom `mahasiswa.sertifikat`, sambil tetap mempertahankan metadata kanonis (`key`, `name`, `status`, dll.).

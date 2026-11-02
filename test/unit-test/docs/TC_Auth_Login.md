# Test Cases: Authentication, Session & RBAC (`Auth`)

- **Modul / Kategori Scrum:** Auth (`core/Auth.php`, `controllers/Login.php`, `controllers/Logout.php`, `controllers/Dashboard.php`, `models/LoginModel.php`, `index.php`)
- **Group Key (CLI Runner):** `auth`
- **File Script Otomatis:** `test/case/AuthTest.php`
- **Target Komponen Backend:**
  - `LoginModel::findActiveUserByEmail(string $email)`
  - `Login::index()`, `Login::authenticate()`
  - `Logout::index()`, `Logout::logout()`
  - `Dashboard::index()`
  - `Auth::startSession()`, `Auth::login()`, `Auth::logout()`, `Auth::check()`, `Auth::user()`, `Auth::hasRole()`, `Auth::isSupportedRole()`, `Auth::flash()`, `Auth::pullFlash()`
  - Front Controller (`index.php`) HTTP method enforcement (`$postOnlyActions`)

---

## Ringkasan Skenario Pengujian

| ID Test Case | Judul Skenario | Kategori | Prioritas | Target Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-AUTH-001` | Login berhasil dengan kredensial Admin aktif | Positif | P0 (Critical) | `POST /login/authenticate`, `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-002` | Login berhasil dengan kredensial Dosen aktif & email case-insensitive | Positif | P0 (Critical) | `POST /login/authenticate`, `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-003` | Login berhasil dengan kredensial Mahasiswa aktif | Positif | P0 (Critical) | `POST /login/authenticate`, `Auth::login()` |
| `TC-AUTH-004` | Login ditolak ketika email kosong atau format tidak valid | Negatif | P1 (High) | `POST /login/authenticate` (`Login::authenticate()`) |
| `TC-AUTH-005` | Login ditolak ketika password kosong | Negatif | P1 (High) | `POST /login/authenticate` (`Login::authenticate()`) |
| `TC-AUTH-006` | Login ditolak ketika email tidak terdaftar | Negatif | P1 (High) | `LoginModel::findActiveUserByEmail()`, `Login::authenticate()` |
| `TC-AUTH-007` | Login ditolak ketika password salah | Negatif | P0 (Critical) | `POST /login/authenticate` (`password_verify()`) |
| `TC-AUTH-008` | Login ditolak ketika akun berstatus nonaktif (`is_active = FALSE`) | Negatif | P0 (Critical) | `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-009` | Login ditolak ketika akun telah di-soft-delete (`deleted_at IS NOT NULL`) | Negatif | P0 (Critical) | `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-010` | Login ditolak ketika role pengguna tidak didukung sistem | Negatif | P1 (High) | `Auth::isSupportedRole()`, `Login::authenticate()` |
| `TC-AUTH-011` | Manajemen Flash Message satu kali baca (`flash` & `pullFlash`) | Positif | P2 (Medium) | `Auth::flash()`, `Auth::pullFlash()` |
| `TC-AUTH-012` | Pemeriksaan multi-role case-insensitive pada `Auth::hasRole()` | RBAC | P0 (Critical) | `Auth::hasRole()`, `Auth::isSupportedRole()` |
| `TC-AUTH-013` | Logout menghancurkan session autentikasi dan mengarahkan ke `/login` | Positif | P0 (Critical) | `Logout::index()`, `Auth::logout()` |
| `TC-AUTH-014` | Proteksi akses `Dashboard::index()` bagi pengguna belum login | RBAC | P0 (Critical) | `GET /dashboard` (`Dashboard::index()`) |
| `TC-AUTH-015` | Pengguna yang sudah login mengakses `GET /login` diarahkan ke `/dashboard` | RBAC | P2 (Medium) | `GET /login` (`Login::index()`) |
| `TC-AUTH-016` | Penegakan metode HTTP Front Controller untuk aksi POST-only & `/logout` | Boundary | P1 (High) | `index.php` (`$postOnlyActions`) |
| `TC-AUTH-017` | `Auth::generateCsrfToken()` membuat token acak 64-hex dan tersimpan dalam session | Positif | P0 (Critical) | `Auth::generateCsrfToken()` |
| `TC-AUTH-018` | `Auth::validateCsrfToken()` memvalidasi kesesuaian token dan menolak token tidak sah | Keamanan | P0 (Critical) | `Auth::validateCsrfToken()` |
| `TC-AUTH-019` | `Auth::csrfField()` merender input hidden `_csrf_token` dengan benar | Positif | P1 (High) | `Auth::csrfField()` |
| `TC-AUTH-020` | `Router::dispatch()` menolak request mutasi (POST) tanpa token CSRF valid dengan HTTP 403 | Keamanan | P0 (Critical) | `Router::dispatch()`, `core/Router.php` |

---

## Detail Test Case

### `TC-AUTH-001` — Login berhasil dengan kredensial Admin aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-LOGIN-ADMIN`
- **Prasyarat (*Preconditions*):**
  - Tabel `users` memiliki akun aktif dengan `email = 'admin@spirit.ac.id'`, `password = 'admin#123'` (bcrypt), `role = 'admin'`, `is_active = TRUE`, `deleted_at = NULL`.
  - Pengguna belum memiliki sesi login aktif.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => 'admin@spirit.ac.id', 'password' => 'admin#123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `LoginModel::findActiveUserByEmail('admin@spirit.ac.id')`.
  2. Kirim request `POST /login/authenticate` (`Login::authenticate()`) dengan data uji.
  3. Periksa state session melalui `Auth::check()` dan `Auth::user()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `findActiveUserByEmail()` mengembalikan array user dengan `role = 'admin'`.
  - `Auth::check()` bernilai `true`.
  - `$_SESSION['auth']` berisi `id`, `email = 'admin@spirit.ac.id'`, dan `role = 'admin'`.
  - Response mengirimkan header redirect `Location: /dashboard`.

### `TC-AUTH-002` — Login berhasil dengan kredensial Dosen aktif & email case-insensitive
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-LOGIN-DOSEN`
- **Prasyarat (*Preconditions*):**
  - Tabel `users` memiliki akun aktif `email = 'dosen@spirit.ac.id'`, `password = 'dosen#123'`, `role = 'dosen'`, `is_active = TRUE`.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => '  DOSEN@SPIRIT.AC.ID  ', 'password' => 'dosen#123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Login::authenticate()` dengan email huruf kapital dan spasi di awal/akhir.
  2. Periksa `Auth::check()`, `Auth::user()`, dan `Auth::hasRole('dosen')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Input email di-trim dan dicocokkan secara case-insensitive (`LOWER(email) = LOWER(?)`).
  - `Auth::check()` bernilai `true` dan `Auth::hasRole('dosen')` bernilai `true`.
  - Redirect menuju `Location: /profile` (halaman awal default bagi role non-admin).

### `TC-AUTH-003` — Login berhasil dengan kredensial Mahasiswa aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-LOGIN-MAHASISWA`
- **Prasyarat (*Preconditions*):**
  - Tabel `users` memiliki akun aktif `email = 'mahasiswa@spirit.ac.id'`, `password = 'mahasiswa#123'`, `role = 'mahasiswa'`.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => 'mahasiswa@spirit.ac.id', 'password' => 'mahasiswa#123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Login::authenticate()` dengan kredensial mahasiswa.
  2. Periksa `Auth::user()['role']` dan `Auth::hasRole('mahasiswa')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Sesi terbentuk dengan `role = 'mahasiswa'`.
  - `Auth::hasRole('mahasiswa')` bernilai `true`, sedangkan `Auth::hasRole('admin')` bernilai `false`.
  - Redirect menuju `Location: /profile` (halaman awal default bagi role non-admin).

### `TC-AUTH-004` — Login ditolak ketika email kosong atau format tidak valid
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-VALIDATION-EMAIL`
- **Prasyarat (*Preconditions*):**
  - Sesi belum terautentikasi.
- **Data Uji (*Test Data*):**
  - Kasus A: `['email' => '', 'password' => 'admin#123']`
  - Kasus B: `['email' => 'bukan-format-email', 'password' => 'admin#123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Login::authenticate()` untuk Kasus A dan Kasus B.
  2. Periksa `Auth::check()`, flash message `login_error`, dan header redirect.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `Auth::check()` tetap `false`.
  - Flash `login_error` berisi `'Email dan password wajib diisi dengan format yang valid.'`.
  - Redirect menuju `Location: /login`.

### `TC-AUTH-005` — Login ditolak ketika password kosong
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-VALIDATION-PASSWORD`
- **Prasyarat (*Preconditions*):**
  - Sesi belum terautentikasi.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => 'admin@spirit.ac.id', 'password' => '']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Login::authenticate()` dengan password kosong.
  2. Ambil flash message `Auth::pullFlash('login_error')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `Auth::check()` bernilai `false`.
  - Flash `login_error` berisi `'Email dan password wajib diisi dengan format yang valid.'`.
  - Redirect menuju `Location: /login`.

### `TC-AUTH-006` — Login ditolak ketika email tidak terdaftar
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-INVALID-CREDENTIALS`
- **Prasyarat (*Preconditions*):**
  - Email `unknown@spirit.ac.id` tidak ada di tabel `users`.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => 'unknown@spirit.ac.id', 'password' => 'admin#123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `LoginModel::findActiveUserByEmail('unknown@spirit.ac.id')`.
  2. Jalankan `Login::authenticate()` dengan data uji.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `findActiveUserByEmail()` mengembalikan `null`.
  - Flash `login_error` berisi `'Email atau password salah.'` (tidak membocorkan apakah email terdaftar atau tidak).
  - Redirect menuju `Location: /login`.

### `TC-AUTH-007` — Login ditolak ketika password salah
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-INVALID-PASSWORD`
- **Prasyarat (*Preconditions*):**
  - Akun `admin@spirit.ac.id` aktif di database.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => 'admin@spirit.ac.id', 'password' => 'password_salah_123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `Login::authenticate()` dengan password yang salah.
  2. Periksa `Auth::check()` dan `Auth::pullFlash('login_error')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `Auth::check()` bernilai `false`.
  - Flash `login_error` berisi `'Email atau password salah.'`.
  - Redirect menuju `Location: /login`.

### `TC-AUTH-008` — Login ditolak ketika akun berstatus nonaktif (`is_active = FALSE`)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-INACTIVE-USER`
- **Prasyarat (*Preconditions*):**
  - Terdapat akun di tabel `users` dengan `email = 'nonaktif@spirit.ac.id'`, `is_active = FALSE`, `deleted_at = NULL`.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => 'nonaktif@spirit.ac.id', 'password' => 'dosen#123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `LoginModel::findActiveUserByEmail('nonaktif@spirit.ac.id')`.
  2. Jalankan `Login::authenticate()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `findActiveUserByEmail()` mengembalikan `null` karena filter `AND is_active = TRUE`.
  - Login gagal dengan flash `'Email atau password salah.'` dan redirect ke `/login`.

### `TC-AUTH-009` — Login ditolak ketika akun telah di-soft-delete (`deleted_at IS NOT NULL`)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-SOFT-DELETED-USER`
- **Prasyarat (*Preconditions*):**
  - Terdapat akun di tabel `users` dengan `email = 'deleted@spirit.ac.id'`, `deleted_at = '2026-10-29 10:00:00'`.
- **Data Uji (*Test Data*):**
  - `$_POST = ['email' => 'deleted@spirit.ac.id', 'password' => 'dosen#123']`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `LoginModel::findActiveUserByEmail('deleted@spirit.ac.id')`.
  2. Jalankan `Login::authenticate()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `findActiveUserByEmail()` mengembalikan `null` karena filter `AND deleted_at IS NULL`.
  - Login ditolak dan diarahkan kembali ke `/login`.

### `TC-AUTH-010` — Login ditolak ketika role pengguna tidak didukung sistem
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-SUPPORTED-ROLES`
- **Prasyarat (*Preconditions*):**
  - Konstanta `Auth::ROLES` hanya mengizinkan `['admin', 'mahasiswa', 'dosen']`.
- **Data Uji (*Test Data*):**
  - Role tidak didukung: `'guest'`, `'superadmin'`, `''`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Auth::isSupportedRole('guest')`, `Auth::isSupportedRole('superadmin')`, dan `Auth::isSupportedRole('')`.
  2. Simulasikan autentikasi user dengan role `'guest'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `Auth::isSupportedRole()` mengembalikan `false` untuk semua role di luar `admin`, `mahasiswa`, `dosen`.
  - `Login::authenticate()` menolak login dengan pesan `'Email atau password salah.'`.

### `TC-AUTH-011` — Manajemen Flash Message satu kali baca (`flash` & `pullFlash`)
- **Kategori:** Positif
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-FLASH-SESSION`
- **Prasyarat (*Preconditions*):**
  - Session aktif.
- **Data Uji (*Test Data*):**
  - Key: `'success'`, Message: `'Data berhasil disimpan.'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Auth::flash('success', 'Data berhasil disimpan.')`.
  2. Panggil `Auth::pullFlash('success')` pertama kali.
  3. Panggil `Auth::pullFlash('success')` kedua kali.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Pemanggilan pertama mengembalikan `'Data berhasil disimpan.'`.
  - Pemanggilan kedua mengembalikan `null` (pesan flash otomatis dihapus dari `$_SESSION['_flash']`).

### `TC-AUTH-012` — Pemeriksaan multi-role case-insensitive pada `Auth::hasRole()`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-RBAC-HASROLE`
- **Prasyarat (*Preconditions*):**
  - User login dengan `role = 'Dosen'`.
- **Data Uji (*Test Data*):**
  - `$_SESSION['auth'] = ['id' => 'uuid-1', 'email' => 'dosen@spirit.ac.id', 'role' => 'Dosen']`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Auth::hasRole('dosen')` dan `Auth::hasRole('ADMIN', 'DOSEN')`.
  2. Panggil `Auth::hasRole('admin')` dan `Auth::hasRole('mahasiswa')`.
  3. Kosongkan session (`Auth::logout()`) lalu panggil `Auth::hasRole('dosen')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `Auth::hasRole('dosen')` dan `Auth::hasRole('ADMIN', 'DOSEN')` mengembalikan `true`.
  - `Auth::hasRole('admin')` mengembalikan `false`.
  - Saat belum login, `Auth::hasRole()` selalu mengembalikan `false`.

### `TC-AUTH-013` — Logout menghancurkan session autentikasi dan mengarahkan ke `/login`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-LOGOUT`
- **Prasyarat (*Preconditions*):**
  - Pengguna sedang dalam keadaan login (`Auth::check() === true`).
- **Data Uji (*Test Data*):**
  - Session aktif `$_SESSION['auth']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Logout::index()` atau `Auth::logout()`.
  2. Periksa nilai `Auth::check()` dan `Auth::user()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `$_SESSION` dikosongkan (`[]`), `Auth::check()` bernilai `false`, dan `Auth::user()` bernilai `null`.
  - Controller mengirimkan redirect `Location: /login`.

### `TC-AUTH-014` — Proteksi akses `Dashboard::index()` bagi pengguna belum login
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-DASHBOARD-GUARD`
- **Prasyarat (*Preconditions*):**
  - Pengguna belum login (`Auth::check() === false`).
- **Data Uji (*Test Data*):**
  - Request `GET /dashboard`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Dashboard::index()` tanpa session login.
  2. Periksa header redirect yang dihasilkan.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Pengguna tidak dapat melihat halaman dashboard dan diarahkan ke `Location: /login`.

### `TC-AUTH-015` — Pengguna yang sudah login mengakses `GET /login` diarahkan ke `/dashboard`
- **Kategori:** RBAC
- **Prioritas:** P2 (Medium)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-AUTH-LOGIN-REDIRECT-IF-AUTHENTICATED`
- **Prasyarat (*Preconditions*):**
  - Pengguna sudah login (`Auth::check() === true`).
- **Data Uji (*Test Data*):**
  - Request `GET /login`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Login::index()` saat session `$_SESSION['auth']` aktif.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Pengguna langsung diarahkan ke `Location: /dashboard`.

### `TC-AUTH-016` — Penegakan metode HTTP Front Controller untuk aksi POST-only & `/logout`
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Source Role:** `[qa, backend]`
- **Trace:** `REQ-ROUTING-HTTP-METHOD-ENFORCEMENT`
- **Prasyarat (*Preconditions*):**
  - Konfigurasi `$postOnlyActions = ['store', 'update', 'delete', 'authenticate', 'logout']` pada `index.php`.
- **Data Uji (*Test Data*):**
  - `GET /login/authenticate`, `GET /admin/dosen/store`, `GET /admin/prodi/store`, `POST /logout` vs `POST /logout/logout`
- **Langkah Pengujian (*Test Steps*):**
  1. Evaluasi logika routing `index.php` ketika `GET /login/authenticate` atau `GET /admin/dosen/store` dipanggil.
  2. Evaluasi perilaku `GET /logout` (`action = 'index'`) vs `POST /logout` (`action = 'index'`, `$expectsPost = false`) vs `POST /logout/logout` (`action = 'logout'`, `$expectsPost = true`).
- **Hasil yang Diharapkan (*Expected Result*):**
  - Akses `GET` pada action `authenticate`, `store`, `update`, `delete` ditolak dengan HTTP 404.
  - Catatan QA: Pada `index.php`, `POST /logout` menghasilkan `$action = 'index'` (`$expectsPost = false`) sehingga ditolak 404 kecuali diakses via `GET /logout` atau `POST /logout/logout`.


### `TC-AUTH-017` — `Auth::generateCsrfToken()` membuat token acak 64-hex dan tersimpan dalam session
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Source Role:** `[security, backend]`
- **Trace:** `SEC-HIGH-002: Ketiadaan Token Anti-CSRF`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Auth::generateCsrfToken()`.
  2. Periksa panjang string dan kecocokan terhadap `$_SESSION['_csrf_token']`.
  3. Panggil kembali untuk memverifikasi idempotensi token selama sesi yang sama.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Token berupa string 64 hex characters (32 bytes random).
  - Nilai tersimpan di `$_SESSION['_csrf_token']` dan tidak berubah pada pemanggilan berikutnya.

### `TC-AUTH-018` — `Auth::validateCsrfToken()` memvalidasi kesesuaian token dan menolak token tidak sah
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Source Role:** `[security, backend]`
- **Trace:** `SEC-HIGH-002: CWE-352 Anti-CSRF`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Auth::validateCsrfToken()` dengan token yang cocok (`true`).
  2. Panggil dengan token salah, string kosong, dan null (`false`).
  3. Hapus session token lalu validasi token lama (`false`).
- **Hasil yang Diharapkan (*Expected Result*):**
  - Hanya token yang cocok secara kriptografis (`hash_equals`) yang diterima.

### `TC-AUTH-019` — `Auth::csrfField()` merender input hidden `_csrf_token` dengan benar
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Source Role:** `[security, frontend]`
- **Trace:** `SEC-HIGH-002: Form CSRF Protection`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Auth::csrfField()`.
  2. Periksa struktur HTML yang dihasilkan (`type="hidden"`, `name="_csrf_token"`, `value="<token>"`).
- **Hasil yang Diharapkan (*Expected Result*):**
  - Tag HTML input hidden ter-render dengan aman (escaped UTF-8).

### `TC-AUTH-020` — `Router::dispatch()` menolak request mutasi (POST) tanpa token CSRF valid dengan HTTP 403
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Source Role:** `[security, backend]`
- **Trace:** `SEC-HIGH-002: Centralized Router CSRF Middleware`
- **Langkah Pengujian (*Test Steps*):**
  1. Eksekusi request POST ke rute terdaftar tanpa `_csrf_token`.
  2. Eksekusi request POST ke rute terdaftar dengan `_csrf_token` yang valid.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Request tanpa token ditolak dengan HTTP 403 Forbidden.
  - Request dengan token valid diproses dan diarahkan sesuai alur normal.

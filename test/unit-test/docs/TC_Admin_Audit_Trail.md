# Spesifikasi Test Case: Jejak Audit (Audit Trail & Activity Logging)

- **Modul / Kategori Scrum:** Admin Audit Trail (`controllers/admin/AuditTrail.php`, `models/AuditTrailModel.php`)
- **Group Key (CLI Runner):** `admin-audit`
- **File Script Otomatis:** `test/unit-test/case/AuditTrailTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Keamanan | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **6** | 2 | 2 | 1 | 1 | 4 | 2 |

---

## Daftar Skenario Pengujian

### `TC-ADM-ADT-001` — Akses modul Jejak Audit tanpa login ditolak dan diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrail::__construct()` (`controllers/admin/AuditTrail.php`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Request `GET /admin/audit-trail` tanpa cookie/session user.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state session dan mock PDO melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller `new AuditTrail()` di dalam `TestRuntime::run()`.
  3. Periksa status redirect yang dipicu konstruktor controller.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `Location: /login` dengan flash error `'Silakan login terlebih dahulu.'`.

### `TC-ADM-ADT-002` — Akses modul Jejak Audit oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrail::__construct()` (`controllers/admin/AuditTrail.php`)
- **Prasyarat (*Preconditions*):** Session terautentikasi sebagai role `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun login `dosen` (`role = 'dosen'`) dan `mahasiswa` (`role = 'mahasiswa'`).
- **Langkah Pengujian (*Test Steps*):**
  1. Login menggunakan `BackendTestCase::loginAs('dosen')` lalu instansiasi `new AuditTrail()`.
  2. Ulangi langkah yang sama menggunakan `BackendTestCase::loginAs('mahasiswa')`.
  3. Tangkap HTTP status code dan output halaman error.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua percobaan mengembalikan HTTP status `403` Forbidden dan merender `views/errors/403.php`.

### `TC-ADM-ADT-003` — Pencatatan event autentikasi (`LOGIN`, `LOGOUT`, `LOGIN_FAILED`) lewat `AuditTrailModel::logAuthEvent()`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrailModel::logAuthEvent()` (`models/AuditTrailModel.php`)
- **Prasyarat (*Preconditions*):** Tabel `audit_trail` tersedia pada koneksi PDO.
- **Data Uji (*Test Data*):** Aksi `'LOGIN'`, `$userId` valid, payload `['email' => 'admin@spirit.ac.id', 'role' => 'admin']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `AuditTrailModel::logAuthEvent('LOGIN', $userId, $newData, 'Login berhasil')`.
  2. Verifikasi return UUID dan row tersimpan pada `$GLOBALS['conn']->tables['audit_trail']`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan UUID v4 log baru dan row tersimpan dengan `action = 'LOGIN'` serta `table_name = 'users'`.

### `TC-ADM-ADT-004` — Penyensoran data sensitif (`password`, `password_hash`, `api_key`) pada `AuditTrailModel::logAuthEvent()`
- **Kategori:** Keamanan / Security
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrailModel::logAuthEvent()` (`models/AuditTrailModel.php`)
- **Prasyarat (*Preconditions*):** Payload autentikasi mengandung field kredensial sensitif.
- **Data Uji (*Test Data*):** `$newData = ['email' => 'user.test@spirit.ac.id', 'password' => 'rahasia123', 'password_hash' => '$2y$10$abcdefghijklmnopqrstuvwxyz', 'api_key' => 'sk-secret-key']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `AuditTrailModel::logAuthEvent('LOGIN_FAILED', $userId, $newData, 'Percobaan gagal', 'failed')`.
  2. Decode JSON `new_data` dan periksa nilai field sensitif.
- **Hasil yang Diharapkan (*Expected Result*):** Seluruh field sensitif tersensor menjadi `'********'`; string plaintext tidak muncul di payload log.

### `TC-ADM-ADT-005` — Validasi `TRUSTED_PROXIES` (IP & CIDR) dan penolakan *spoofing* `X-Forwarded-For` pada `AuditTrailModel::extractClientIp()`
- **Kategori:** Keamanan / Security
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrailModel::extractClientIp()` (`models/AuditTrailModel.php`)
- **Prasyarat (*Preconditions*):** Variabel environment `TRUSTED_PROXIES` serta header `REMOTE_ADDR` / `HTTP_X_FORWARDED_FOR` disimulasikan.
- **Data Uji (*Test Data*):** 1) `TRUSTED_PROXIES=''`, `REMOTE_ADDR='198.51.100.42'`, `XFF='10.0.0.1'`; 2) `TRUSTED_PROXIES='10.0.0.0/8,172.16.0.1'`, `REMOTE_ADDR='10.12.34.56'`, `XFF='203.0.113.9, 172.16.0.1'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji kondisi tanpa trusted proxy dan verifikasi `extractClientIp()` mengabaikan `X-Forwarded-For`.
  2. Uji kondisi dengan CIDR trusted proxy dan verifikasi ekstraksi IP klien paling kanan yang bukan trusted proxy.
- **Hasil yang Diharapkan (*Expected Result*):** Tanpa trusted proxy mengembalikan `'198.51.100.42'`; dengan trusted proxy mengembalikan `'203.0.113.9'`.

### `TC-ADM-ADT-006` — Detail jejak audit dengan ID tidak valid mengembalikan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AuditTrailModel::getById()`, `AuditTrail::detail()` (`controllers/admin/AuditTrail.php`)
- **Prasyarat (*Preconditions*):** Session terautentikasi sebagai `admin`.
- **Data Uji (*Test Data*):** ID non-UUID `'not-a-valid-uuid'` dan UUID acak tidak terdaftar `'99999999-9999-4999-8999-999999999999'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AuditTrailModel())->getById('not-a-valid-uuid')`.
  2. Panggil `(new AuditTrail())->detail('not-a-valid-uuid')` dalam `TestRuntime::run()`.
  3. Ulangi `detail()` dengan UUID valid yang tidak ada di tabel `audit_trail`.
- **Hasil yang Diharapkan (*Expected Result*):** Model mengembalikan `null` dan controller memicu respons HTTP `404` Not Found.

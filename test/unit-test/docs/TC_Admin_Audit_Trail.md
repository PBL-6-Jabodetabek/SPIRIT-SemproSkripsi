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

### `TC-ADM-ADT-003` — Pencatatan log aktivitas sistem (INSERT, UPDATE, DELETE)
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrailModel::log()` (`models/AuditTrailModel.php`)
- **Prasyarat (*Preconditions*):** Tabel `audit_trail` tersedia pada koneksi PDO.
- **Data Uji (*Test Data*):**
  - Aksi `'INSERT'`, tabel `'prodi'`, `dataBaru = ['kode_prodi' => 'TI', 'nama_prodi' => 'Teknik Informatika']`, `dataLama = null`
  - Aksi `'DELETE'`, tabel `'prodi'`, `dataBaru = null`, `dataLama = ['id' => 'uuid-prodi']`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `AuditTrailModel::log('INSERT', 'prodi', $dataBaru, null)`.
  2. Panggil `AuditTrailModel::log('DELETE', 'prodi', null, $dataLama)`.
  3. Verifikasi return UUID dan jumlah record yang tersimpan di `$GLOBALS['conn']->tables['audit_trail']`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan UUID v4 log baru dan row tersimpan pada tabel `audit_trail` dengan kolom `aksi` dan `tabel` yang sesuai.

### `TC-ADM-ADT-004` — Penyensoran data sensitif (`password`, `password_hash`) pada payload log
- **Kategori:** Keamanan / Security
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrailModel::sanitizeData()` melalui `AuditTrailModel::log()` (`models/AuditTrailModel.php#L147`)
- **Prasyarat (*Preconditions*):** User admin sedang login atau payload mengandung field kredensial sensitif.
- **Data Uji (*Test Data*):** `dataBaru = ['email' => 'user@spirit.ac.id', 'password' => 'Rahasia123!', 'password_hash' => '$2y$10$secrethash']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `AuditTrailModel::log('INSERT', 'users', $dataBaru, null)`.
  2. Ambil row terakhir pada `$GLOBALS['conn']->tables['audit_trail']`.
  3. Decode JSON kolom `data_baru` dan periksa isi field `password` dan `password_hash`.
- **Hasil yang Diharapkan (*Expected Result*):** Field `password` dan `password_hash` di payload JSON tersensor menjadi `'********'`; string plaintext `'Rahasia123!'` dan `'$2y$10$secrethash'` tidak muncul di payload log.

### `TC-ADM-ADT-005` — Normalisasi nilai aksi tidak valid menjadi `UPDATE`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AuditTrailModel::log()` (`models/AuditTrailModel.php`)
- **Prasyarat (*Preconditions*):** Koneksi mock PDO terinisialisasi.
- **Data Uji (*Test Data*):** Aksi `'UNKNOWN_ACTION'` (dan `'upsert'`), tabel `'prodi'`, `dataBaru = ['kode_prodi' => 'TI']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `AuditTrailModel::log('UNKNOWN_ACTION', 'prodi', $dataBaru, null)`.
  2. Ambil record log yang baru ditambahkan dari `$GLOBALS['conn']->tables['audit_trail']`.
  3. Periksa kolom `aksi` pada record tersebut.
- **Hasil yang Diharapkan (*Expected Result*):** Aksi di luar whitelist (`INSERT`, `UPDATE`, `DELETE`) dinormalisasi otomatis menjadi `'UPDATE'`.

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

# SPIRIT Academic — Backend Testing Documentation & Guide

Dokumentasi ini menjelaskan arsitektur pengujian **Backend SPIRIT Academic (`SPIRIT-SemproSkripsi`)**, pemetaan setiap *unit-test case* terhadap komponen *backend* (Model, Controller, Auth Core, Storage, dan Routing), serta panduan lengkap menjalankan pengujian secara keseluruhan, per grup modul (*group*), maupun secara individual (*single test case*).

---

## 1. Struktur Direktori Pengujian (`test/`)

Sesuai standar QA proyek SPIRIT Academic, seluruh artefak pengujian diorganisasikan ke dalam dua subdirektori utama:

```text
test/
├── README.md                          # Dokumentasi & panduan eksekusi pengujian Backend
├── unit-test/                         # Direktori Unit & Component Integration Testing
│   ├── TestBootstrap.php              # Test harness, In-Memory Stateful PDO Engine, & runtime interceptor
│   ├── run.php                        # CLI Test Runner utama (mendukung eksekusi semua, grup, & individual)
│   ├── case/                          # Skrip pengujian otomatis backend (PHP)
│   │   ├── AuthTest.php
│   │   ├── DosenCrudTest.php
│   │   ├── MahasiswaBiodataTest.php
│   │   ├── DosenProfileTest.php
│   │   ├── ProdiCrudTest.php
│   │   ├── S3StorageTest.php
│   │   ├── MahasiswaCrudTest.php
│   │   ├── AuditTrailTest.php
│   │   ├── TahunAkademikTest.php
│   │   └── AdminTopikDosenTest.php
│   └── docs/                          # Dokumen spesifikasi skenario uji (Markdown TC_*.md)
│       ├── TC_Auth_Login.md
│       ├── TC_Admin_Dosen.md
│       ├── TC_Mahasiswa_Biodata.md
│       ├── TC_Dosen_Profile.md
│       ├── TC_Admin_Prodi.md
│       ├── TC_S3_Storage.md
│       ├── TC_Admin_Mahasiswa.md
│       ├── TC_Admin_Audit_Trail.md
│       ├── TC_Admin_Tahun_Akademik.md
│       └── TC_Admin_Topik_Dosen.md
└── report/                            # Direktori laporan hasil eksekusi pengujian (Format: Test_YYYYMMDD_HHMM.md)
```

---

## 2. Panduan Cara Menjalankan Pengujian (*How to Run Guide*)

Pastikan dependensi Composer (`ramsey/uuid`, `aws/aws-sdk-php`) telah terpasang di direktori root proyek:

```bash
composer install
```

### 2.1 Melihat Daftar Seluruh Test Case (`--list`)
Untuk melihat daftar seluruh **112 unit-test case** yang tersedia beserta ID, kategori, dan prioritasnya tanpa mengeksekusi pengujian:

```bash
php test/unit-test/run.php --list
```

Untuk melihat daftar *unit-test case* pada satu grup tertentu saja:

```bash
php test/unit-test/run.php --group=auth --list
php test/unit-test/run.php --group=s3 --list
```

---

### 2.2 Menjalankan Seluruh Test Case Backend Sekaligus (*Run All*)
Menjalankan seluruh **112 test case** dari ke-10 kategori modul:

```bash
php test/unit-test/run.php
```

---

### 2.3 Menjalankan Pengujian Berdasarkan Grup / Kategori (*Run by Group*)

Anda dapat menjalankan pengujian per grup modul menggunakan flag `--group=<nama_grup>` pada `test/unit-test/run.php`, atau dengan mengeksekusi file grup secara langsung:

| Kategori Modul | Key `--group` (dan Alias) | Perintah via `run.php` | Perintah via File Grup Langsung |
| :--- | :--- | :--- | :--- |
| **1. Auth** | `auth` (`login`) | `php test/unit-test/run.php --group=auth` | `php test/unit-test/case/AuthTest.php` |
| **2. Dosen CRUD** | `dosen-crud` (`dosen`, `admin-dosen`) | `php test/unit-test/run.php --group=dosen-crud` | `php test/unit-test/case/DosenCrudTest.php` |
| **3. Mahasiswa Biodata** | `mahasiswa-biodata` (`mahasiswa`, `biodata`) | `php test/unit-test/run.php --group=mahasiswa-biodata` | `php test/unit-test/case/MahasiswaBiodataTest.php` |
| **4. Dosen Profile** | `dosen-profile` (`profile`) | `php test/unit-test/run.php --group=dosen-profile` | `php test/unit-test/case/DosenProfileTest.php` |
| **5. Prodi CRUD** | `prodi-crud` (`prodi`, `admin-prodi`) | `php test/unit-test/run.php --group=prodi-crud` | `php test/unit-test/case/ProdiCrudTest.php` |
| **6. S3 Storage** | `s3-storage` (`s3`) | `php test/unit-test/run.php --group=s3-storage` | `php test/unit-test/case/S3StorageTest.php` |
| **7. Admin Mahasiswa** | `admin-mahasiswa` (`mahasiswa-crud`) | `php test/unit-test/run.php --group=admin-mahasiswa` | `php test/unit-test/case/MahasiswaCrudTest.php` |
| **8. Admin Audit Trail** | `admin-audit` (`audit`, `audit-trail`) | `php test/unit-test/run.php --group=admin-audit` | `php test/unit-test/case/AuditTrailTest.php` |
| **9. Admin Tahun Akademik** | `admin-tahun-akademik` (`tahun-akademik`) | `php test/unit-test/run.php --group=admin-tahun-akademik` | `php test/unit-test/case/TahunAkademikTest.php` |
| **10. Admin Topik Dosen** | `admin-topik-dosen` (`topik-dosen`, `topik`) | `php test/unit-test/run.php --group=admin-topik-dosen` | `php test/unit-test/case/AdminTopikDosenTest.php` |

**Menjalankan beberapa grup sekaligus (dipisahkan tanda koma):**

```bash
php test/unit-test/run.php --group=auth,prodi-crud
php test/unit-test/run.php --group=s3,admin-audit,admin-tahun-akademik
```

---

### 2.4 Menjalankan Pengujian Secara Individual (*Run Single / Individual Test Case*)

Untuk menjalankan **satu *unit-test case* spesifik** berdasarkan ID-nya, gunakan argumen `--id=<ID_TEST_CASE>`:

```bash
# Menjalankan 1 test case spesifik melalui runner utama
php test/unit-test/run.php --id=TC-AUTH-001
php test/unit-test/run.php --id=TC-S3-001
php test/unit-test/run.php --id=TC-ADM-MHS-007
php test/unit-test/run.php --id=TC-ADM-ADT-003
php test/unit-test/run.php --id=TC-ADM-TAK-001
php test/unit-test/run.php --id=TC-ADM-TPK-001

# Menjalankan 1 test case spesifik langsung melalui file grupnya
php test/unit-test/case/AuthTest.php --id=TC-AUTH-007
php test/unit-test/case/S3StorageTest.php --id=TC-S3-003
php test/unit-test/case/MahasiswaCrudTest.php --id=TC-ADM-MHS-007
```

**Menjalankan beberapa ID *unit-test case* pilihan sekaligus:**

```bash
php test/unit-test/run.php --id=TC-AUTH-001,TC-S3-001,TC-ADM-MHS-007
```

---

### 2.5 Filter Tambahan (Berdasarkan Jenis Pengujian atau Kata Kunci)

- **Berdasarkan jenis kategori skenario (`Positif`, `Negatif`, `Boundary`, `RBAC`, `Keamanan`):**
  ```bash
  php test/unit-test/run.php --category=RBAC
  php test/unit-test/run.php --category=Boundary,Negatif
  php test/unit-test/run.php --group=admin-mahasiswa --category=Negatif
  ```
- **Berdasarkan kata kunci (*keyword*) pada ID, judul, atau target:**
  ```bash
  php test/unit-test/run.php --filter=password
  php test/unit-test/run.php --filter=Soft
  ```

---

## 3. Pemetaan Test Case (*Which Test Case Tests Which*)

Berikut adalah pemetaan lengkap seluruh **112 Test Case Backend** terhadap 10 modul sistem SPIRIT Academic.

---

### 3.1 Kategori 1: Auth (`auth` — 16 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Auth_Login.md`
- **Skrip Eksekusi:** `test/unit-test/case/AuthTest.php`
- **File Backend yang Diuji:** `core/Auth.php`, `controllers/Login.php`, `controllers/Logout.php`, `controllers/Dashboard.php`, `models/LoginModel.php`, `routes/web.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-AUTH-001` | Positif | P0 | Login valid menggunakan akun `admin` aktif, pembentukan session `$_SESSION['auth']`, dan redirect ke `/dashboard` | `LoginModel::findActiveUserByEmail()`, `Login::authenticate()`, `Auth::login()` |
| `TC-AUTH-002` | Positif | P0 | Login valid menggunakan akun `dosen` aktif dengan input email berhuruf kapital & berspasi (*case-insensitive* + `trim`) dan redirect ke `/dashboard` | `LoginModel::findActiveUserByEmail()`, `Login::authenticate()` |
| `TC-AUTH-003` | Positif | P0 | Login valid menggunakan akun `mahasiswa` aktif, verifikasi role session, dan redirect ke `/dashboard` | `Login::authenticate()`, `Auth::hasRole()` |
| `TC-AUTH-004` | Negatif | P1 | Penolakan login ketika field `email` kosong atau tidak sesuai format email (`FILTER_VALIDATE_EMAIL`) | `Login::authenticate()` (`POST /login/authenticate`) |
| `TC-AUTH-005` | Negatif | P1 | Penolakan login ketika field `password` kosong | `Login::authenticate()` (`POST /login/authenticate`) |
| `TC-AUTH-006` | Negatif | P1 | Penolakan login ketika alamat email tidak terdaftar pada tabel `users` | `LoginModel::findActiveUserByEmail()`, `Login::authenticate()` |
| `TC-AUTH-007` | Negatif | P0 | Penolakan login ketika password tidak cocok dengan `password_hash` bcrypt (`password_verify()`) | `Login::authenticate()` |
| `TC-AUTH-008` | Negatif | P0 | Penolakan login bagi akun yang berstatus nonaktif (`users.is_active = FALSE`) | `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-009` | Negatif | P0 | Penolakan login bagi akun yang telah dihapus secara *soft-delete* (`users.deleted_at IS NOT NULL`) | `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-010` | Negatif | P1 | Penolakan login apabila nilai kolom `role` bukan `admin`, `dosen`, atau `mahasiswa` | `Auth::isSupportedRole()`, `Login::authenticate()` |
| `TC-AUTH-011` | Positif | P2 | Penyimpanan dan penghapusan otomatis *flash message* satu kali baca pada session | `Auth::flash()`, `Auth::pullFlash()` |
| `TC-AUTH-012` | RBAC | P0 | Pemeriksaan otorisasi multi-role secara *case-insensitive* serta penolakan saat belum login | `Auth::hasRole()` |
| `TC-AUTH-013` | Positif | P0 | Penghancuran session saat logout dan pengalihan kembali ke `/login` | `Logout::logout()`, `Auth::logout()` |
| `TC-AUTH-014` | RBAC | P0 | Proteksi halaman Dashboard terhadap pengguna yang belum login (redirect ke `/login`) | `Dashboard::index()` (`GET /dashboard`) |
| `TC-AUTH-015` | RBAC | P2 | Pengalihan otomatis dari `GET /login` ke `/dashboard` jika pengguna sudah memiliki sesi login aktif | `Login::index()` (`GET /login`) |
| `TC-AUTH-016` | Boundary | P1 | Penegakan rute POST `/logout` memanggil `Logout::logout()`, menghancurkan session, dan redirect ke `/login` | `Logout::logout()` (`POST /logout`) |

---

### 3.2 Kategori 2: Dosen CRUD (`dosen-crud` — 18 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Admin_Dosen.md`
- **Skrip Eksekusi:** `test/unit-test/case/DosenCrudTest.php`
- **File Backend yang Diuji:** `controllers/admin/Dosen.php`, `models/DosenModel.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-DSN-001` | RBAC | P0 | Proteksi konstruktor Admin Dosen: pengguna belum login diarahkan ke `/login` dengan flash error | `Dosen::__construct()` |
| `TC-DSN-002` | RBAC | P0 | Proteksi RBAC Admin Dosen: akses oleh role `dosen` atau `mahasiswa` ditolak dengan HTTP 403 Forbidden | `Dosen::__construct()` (`Auth::hasRole('admin')`) |
| `TC-DSN-003` | Positif | P1 | Pengambilan daftar dosen aktif dengan pagination (`LIMIT`/`OFFSET`) dan perhitungan total data aktif | `DosenModel::countAll()`, `DosenModel::getPaginated()` |
| `TC-DSN-004` | Positif | P1 | Pencarian multi-kolom (`nama_lengkap`, `nip`, `nidn`, `email`, `nama_prodi`) secara *case-insensitive* (`ILIKE`) | `DosenModel::getAll()`, `DosenModel::countAll()` |
| `TC-DSN-005` | Boundary | P2 | Normalisasi batas parameter pagination (`page < 1`, `page > totalPages`, `per_page > 100`) | `Dosen::index()`, `DosenModel::getPaginated()` |
| `TC-DSN-006` | Positif | P1 | Pengambilan detail lengkap 1 dosen beserta data akun `users` dan `prodi` berdasarkan UUID valid | `DosenModel::getById()`, `Dosen::detail()` |
| `TC-DSN-007` | Negatif | P1 | Penanganan format UUID tidak valid (`Uuid::isValid()`) dan ID dosen tidak ditemukan (HTTP 404) | `DosenModel::getById()`, `Dosen::detail()` |
| `TC-DSN-008` | Positif | P0 | Pembuatan akun `users` (`role='dosen'`, bcrypt) dan profil `dosen` secara atomik dalam 1 transaksi PDO | `Dosen::store()`, `DosenModel::create()` |
| `TC-DSN-009` | Negatif | P0 | Validasi penolakan tambah dosen ketika field wajib (`email`, `password`, `nip`, `nidn`, `nama_lengkap`, `prodi_id`) kosong | `Dosen::store()` (`POST /admin/dosen/store`) |
| `TC-DSN-010` | Boundary | P1 | Validasi batas panjang minimum password akun dosen baru (< 8 karakter ditolak) | `Dosen::store()` |
| `TC-DSN-011` | Boundary | P1 | Validasi batas panjang maksimum `nip` (> 20), `nidn` (> 20), dan `nama_lengkap` (> 150) saat tambah dosen | `Dosen::store()` |
| `TC-DSN-012` | Negatif | P0 | Validasi keunikan `email`, `nip`, dan `nidn` terhadap data aktif yang sudah ada di database | `DosenModel::isEmailExists()`, `isNipExists()`, `isNidnExists()` |
| `TC-DSN-013` | Positif | P0 | Pembaruan data dosen dan email tanpa mengganti password (ketika input `password` dikosongkan) | `Dosen::update()`, `DosenModel::update()` |
| `TC-DSN-014` | Positif | P1 | Pembaruan data dosen disertai penggantian password baru (>= 8 karakter) dan status `is_active` | `Dosen::update()`, `DosenModel::update()` |
| `TC-DSN-015` | Negatif | P0 | Penolakan update dosen ketika `email`, `nip`, atau `nidn` bentrok dengan milik dosen lain (`excludeId`) | `Dosen::update()` (`POST /admin/dosen/{id}/update`) |
| `TC-DSN-016` | Boundary | P2 | Pengujian batas panjang `gelar_depan` & `gelar_belakang` (> 50 karakter) terhadap skema DB `VARCHAR(50)` | `Dosen::store()`, `Dosen::update()` |
| `TC-DSN-017` | Positif | P0 | *Soft delete* atomik pada tabel `dosen` (`deleted_at`) dan `users` (`deleted_at`, `is_active = FALSE`) | `Dosen::delete()`, `DosenModel::delete()` |
| `TC-DSN-018` | Positif | P2 | Pemformatan string nama lengkap beserta kombinasi gelar depan dan gelar belakang | `DosenModel::formatNamaGelar()` |

---

### 3.3 Kategori 3: Mahasiswa Biodata View and Edit (`mahasiswa-biodata` — 14 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Mahasiswa_Biodata.md`
- **Skrip Eksekusi:** `test/unit-test/case/MahasiswaBiodataTest.php`
- **File Backend yang Diuji:** `controllers/Profile.php`, `models/ProfileModel.php` (cabang `role === 'mahasiswa'`)

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-MHS-BIO-001` | RBAC | P0 | Proteksi halaman biodata (`/profil`, `/profil/edit`): pengguna belum login diarahkan ke `/login` | `Profile::__construct()` |
| `TC-MHS-BIO-002` | Positif | P0 | Menampilkan biodata lengkap mahasiswa aktif (`nim`, `nama_lengkap`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`, `prodi`) | `ProfileModel::getProfile()`, `Profile::index()`, `Profile::edit()` |
| `TC-MHS-BIO-003` | Boundary | P2 | Penanganan *fallback* nilai default apabila akun `users` mahasiswa belum memiliki baris di tabel `mahasiswa` | `ProfileModel::getProfile()` |
| `TC-MHS-BIO-004` | Negatif | P1 | Penanganan UUID user tidak valid atau akun telah di-*soft-delete* (mengembalikan `null` / redirect `/login`) | `ProfileModel::getProfile()`, `Profile::index()` |
| `TC-MHS-BIO-005` | Positif | P0 | Pembaruan biodata mahasiswa (`nim`, `nama_lengkap`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`, `email`) tanpa ubah password | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-MHS-BIO-006` | Positif | P0 | Pembaruan biodata mahasiswa sekaligus mengganti password baru (>= 6 karakter) dengan konfirmasi cocok | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-MHS-BIO-007` | Positif | P1 | Sinkronisasi langsung `$_SESSION['auth']['email']` setelah mahasiswa memperbarui alamat email | `Profile::update()` |
| `TC-MHS-BIO-008` | Negatif | P0 | Validasi penolakan update biodata jika field wajib (`email`, `nama_lengkap`, `nim`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`) kosong | `Profile::update()` (`POST /profil/update`) |
| `TC-MHS-BIO-009` | Negatif | P0 | Validasi penolakan update biodata jika `nim` sudah digunakan oleh mahasiswa lain (`excludeMahasiswaId`) | `ProfileModel::isNimExists()`, `Profile::update()` |
| `TC-MHS-BIO-010` | Negatif | P0 | Validasi penolakan update biodata jika `email` sudah digunakan oleh akun pengguna lain (`excludeUserId`) | `ProfileModel::isEmailExists()`, `Profile::update()` |
| `TC-MHS-BIO-011` | Boundary | P1 | Validasi batas panjang maksimum karakter (`nama_lengkap > 150`, `nim > 20`, `kelas > 20`, `angkatan > 20`, `nama_ortu > 150`, `no_telp_ortu > 20`) | `Profile::update()` |
| `TC-MHS-BIO-012` | Negatif | P1 | Validasi penolakan password baru < 6 karakter atau `password_confirmation` tidak cocok | `Profile::update()` |
| `TC-MHS-BIO-013` | Boundary | P1 | Pengujian validasi ketika `password` baru diisi namun `password_confirmation` dikosongkan | `Profile::update()` |
| `TC-MHS-BIO-014` | RBAC | P0 | Keamanan Anti-IDOR (mengabaikan parameter `$id` eksternal dan mengunci update pada `Auth::user()['id']`) serta imutabilitas `prodi_id` | `Profile::update()`, `ProfileModel::updateProfile()` |

---

### 3.4 Kategori 4: Dosen Profile View and Edit (`dosen-profile` — 13 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Dosen_Profile.md`
- **Skrip Eksekusi:** `test/unit-test/case/DosenProfileTest.php`
- **File Backend yang Diuji:** `controllers/Profile.php`, `models/ProfileModel.php` (cabang `role === 'dosen'`)

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-DSN-PRF-001` | RBAC | P0 | Proteksi akses halaman profil dosen tanpa login (redirect ke `/login`) | `Profile::__construct()` |
| `TC-DSN-PRF-002` | Positif | P0 | Menampilkan profil lengkap dosen aktif (`nip`, `nidn`, `nama_lengkap`, `gelar_depan`, `gelar_belakang`, `prodi`) | `ProfileModel::getProfile()`, `Profile::index()`, `Profile::edit()` |
| `TC-DSN-PRF-003` | Boundary | P2 | Penanganan *fallback* nilai default apabila akun `users` dosen belum memiliki baris di tabel `dosen` | `ProfileModel::getProfile()` |
| `TC-DSN-PRF-004` | Positif | P0 | Pembaruan profil dosen (`nama_lengkap`, `gelar_depan`, `gelar_belakang`, `nip`, `nidn`, `email`) tanpa ubah password | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-005` | Positif | P2 | Penyimpanan `gelar_depan` dan `gelar_belakang` sebagai `NULL` ketika dikosongkan oleh dosen | `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-006` | Positif | P0 | Pembaruan profil dosen disertai penggantian password baru (>= 6 karakter) dan sinkronisasi email session | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-007` | Negatif | P0 | Validasi penolakan update profil dosen jika field wajib (`email`, `nama_lengkap`, `nip`, `nidn`) kosong | `Profile::update()` (`POST /profil/update`) |
| `TC-DSN-PRF-008` | Negatif | P0 | Validasi penolakan update profil dosen jika `nip` sudah digunakan oleh dosen lain (`excludeDosenId`) | `ProfileModel::isNipExists()`, `Profile::update()` |
| `TC-DSN-PRF-009` | Negatif | P0 | Validasi penolakan update profil dosen jika `nidn` sudah digunakan oleh dosen lain (`excludeDosenId`) | `ProfileModel::isNidnExists()`, `Profile::update()` |
| `TC-DSN-PRF-010` | Negatif | P0 | Validasi penolakan update profil dosen jika `email` sudah digunakan oleh akun lain (`excludeUserId`) | `ProfileModel::isEmailExists()`, `Profile::update()` |
| `TC-DSN-PRF-011` | Boundary | P1 | Validasi batas panjang maksimum field (`nama_lengkap > 150`, `nip > 20`, `nidn > 20`, `gelar_depan > 50`, `gelar_belakang > 50`) | `Profile::update()` |
| `TC-DSN-PRF-012` | Positif | P2 | Pengalihan halaman kembali (`$redirectBack`) ke `/profil/edit` vs `/profil` berdasarkan field `from_page` saat validasi gagal | `Profile::update()` |
| `TC-DSN-PRF-013` | Boundary | P1 | *Auto-insert* baris baru ke tabel `dosen` menggunakan `getDefaultProdiId()` saat akun dosen pertama kali menyimpan profil | `ProfileModel::updateProfile()`, `ProfileModel::getDefaultProdiId()` |

---

### 3.5 Kategori 5: Prodi CRUD (`prodi-crud` — 14 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Admin_Prodi.md`
- **Skrip Eksekusi:** `test/unit-test/case/ProdiCrudTest.php`
- **File Backend yang Diuji:** `controllers/admin/Prodi.php`, `models/ProdiModel.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-PRD-001` | RBAC | P0 | Proteksi konstruktor Admin Prodi: pengguna belum login diarahkan ke `/login` | `Prodi::__construct()` |
| `TC-PRD-002` | RBAC | P0 | Proteksi RBAC Admin Prodi: akses oleh role `dosen` atau `mahasiswa` ditolak dengan HTTP 403 Forbidden | `Prodi::__construct()` (`Auth::hasRole('admin')`) |
| `TC-PRD-003` | Positif | P1 | Pengambilan daftar prodi aktif dengan pagination beserta agregasi `total_mahasiswa` & `total_dosen` | `ProdiModel::countAll()`, `ProdiModel::getPaginated()` |
| `TC-PRD-004` | Positif | P1 | Pencarian prodi berdasarkan keyword `kode_prodi`, `nama_prodi`, atau `jenjang` (`ILIKE`) | `ProdiModel::getAll()`, `ProdiModel::countAll()` |
| `TC-PRD-005` | Positif | P1 | Pengambilan detail program studi berdasarkan UUID valid | `ProdiModel::getById()`, `Prodi::detail()` |
| `TC-PRD-006` | Negatif | P1 | Penanganan UUID tidak valid (`Uuid::isValid()`) atau ID prodi tidak ditemukan (mengembalikan `null` / HTTP 404) | `ProdiModel::getById()`, `Prodi::detail()` |
| `TC-PRD-007` | Positif | P0 | Penambahan program studi baru disertai normalisasi otomatis `kode_prodi` & `jenjang` menjadi huruf kapital (`strtoupper`) | `Prodi::store()`, `ProdiModel::create()` |
| `TC-PRD-008` | Negatif | P0 | Validasi penolakan tambah prodi jika `kode_prodi`, `nama_prodi`, atau `jenjang` kosong | `Prodi::store()` (`POST /admin/prodi/store`) |
| `TC-PRD-009` | Boundary | P1 | Validasi batas panjang karakter maksimum (`kode_prodi > 10`, `nama_prodi > 100`, `jenjang > 5`) | `Prodi::store()` |
| `TC-PRD-010` | Negatif | P0 | Validasi keunikan `kode_prodi` secara *case-insensitive* saat menambah prodi baru | `ProdiModel::isKodeProdiExists()`, `Prodi::store()` |
| `TC-PRD-011` | Positif | P0 | Pembaruan data program studi (`kode_prodi`, `nama_prodi`, `jenjang`) | `Prodi::update()`, `ProdiModel::update()` |
| `TC-PRD-012` | Negatif | P0 | Penolakan update prodi jika `kode_prodi` bentrok dengan prodi aktif lain (`excludeId`) | `ProdiModel::isKodeProdiExists()`, `Prodi::update()` |
| `TC-PRD-013` | Positif | P0 | *Soft delete* program studi yang tidak memiliki relasi mahasiswa maupun dosen aktif, serta pelepasan kode prodi | `Prodi::delete()`, `ProdiModel::delete()` |
| `TC-PRD-014` | Negatif | P0 | Proteksi integritas referensial: penolakan hapus prodi yang masih memiliki mahasiswa dan/atau dosen aktif | `ProdiModel::countRelations()`, `Prodi::delete()` |

---

### 3.6 Kategori 6: S3 Object Storage (`s3-storage` — 6 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_S3_Storage.md`
- **Skrip Eksekusi:** `test/unit-test/case/S3StorageTest.php`
- **File Backend yang Diuji:** `core/S3.php`, `config/s3.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-S3-001` | Positif | P0 | Membaca konfigurasi S3 dan variabel environment (`S3_KEY`, `S3_BUCKET`, dll.) | `config/s3.php`, `S3::getConfig()` |
| `TC-S3-002` | Positif | P0 | Mendapatkan nama bucket yang terkonfigurasi pada S3 wrapper | `S3::getBucket()` |
| `TC-S3-003` | Positif | P1 | Pembuatan URL berkas publik dari object key | `S3::getUrl()` |
| `TC-S3-004` | Negatif | P1 | Validasi `uploadFile` ketika file sumber lokal tidak ditemukan | `S3::uploadFile()` |
| `TC-S3-005` | Boundary | P1 | Normalisasi object key pada operasi S3 (pembersihan leading slashes) | `S3::getUrl()`, `S3::deleteFile()` |
| `TC-S3-006` | Positif | P2 | Inisialisasi client S3 singleton | `S3::getClient()` |

---

### 3.7 Kategori 7: Admin Mahasiswa CRUD (`admin-mahasiswa` — 14 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Admin_Mahasiswa.md`
- **Skrip Eksekusi:** `test/unit-test/case/MahasiswaCrudTest.php`
- **File Backend yang Diuji:** `controllers/admin/Mahasiswa.php`, `models/MahasiswaModel.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-ADM-MHS-001` | RBAC | P0 | Akses modul Admin Mahasiswa tanpa login ditolak dan diarahkan ke `/login` | `Mahasiswa::__construct()` |
| `TC-ADM-MHS-002` | RBAC | P0 | Akses modul Admin Mahasiswa oleh role dosen atau mahasiswa ditolak dengan HTTP 403 | `Mahasiswa::__construct()` |
| `TC-ADM-MHS-003` | Positif | P1 | Mengambil daftar mahasiswa aktif dengan pagination dan perhitungan total data | `MahasiswaModel::countAll()`, `MahasiswaModel::getPaginated()` |
| `TC-ADM-MHS-004` | Positif | P1 | Pencarian mahasiswa berdasarkan keyword nama atau NIM | `MahasiswaModel::getAll()`, `MahasiswaModel::countAll()` |
| `TC-ADM-MHS-005` | Positif | P1 | Mengambil detail mahasiswa berdasarkan UUID valid | `MahasiswaModel::getById()`, `Mahasiswa::detail()` |
| `TC-ADM-MHS-006` | Negatif | P1 | Mengambil detail mahasiswa dengan UUID tidak valid menghasilkan null / 404 | `MahasiswaModel::getById()`, `Mahasiswa::detail()` |
| `TC-ADM-MHS-007` | Positif | P0 | Menambahkan akun mahasiswa baru beserta akun users secara atomik | `Mahasiswa::store()`, `MahasiswaModel::create()` |
| `TC-ADM-MHS-008` | Negatif | P0 | Gagal menambah mahasiswa jika field wajib kosong | `Mahasiswa::store()` |
| `TC-ADM-MHS-009` | Boundary | P1 | Gagal menambah mahasiswa jika password kurang dari 8 karakter | `Mahasiswa::store()` |
| `TC-ADM-MHS-010` | Negatif | P0 | Gagal menambah mahasiswa jika NIM atau Email sudah terdaftar | `MahasiswaModel::isNimExists()`, `isEmailExists()` |
| `TC-ADM-MHS-011` | Positif | P0 | Memperbarui data mahasiswa tanpa mengubah password | `Mahasiswa::update()`, `MahasiswaModel::update()` |
| `TC-ADM-MHS-012` | Positif | P1 | Memperbarui data mahasiswa sekaligus mengganti password baru & status aktif | `Mahasiswa::update()`, `MahasiswaModel::update()` |
| `TC-ADM-MHS-013` | Negatif | P0 | Gagal memperbarui jika NIM atau Email bentrok dengan mahasiswa lain | `Mahasiswa::update()` |
| `TC-ADM-MHS-014` | Positif | P0 | Soft delete akun mahasiswa menonaktifkan users.is_active dan mengisi deleted_at | `Mahasiswa::delete()`, `MahasiswaModel::delete()` |

---

### 3.8 Kategori 8: Admin Jejak Audit (`admin-audit` — 6 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Admin_Audit_Trail.md`
- **Skrip Eksekusi:** `test/unit-test/case/AuditTrailTest.php`
- **File Backend yang Diuji:** `controllers/admin/AuditTrail.php`, `models/AuditTrailModel.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-ADM-ADT-001` | RBAC | P0 | Akses modul Jejak Audit tanpa login ditolak dan diarahkan ke `/login` | `AuditTrail::__construct()` |
| `TC-ADM-ADT-002` | RBAC | P0 | Akses modul Jejak Audit oleh role non-admin ditolak dengan HTTP 403 | `AuditTrail::__construct()` |
| `TC-ADM-ADT-003` | Positif | P0 | Pencatatan log aktivitas sistem (INSERT, UPDATE, DELETE) | `AuditTrailModel::log()` |
| `TC-ADM-ADT-004` | Keamanan | P0 | Penyensoran data sensitif (password, password_hash) pada payload log | `AuditTrailModel::log()` |
| `TC-ADM-ADT-005` | Positif | P1 | Normalisasi nilai aksi tidak valid menjadi UPDATE | `AuditTrailModel::log()` |
| `TC-ADM-ADT-006` | Negatif | P1 | Detail jejak audit dengan ID tidak valid mengembalikan null / 404 | `AuditTrailModel::getById()`, `AuditTrail::detail()` |

---

### 3.9 Kategori 9: Admin Tahun Akademik (`admin-tahun-akademik` — 6 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Admin_Tahun_Akademik.md`
- **Skrip Eksekusi:** `test/unit-test/case/TahunAkademikTest.php`
- **File Backend yang Diuji:** `controllers/admin/TahunAkademik.php`, `models/TahunAkademikModel.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-ADM-TAK-001` | RBAC | P0 | Akses modul Admin Tahun Akademik tanpa login diarahkan ke `/login` | `TahunAkademik::__construct()` |
| `TC-ADM-TAK-002` | RBAC | P0 | Akses modul Admin Tahun Akademik oleh role non-admin ditolak dengan HTTP 403 | `TahunAkademik::__construct()` |
| `TC-ADM-TAK-003` | Negatif | P0 | Validasi format tahun dan semester pada form tambah | `TahunAkademik::store()` |
| `TC-ADM-TAK-004` | Boundary | P1 | Menolak penambahan tahun akademik duplikat | `TahunAkademikModel::isDuplicate()` |
| `TC-ADM-TAK-005` | Positif | P1 | Mengambil detail tahun akademik berdasarkan UUID | `TahunAkademikModel::getById()` |
| `TC-ADM-TAK-006` | Positif | P1 | Detail tahun akademik dengan UUID tidak valid memicu 404 | `TahunAkademik::detail()` |

---

### 3.10 Kategori 10: Admin Topik Dosen (`admin-topik-dosen` — 5 Test Cases)
- **Dokumen Spesifikasi:** `test/unit-test/docs/TC_Admin_Topik_Dosen.md`
- **Skrip Eksekusi:** `test/unit-test/case/AdminTopikDosenTest.php`
- **File Backend yang Diuji:** `controllers/admin/AdminTopikDosen.php`, `models/TopikDosenModel.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-ADM-TPK-001` | RBAC | P0 | Akses modul Admin Topik Dosen tanpa login diarahkan ke `/login` | `AdminTopikDosen::__construct()` |
| `TC-ADM-TPK-002` | RBAC | P0 | Akses modul Admin Topik Dosen oleh role non-admin ditolak dengan HTTP 403 | `AdminTopikDosen::__construct()` |
| `TC-ADM-TPK-003` | Negatif | P0 | Validasi field wajib pada penambahan topik dosen | `AdminTopikDosen::store()` |
| `TC-ADM-TPK-004` | Positif | P1 | Mengambil detail topik berdasarkan UUID tidak valid menghasilkan null / 404 | `TopikDosenModel::getById()`, `AdminTopikDosen::detail()` |
| `TC-ADM-TPK-005` | Positif | P1 | Mengambil daftar master dosen dan tahun akademik untuk dropdown | `TopikDosenModel::getAllDosen()`, `TopikDosenModel::getAllTahunAkademik()` |


---

## 4. E2E Test (Playwright — Laptop & Tablet Matrix)

E2E menguji aplikasi dari sudut pandang pengguna di browser nyata (PHP built-in server + database riil) mencakup autentikasi, navigasi, RBAC, IDOR, serta keamanan aplikasi web (OWASP Top 10) pada **3 Desktop Browser + 1 Tablet Device**:
- **Laptop / Desktop:** Chromium (Google Chrome), Mozilla Firefox, Apple Safari (WebKit).
- **Tablet (Minimum Supported Screen):** iPad Pro 11 (WebKit Touch). *Catatan: Aplikasi tidak ditujukan untuk smartphone karena volume data tabel akademik.*

```text
test/e2e/
├── playwright.config.ts            # Matriks perangkat + auto-start `php -S 127.0.0.1:8000 index.php`
├── fixtures/
│   ├── test.ts                     # Custom fixture: auto-fail pada JS pageerror & deteksi kebocoran error PHP/SQL
│   ├── users.ts                    # Kredensial akun seed & resolver path storageState
│   └── pages.ts                    # Page Object Model (LoginPage, logout helper)
└── specs/
    ├── auth.setup.ts               # Login 1x per role di Chromium -> sesi cookie valid cross-browser
    ├── guest/
    │   ├── auth.spec.ts            # Login, logout, redirect guest (E2E-AUTH-001..007)
    │   └── security.spec.ts        # Cookie HttpOnly/SameSite, Session Fixation, HTTP Verb Tampering, SQLi, Unauth POST (E2E-SEC-001..005)
    ├── admin/navigation.spec.ts    # Akses modul admin & uji Reflected XSS pada query pencarian (E2E-ADM-001..010)
    ├── dosen/rbac.spec.ts          # RBAC GET/POST & anti-IDOR profil dosen (E2E-DSN-001..004)
    └── mahasiswa/rbac.spec.ts      # RBAC GET/POST & anti-IDOR profil mahasiswa (E2E-MHS-001..004)
```

**Prasyarat:** database aktif, sudah `php jabodetabek migrate` + seed (akun dari `database/seeders/UserSeeder.php`), `.env` valid, `composer install`, dan `npm install`.

```bash
npx playwright install chromium firefox webkit    # download binary browser

# Perintah Eksekusi Fleksibel
npm run test:e2e                    # Jalankan seluruh matriks (3 Desktop + 1 Tablet)
npm run test:e2e:desktop            # Khusus 3 Desktop Browser (Chromium, Firefox, Safari)
npm run test:e2e:tablet             # Khusus Tablet (iPad Pro 11)
npm run test:e2e:chromium           # Khusus Desktop Chrome
npm run test:e2e:firefox            # Khusus Desktop Firefox
npm run test:e2e:webkit             # Khusus Desktop Safari

# Tooling & Debugging
npm run test:e2e:ui                 # Mode UI interaktif
npm run test:e2e:codegen            # Rekam skenario baru dari browser
npm run test:e2e:report             # Buka laporan HTML hasil pengujian
```

Override kredensial/host via env: `E2E_ADMIN_EMAIL`, `E2E_ADMIN_PASSWORD`, `E2E_BASE_URL`, `E2E_PORT`, dst.
# SPIRIT Academic — Backend Testing Documentation & Guide

Dokumentasi ini menjelaskan arsitektur pengujian **Backend SPIRIT Academic (`SPIRIT-SemproSkripsi`)**, pemetaan setiap *test case* terhadap komponen *backend* (Model, Controller, Auth Core, dan Routing), serta panduan lengkap menjalankan pengujian secara keseluruhan, per grup modul (*group*), maupun secara individual (*single test case*).

---

## 1. Struktur Direktori Pengujian (`test/`)

Sesuai standar QA proyek SPIRIT Academic, seluruh artefak pengujian diorganisasikan ke dalam dua subdirektori utama:

```text
test/
├── README.md                          # Dokumentasi & panduan eksekusi pengujian Backend
├── case/                              # Direktori dokumen skenario (MD) & skrip uji otomatis (PHP)
│   ├── TestBootstrap.php              # Test harness, In-Memory Stateful PDO Engine, & HTTP/Session runtime interceptor
│   ├── run.php                        # CLI Test Runner utama (mendukung eksekusi semua, grup, & individual)
│   ├── TC_Auth_Login.md               # Spesifikasi Test Case Kategori 1: Auth (TC-AUTH-001 s/d TC-AUTH-016)
│   ├── AuthTest.php                   # Skrip otomatis Kategori 1: Auth
│   ├── TC_Admin_Dosen.md              # Spesifikasi Test Case Kategori 2: Dosen CRUD (TC-DSN-001 s/d TC-DSN-018)
│   ├── DosenCrudTest.php              # Skrip otomatis Kategori 2: Dosen CRUD
│   ├── TC_Mahasiswa_Biodata.md        # Spesifikasi Test Case Kategori 3: Mahasiswa Biodata (TC-MHS-BIO-001 s/d TC-MHS-BIO-014)
│   ├── MahasiswaBiodataTest.php       # Skrip otomatis Kategori 3: Mahasiswa Biodata View & Edit
│   ├── TC_Dosen_Profile.md            # Spesifikasi Test Case Kategori 4: Dosen Profile (TC-DSN-PRF-001 s/d TC-DSN-PRF-013)
│   ├── DosenProfileTest.php           # Skrip otomatis Kategori 4: Dosen Profile View & Edit
│   ├── TC_Admin_Prodi.md              # Spesifikasi Test Case Kategori 5: Prodi CRUD (TC-PRD-001 s/d TC-PRD-014)
│   └── ProdiCrudTest.php              # Skrip otomatis Kategori 5: Prodi CRUD
└── report/                            # Direktori laporan hasil eksekusi pengujian (Format: Test_HHMM_DDMMYYYY.md)
```

---

## 2. Panduan Cara Menjalankan Pengujian (*How to Run Guide*)

Pastikan dependensi Composer (`ramsey/uuid`) telah terpasang di direktori root proyek:

```bash
composer install
```

### 2.1 Melihat Daftar Seluruh Test Case (`--list`)
Untuk melihat daftar seluruh *test case* yang tersedia beserta ID, kategori, dan prioritasnya tanpa mengeksekusi pengujian:

```bash
php test/case/run.php --list
```

Untuk melihat daftar *test case* pada satu grup tertentu saja:

```bash
php test/case/run.php --group=auth --list
```

---

### 2.2 Menjalankan Seluruh Test Case Backend Sekaligus (*Run All*)
Menjalankan seluruh **75 test case** dari ke-5 kategori *Scrum Review*:

```bash
php test/case/run.php
```

---

### 2.3 Menjalankan Pengujian Berdasarkan Grup / Kategori (*Run by Group*)

Anda dapat menjalankan pengujian per grup modul yang sedang dalam tahap *Scrum Review* menggunakan flag `--group=<nama_grup>` pada `test/case/run.php`, atau dengan mengeksekusi file grup secara langsung:

| Kategori Scrum Review | Key `--group` (dan Alias) | Perintah via `run.php` | Perintah via File Grup Langsung |
| :--- | :--- | :--- | :--- |
| **1. Auth** | `auth` (`login`) | `php test/case/run.php --group=auth` | `php test/case/AuthTest.php` |
| **2. Dosen CRUD** | `dosen-crud` (`dosen`, `admin-dosen`) | `php test/case/run.php --group=dosen-crud` | `php test/case/DosenCrudTest.php` |
| **3. Mahasiswa Biodata View & Edit** | `mahasiswa-biodata` (`mahasiswa`, `biodata`) | `php test/case/run.php --group=mahasiswa-biodata` | `php test/case/MahasiswaBiodataTest.php` |
| **4. Dosen Profile View & Edit** | `dosen-profile` (`profile`) | `php test/case/run.php --group=dosen-profile` | `php test/case/DosenProfileTest.php` |
| **5. Prodi CRUD** | `prodi-crud` (`prodi`, `admin-prodi`) | `php test/case/run.php --group=prodi-crud` | `php test/case/ProdiCrudTest.php` |

**Menjalankan beberapa grup sekaligus (dipisahkan tanda koma):**

```bash
php test/case/run.php --group=auth,prodi-crud
php test/case/run.php --group=mahasiswa-biodata,dosen-profile
```

---

### 2.4 Menjalankan Pengujian Secara Individual (*Run Single / Individual Test Case*)

Untuk menjalankan **satu *test case* spesifik** berdasarkan ID-nya, gunakan argumen `--id=<ID_TEST_CASE>` (atau `--case=<ID_TEST_CASE>`):

```bash
# Menjalankan 1 test case spesifik melalui runner utama
php test/case/run.php --id=TC-AUTH-001
php test/case/run.php --id=TC-DSN-008
php test/case/run.php --id=TC-MHS-BIO-005
php test/case/run.php --id=TC-DSN-PRF-004
php test/case/run.php --id=TC-PRD-014

# Menjalankan 1 test case spesifik langsung melalui file grupnya
php test/case/AuthTest.php --id=TC-AUTH-007
php test/case/DosenCrudTest.php --id=TC-DSN-016
php test/case/MahasiswaBiodataTest.php --id=TC-MHS-BIO-013
php test/case/DosenProfileTest.php --id=TC-DSN-PRF-011
php test/case/ProdiCrudTest.php --id=TC-PRD-010
```

**Menjalankan beberapa ID *test case* pilihan sekaligus:**

```bash
php test/case/run.php --id=TC-AUTH-001,TC-DSN-008,TC-PRD-014
```

---

### 2.5 Filter Tambahan (Berdasarkan Jenis Pengujian atau Kata Kunci)

- **Berdasarkan jenis kategori skenario (`Positif`, `Negatif`, `Boundary`, `RBAC`):**
  ```bash
  php test/case/run.php --category=RBAC
  php test/case/run.php --category=Boundary,Negatif
  php test/case/run.php --group=dosen-crud --category=Negatif
  ```
- **Berdasarkan kata kunci (*keyword*) pada ID, judul, atau nama method:**
  ```bash
  php test/case/run.php --filter=password
  php test/case/run.php --filter=Soft
  ```

---

## 3. Pemetaan Test Case (*Which Test Case Tests Which*)

Berikut adalah pemetaan lengkap seluruh **75 Test Case Backend** terhadap 5 modul yang telah masuk tahap *Scrum Review*.

---

### 3.1 Kategori 1: Auth (`auth`)
- **Dokumen Spesifikasi:** `test/case/TC_Auth_Login.md`
- **Skrip Eksekusi:** `test/case/AuthTest.php`
- **File Backend yang Diuji:** `core/Auth.php`, `controllers/Login.php`, `controllers/Logout.php`, `controllers/Dashboard.php`, `models/LoginModel.php`, `index.php`

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-AUTH-001` | Positif | P0 | Login valid menggunakan akun `admin` aktif, pembentukan session `$_SESSION['auth']`, dan redirect ke `/` | `LoginModel::findActiveUserByEmail()`, `Login::authenticate()`, `Auth::login()` |
| `TC-AUTH-002` | Positif | P0 | Login valid menggunakan akun `dosen` aktif dengan input email berhuruf kapital & berspasi (*case-insensitive* + `trim`) | `LoginModel::findActiveUserByEmail()`, `Login::authenticate()` |
| `TC-AUTH-003` | Positif | P0 | Login valid menggunakan akun `mahasiswa` aktif dan verifikasi role session | `Login::authenticate()`, `Auth::hasRole()` |
| `TC-AUTH-004` | Negatif | P1 | Penolakan login ketika field `email` kosong atau tidak sesuai format email (`FILTER_VALIDATE_EMAIL`) | `Login::authenticate()` (`POST /login/authenticate`) |
| `TC-AUTH-005` | Negatif | P1 | Penolakan login ketika field `password` kosong | `Login::authenticate()` (`POST /login/authenticate`) |
| `TC-AUTH-006` | Negatif | P1 | Penolakan login ketika alamat email tidak terdaftar pada tabel `users` | `LoginModel::findActiveUserByEmail()`, `Login::authenticate()` |
| `TC-AUTH-007` | Negatif | P0 | Penolakan login ketika password tidak cocok dengan `password_hash` bcrypt (`password_verify()`) | `Login::authenticate()` |
| `TC-AUTH-008` | Negatif | P0 | Penolakan login bagi akun yang berstatus nonaktif (`users.is_active = FALSE`) | `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-009` | Negatif | P0 | Penolakan login bagi akun yang telah dihapus secara *soft-delete* (`users.deleted_at IS NOT NULL`) | `LoginModel::findActiveUserByEmail()` |
| `TC-AUTH-010` | Negatif | P1 | Penolakan login apabila nilai kolom `role` bukan `admin`, `dosen`, atau `mahasiswa` | `Auth::isSupportedRole()`, `Login::authenticate()` |
| `TC-AUTH-011` | Positif | P2 | Penyimpanan dan penghapusan otomatis *flash message* satu kali baca pada session | `Auth::flash()`, `Auth::pullFlash()` |
| `TC-AUTH-012` | RBAC | P0 | Pemeriksaan otorisasi multi-role secara *case-insensitive* serta penolakan saat belum login | `Auth::hasRole()` |
| `TC-AUTH-013` | Positif | P0 | Penghancuran session saat logout dan pengalihan kembali ke `/login` | `Logout::index()`, `Auth::logout()` |
| `TC-AUTH-014` | RBAC | P0 | Proteksi halaman Dashboard terhadap pengguna yang belum login (redirect ke `/login`) | `Dashboard::index()` (`GET /dashboard`) |
| `TC-AUTH-015` | RBAC | P2 | Pengalihan otomatis dari `GET /login` ke `/dashboard` jika pengguna sudah memiliki sesi login aktif | `Login::index()` (`GET /login`) |
| `TC-AUTH-016` | Boundary | P1 | Penegakan metode HTTP pada Front Controller (`$postOnlyActions`) dan konsistensi rute `/logout` | `index.php` |

---

### 3.2 Kategori 2: Dosen CRUD (`dosen-crud`)
- **Dokumen Spesifikasi:** `test/case/TC_Admin_Dosen.md`
- **Skrip Eksekusi:** `test/case/DosenCrudTest.php`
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

### 3.3 Kategori 3: Mahasiswa Biodata View and Edit (`mahasiswa-biodata`)
- **Dokumen Spesifikasi:** `test/case/TC_Mahasiswa_Biodata.md`
- **Skrip Eksekusi:** `test/case/MahasiswaBiodataTest.php`
- **File Backend yang Diuji:** `controllers/Profile.php`, `models/ProfileModel.php` (cabang `role === 'mahasiswa'`)

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-MHS-BIO-001` | RBAC | P0 | Proteksi halaman biodata (`/profile`, `/profile/edit`): pengguna belum login diarahkan ke `/login` | `Profile::__construct()` |
| `TC-MHS-BIO-002` | Positif | P0 | Menampilkan biodata lengkap mahasiswa aktif (`nim`, `nama_lengkap`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`, `prodi`) | `ProfileModel::getProfile()`, `Profile::index()`, `Profile::edit()` |
| `TC-MHS-BIO-003` | Boundary | P2 | Penanganan *fallback* nilai default apabila akun `users` mahasiswa belum memiliki baris di tabel `mahasiswa` | `ProfileModel::getProfile()` |
| `TC-MHS-BIO-004` | Negatif | P1 | Penanganan UUID user tidak valid atau akun telah di-*soft-delete* (mengembalikan `null` / HTTP 404) | `ProfileModel::getProfile()`, `Profile::index()` |
| `TC-MHS-BIO-005` | Positif | P0 | Pembaruan biodata mahasiswa (`nim`, `nama_lengkap`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`, `email`) tanpa ubah password | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-MHS-BIO-006` | Positif | P0 | Pembaruan biodata mahasiswa sekaligus mengganti password baru (>= 6 karakter) dengan konfirmasi cocok | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-MHS-BIO-007` | Positif | P1 | Sinkronisasi langsung `$_SESSION['auth']['email']` setelah mahasiswa memperbarui alamat email | `Profile::update()` |
| `TC-MHS-BIO-008` | Negatif | P0 | Validasi penolakan update biodata jika field wajib (`email`, `nama_lengkap`, `nim`, `kelas`, `angkatan`, `nama_ortu`, `no_telp_ortu`) kosong | `Profile::update()` (`POST /profile/update`) |
| `TC-MHS-BIO-009` | Negatif | P0 | Validasi penolakan update biodata jika `nim` sudah digunakan oleh mahasiswa lain (`excludeMahasiswaId`) | `ProfileModel::isNimExists()`, `Profile::update()` |
| `TC-MHS-BIO-010` | Negatif | P0 | Validasi penolakan update biodata jika `email` sudah digunakan oleh akun pengguna lain (`excludeUserId`) | `ProfileModel::isEmailExists()`, `Profile::update()` |
| `TC-MHS-BIO-011` | Boundary | P1 | Validasi batas panjang maksimum karakter (`nama_lengkap > 150`, `nim > 20`, `kelas > 20`, `angkatan > 20`, `nama_ortu > 150`, `no_telp_ortu > 20`) | `Profile::update()` |
| `TC-MHS-BIO-012` | Negatif | P1 | Validasi penolakan password baru < 6 karakter atau `password_confirmation` tidak cocok | `Profile::update()` |
| `TC-MHS-BIO-013` | Boundary | P1 | Pengujian validasi ketika `password` baru diisi namun `password_confirmation` dikosongkan | `Profile::update()` (`controllers/Profile.php#L123`) |
| `TC-MHS-BIO-014` | RBAC | P0 | Keamanan Anti-IDOR (mengabaikan parameter `$id` eksternal dan mengunci update pada `Auth::user()['id']`) serta imutabilitas `prodi_id` | `Profile::update()`, `ProfileModel::updateProfile()` |

---

### 3.4 Kategori 4: Dosen Profile View and Edit (`dosen-profile`)
- **Dokumen Spesifikasi:** `test/case/TC_Dosen_Profile.md`
- **Skrip Eksekusi:** `test/case/DosenProfileTest.php`
- **File Backend yang Diuji:** `controllers/Profile.php`, `models/ProfileModel.php` (cabang `role === 'dosen'`)

| ID Test Case | Kategori | Prioritas | Apa yang Diuji (*What It Tests*) | Target Class / Method / Endpoint |
| :--- | :--- | :--- | :--- | :--- |
| `TC-DSN-PRF-001` | RBAC | P0 | Proteksi akses halaman profil dosen tanpa login (redirect ke `/login`) | `Profile::__construct()` |
| `TC-DSN-PRF-002` | Positif | P0 | Menampilkan profil lengkap dosen aktif (`nip`, `nidn`, `nama_lengkap`, `gelar_depan`, `gelar_belakang`, `prodi`) | `ProfileModel::getProfile()`, `Profile::index()`, `Profile::edit()` |
| `TC-DSN-PRF-003` | Boundary | P2 | Penanganan *fallback* nilai default apabila akun `users` dosen belum memiliki baris di tabel `dosen` | `ProfileModel::getProfile()` |
| `TC-DSN-PRF-004` | Positif | P0 | Pembaruan profil dosen (`nama_lengkap`, `gelar_depan`, `gelar_belakang`, `nip`, `nidn`, `email`) tanpa ubah password | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-005` | Positif | P2 | Penyimpanan `gelar_depan` dan `gelar_belakang` sebagai `NULL` ketika dikosongkan oleh dosen | `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-006` | Positif | P0 | Pembaruan profil dosen disertai penggantian password baru (>= 6 karakter) dan sinkronisasi email session | `Profile::update()`, `ProfileModel::updateProfile()` |
| `TC-DSN-PRF-007` | Negatif | P0 | Validasi penolakan update profil dosen jika field wajib (`email`, `nama_lengkap`, `nip`, `nidn`) kosong | `Profile::update()` (`POST /profile/update`) |
| `TC-DSN-PRF-008` | Negatif | P0 | Validasi penolakan update profil dosen jika `nip` sudah digunakan oleh dosen lain (`excludeDosenId`) | `ProfileModel::isNipExists()`, `Profile::update()` |
| `TC-DSN-PRF-009` | Negatif | P0 | Validasi penolakan update profil dosen jika `nidn` sudah digunakan oleh dosen lain (`excludeDosenId`) | `ProfileModel::isNidnExists()`, `Profile::update()` |
| `TC-DSN-PRF-010` | Negatif | P0 | Validasi penolakan update profil dosen jika `email` sudah digunakan oleh akun lain (`excludeUserId`) | `ProfileModel::isEmailExists()`, `Profile::update()` |
| `TC-DSN-PRF-011` | Boundary | P1 | Validasi batas panjang maksimum field (`nama_lengkap > 150`, `nip > 20`, `nidn > 20`, `gelar_depan > 50`, `gelar_belakang > 50`) | `Profile::update()` |
| `TC-DSN-PRF-012` | Positif | P2 | Pengalihan halaman kembali (`$redirectBack`) ke `/profile/edit` vs `/profile` berdasarkan field `from_page` saat validasi gagal | `Profile::update()` |
| `TC-DSN-PRF-013` | Boundary | P1 | *Auto-insert* baris baru ke tabel `dosen` menggunakan `getDefaultProdiId()` saat akun dosen pertama kali menyimpan profil | `ProfileModel::updateProfile()`, `ProfileModel::getDefaultProdiId()` |

---

### 3.5 Kategori 5: Prodi CRUD (`prodi-crud`)
- **Dokumen Spesifikasi:** `test/case/TC_Admin_Prodi.md`
- **Skrip Eksekusi:** `test/case/ProdiCrudTest.php`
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

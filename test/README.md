# SPIRIT Academic — Testing Documentation & Guide

Dokumen ini menjelaskan arsitektur pengujian **Backend SPIRIT Academic (`SPIRIT-SemproSkripsi`)**, pemetaan setiap *unit-test case* terhadap komponen *backend* (Model, Controller, Auth Core, Storage, dan Routing), spesifikasi *Playwright End-to-End (E2E) testing*, serta panduan lengkap menjalankan pengujian.

---

## 1. Struktur Direktori Pengujian (`test/`)

Seluruh artefak pengujian diorganisasikan ke dalam direktori berikut:

```text
test/
├── README.md                          # Dokumentasi & panduan eksekusi pengujian
├── unit-test/                         # Direktori Unit & Component Integration Testing (18 Suites, 190 Tests)
│   ├── TestBootstrap.php              # Master bootstrap loader & runtime environment
│   ├── run.php                        # CLI Test Runner utama (mendukung eksekusi semua, grup, & individual)
│   ├── harness/                       # Modul Arsitektur Test Harness
│   │   ├── TestRuntime.php            # HTTP status, header interception, & exit exception trap
│   │   ├── TestMockPDO.php            # In-Memory Virtual PDO Database Engine
│   │   ├── TestMockStatement.php      # Virtual PDOStatement implementation
│   │   ├── TestFileInterceptor.php    # Stream wrapper & controller class aliasing
│   │   └── BackendTestCase.php        # Test assertions & session/seeder state management
│   ├── case/                          # Skrip pengujian otomatis backend (PHP)
│   │   ├── AuthTest.php                       # 1. Autentikasi & RBAC (20 cases)
│   │   ├── DosenCrudTest.php                  # 2. Admin Dosen CRUD (18 cases)
│   │   ├── MahasiswaBiodataTest.php           # 3. Mahasiswa Biodata (14 cases)
│   │   ├── DosenProfileTest.php               # 4. Dosen Profile (13 cases)
│   │   ├── ProdiCrudTest.php                  # 5. Admin Prodi CRUD (14 cases)
│   │   ├── S3StorageTest.php                  # 6. S3 Storage Wrapper (6 cases)
│   │   ├── MahasiswaCrudTest.php              # 7. Admin Mahasiswa CRUD (14 cases)
│   │   ├── AuditTrailTest.php                 # 8. Admin Audit Trail (6 cases)
│   │   ├── TahunAkademikTest.php              # 9. Admin Tahun Akademik (6 cases)
│   │   ├── AdminTopikDosenTest.php            # 10. Admin Topik Dosen (5 cases)
│   │   ├── AdminRubrikTest.php                # 11. Admin Rubrik Penilaian (14 cases)
│   │   ├── MahasiswaPengajuanJudulTest.php    # 12. Mahasiswa Pengajuan Judul (9 cases)
│   │   ├── DosenPengajuanJudulTest.php        # 13. Dosen Pengajuan Bimbingan (7 cases)
│   │   ├── MahasiswaBimbinganSemproTest.php   # 14. Mahasiswa Bimbingan Sempro (9 cases)
│   │   ├── MahasiswaBimbinganSkripsiTest.php  # 15. Mahasiswa Bimbingan Skripsi (9 cases)
│   │   ├── DosenTopikDosenTest.php            # 16. Dosen Kelola Topik (10 cases)
│   │   ├── MahasiswaTopikDosenTest.php        # 17. Mahasiswa Eksplorasi Topik (7 cases)
│   │   └── AdminPengajuanJudulTest.php        # 18. Admin Pengajuan Judul (9 cases)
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
│       ├── TC_Admin_Topik_Dosen.md
│       ├── TC_Admin_Rubrik.md
│       ├── TC_Mahasiswa_Pengajuan_Judul.md
│       ├── TC_Dosen_Pengajuan_Judul.md
│       ├── TC_Mahasiswa_Bimbingan_Sempro.md
│       ├── TC_Mahasiswa_Bimbingan_Skripsi.md
│       ├── TC_Dosen_Topik_Dosen.md
│       ├── TC_Mahasiswa_Topik_Dosen.md
│       └── TC_Admin_Pengajuan_Judul.md
├── e2e/                               # Playwright End-to-End Testing (81 Chromium Cases)
│   ├── playwright.config.ts
│   ├── fixtures/
│   │   ├── test.ts                    # Anti-server-leak assertion & error traps
│   │   ├── users.ts                   # Seed credentials & storage state paths
│   │   └── pages.ts                   # Page Object Models
│   └── specs/
│       ├── auth.setup.ts
│       ├── guest/
│       │   ├── auth.spec.ts
│       │   └── security.spec.ts
│       ├── admin/
│       │   ├── navigation.spec.ts
│       │   ├── rubrik.spec.ts
│       │   └── topik-dosen.spec.ts
│       ├── dosen/
│       │   ├── rbac.spec.ts
│       │   └── topik.spec.ts
│       └── mahasiswa/
│           ├── rbac.spec.ts
│           ├── pengajuan-judul.spec.ts
│           └── bimbingan.spec.ts
└── report/                            # Laporan resmi hasil eksekusi pengujian
```

---

## 2. Panduan Eksekusi Unit Test Backend

### 2.1 Melihat Daftar Seluruh Test Case (`--list`)
Melihat daftar seluruh **190 unit-test case** yang tersedia beserta ID, kategori, dan prioritasnya:

```bash
php test/unit-test/run.php --list
```

### 2.2 Menjalankan Seluruh Unit Test Sekaligus (*Run All*)
Menjalankan seluruh **190 test case** dari ke-18 kategori modul:

```bash
php test/unit-test/run.php
```

### 2.3 Menjalankan Pengujian Berdasarkan Grup / Kategori (*Run by Group*)

| Kategori Modul | Key `--group` (dan Alias) | Perintah via `run.php` |
| :--- | :--- | :--- |
| **1. Auth** | `auth` (`login`) | `php test/unit-test/run.php --group=auth` |
| **2. Dosen CRUD** | `dosen-crud` (`dosen`, `admin-dosen`) | `php test/unit-test/run.php --group=dosen-crud` |
| **3. Mahasiswa Biodata** | `mahasiswa-biodata` (`mahasiswa`, `biodata`) | `php test/unit-test/run.php --group=mahasiswa-biodata` |
| **4. Dosen Profile** | `dosen-profile` (`profile`) | `php test/unit-test/run.php --group=dosen-profile` |
| **5. Prodi CRUD** | `prodi-crud` (`prodi`, `admin-prodi`) | `php test/unit-test/run.php --group=prodi-crud` |
| **6. S3 Storage** | `s3-storage` (`s3`) | `php test/unit-test/run.php --group=s3-storage` |
| **7. Admin Mahasiswa** | `admin-mahasiswa` (`mahasiswa-crud`) | `php test/unit-test/run.php --group=admin-mahasiswa` |
| **8. Admin Audit Trail** | `admin-audit` (`audit`, `audit-trail`) | `php test/unit-test/run.php --group=admin-audit` |
| **9. Admin Tahun Akademik**| `admin-tahun-akademik` (`tahun-akademik`)| `php test/unit-test/run.php --group=admin-tahun-akademik` |
| **10. Admin Topik Dosen** | `admin-topik-dosen` (`topik-dosen`) | `php test/unit-test/run.php --group=admin-topik-dosen` |
| **11. Admin Rubrik** | `admin-rubrik` (`rubrik`) | `php test/unit-test/run.php --group=admin-rubrik` |
| **12. Mhs Pengajuan Judul**| `mahasiswa-pengajuan-judul` (`judul-mhs`) | `php test/unit-test/run.php --group=mahasiswa-pengajuan-judul`|
| **13. Dsn Pengajuan Bimb** | `dosen-pengajuan-judul` (`judul-dsn`) | `php test/unit-test/run.php --group=dosen-pengajuan-judul` |
| **14. Mhs Bimbingan Sempro**| `mahasiswa-bimbingan-sempro` | `php test/unit-test/run.php --group=mahasiswa-bimbingan-sempro`|
| **15. Mhs Bimbingan Skripsi**| `mahasiswa-bimbingan-skripsi` | `php test/unit-test/run.php --group=mahasiswa-bimbingan-skripsi`|
| **16. Dosen Kelola Topik** | `dosen-topik` | `php test/unit-test/run.php --group=dosen-topik` |
| **17. Mhs Eksplorasi Topik**| `mahasiswa-topik` | `php test/unit-test/run.php --group=mahasiswa-topik` |
| **18. Admin Pengajuan Judul**| `admin-pengajuan-judul` | `php test/unit-test/run.php --group=admin-pengajuan-judul` |

### 2.4 Menjalankan Test Case Individual (`--id`)
```bash
php test/unit-test/run.php --id=TC-AUTH-001
php test/unit-test/run.php --id=TC-MHS-BIM-SMP-001
php test/unit-test/run.php --id=TC-DSN-TPK-006
```

---

## 3. Playwright E2E Testing (Browser & Perangkat)

Playwright menguji aplikasi dari sudut pandang interaksi pengguna di peramban nyata:
- Menjalankan PHP built-in webserver otomatis (`php -S 127.0.0.1:8000 index.php`).
- Terhubung langsung ke database PostgreSQL lokal (`spirit_semproskripsi`).
- Menguji mitigasi keamanan web OWASP Top 10 (Session Hijacking/Fixation, HttpOnly Cookies, SQL Injection resilience, Strict HTTP methods, Reflected XSS protection).
- Menguji alur bisnis terbaru:
  - Manajemen Topik Dosen (Admin & Dosen)
  - Pengajuan Judul (Mahasiswa & Admin)
  - Bimbingan Terpisah Sempro & Skripsi (Mahasiswa)
  - Verifikasi Refactor Attachment Removal (tidak ada file input wajib pada bimbingan sempro/skripsi).
- **Matriks Perangkat yang Didukung (5 Target Devices):**
  - **3 Desktop Browser:** Chromium (Chrome/Edge), Mozilla Firefox, Apple Safari (WebKit).
  - **1 Tablet Device:** Apple iPad Pro 11 (WebKit Touch, 834x1194).
  - **1 Mobile Smartphone:** Google Pixel 7 (Chromium Touch, 412x839).

### 3.1 Perintah Eksekusi Playwright E2E

```bash
# Menjalankan seluruh test Chromium Desktop (81 test cases)
npx playwright test -c test/e2e/playwright.config.ts --project=setup --project=chromium-guest --project=chromium-admin --project=chromium-dosen --project=chromium-mahasiswa

# Menjalankan seluruh test Mobile Viewport (81 test cases)
npm run test:e2e:mobile

# Menjalankan seluruh test Tablet Viewport
npm run test:e2e:tablet

# Menjalankan spesifik file spec (contoh: modul bimbingan mahasiswa)
npx playwright test -c test/e2e/playwright.config.ts specs/mahasiswa/bimbingan.spec.ts --project=chromium-mahasiswa

# Menjalankan spesifik modul topik dosen
npx playwright test -c test/e2e/playwright.config.ts specs/dosen/topik.spec.ts --project=chromium-dosen
```

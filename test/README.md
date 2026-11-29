# SPIRIT Academic — Testing Documentation & Guide

Dokumen ini menjelaskan arsitektur pengujian **Backend & E2E SPIRIT Academic (`SPIRIT-SemproSkripsi`)**, struktur unit/integration test PHP offline, spesifikasi *Playwright End-to-End (E2E) & OWASP Security testing*, serta panduan eksekusinya.

---

## 1. Struktur Direktori Pengujian (`test/`)

```text
test/
├── README.md                          # Dokumentasi & panduan eksekusi pengujian
├── unit-test/                         # Unit & Component Integration Testing (39 Suites, 41 Groups, 345 Tests)
│   ├── TestBootstrap.php              # Master bootstrap loader & CLI fileinfo polyfill
│   ├── run.php                        # CLI Test Runner utama (all, --group, --id, --category, --filter, --list)
│   ├── harness/                       # Modul Arsitektur Test Harness
│   │   ├── TestRuntime.php            # HTTP status, header interception, & exit exception trap
│   │   ├── TestMockPDO.php            # In-Memory Virtual PDO Database Engine (24 tabel)
│   │   ├── TestMockStatement.php      # Virtual PDOStatement implementation
│   │   ├── TestFileInterceptor.php    # Stream wrapper, stream_write, & 36 controller class aliases
│   │   ├── BackendTestCase.php        # Test assertions, state reset, & offline S3Client mock handler
│   │   ├── TestFailureDiagnostics.php # Pemetaan file aplikasi (Controller/Model/Core) & prosedur saat [FAIL]
│   │   └── IdeHelper.php              # IDE stub declarations untuk seluruh 36 aliased controller
│   ├── case/                          # 39 skrip pengujian otomatis backend (PHP 8.1+ strict_types)
│   └── docs/                          # 37 dokumen spesifikasi skenario uji (Markdown TC_*.md)
├── e2e/                               # Playwright End-to-End & OWASP Security Testing (34 Spec Files)
│   ├── playwright.config.ts           # Konfigurasi 6 perangkat + auto-start `php -S 127.0.0.1:8000 index.php`
│   ├── fixtures/
│   │   ├── test.ts                    # Anti-server-leak, expectNoReflectedXss, expectGetRejected, pageerror trap
│   │   ├── users.ts                   # Kredensial seed, AUTH_STATE, ADMIN_GET_PATHS & ADMIN_POST_PATHS
│   │   └── pages.ts                   # Page Object Models (POM) & helper logout
│   └── specs/
│       ├── auth.setup.ts              # Login sekali per role -> test/e2e/.auth/<role>.json
│       ├── guest/                     # auth.spec.ts, security.spec.ts (OWASP Top 10)
│       ├── admin/                     # 13 spec modul Admin (navigation, lokasi, rubrik, topik, bimbingan, sempro, skripsi)
│       ├── dosen/                     # 9 spec modul Dosen (rbac, topik, bimbingan, pengajuan, penjadwalan, penilaian, revisi)
│       └── mahasiswa/                 # 9 spec modul Mahasiswa (rbac, pengajuan-judul, bimbingan, pendaftaran, hasil, revisi, penjadwalan)
└── report/                            # Laporan resmi hasil eksekusi pengujian & audit (Test_YYYYMMDD_HHMM.md)
```

---

## 2. Panduan Eksekusi Unit Test Backend

Seluruh unit test berjalan **100% offline di memori** (menggunakan `TestMockPDO` + offline `S3Client` mock handler tanpa koneksi DB maupun S3 eksternal).

### 2.1 Melihat Daftar Seluruh Test Case (`--list`)
```bash
php test/unit-test/run.php --list
```

### 2.2 Menjalankan Seluruh Unit Test (`345 Test Cases`)
```bash
php test/unit-test/run.php
```

### 2.3 Menjalankan Pengujian Berdasarkan Grup (`--group`) atau File Individual
```bash
# Berdasarkan grup / alias
php test/unit-test/run.php --group=auth
php test/unit-test/run.php --group=core-components
php test/unit-test/run.php --group=upload-mime-detection
php test/unit-test/run.php --group=dosen-penilaian-skripsi
php test/unit-test/run.php --group=mahasiswa-bimbingan-sempro,mahasiswa-bimbingan-skripsi

# Menjalankan langsung file test individual
php test/unit-test/case/AuthTest.php
php test/unit-test/case/AdminBimbinganTest.php
php test/unit-test/case/CoreComponentsTest.php
php test/unit-test/case/UploadMimeDetectionTest.php
```

### 2.4 Menjalankan Test Case Individual (`--id`) atau Filter (`--category` / `--filter`)
```bash
php test/unit-test/run.php --id=TC-AUTH-021
php test/unit-test/run.php --id=TC-DSN-PNSK-011,TC-DSN-PNSK-012
php test/unit-test/run.php --category=Keamanan
php test/unit-test/run.php --filter=konfirmasi
```

---

## 3. Playwright E2E & OWASP Security Testing

Playwright menguji aplikasi dari sudut pandang peramban nyata:
- Menjalankan server PHP built-in otomatis (`php -S 127.0.0.1:8000 index.php`, `workers: 1`, `fullyParallel: false`).
- Terhubung ke database lokal yang dikonfigurasi pada `.env` (pastikan sudah di-migrate & di-seed).
- Menguji mitigasi OWASP Top 10 (`HttpOnly`/`SameSite=Lax`, Session Fixation, SQL Injection, Reflected XSS, CSRF, HTTP Method Enforcement, Vertical RBAC 403, dan Anti-IDOR).
- **Matriks 6 Target Perangkat (`TARGET_DEVICES`):**
  1. `chromium` (Desktop Chrome)
  2. `firefox` (Desktop Firefox)
  3. `webkit` (Desktop Safari)
  4. `tablet` (iPad Pro 11 Portrait)
  5. `tablet-landscape` (iPad Pro 11 Landscape)
  6. `mobile` (Google Pixel 7)

### 3.1 Perintah Eksekusi Playwright E2E
```bash
# Daftar seluruh test case pada Chromium
npx playwright test -c test/e2e/playwright.config.ts --project=chromium-guest --project=chromium-admin --project=chromium-dosen --project=chromium-mahasiswa --list

# Menjalankan seluruh test Chromium Desktop
npm run test:e2e:chromium

# Menjalankan berdasarkan kategori perangkat
npm run test:e2e:desktop
npm run test:e2e:tablet
npm run test:e2e:mobile

# Menjalankan spesifik file spec
npx playwright test -c test/e2e/playwright.config.ts test/e2e/specs/mahasiswa/bimbingan.spec.ts --project=chromium-mahasiswa

# Membuka HTML Report
npm run test:e2e:report
```

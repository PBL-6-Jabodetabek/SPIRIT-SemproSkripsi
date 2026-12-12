<div align="center">

# SPIRIT Academic

### Sistem Pengelolaan Seminar Proposal dan Sidang Skripsi

<img src="assets/img/logo.svg" alt="Logo SPIRIT Academic" width="180"/>

<br>
<br>

**Project Based Learning (PBL) - Tim PBL 6 Jabodetabek, Teknik Informatika 3A - Politeknik Negeri Jakarta**

**Aplikasi Produksi:** [https://spirit.jabodetabek-pnj.web.id](https://spirit.jabodetabek-pnj.web.id)

</div>

---

## Daftar Isi

- [Tentang Proyek](#tentang-proyek)
- [Fitur Utama](#fitur-utama)
- [Demo & Tangkapan Layar](#demo--tangkapan-layar)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Arsitektur Sistem](#arsitektur-sistem)
- [Instalasi & Konfigurasi](#instalasi--konfigurasi)
- [Panduan Pengguna](#panduan-pengguna)
- [Dokumentasi Rute & Endpoint](#dokumentasi-rute--endpoint)
- [Pengujian](#pengujian)
- [Tim Pengembang](#tim-pengembang)
- [Lisensi](#lisensi)

---

## Tentang Proyek

### Latar Belakang

Pengelolaan Seminar Proposal (Sempro) dan Sidang Skripsi di lingkungan kampus sering terpecah di berbagai media: pengajuan judul lewat formulir terpisah, catatan bimbingan di buku kendali fisik, verifikasi syarat sidang secara manual, hingga rekap nilai dan pembuatan Surat Keputusan (SK) dalam berkas terpisah. Kondisi tersebut membuat mahasiswa, dosen, dan admin kesulitan memantau progres akademik secara konsisten dari tahap awal hingga kelulusan.

### Solusi yang Ditawarkan

**SPIRIT Academic** menyatukan seluruh alur administrasi dan penilaian Tugas Akhir dalam satu aplikasi web berbasis peran (Admin, Dosen, dan Mahasiswa):

1. **Pengajuan Judul & Topik Dosen** - Mahasiswa dapat memilih topik yang dibuka dosen beserta kuotanya atau mengajukan judul mandiri (individu maupun kelompok) dengan tiga pilihan dosen pembimbing.
2. **Bimbingan & Persetujuan Maju Sidang** - Mahasiswa mencatat log bimbingan dan mengunggah draf dokumen, lalu dosen pembimbing meninjau, memberi catatan, serta menyetujui (ACC) pengajuan maju Sempro atau Sidang Skripsi.
3. **Pendaftaran & Verifikasi Berkas** - Sistem memeriksa pemenuhan jumlah bimbingan minimum, validasi sertifikat oleh admin, jadwal periode registrasi aktif, serta riwayat penolakan sebelum pendaftaran dikirim.
4. **Penjadwalan & Penilaian Rubrik** - Admin mengatur jadwal beserta ruangan atau tautan daring, sementara panel penguji dan pembimbing mengisi nilai per komponen rubrik hingga pengumuman hasil serta revisi.
5. **Revisi Pasca-Sidang & Penerbitan SK PDF** - Mahasiswa mengunggah revisi untuk disetujui dosen penguji/pembimbing, dan sistem menerbitkan dokumen SK Sidang Skripsi dalam format PDF resmi yang dapat diunduh langsung.

### Tujuan Proyek

- **Tujuan Utama**: Menyediakan satu alur terstruktur untuk pengajuan judul, bimbingan, pendaftaran sidang, penjadwalan, penilaian rubrik, revisi, dan penerbitan SK Tugas Akhir.
- **Target Pengguna**: Mahasiswa tingkat akhir, Dosen (Pembimbing, Ketua Penguji, Anggota Penguji), dan Admin Program Studi.
- **Keunggulan Teknis**: Dibangun dengan Native PHP MVC tanpa ketergantungan framework berat, dilengkapi transaksi database atomik PDO, penyimpanan objek S3, pembangkit PDF Dompdf, serta log audit otomatis di PostgreSQL.

---

## Fitur Utama

### Fitur Berdasarkan Alur Akademik

| Modul | Deskripsi | Peran Terkait |
|---|---|---|
| **Pengajuan Judul & Topik** | Penawaran topik dosen berkuota, pengajuan judul individu atau kelompok, serta persetujuan pembimbing dan penetapan oleh admin. | Mahasiswa, Dosen, Admin |
| **Bimbingan Sempro & Skripsi** | Pencatatan riwayat bimbingan per tahap, unggah berkas draf ke S3, persetujuan dosen, serta aturan batas minimum bimbingan ulang jika ditolak. | Mahasiswa, Dosen, Admin |
| **Pendaftaran & Verifikasi Berkas** | Pemeriksaan otomatis periode registrasi, kuota bimbingan, draf proposal terbaru, verifikasi sertifikat oleh admin, dan pengajuan ke pembimbing. | Mahasiswa, Dosen, Admin |
| **Penjadwalan Sidang** | Penentuan tanggal, jam, lokasi luring atau tautan daring, serta penetapan Ketua Penguji, Penguji 2, dan Penguji 3 (individu maupun kelompok). | Admin, Dosen, Mahasiswa |
| **Penilaian Rubrik Sempro & Skripsi** | Perhitungan nilai dinamis sesuai bobot rubrik per tahun akademik, penyegaran status panel secara langsung tanpa reload, dan rekap Nilai Sidang (`NS`) serta mutu akhir. | Dosen, Admin, Mahasiswa |
| **Revisi & Surat Keputusan (SK)** | Pengajuan perbaikan revisi pasca-sidang, persetujuan revisi per penguji/pembimbing, serta pembuatan dan unduhan PDF SK Sidang Skripsi otomatis. | Mahasiswa, Dosen, Admin |
| **Audit Trail & Notifikasi** | Pencatatan jejak aktivitas perubahan tabel melalui trigger PostgreSQL, log tugas akhir, serta notifikasi email SMTP dan in-app lintas peran. | Admin, Dosen, Mahasiswa |

### Fitur Pendukung & Keamanan

- **Kontrol Akses Berbasis Peran (RBAC)** - Memisahkan rute dan otorisasi data untuk peran `admin`, `dosen`, dan `mahasiswa` dengan proteksi Anti-IDOR.
- **Perlindungan Formulir & Sesi** - Menggunakan token CSRF terpusat pada router, pembatasan percobaan login (rate limiting), dan cookie sesi aman.
- **Konfigurasi Periode & Rubrik** - Admin dapat mengatur periode registrasi Sempro/Skripsi, kuota bimbingan dosen, ambang nilai minimum kelulusan, dan rubrik penilaian aktif per tahun akademik.
- **Antarmuka Responsif** - Menggunakan Tailwind CSS terkompilasi lokal dengan dukungan tampilan desktop, tablet, dan ponsel.

---

## Demo & Tangkapan Layar

### Live Demo

| Platform | Tautan |
|---|---|
| Aplikasi Web Produksi | [https://spirit.jabodetabek-pnj.web.id](https://spirit.jabodetabek-pnj.web.id) |

### Tangkapan Layar Aplikasi

<div align="center">
  <img src="assets/img/docs/Login.png" alt="Halaman Login SPIRIT Academic" width="800"/>
  <p><em>Halaman Login - Autentikasi pengguna dengan proteksi sesi dan rate limit</em></p>

  <img src="assets/img/docs/Admin_Dashboard.png" alt="Dashboard Admin SPIRIT Academic" width="800"/>
  <p><em>Dashboard Admin - Ringkasan data master, periode akademik, dan statistik pengajuan</em></p>

  <img src="assets/img/docs/Mahasiswa_Judul.png" alt="Pengajuan Judul Mahasiswa" width="800"/>
  <p><em>Mahasiswa - Pengajuan judul mandiri atau topik dosen beserta referensi jurnal</em></p>

  <img src="assets/img/docs/Mahasiswa_Daftar.png" alt="Pendaftaran Seminar dan Sidang Mahasiswa" width="800"/>
  <p><em>Mahasiswa - Checklist verifikasi syarat bimbingan, berkas, dan persetujuan pembimbing</em></p>

  <img src="assets/img/docs/Dosen_NilaiSempro.png" alt="Form Penilaian Seminar Proposal" width="800"/>
  <p><em>Dosen - Form penilaian rubrik Sempro dengan perhitungan nilai dinamis dan penyegaran data</em></p>

  <img src="assets/img/docs/Dosen_NilaiSkripsi1.png" alt="Form Penilaian Sidang Skripsi (Pengisian Nilai)" width="800"/>
  <p><em>Dosen - Form penilaian rubrik Sidang Skripsi per komponen</em></p>

  <img src="assets/img/docs/Dosen_NilaiSkripsi2.png" alt="Rekap Panel Penilaian Sidang Skripsi" width="800"/>
  <p><em>Dosen - Rekap panel Sidang Skripsi (NRP, NRB, NS, dan Mutu) serta alur draf konfirmasi</em></p>

  <img src="assets/img/docs/Mahasiswa_HasilPage.png" alt="Halaman Hasil Penilaian Mahasiswa" width="800"/>
  <p><em>Mahasiswa - Halaman hasil penilaian sidang beserta rincian nilai dan catatan revisi</em></p>

  <img src="assets/img/docs/Mahasiswa_HasilSK.png" alt="Hasil Sidang dan Unduh SK PDF" width="800"/>
  <p><em>Mahasiswa - Dokumen Surat Keputusan (SK) Sidang Skripsi dalam format PDF</em></p>
</div>

---

## Teknologi yang Digunakan

### Tech Stack

#### Frontend

```text
Markup & Template : PHP Views + HTML5
Styling           : Tailwind CSS v3.4 (kompilasi lokal ke assets/css/style.css)
Tipografi         : Plus Jakarta Sans
Interaktivitas    : Vanilla JavaScript (ES6+, Fetch API, Searchable Select)
```

#### Backend

```text
Runtime           : PHP 8.1+ (image produksi: PHP 8.4 FrankenPHP)
Arsitektur        : Native PHP MVC (Front Controller + Custom Router)
Database          : PostgreSQL (PDO) dengan dukungan MySQL opsional
Storage           : Amazon S3 / S3-Compatible Object Storage (aws/aws-sdk-php)
PDF Generator     : Dompdf (dompdf/dompdf)
UUID              : Ramsey UUID v4 (ramsey/uuid)
CLI Utility       : php jabodetabek (migrasi, seeder, dan generator MVC)
```

#### DevOps, Keamanan & Pengujian

```text
Containerization  : Docker + FrankenPHP + Caddy (Caddyfile)
Unit & Integrasi  : Custom PHP Test Runner (test/unit-test/run.php + TestMockPDO)
E2E & Keamanan    : Playwright (@playwright/test) lintas Chromium, Firefox, WebKit
```

### Alasan Pemilihan Teknologi

| Teknologi | Alasan Pemilihan |
|---|---|
| **Native PHP MVC** | Memberikan kendali penuh atas alur request, query SQL terparameterisasi (PDO), dan transaksi multi-tabel tanpa overhead framework eksternal. |
| **PostgreSQL** | Mendukung tipe UUID, JSONB untuk snapshot hasil sidang dan komponen penilaian, indeks parsial soft-delete, serta trigger audit trail. |
| **Tailwind CSS v3.4 (Lokal)** | Memastikan konsistensi token desain melalui `tailwind.config.js` tanpa ketergantungan CDN eksternal di lingkungan produksi. |
| **Dompdf & AWS SDK** | Menangani penerbitan SK Sidang Skripsi dalam PDF serta penyimpanan berkas draf proposal, skripsi, dan sertifikat secara aman di object storage. |
| **FrankenPHP + Caddy** | Menyederhanakan deployment aplikasi PHP dalam satu container ringan dengan konfigurasi header keamanan langsung di `Caddyfile`. |

### Dependensi Utama

**PHP (`composer.json`)**

```json
{
  "require": {
    "ramsey/uuid": "^4.9",
    "aws/aws-sdk-php": "^3.402",
    "dompdf/dompdf": "^3.1"
  }
}
```

**Node.js / DevDependencies (`package.json`)**

```json
{
  "devDependencies": {
    "@playwright/test": "^1.64.1",
    "@types/node": "^26.6.6",
    "tailwindcss": "^3.4.19"
  }
}
```

---

## Arsitektur Sistem

### Alur Permintaan & Komponen

```text
┌──────────────────────────  BROWSER (Client)  ───────────────────────────┐
│  Views (Admin / Dosen / Mahasiswa) + Vanilla JS + Tailwind CSS Lokal    │
└───────────────────────────────────┬─────────────────────────────────────┘
                                    │ HTTP / Fetch JSON
                           ┌────────▼─────────┐
                           │ Caddy / Franken  │ (atau php -S localhost:5000)
                           └────────┬─────────┘
                                    │
                           ┌────────▼─────────┐
                           │    index.php     │ Front Controller & Session/Auth
                           └────────┬─────────┘
                                    │
                           ┌────────▼─────────┐
                           │   core/Router    │ Pencocokan rute dari routes/web.php
                           └────────┬─────────┘
                                    │
                     ┌──────────────▼──────────────┐
                     │        Controllers          │ RBAC, Validasi, Flash, JSON
                     │ (admin / dosen / mahasiswa) │
                     └──────────────┬──────────────┘
                                    │
                     ┌──────────────▼──────────────┐
                     │           Models            │ Prepared Statements & Transaksi PDO
                     └──┬───────────┬───────────┬──┘
                        │           │           │
             ┌──────────▼──┐  ┌─────▼─────┐  ┌──▼──────────────────┐
             │ PostgreSQL  │  │ S3 Object │  │ core/SkPdfGenerator │
             │ (25 Tabel   │  │  Storage  │  │   & core/Mailer     │
             │ + Triggers) │  └───────────┘  └─────────────────────┘
             └─────────────┘
```

### Skema Database Utama

Skema database dibangun oleh 31 berkas migrasi di `database/migrations/` dan mencakup tabel inti berikut:

```text
users, admin, dosen, mahasiswa, prodi
tahun_akademik, lokasi, rubrik, komponen_penilaian
topik_dosen, kuota_topik, kelompok, tugas_akhir
pembimbing_diajukan, pembimbing, penguji, bimbingan
jadwal, nilai_sempro, revisi_sempro, nilai_skripsi, revisi_skripsi
surat_keputusan, log_tugas_akhir, audit_trail
```

### Struktur Direktori

```text
SPIRIT-SemproSkripsi/
├── assets/
│   ├── css/                  # input.css & hasil build style.css
│   └── img/                  # Logo aplikasi (logo.png) dan aset institusi
├── config/                   # Konfigurasi database, mail, dan S3
├── controllers/
│   ├── admin/                # Controller panel Admin
│   ├── dosen/                # Controller panel Dosen
│   └── mahasiswa/            # Controller panel Mahasiswa
├── core/                     # Auth, Env, Loader, Mailer, Router, S3, SkPdfGenerator
├── database/
│   ├── migrations/           # 31 file migrasi skema PostgreSQL
│   └── seeders/              # 10 file seeder data awal & dummy
├── docs/                     # Panduan CLI jabodetabek dan materi arsitektur MVC
├── models/                   # Model PDO per modul domain
├── routes/
│   └── web.php               # Definisi seluruh rute GET & POST aplikasi
├── test/
│   ├── e2e/                  # Konfigurasi, Page Objects, dan 35 spec Playwright
│   ├── report/               # Laporan hasil QA
│   └── unit-test/            # Runner, TestMockPDO, dokumentasi TC, dan 46 file test
├── tools/                    # Utilitas generator di balik CLI jabodetabek
├── views/
│   ├── admin/                # Tampilan Admin
│   ├── dosen/                # Tampilan Dosen
│   ├── mahasiswa/            # Tampilan Mahasiswa
│   ├── errors/               # Halaman 403, 404, 500, dan crash debug lokal
│   └── layout/               # Header, sidebar, dan footer global
├── Caddyfile                 # Konfigurasi web server produksi FrankenPHP
├── Dockerfile                # Multi-stage build (Node Tailwind + Composer + FrankenPHP)
├── docker-compose.yml        # Konfigurasi container aplikasi produksi
├── jabodetabek               # Entry point CLI untuk migrasi, seeder, dan make:mvc
├── index.php                 # Front controller utama aplikasi
├── tailwind.config.js        # Token warna, font, dan grid desain SPIRIT Academic
└── LICENSE                   # Lisensi proyek
```

---

## Instalasi & Konfigurasi

### Prasyarat

Pastikan perangkat Anda memiliki komponen berikut:

- **PHP** versi `8.1` atau lebih baru (disarankan `8.4`) beserta ekstensi `pdo_pgsql`, `mbstring`, `gd`, `intl`, `zip`
- **Composer**
- **PostgreSQL** (disarankan versi `15+`)
- **Node.js** (`v20+`) dan **npm** (untuk kompilasi Tailwind CSS dan Playwright E2E)
- **Git**

*(Opsional: gunakan **Docker** dan **Docker Compose** jika ingin menjalankan aplikasi di dalam container.)*

### Langkah Instalasi Lokal

#### 1. Clone Repository

```bash
git clone https://github.com/PBL-6-Jabodetabek/SPIRIT-SemproSkripsi.git
cd SPIRIT-SemproSkripsi
```

#### 2. Pasang Dependensi Backend & Frontend

```bash
composer install
npm install
npm run build
```

#### 3. Siapkan Berkas Environment (`.env`)

Salin berkas `.env.example` menjadi `.env`:

```bash
cp .env.example .env
```

Lalu sesuaikan konfigurasi database, kredensial admin awal, S3, dan SMTP di `.env`:

```env
APP_ENV=local
APP_PORT=8095
BASE_URL=http://localhost:5000

DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=spirit_academic
DB_USERNAME=postgres
DB_PASSWORD=

ADMIN_NAME="Administrator"
ADMIN_EMAIL="admin@spirit.ac.id"
ADMIN_PASSWORD="admin#123"
```

#### 4. Jalankan Migrasi & Seeder Database

Buat database PostgreSQL sesuai nama pada `DB_DATABASE`, lalu jalankan perintah CLI bawaan:

```bash
php jabodetabek migrate --seed
```

Untuk panduan perintah CLI lengkap (`migrate:fresh`, `db:seed --class=...`, `make:mvc`), lihat `docs/JABODETABEK-GUIDE.MD`.

#### 5. Jalankan Server Pengembangan Lokal

```bash
composer serve
```

Aplikasi dapat diakses melalui browser di `http://localhost:5000`.

### Menjalankan dengan Docker

Untuk menjalankan container aplikasi menggunakan `docker-compose.yml` setelah `.env` dikonfigurasi:

```bash
docker compose up -d
```

Container akan melayani aplikasi melalui port yang diatur pada `APP_PORT` (default `8095`).

---

## Panduan Pengguna

### Akun Awal Seeder

Setelah menjalankan `php jabodetabek migrate --seed`, akun Admin awal dibuat sesuai nilai `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di berkas `.env` (nilai bawaan di `.env.example`: `admin@spirit.ac.id` / `admin#123`). Akun dosen dan mahasiswa dummy dapat di-seed melalui seeder di `database/seeders/`.

### Alur Peran Mahasiswa

1. Masuk di `/login`, lalu buka menu **Pengajuan Judul** (`/mahasiswa/pengajuan-judul`) untuk memilih topik dosen atau mengajukan judul mandiri beserta minimal 3 referensi nasional dan 2 referensi internasional.
2. Setelah judul disetujui, catat sesi bimbingan dan unggah draf di **Bimbingan Sempro** (`/mahasiswa/sempro/bimbingan`).
3. Setelah bimbingan memenuhi batas minimum dan draf diunggah, ajukan persetujuan maju seminar lalu daftarkan diri di **Pendaftaran Sempro** (`/mahasiswa/sempro/pendaftaran`).
4. Lihat jadwal di `/mahasiswa/sempro/penjadwalan`, cek nilai di `/mahasiswa/sempro/hasil`, dan unggah perbaikan di `/mahasiswa/sempro/revisi`.
5. Ulangi alur bimbingan, verifikasi sertifikat, pendaftaran, sidang, revisi, dan unduh SK PDF resmi pada tahap Skripsi (`/mahasiswa/skripsi/*`).

### Alur Peran Dosen

1. Kelola penawaran topik di `/dosen/topik`, serta tinjau pengajuan judul mahasiswa bimbingan di `/dosen/pengajuan-judul`.
2. Verifikasi log bimbingan dan berikan ACC maju Sempro/Skripsi melalui menu **Bimbingan** (`/dosen/sempro/bimbingan`, `/dosen/skripsi/bimbingan`) dan **Persetujuan Pendaftaran** (`/dosen/sempro/pendaftaran`, `/dosen/skripsi/pendaftaran`).
3. Buka jadwal menguji, mulai sesi penilaian (Ketua Penguji), isi skor komponen rubrik beserta catatan revisi, segarkan data panel, dan tutup sesi atau kirim draf hasil di `/dosen/sempro/penjadwalan/{id}/nilai` dan `/dosen/skripsi/penjadwalan/{id}/nilai`.
4. Setujui revisi mahasiswa pasca-sidang di `/dosen/sempro/revisi` dan `/dosen/skripsi/revisi`.

### Alur Peran Admin

1. Kelola master data **Program Studi** (`/admin/prodi`), **Dosen** (`/admin/dosen`), **Mahasiswa** (`/admin/mahasiswa`), dan **Lokasi** (`/admin/lokasi`).
2. Atur periode aktif, tanggal buka/tutup registrasi Sempro & Skripsi, kuota bimbingan, ambang nilai minimum, serta konfigurasi rubrik di **Tahun Akademik** (`/admin/tahun-akademik`) dan **Rubrik** (`/admin/rubrik`).
3. Verifikasi berkas sertifikat mahasiswa di `/admin/verifikasi-berkas`, jadwalkan sidang di `/admin/penjadwalan`, serta pantau hasil sidang, unduhan SK, dan log audit di `/admin/audit-trail`.

---

## Dokumentasi Rute & Endpoint

### Base URL

```text
Pengembangan Lokal : http://localhost:5000
Produksi           : https://spirit.jabodetabek-pnj.web.id
```

Seluruh rute didefinisikan secara terpusat di `routes/web.php`. Rute mutasi data menggunakan metode `POST` yang dilindungi verifikasi token CSRF.

### Ringkasan Rute Utama

#### Autentikasi & Profil

```http
GET    /login                                        # Halaman login
POST   /login/authenticate                           # Proses autentikasi pengguna
POST   /logout                                       # Akhiri sesi pengguna
GET    /profil                                       # Lihat profil pengguna aktif
POST   /profil/update                                # Perbarui biodata & kata sandi
```

#### Admin (`/admin/*`)

```http
GET    /admin/tahun-akademik                         # Daftar & konfigurasi tahun akademik
POST   /admin/tahun-akademik/{id}/update             # Simpan tanggal registrasi & rubrik periode
GET    /admin/rubrik                                 # Manajemen rubrik & komponen penilaian
GET    /admin/verifikasi-berkas                      # Verifikasi sertifikat syarat skripsi
GET    /admin/penjadwalan                            # Manajemen jadwal Sempro & Skripsi
GET    /admin/hasil-seminar                          # Rekap hasil Seminar Proposal
GET    /admin/hasil-skripsi                          # Rekap hasil Sidang Skripsi & SK PDF
GET    /admin/audit-trail                            # Pemantauan log aktivitas sistem
```

#### Dosen (`/dosen/*`)

```http
GET    /dosen/topik                                  # Kelola topik tugas akhir dosen
GET    /dosen/pengajuan-judul                        # Tinjau pengajuan judul mahasiswa
GET    /dosen/sempro/penjadwalan/{id}/nilai          # Form penilaian Seminar Proposal
GET    /dosen/sempro/penjadwalan/{id}/nilai/status   # Endpoint JSON refresh data penilaian Sempro
POST   /dosen/sempro/penjadwalan/{id}/nilai/mulai    # Mulai sesi Sempro (Ketua Penguji)
POST   /dosen/sempro/penjadwalan/{id}/nilai/simpan   # Simpan draft nilai & revisi Sempro
POST   /dosen/sempro/penjadwalan/{id}/nilai/tutup    # Tutup sesi & kirim hasil Sempro
GET    /dosen/skripsi/penjadwalan/{id}/nilai         # Form penilaian Sidang Skripsi
GET    /dosen/skripsi/penjadwalan/{id}/nilai/status  # Endpoint JSON refresh panel penilai Skripsi
POST   /dosen/skripsi/penjadwalan/{id}/nilai/tutup   # Finalisasi hasil Skripsi & terbitkan SK
```

#### Mahasiswa (`/mahasiswa/*`)

```http
GET    /mahasiswa/pengajuan-judul                    # Form pengajuan judul & topik dosen
POST   /mahasiswa/pengajuan-judul                    # Kirim pengajuan judul baru
GET    /mahasiswa/sempro/bimbingan                   # Log bimbingan & unggah draf Sempro
GET    /mahasiswa/sempro/pendaftaran                 # Verifikasi syarat & daftar Sempro
GET    /mahasiswa/sempro/hasil                       # Hasil penilaian & catatan revisi Sempro
GET    /mahasiswa/skripsi/bimbingan                  # Log bimbingan & unggah draf Skripsi
GET    /mahasiswa/skripsi/pendaftaran                # Verifikasi syarat & daftar Sidang Skripsi
GET    /mahasiswa/skripsi/hasil                      # Hasil sidang, konfirmasi draf, & unduh SK PDF
```

### Contoh Request & Response JSON (`GET /dosen/sempro/penjadwalan/{id}/nilai/status`)

```javascript
const response = await fetch('/dosen/sempro/penjadwalan/<jadwal-uuid>/nilai/status', {
  headers: { Accept: 'application/json' },
  cache: 'no-store'
});
const data = await response.json();
```

```json
{
  "ok": true,
  "refreshed_at": "21:15:08",
  "is_started": true,
  "is_closed": false,
  "is_chair": false,
  "view_delay_seconds": 0,
  "delay_pending": false,
  "max_score": 500,
  "minimum_score": 300,
  "members": [
    {
      "tugas_akhir_id": "77777777-7777-4777-8777-777777777701",
      "name": "Kevin Sanjaya",
      "scores": {
        "aaaaaaa1-aaaa-4aaa-8aaa-aaaaaaaaaa01": "5"
      },
      "revision": "Perbaiki rumusan masalah dan metode.",
      "total_score": 125,
      "filled_count": 1,
      "component_count": 4,
      "all_filled": false
    }
  ]
}
```

---

## Pengujian

### 1. Backend Unit & Integration Tests (PHP)

Suite pengujian backend berada di `test/unit-test/` (terdiri dari 46 berkas test di `test/unit-test/case/`) dan berjalan di memori menggunakan `TestMockPDO` sehingga aman dijalankan tanpa memengaruhi database PostgreSQL lokal.

```bash
# Jalankan seluruh backend test suite
php test/unit-test/run.php

# Jalankan grup pengujian tertentu
php test/unit-test/run.php --group=dosen-penilaian-sempro
php test/unit-test/run.php --group=admin-tahun-akademik
php test/unit-test/run.php --group=mahasiswa-pendaftaran-sempro
```

### 2. End-to-End & Keamanan OWASP (Playwright)

Suite Playwright berada di `test/e2e/` (terdiri dari 35 berkas spec di `test/e2e/specs/` untuk skenario Admin, Dosen, Mahasiswa, dan Guest/Security).

```bash
# Jalankan seluruh pengujian E2E
npm run test:e2e

# Jalankan per browser atau perangkat
npm run test:e2e:chromium
npm run test:e2e:firefox
npm run test:e2e:webkit

# Buka laporan HTML hasil pengujian
npm run test:e2e:report
```

---

## Tim Pengembang

| No. | Nama Anggota | NIM | Peran Utama dalam Proyek | GitHub |
|---|---|---|---|---|
| 1 | **Aryo Bagas Sasongko** | `2507411002` | Project Manager, DevOps, QA | [@IAmBaghas](https://github.com/IAmBaghas) |
| 2 | **Anindya Putri** | `2507411009` | UI/UX Designer, Media Branding | [@ndyap911](https://github.com/ndyap911) |
| 3 | **Muhammad Islami Kaffah** | `2507411004` | Front-End Developer | [@Kaffahh](https://github.com/Kaffahh) |
| 4 | **Yazid Yusuf** | `2507411006` | Back-End Developer | [@DrelezTM](https://github.com/DrelezTM) |

---

## Lisensi

Proyek ini dilisensikan di bawah **Custom Non-Commercial License** (Copyright (c) 2026 PBL JABODETABEK PNJ). Penggunaan dan modifikasi untuk keperluan pribadi non-komersial diperbolehkan, sedangkan penggunaan komersial maupun distribusi ulang dilarang tanpa izin tertulis dari pemegang hak cipta. Lihat berkas [LICENSE](LICENSE) untuk ketentuan lengkap.

---

<div align="center">

**Dikembangkan oleh Tim PBL 6 Jabodetabek - Teknik Informatika 3A - Politeknik Negeri Jakarta (2026)**

</div>

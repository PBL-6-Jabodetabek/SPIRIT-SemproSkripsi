# Spesifikasi Test Case: Surat Keputusan (SK) Sidang Skripsi PDF & Penomoran

- **Modul / Kategori Scrum:** Surat Keputusan Sidang Skripsi (`models/SuratKeputusanModel.php`, `core/SkPdfGenerator.php`, `views/templates/sk-sidang-skripsi.php`, `controllers/mahasiswa/HasilSkripsi.php`, `controllers/dosen/PenilaianSkripsi.php`, `controllers/admin/HasilPenilaianSkripsi.php`)
- **Group Key (CLI Runner):** `surat-keputusan`
- **File Script Otomatis:** `test/unit-test/case/SuratKeputusanTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Boundary | Prioritas P0 |
| :---: | :---: | :---: | :---: | :---: |
| **4** | 1 | 2 | 1 | 4 |

---

## Daftar Skenario Pengujian

### `TC-SK-001` — Registrasi rute unduh SK dan proteksi RBAC (tamu, lintas role, non-panel, dan sesi belum ditutup)
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `routes/web.php`, `controllers/mahasiswa/HasilSkripsi.php#downloadSk`, `controllers/dosen/PenilaianSkripsi.php#downloadSk`, `controllers/admin/HasilPenilaianSkripsi.php#downloadSk`
- **Prasyarat (*Preconditions*):** Rute SK terdaftar di `routes/web.php`; data jadwal & panel skripsi ter-seed dengan `session_closed = NULL`.
- **Data Uji (*Test Data*):**
  - Rute: `GET /mahasiswa/skripsi/hasil/sk`, `GET /dosen/skripsi/penjadwalan/{id}/nilai/sk/{taId}`, `GET /admin/skripsi/hasil/{id}/sk`
  - Sesi: Tamu, `mahasiswa`, `dosen` (panel), `dosen2` (non-panel), `admin`
- **Langkah Pengujian (*Test Steps*):**
  1. Verifikasi ketiga rute unduh SK terdaftar di `routes/web.php`.
  2. Panggil `downloadSk()` pada ketiga controller saat belum login.
  3. Uji akses lintas role (`mahasiswa` ke endpoint dosen/admin, `dosen` ke endpoint mahasiswa/admin) dan `dosen2` (di luar panel).
  4. Uji akses `mahasiswa`, `dosen` panel, dan `admin` sebelum `session_closed` terisi.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Tamu diarahkan ke `/login`; akses lintas role & dosen non-panel ditolak HTTP `403`; akses sebelum sesi ditutup ditolak HTTP `404`.

### `TC-SK-002` — Penerbitan nomor surat SK berurutan, idempoten, multi-attempt retake, dan reset tahun kalender
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `SuratKeputusanModel::issueForTask()`, `SuratKeputusanModel::getSkDataForTask()`
- **Prasyarat (*Preconditions*):** Jadwal sidang skripsi dengan `session_closed` terisi dan prodi `TI`.
- **Data Uji (*Test Data*):**
  - Attempt #1 (`Tidak Lulus`, 2026-12-10), Attempt #2 (`Lulus dengan Revisi`, 2026-12-17), serta jadwal pada TA `2025/2026 genap` (2026) dan `2026/2027 genap` (2027).
- **Langkah Pengujian (*Test Steps*):**
  1. Terbitkan SK attempt #1 dan panggil ulang `issueForTask()` dengan `(jadwal_id, tugas_akhir_id)` yang sama.
  2. Terbitkan SK attempt #2 (retake) pada TA yang sama.
  3. Periksa `getSkDataForTask($taId)` (attempt terbaru) dan `getSkDataForTask($taId, $jadwal1Id)` (attempt spesifik).
  4. Uji transisi tahun kalender 2026 (`003/PAN-TA/TI/2026`) ke 2027 (`001/PAN-TA/TI/2027`).
- **Hasil yang Diharapkan (*Expected Result*):**
  - Attempt #1 memperoleh `001/PAN-TA/TI/2026` dengan `batas_revisi = NULL`; panggilan duplikat bersifat idempoten.
  - Attempt #2 memperoleh `002/PAN-TA/TI/2026` dengan `batas_revisi = 2026-12-31` (10 hari kerja).
  - Penomoran berlanjut dalam tahun kalender yang sama (`003`) dan reset ke `001` saat berpindah ke tahun kalender `2027`.

### `TC-SK-003` — Perhitungan 10 hari kerja, tahun kalender, penamaan file PDF, dan konversi Terbilang Bahasa Indonesia
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `SuratKeputusanModel::addBusinessDays()`, `SuratKeputusanModel::resolveCalendarYear()`, `SkPdfGenerator::toIndonesianTerbilang()`, `SkPdfGenerator::buildFilename()`
- **Prasyarat (*Preconditions*):** Tidak ada dependensi sesi login.
- **Data Uji (*Test Data*):**
  - Tanggal `2026-12-10` (+10 hari kerja), `2026-12-11` (+10 hari kerja), `0` hari kerja.
  - Angka `86`, `100`, `86.5`, `75.25`, `0`.
  - Kombinasi tahun akademik & semester (`2025/2026 genap`, `2026/2027 ganjil`, `2026/2027 genap`, `2027/2028 genap`).
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `addBusinessDays()` pada batas akhir pekan dan nilai `0`.
  2. Jalankan `toIndonesianTerbilang()` pada bilangan bulat, desimal, dan nol.
  3. Jalankan `resolveCalendarYear()` dan `buildFilename()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `2026-12-10 + 10 hari kerja = 2026-12-24`; `2026-12-11 + 10 hari kerja = 2026-12-25`; `0 hari kerja -> null`.
  - Terbilang akurat (`Delapan Puluh Enam`, `Seratus`, `Delapan Puluh Enam Koma Lima`, `Tujuh Puluh Lima Koma Dua Lima`, `Nol`).
  - Format nama file PDF: `001-SK-Sidang-Skripsi-2027-2507411004-20270124110524.pdf`.

### `TC-SK-004` — Render HTML & PDF Dompdf untuk seluruh varian keputusan serta unduh SK end-to-end oleh Mahasiswa, Dosen Panel, dan Admin
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `SkPdfGenerator::renderHtml()`, `SkPdfGenerator::renderPdfBytes()`, `DosenPenilaianSkripsiModel::closeSession()`
- **Prasyarat (*Preconditions*):** Sesi penilaian 4 penilai siap dijalankan hingga penutupan sidang oleh Ketua Penguji.
- **Data Uji (*Test Data*):**
  - Varian `Lulus dengan Revisi` (10 hari kerja), `Lulus` tanpa revisi (0 hari kerja), `Tidak Lulus` (`-` hari kerja), serta nama mengandung payload `<script>alert(1)</script>`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `renderHtml()` untuk ketiga varian keputusan dan periksa HTML escaping serta nilai tanpa huruf mutu.
  2. Panggil `renderPdfBytes()` dan pastikan output binary diawali header `%PDF-`.
  3. Jalankan alur lengkap `start()` -> `saveDraft()` 4 penilai -> `sendDraft()` -> `konfirmasi('terima')` -> `close()`, lalu panggil `downloadSk()` sebagai Dosen Panel, Mahasiswa, dan Admin.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Payload XSS ter-escape (`&lt;script&gt;alert(1)&lt;/script&gt;`), keputusan lain tercoret (`<span class="strike">`), `renderPdfBytes()` menghasilkan `%PDF-`, dan ketiga role memperoleh HTTP `200` dengan payload PDF valid.

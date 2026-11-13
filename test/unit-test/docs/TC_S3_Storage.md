# Spesifikasi Test Case: S3 Object Storage & Cloud File Management

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul integrasi **S3 Object Storage (`core/S3.php`, `config/s3.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 | Prioritas P2 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **6** | 4 | 1 | 1 | 2 | 3 | 1 |

---

## Daftar Skenario Pengujian

### `TC-S3-001` — Membaca konfigurasi S3 dan variabel environment
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `core/S3::config()`, `config/s3.php`
- **Prasyarat (*Preconditions*):**
  - Berkas `config/s3.php` ada dan terhubung dengan helper `env()`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `S3::config()`.
  2. Periksa keberadaan kunci konfigurasi wajib: `endpoint`, `bucket`, `region`, `access_key`, `secret_key`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Array konfigurasi memuat seluruh kunci yang diperlukan untuk inisialisasi S3 client.

---

### `TC-S3-002` — Mendapatkan nama bucket yang terkonfigurasi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `core/S3::bucket()`
- **Prasyarat (*Preconditions*):**
  - Kunci `bucket` telah didefinisikan pada konfigurasi S3.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `S3::bucket()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan string nama bucket yang valid (tidak kosong) sesuai nilai pada `config/s3.php`.

---

### `TC-S3-003` — Pembuatan URL berkas publik dari object key
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `core/S3::getUrl()`
- **Prasyarat (*Preconditions*):**
  - Endpoint dan bucket telah terkonfigurasi.
- **Data Uji (*Test Data*):**
  - Key standar: `'mahasiswa/foto-profile/avatar123.jpg'`
  - Key dengan leading slash: `'/mahasiswa/sertifikat/cert456.pdf'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `S3::getUrl('mahasiswa/foto-profile/avatar123.jpg')`.
  2. Panggil `S3::getUrl('/mahasiswa/sertifikat/cert456.pdf')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - URL yang dihasilkan mengarah ke endpoint yang benar dan leading slash dibersihkan secara otomatis tanpa double-slash.

---

### `TC-S3-004` — Validasi uploadFile ketika file sumber lokal tidak ditemukan
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `core/S3::uploadFile()`
- **Data Uji (*Test Data*):**
  - File path tidak valid: `'/path/ke/file_palsu_yang_tidak_ada.pdf'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `S3::uploadFile('test/key.pdf', '/path/ke/file_palsu_yang_tidak_ada.pdf')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Melempar `InvalidArgumentException` dengan pesan error `"File tidak ditemukan"`.

---

### `TC-S3-005` — Normalisasi object key pada operasi S3
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `core/S3::getUrl()`, `core/S3::put()`
- **Data Uji (*Test Data*):**
  - Key dengan multiple leading slashes: `'///dosen/foto/profil.png'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `S3::getUrl('///dosen/foto/profil.png')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - URL yang dihasilkan mengandung key bersih `'dosen/foto/profil.png'` tanpa leading slashes.

---

### `TC-S3-006` — Inisialisasi client S3 singleton
- **Kategori:** Positif
- **Prioritas:** P2 (Medium)
- **Komponen Target:** `core/S3::client()`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `S3::client()`.
  2. Panggil kembali `S3::client()` untuk memverifikasi instansiasi singleton.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Mengembalikan instans `Aws\S3\S3Client` dan kedua pemanggilan mengacu pada instance yang sama.


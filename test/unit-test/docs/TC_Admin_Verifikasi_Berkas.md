# Spesifikasi Test Case: Admin Verifikasi Berkas & Sertifikat

Dokumen ini mendefinisikan skenario pengujian fungsional dan keamanan untuk modul **Admin Verifikasi Berkas (`controllers/admin/VerifikasiBerkas.php`, `models/AdminVerifikasiBerkasModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | Positif | Negatif | RBAC | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **5** | 3 | 1 | 1 | 3 | 2 |

---

## Daftar Skenario Pengujian

### `TC-VBK-001` — RBAC Admin Verifikasi Berkas dan validasi UUID route
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/admin/VerifikasiBerkas.php` (`VerifikasiBerkas`)
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi `VerifikasiBerkas` tanpa sesi login.
  2. Instansiasi `VerifikasiBerkas` menggunakan sesi role `dosen` dan `mahasiswa`.
  3. Login sebagai `admin`, lalu panggil `detail()`, `edit()`, `verifySertifikat()`, dan `delete()` dengan parameter `'bukan-uuid'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Tamu diarahkan ke `/login`, role `dosen` dan `mahasiswa` mendapat HTTP `403`, dan seluruh aksi dengan UUID tidak valid mengembalikan HTTP `404`.

---

### `TC-VBK-002` — Ringkasan rekap, filter status/pencarian, serta render halaman `index()` dan `detail()`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `models/AdminVerifikasiBerkasModel.php` (`getSummary()`, `countAll()`, `getPaginated()`), `controllers/admin/VerifikasiBerkas.php` (`index()`, `detail()`)
- **Prasyarat (*Preconditions*):**
  - Dua mahasiswa memiliki sertifikat JSON dengan status `'menunggu'` (`TOEFL Score.pdf`) dan `'valid'` (`Sertifikat BNSP.pdf`).
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin` dan panggil `getSummary()`, `countAll(null, 'menunggu')`, serta pencarian `'TOEFL'`/`'Ahmad'`.
  2. Jalankan `VerifikasiBerkas::index()` dan `VerifikasiBerkas::detail($mhs1)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `getSummary()` menghasilkan `total = 2`, `valid = 1`, `menunggu = 1`; halaman `index()` dan `detail()` mengembalikan HTTP `200` dan menampilkan nama mahasiswa serta `'TOEFL Score.pdf'`.

---

### `TC-VBK-003` — Validasi sertifikat melalui `verifySertifikat()` dan pencatatan `log_tugas_akhir`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/admin/VerifikasiBerkas.php` (`verifySertifikat()`), `models/AdminVerifikasiBerkasModel.php` (`verifySertifikat()`)
- **Data Uji (*Test Data*):**
  - `$_POST`: `['cert_key' => 'sertifikat/mhs1/toefl.pdf', 'status' => 'valid']`
- **Langkah Pengujian (*Test Steps*):**
  1. Catat jumlah baris awal `log_tugas_akhir`.
  2. Kirim request `verifySertifikat($mhs1)` dengan data uji di atas.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Redirect ke `/admin/verifikasi/{mhs1}`, flash `success` memuat `'diterima (valid)'`, status sertifikat pada kolom `mahasiswa.sertifikat` berubah menjadi `'valid'`, dan baris baru tercatat di `log_tugas_akhir`.

---

### `TC-VBK-004` — Penolakan parameter invalid pada `verifySertifikat()` dan upload kosong pada `store()`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/admin/VerifikasiBerkas.php` (`verifySertifikat()`, `store()`)
- **Data Uji (*Test Data*):**
  - `cert_key` kosong (`''`), `status` ilegal (`'hacked'`), `cert_key` tidak ada (`'sertifikat/tidak-ada.pdf'`), serta `store()` tanpa berkas `$_FILES`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `verifySertifikat($mhs1)` untuk masing-masing payload invalid.
  2. Panggil `store()` dengan `$_POST = ['mahasiswa_id' => $mhs1]` dan `$_FILES = []`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Setiap kasus `verifySertifikat()` gagal dengan pesan flash `error` yang sesuai (`'tidak lengkap'`, `'tidak valid'`, `'tidak ditemukan'`).
  - `store()` redirect ke `/admin/verifikasi/create` dengan flash `errors` memuat `'wajib diunggah'`.

---

### `TC-VBK-005` — Pengosongan kolom sertifikat mahasiswa melalui `delete()`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `controllers/admin/VerifikasiBerkas.php` (`delete()`)
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin` dan panggil `(new VerifikasiBerkas())->delete($mhs1)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Redirect ke `/admin/verifikasi`, flash `success` memuat `'berhasil dihapus'`, dan kolom `mahasiswa.sertifikat` pada DB di-reset menjadi `NULL`.

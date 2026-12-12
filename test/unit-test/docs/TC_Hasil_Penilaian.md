# Spesifikasi Test Case: Hasil Penilaian Sempro & Skripsi

Dokumen ini mendefinisikan skenario pengujian fungsional, validasi batas skor, RBAC, dan kontrol visibilitas dosen untuk modul **Hasil Penilaian Sempro & Skripsi (`controllers/admin/HasilPenilaianSempro.php`, `controllers/admin/HasilPenilaianSkripsi.php`, `models/AdminHasilPenilaianSempro.php`, `models/AdminHasilPenilaianSkripsi.php`, `models/DosenHasilPenilaianSempro.php`, `models/DosenHasilPenilaianSkripsi.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | Positif | Negatif | RBAC | Keamanan | Prioritas P0 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **6** | 3 | 1 | 1 | 1 | 6 |

---

## Daftar Skenario Pengujian

### `TC-HPN-001` — RBAC controller Admin Hasil Penilaian dan resolusi profil dosen
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/admin/HasilPenilaianSempro.php`, `controllers/admin/HasilPenilaianSkripsi.php`, `models/DosenHasilPenilaianSempro.php`, `models/DosenHasilPenilaianSkripsi.php`
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi `HasilPenilaianSempro` dan `HasilPenilaianSkripsi` tanpa login.
  2. Instansiasi kedua controller admin dengan sesi role `dosen` dan `mahasiswa`.
  3. Verifikasi `DosenHasilPenilaianSempro::dosenIdForUser()` untuk UUID user dosen valid dan `DosenHasilPenilaianSkripsi::dosenIdForUser('invalid-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Tamu diarahkan ke `/login`, role `dosen` dan `mahasiswa` mendapat HTTP `403`, `dosenIdForUser()` mengembalikan ID dosen untuk user valid dan `null` untuk UUID tidak valid.

---

### `TC-HPN-002` — Render halaman `index()`, `create()`, `detail()` dan penanganan UUID invalid
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/admin/HasilPenilaianSempro.php`, `controllers/admin/HasilPenilaianSkripsi.php`
- **Prasyarat (*Preconditions*):**
  - Data `rubrik`, `komponen_penilaian`, `tugas_akhir`, `penguji`, `nilai_sempro`, dan `nilai_skripsi` untuk judul `'Audit Hasil Penilaian Terintegrasi'` telah di-seed.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`.
  2. Untuk `HasilPenilaianSempro` dan `HasilPenilaianSkripsi`, panggil `index()`, `create()`, `detail($taId)`, dan `detail('bukan-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `index()`, `create()`, dan `detail($taId)` mengembalikan HTTP `200` serta memuat judul `'Audit Hasil Penilaian Terintegrasi'`; `detail('bukan-uuid')` mengembalikan HTTP `404`.

---

### `TC-HPN-003` — Isolasi visibilitas hasil penilaian dosen hanya untuk pembimbing/penguji terkait (Anti-IDOR)
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `models/DosenHasilPenilaianSempro.php`, `models/DosenHasilPenilaianSkripsi.php` (`getList()`, `getDetail()`)
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getList($dosen1)` dan `getDetail($taId, $dosen1)` (pembimbing & penguji terkait).
  2. Panggil `getList($dosen2)` dan `getDetail($taId, $dosen2)` (dosen lain yang bukan pembimbing maupun penguji).
- **Hasil yang Diharapkan (*Expected Result*):**
  - `dosen1` memperoleh 1 item pada `getList()` dan objek detail non-null dari `getDetail()`.
  - `dosen2` memperoleh array kosong `[]` dari `getList()` dan `null` dari `getDetail()` untuk sempro maupun skripsi.

---

### `TC-HPN-004` — Validasi skor kosong, skala `1–5` (Sempro), rentang `[min_nilai, max_nilai]` (Skripsi), dan pembaruan skor valid pada `store()`/`update()`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `models/AdminHasilPenilaianSempro.php`, `models/AdminHasilPenilaianSkripsi.php`, `controllers/admin/HasilPenilaianSempro.php`, `controllers/admin/HasilPenilaianSkripsi.php` (`store()`, `update()`)
- **Data Uji (*Test Data*):**
  - Skor kosong: `scores = []`
  - Sempro skor di luar skala `1–5`: `scores[$pgSemId][$cSemId] = '99'`
  - Sempro skor valid: `scores[$pgSemId][$cSemId] = '4'`, `notes[$pgSemId] = 'Diperbarui'`
  - Skripsi skor di bawah `min_nilai` (`41`): `scores[$pgSkrId][$cSkrId] = '30'`
  - Skripsi skor valid: `scores[$pgSkrId][$cSkrId] = '88'`, `notes[$pgSkrId] = 'Skripsi diperbarui'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `HasilPenilaianSempro::store()` dengan `scores` kosong.
  2. Panggil `HasilPenilaianSempro::update($taId)` dengan skor `'99'` lalu skor `'4'`.
  3. Panggil `HasilPenilaianSkripsi::update($taId)` dengan skor `'30'` lalu skor `'88'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Skor kosong gagal dengan flash error memuat `'Minimal satu nilai'`.
  - Sempro `'99'` gagal dengan flash error memuat `'skala 1 hingga 5'`; `'4'` redirect ke `/admin/sempro/hasil/{taId}` dengan flash `success`.
  - Skripsi `'30'` gagal dengan flash error memuat `'harus di antara 41 dan 100'`; `'88'` redirect ke `/admin/skripsi/hasil/{taId}` dengan flash `success`.

---

### `TC-HPN-005` — Proteksi penghapusan pada status terminal (`lulus`) dan soft-delete pada status non-terminal
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/admin/HasilPenilaianSempro.php`, `controllers/admin/HasilPenilaianSkripsi.php` (`delete()`)
- **Langkah Pengujian (*Test Steps*):**
  1. Set status `tugas_akhir` menjadi `'lulus'` dan panggil `HasilPenilaianSkripsi::delete($taId)`.
  2. Kembalikan status `tugas_akhir` menjadi `'revisi_skripsi'`, lalu panggil `HasilPenilaianSkripsi::delete($taId)` dan `HasilPenilaianSempro::delete($taId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Saat status `'lulus'`, `delete()` ditolak dengan flash error memuat `'Tidak ada nilai'` dan `nilai_skripsi.deleted_at` tetap `null`.
  - Saat status `'revisi_skripsi'`, kedua `delete()` berhasil melakukan soft-delete (`deleted_at !== null`) dengan flash `success` memuat `'berhasil dihapus'`.

---

### `TC-HPN-006` — Penyelarasan skala `1–5 × bobot` pada `AdminHasilPenilaianSempro` dan perhitungan `NRP/NRB/NS/Mutu` pada `AdminHasilPenilaianSkripsi`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `models/AdminHasilPenilaianSempro.php#getById`, `models/AdminHasilPenilaianSkripsi.php#getById`
- **Prasyarat (*Preconditions*):**
  - Rubrik Sempro memiliki 2 komponen aktif masing-masing berbobot `1.0` (`effectiveBobot = 100.0`).
  - Penilaian Skripsi memiliki `Ketua Penguji` (skor `84.0`) dan `Pembimbing` (skor `90.0`).
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AdminHasilPenilaianSempro())->getById($taId)` dan periksa `max_score`.
  2. Tambahkan penilai `Pembimbing` dengan skor `90.0` alongside `Ketua Penguji` `84.0`, lalu panggil `(new AdminHasilPenilaianSkripsi())->getById($taId)`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Sempro: `max_score === 1000.0` (`2 × 5.0 × 100.0`).
  - Skripsi: `nrp === 84.0`, `nrb === 90.0`, `ns === 86.0` (`(90 + 2 × 84) / 3`), `angka_mutu === 4.0`, `huruf_mutu === 'A'`, dan `max_score === 100.0`.

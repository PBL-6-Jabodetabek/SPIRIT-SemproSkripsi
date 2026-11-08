# Spesifikasi Test Case: Mahasiswa Topik Dosen

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Eksplorasi Topik Dosen Mahasiswa (`controllers/mahasiswa/Topik.php`, `models/MahasiswaTopikModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 2 | 4 | 1 | 0 | 5 | 2 |

---

## Daftar Skenario Pengujian

### `TC-MHS-TPK-001` — Akses modul Mahasiswa Topik Dosen tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-TPK-002` — Akses modul Mahasiswa Topik Dosen oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-MHS-TPK-003` — Mengambil tahun akademik aktif untuk modul topik dosen mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaTopikModel::getActiveTahunAkademik()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data tahun akademik yang berstatus aktif (`is_active = true`).

### `TC-MHS-TPK-004` — Mengambil daftar topik dosen yang tersedia pada tahun akademik aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::index(), MahasiswaTopikModel::getAvailableTopik()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar topik skripsi dosen beserta informasi nama dosen dan kuota.

### `TC-MHS-TPK-005` — Mengambil detail topik dosen berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::detail(), MahasiswaTopikModel::getById()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail lengkap topik dosen.

### `TC-MHS-TPK-006` — Mengambil detail topik dosen dengan UUID tidak valid menghasilkan null / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::detail(), MahasiswaTopikModel::getById()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak akses atau menampilkan 404 jika UUID tidak valid / tidak ditemukan.

### `TC-MHS-TPK-007` — Pemeriksaan status hasSubmitted() untuk mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaTopikModel::hasSubmitted()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan status boolean apakah mahasiswa bersangkutan sudah pernah mengajukan judul/topik.


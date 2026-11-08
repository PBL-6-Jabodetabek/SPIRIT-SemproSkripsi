# Spesifikasi Test Case: Dosen Pengajuan Bimbingan (Advisor Selection & Decision)

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Dosen Pengajuan Bimbingan (`controllers/dosen/PengajuanBimbingan.php`, `models/DosenPengajuanBimbinganModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 2 | 4 | 1 | 4 | 3 |

---

## Daftar Skenario Pengujian

### `TC-DSN-BIM-001` — Akses modul Pengajuan Bimbingan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanBimbingan::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-DSN-BIM-002` — Akses modul Pengajuan Bimbingan oleh role non-dosen ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanBimbingan::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-DSN-BIM-003` — Mengambil daftar pengajuan bimbingan yang masuk prioritas antrean dosen
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPengajuanBimbinganModel::getAvailableForDosen()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar pengajuan bimbingan di mana dosen berada pada antrean aktif saat ini.

### `TC-DSN-BIM-004` — Mengambil detail pengajuan bimbingan untuk dosen bersangkutan
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `DosenPengajuanBimbinganModel::getDetailForDosen()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail pengajuan lengkap beserta profil mahasiswa dan daftar referensi.

### `TC-DSN-BIM-005` — Dosen menerima (accept) pengajuan bimbingan mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPengajuanBimbinganModel::decide()` dengan parameter `$accept = true`
- **Hasil yang Diharapkan (*Expected Result*):** Status tugas akhir menjadi `bimbingan_proposal`, dosen ditugaskan sebagai pembimbing, dan opsi prioritas lain dibatalkan.

### `TC-DSN-BIM-006` — Dosen menolak (reject) pengajuan bimbingan dan diteruskan ke prioritas berikutnya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPengajuanBimbinganModel::decide()` dengan parameter `$accept = false`
- **Hasil yang Diharapkan (*Expected Result*):** Status pengajuan dosen ditolak (`ditolak`), dan prioritas dosen berikutnya otomatis menjadi aktif.

### `TC-DSN-BIM-007` — Detail pengajuan dengan UUID tidak valid memicu 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanBimbingan::detail()`
- **Hasil yang Diharapkan (*Expected Result*):** Respons HTTP 404 Not Found.


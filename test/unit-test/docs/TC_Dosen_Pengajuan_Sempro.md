# Spesifikasi Test Case: Dosen Pengajuan Sempro

- **Modul / Kategori Scrum:** Dosen Pengajuan Sempro (`controllers/dosen/PengajuanSempro.php`, `models/DosenPengajuanSemproModel.php`)
- **Group Key (CLI Runner):** `dosen-pengajuan-sempro`
- **File Script Otomatis:** `test/unit-test/case/DosenPengajuanSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Keamanan | Prioritas P0 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **4** | 1 | 1 | 1 | 1 | 4 |

---

## Daftar Skenario Pengujian

### `TC-DSN-PSEM-001` — Akses Pengajuan Sempro Dosen tanpa login redirect ke `/login` dan role non-dosen ditolak 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanSempro::__construct()` (`controllers/dosen/PengajuanSempro.php`)
- **Prasyarat (*Preconditions*):** Session kosong atau login sebagai `admin` / `mahasiswa`.
- **Data Uji (*Test Data*):** Sesi kosong, akun `admin`, akun `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller tanpa login.
  2. Login sebagai `admin` dan `mahasiswa`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Sesi kosong redirect ke `/login`; role selain `dosen` menerima HTTP `403`.

### `TC-DSN-PSEM-002` — `detail()` mengembalikan 404 untuk UUID tidak valid maupun tugas akhir mahasiswa bimbingan dosen lain (Anti-IDOR)
- **Kategori:** Keamanan / Security
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanSempro::detail()`, `DosenPengajuanSemproModel::getRequestDetail()`
- **Prasyarat (*Preconditions*):** Login sebagai dosen 1; terdapat tugas akhir milik bimbingan dosen 2.
- **Data Uji (*Test Data*):** `'invalid-uuid'` dan UUID TA bimbingan dosen 2 (`$taOther`).
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new PengajuanSempro())->detail('invalid-uuid')`.
  2. Panggil `(new PengajuanSempro())->detail($taOther)` sebagai dosen 1.
- **Hasil yang Diharapkan (*Expected Result*):** Keduanya mengembalikan HTTP `404` Not Found.

### `TC-DSN-PSEM-003` — `approve()` menolak bila bimbingan < minimum dan menyetujui pengajuan saat syarat bimbingan terpenuhi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanSempro::approve()`, `DosenPengajuanSemproModel::approveSubmission()`
- **Prasyarat (*Preconditions*):** Login sebagai dosen pembimbing; TA berstatus `'pengajuan_seminar'` dengan `draft_proposal`.
- **Data Uji (*Test Data*):** 2 bimbingan diterima (kurang) vs 3 bimbingan diterima (cukup) dengan catatan `'Disetujui untuk seminar proposal.'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `approve($taId)` dengan 2 bimbingan -> verifikasi flash error `'2/3'`.
  2. Jalankan `approve($taId)` dengan 3 bimbingan -> cek flash `success` dan `getRequestDetail()` menghasilkan `status_key === 'disetujui'`.
- **Hasil yang Diharapkan (*Expected Result*):** Penolakan saat syarat belum cukup; saat terpenuhi, log persetujuan tersimpan dan status menjadi `'disetujui'`.

### `TC-DSN-PSEM-004` — `reject()` wajib menyertakan catatan dan mengembalikan status `tugas_akhir` ke `bimbingan_proposal`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanSempro::reject()`, `DosenPengajuanSemproModel::rejectSubmission()`
- **Prasyarat (*Preconditions*):** Login sebagai dosen pembimbing; TA berstatus `'pengajuan_seminar'`.
- **Data Uji (*Test Data*):** `catatan = '   '` (kosong/spasi) dan `catatan = 'Lengkapi metode evaluasi model.'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `reject($taId)` dengan `catatan` kosong -> verifikasi flash error wajib isi catatan.
  2. Jalankan `reject($taId)` dengan `catatan` valid -> cek perubahan kolom `status` pada `tugas_akhir`.
- **Hasil yang Diharapkan (*Expected Result*):** Catatan kosong ditolak; catatan valid mengembalikan status TA menjadi `'bimbingan_proposal'` dan mencatat log penolakan.

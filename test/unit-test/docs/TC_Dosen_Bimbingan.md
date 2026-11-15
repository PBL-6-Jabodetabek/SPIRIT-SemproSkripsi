# Spesifikasi Test Case: Dosen Bimbingan Sempro & Skripsi

- **Modul / Kategori Scrum:** Dosen Bimbingan Sempro & Skripsi (`controllers/dosen/BimbinganSempro.php`, `controllers/dosen/BimbinganSkripsi.php`, `models/DosenBimbinganSempro.php`, `models/DosenBimbinganSkripsi.php`)
- **Group Key (CLI Runner):** `dosen-bimbingan-sempro`, `dosen-bimbingan-skripsi`
- **File Script Otomatis:** `test/unit-test/case/DosenBimbinganTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Keamanan | Prioritas P0 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **5** | 1 | 2 | 1 | 1 | 5 |

---

## Daftar Skenario Pengujian

### `TC-DSN-BSEM-001` — Akses Dosen Bimbingan Sempro tanpa login redirect ke `/login` dan role non-dosen ditolak 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenBimbinganSemproController::__construct()` (`controllers/dosen/BimbinganSempro.php`)
- **Prasyarat (*Preconditions*):** Session kosong atau login sebagai `admin` / `mahasiswa`.
- **Data Uji (*Test Data*):** Sesi kosong, akun `admin`, akun `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller tanpa sesi login.
  2. Login sebagai `admin` dan `mahasiswa`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Sesi kosong redirect ke `/login`; non-dosen menerima HTTP `403`.

### `TC-DSN-BSEM-002` — `getList()` & `detail()` hanya menampilkan bimbingan sempro milik dosen login (Anti-IDOR & SEC-06 non-UUID 404)
- **Kategori:** Keamanan / Security
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenBimbinganSemproController::detail()`, `DosenBimbinganSempro::getList()`, `DosenBimbinganSempro::getDetail()`
- **Prasyarat (*Preconditions*):** Login sebagai dosen 1; terdapat bimbingan milik mahasiswa dosen 1 dan mahasiswa dosen 2.
- **Data Uji (*Test Data*):** ID non-UUID `'bad-uuid'` dan UUID bimbingan dosen 2.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getList($dosen1Id)` -> hanya data milik dosen 1.
  2. Panggil `detail('bad-uuid')` dan `detail($bimbinganDosen2Id)` -> keduanya 404.
- **Hasil yang Diharapkan (*Expected Result*):** Daftar terisolasi per dosen pembimbing dan akses non-UUID maupun milik dosen lain mengembalikan HTTP `404`.

### `TC-DSN-BSEM-003` — `accept()` mengubah status bimbingan sempro `pending` menjadi `diterima` dan menolak pemrosesan ulang
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenBimbinganSemproController::accept()`, `DosenBimbinganSempro::accept()`
- **Prasyarat (*Preconditions*):** Login sebagai dosen 1; baris bimbingan sempro berstatus `'pending'`.
- **Data Uji (*Test Data*):** UUID bimbingan `'pending'` milik mahasiswa bimbingan dosen 1.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `accept($bimbinganId)` -> verifikasi `status === 'diterima'` dan flash `success`.
  2. Panggil ulang `accept($bimbinganId)` -> cek flash `error` penolakan pemrosesan ganda.
- **Hasil yang Diharapkan (*Expected Result*):** Status berubah ke `'diterima'` sekali saja; pemrosesan ulang ditolak dengan pesan informatif.

### `TC-DSN-BSEM-004` — `reject()` wajib mengisi catatan penolakan dan menyimpan status `ditolak` + catatan
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenBimbinganSemproController::reject()`, `DosenBimbinganSempro::reject()`
- **Prasyarat (*Preconditions*):** Login sebagai dosen 1; baris bimbingan berstatus `'pending'`.
- **Data Uji (*Test Data*):** `catatan = ''` (ditolak validasi) dan `catatan = 'Perbaiki metodologi penelitian.'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `reject($bimbinganId)` dengan catatan kosong -> cek flash `error` dan status tetap `'pending'`.
  2. Panggil `reject($bimbinganId)` dengan catatan valid -> cek status menjadi `'ditolak'` dan catatan tersimpan.
- **Hasil yang Diharapkan (*Expected Result*):** Penolakan tanpa catatan dicegah; penolakan valid menyimpan `status = 'ditolak'` dan catatan revisi.

### `TC-DSN-BSKR-001` — RBAC dan siklus `accept`/`reject` pada modul Dosen Bimbingan Skripsi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenBimbinganSkripsiController`, `DosenBimbinganSkripsi` (`controllers/dosen/BimbinganSkripsi.php`, `models/DosenBimbinganSkripsi.php`)
- **Prasyarat (*Preconditions*):** Session kosong / role `mahasiswa` untuk uji RBAC, lalu login `dosen` dengan data bimbingan bertipe `'skripsi'`.
- **Data Uji (*Test Data*):** Dua baris bimbingan `'skripsi'` `'pending'` milik mahasiswa bimbingan dosen login.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji RBAC tamu (`/login`) dan non-dosen (`403`).
  2. Jalankan `accept()` pada baris pertama dan `reject()` dengan catatan pada baris kedua.
- **Hasil yang Diharapkan (*Expected Result*):** RBAC ditegakkan, dan siklus persetujuan maupun penolakan bimbingan `'skripsi'` tersimpan akurat tanpa mencampur data `'sempro'`.

# Spesifikasi Test Case: Mahasiswa Bimbingan Skripsi

- **Modul / Kategori Scrum:** Mahasiswa Bimbingan Skripsi (`controllers/mahasiswa/BimbinganSkripsi.php`, `models/MahasiswaBimbinganModel.php`)
- **Group Key (CLI Runner):** `mahasiswa-bimbingan-skripsi`
- **File Script Otomatis:** `test/unit-test/case/MahasiswaBimbinganSkripsiTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **9** | 2 | 5 | 1 | 1 | 6 | 3 |

---

## Daftar Skenario Pengujian

### `TC-MHS-BIM-SKR-001` — Akses modul Bimbingan Skripsi tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::__construct()` (`controllers/mahasiswa/BimbinganSkripsi.php`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `BimbinganSkripsi::__construct()` tanpa session.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-BIM-SKR-002` — Akses modul Bimbingan Skripsi oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::__construct()` (`controllers/mahasiswa/BimbinganSkripsi.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `dosen`.
- **Data Uji (*Test Data*):** Akun `admin` dan `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller.
  2. Login sebagai `dosen`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** HTTP `403` Forbidden.

### `TC-MHS-BIM-SKR-003` — Mahasiswa mengambil data tugas akhir & riwayat bimbingan skripsi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::index()`, `MahasiswaBimbinganModel::getActiveTugasAkhir()`
- **Prasyarat (*Preconditions*):** Mahasiswa login memiliki record `tugas_akhir` (`bimbingan_skripsi`), `pembimbing`, dan riwayat bimbingan `'skripsi'`.
- **Data Uji (*Test Data*):** `$mahasiswaId` dan `tipe = 'skripsi'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaBimbinganModel())->getBimbinganList($mhsId, 'skripsi')`.
  2. Panggil `index()` controller.
- **Hasil yang Diharapkan (*Expected Result*):** View menerima data tugas akhir aktif serta daftar bimbingan bertipe `'skripsi'`.

### `TC-MHS-BIM-SKR-004` — Perhitungan nomor tahapan bimbingan skripsi bertambah secara otomatis
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::getNextTahapan()`
- **Prasyarat (*Preconditions*):** Tugas akhir aktif tersedia.
- **Data Uji (*Test Data*):** Kondisi 0 bimbingan skripsi vs sudah ada bimbingan ke-1 bertipe `'skripsi'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getNextTahapan($taId, 'skripsi')` sebelum dan sesudah penyisipan bimbingan.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan nomor tahapan berikutnya (`1` -> `2`) terpisah dari tahapan `'sempro'`.

### `TC-MHS-BIM-SKR-005` — Mahasiswa membuat catatan bimbingan skripsi baru berstatus `pending`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::store()`, `MahasiswaBimbinganModel::create()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa` dengan pembimbing aktif.
- **Data Uji (*Test Data*):** `tanggal_bimbingan = '2026-11-12'`, `topik_bimbingan = 'Implementasi Evaluasi Bab 4'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` valid dan jalankan `store()`.
  2. Cek baris baru di `bimbingan`.
- **Hasil yang Diharapkan (*Expected Result*):** Record bimbingan tersimpan dengan `tipe = 'skripsi'` dan `status = 'pending'`.

### `TC-MHS-BIM-SKR-006` — Validasi `store()` menolak jika `tanggal_bimbingan` atau `topik_bimbingan` kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::store()`, `BimbinganSkripsi::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`.
- **Data Uji (*Test Data*):** `$_POST = ['tanggal_bimbingan' => '', 'topik_bimbingan' => '']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan tanggal/topik kosong.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan dan menyimpan flash error validasi.

### `TC-MHS-BIM-SKR-007` — Mahasiswa memperbarui catatan bimbingan skripsi
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSkripsi::update()`, `MahasiswaBimbinganModel::update()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; ada row bimbingan skripsi berstatus `'ditolak'`.
- **Data Uji (*Test Data*):** Pembaruan `tanggal_bimbingan` dan `topik_bimbingan`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `update($bimbinganId)` pada baris `'ditolak'`.
  2. Periksa `status` dan isi perubahan di tabel `bimbingan`.
- **Hasil yang Diharapkan (*Expected Result*):** Catatan diperbarui dan `status` di-reset ke `'pending'`.

### `TC-MHS-BIM-SKR-008` — `canModify()` menolak pengubahan catatan bimbingan skripsi yang berstatus `diterima`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::canModify()`
- **Prasyarat (*Preconditions*):** Row bimbingan skripsi berstatus `'diterima'` tersedia.
- **Data Uji (*Test Data*):** Row bimbingan dengan `status = 'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `canModify($acceptedRow)`.
  2. Uji pemanggilan `update()`/`delete()` terhadap row berstatus `'diterima'`.
- **Hasil yang Diharapkan (*Expected Result*):** `canModify()` mengembalikan `false` dan modifikasi diblokir.

### `TC-MHS-BIM-SKR-009` — Mahasiswa soft delete bimbingan skripsi yang masih `pending`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSkripsi::delete()`, `MahasiswaBimbinganModel::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; bimbingan skripsi berstatus `'pending'` tersedia.
- **Data Uji (*Test Data*):** UUID bimbingan skripsi `'pending'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `delete($pendingId)`.
  2. Cek `deleted_at` dan URL redirect.
- **Hasil yang Diharapkan (*Expected Result*):** Record di-soft delete dan dialihkan ke `/mahasiswa/skripsi/bimbingan`.

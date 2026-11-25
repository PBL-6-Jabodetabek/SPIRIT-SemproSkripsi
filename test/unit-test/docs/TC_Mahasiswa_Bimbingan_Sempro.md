# Spesifikasi Test Case: Mahasiswa Bimbingan Sempro

- **Modul / Kategori Scrum:** Mahasiswa Bimbingan Sempro (`controllers/mahasiswa/BimbinganSempro.php`, `models/MahasiswaBimbinganModel.php`)
- **Group Key (CLI Runner):** `mahasiswa-bimbingan-sempro`
- **File Script Otomatis:** `test/unit-test/case/MahasiswaBimbinganSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **11** | 2 | 5 | 2 | 2 | 8 | 3 |

---

## Daftar Skenario Pengujian

### `TC-MHS-BIM-SMP-001` — Akses modul Bimbingan Sempro tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::__construct()` (`controllers/mahasiswa/BimbinganSempro.php`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `BimbinganSempro::__construct()` tanpa session.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-BIM-SMP-002` — Akses modul Bimbingan Sempro oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::__construct()` (`controllers/mahasiswa/BimbinganSempro.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `dosen`.
- **Data Uji (*Test Data*):** Akun `admin` dan `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller.
  2. Login sebagai `dosen`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** HTTP `403` Forbidden.

### `TC-MHS-BIM-SMP-003` — Mahasiswa mengambil data tugas akhir aktif & riwayat bimbingan sempro
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::index()`, `MahasiswaBimbinganModel::getActiveTugasAkhir()`
- **Prasyarat (*Preconditions*):** Mahasiswa login memiliki record `tugas_akhir`, `pembimbing`, dan log bimbingan bertipe `'sempro'`.
- **Data Uji (*Test Data*):** `$mahasiswaId` dan `tipe = 'sempro'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaBimbinganModel())->getActiveTugasAkhir($mhsId)` dan `getBimbinganList($mhsId, 'sempro')`.
  2. Panggil `index()` melalui controller.
- **Hasil yang Diharapkan (*Expected Result*):** View menerima data tugas akhir aktif serta daftar bimbingan bertipe `'sempro'`.

### `TC-MHS-BIM-SMP-004` — Perhitungan nomor tahapan bimbingan sempro bertambah secara otomatis
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::getNextTahapan()`
- **Prasyarat (*Preconditions*):** Record `tugas_akhir` aktif tersedia.
- **Data Uji (*Test Data*):** Kondisi 0 bimbingan vs sudah ada 1 bimbingan `'sempro'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getNextTahapan($taId, 'sempro')` saat tabel `bimbingan` kosong.
  2. Tambahkan 1 row bimbingan lalu panggil ulang `getNextTahapan($taId, 'sempro')`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `1` sebelum ada bimbingan dan `2` setelah ada 1 bimbingan.

### `TC-MHS-BIM-SMP-005` — Mahasiswa membuat catatan bimbingan sempro baru berstatus `pending`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::store()`, `MahasiswaBimbinganModel::create()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa` yang memiliki tugas akhir & pembimbing aktif.
- **Data Uji (*Test Data*):** `tanggal_bimbingan = '2026-11-10'`, `topik_bimbingan = 'Revisi Bab 1 Latar Belakang'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` valid dan jalankan `store()`.
  2. Periksa record baru pada `$GLOBALS['conn']->tables['bimbingan']`.
- **Hasil yang Diharapkan (*Expected Result*):** Record bimbingan sempro tersimpan dengan `tipe = 'sempro'` dan `status = 'pending'`.

### `TC-MHS-BIM-SMP-006` — Validasi `store()` menolak jika `tanggal_bimbingan` atau `topik_bimbingan` kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::store()`, `BimbinganSempro::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`.
- **Data Uji (*Test Data*):** `$_POST = ['tanggal_bimbingan' => '', 'topik_bimbingan' => '']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `store()` dengan input wajib kosong.
  2. Periksa flash `errors`.
- **Hasil yang Diharapkan (*Expected Result*):** Validasi gagal dan dialihkan kembali dengan pesan error input wajib.

### `TC-MHS-BIM-SMP-007` — Mahasiswa memperbarui catatan bimbingan sempro (status ditolak kembali `pending`)
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSempro::update()`, `MahasiswaBimbinganModel::update()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; ada row bimbingan berstatus `'ditolak'` milik mahasiswa tersebut.
- **Data Uji (*Test Data*):** `tanggal_bimbingan = '2026-11-11'`, `topik_bimbingan = 'Perbaikan Bab 1 sesuai arahan'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `update($bimbinganId)` pada bimbingan berstatus `'ditolak'`.
  2. Cek field `topik_bimbingan` dan `status` di tabel `bimbingan`.
- **Hasil yang Diharapkan (*Expected Result*):** Catatan bimbingan diperbarui dan `status` otomatis di-reset ke `'pending'`.

### `TC-MHS-BIM-SMP-008` — `canModify()` menolak pengubahan atau penghapusan bimbingan sempro yang sudah diterima
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::canModify()`
- **Prasyarat (*Preconditions*):** Baris bimbingan berstatus `'diterima'` tersedia.
- **Data Uji (*Test Data*):** Row bimbingan dengan `status = 'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `canModify($acceptedRow)`.
  2. Uji juga `update($acceptedId)` dan `delete($acceptedId)` melalui controller.
- **Hasil yang Diharapkan (*Expected Result*):** `canModify()` mengembalikan `false` dan pengubahan/penghapusan ditolak.

### `TC-MHS-BIM-SMP-009` — Mahasiswa soft delete bimbingan sempro yang masih `pending`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSempro::delete()`, `MahasiswaBimbinganModel::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; bimbingan berstatus `'pending'` tersedia.
- **Data Uji (*Test Data*):** UUID bimbingan sempro berstatus `'pending'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `delete($pendingId)`.
  2. Verifikasi `deleted_at` terisi dan redirect ke `/mahasiswa/sempro/bimbingan`.
- **Hasil yang Diharapkan (*Expected Result*):** Record bimbingan di-soft delete dan diarahkan ke `/mahasiswa/sempro/bimbingan`.

### `TC-MHS-BIM-SMP-010` — `getUnacceptedBimbingan()`, `create()`, dan `store()` memblokir pengajuan bimbingan sempro baru saat ada bimbingan `pending` atau `ditolak`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganSemproModel::getUnacceptedBimbingan()`, `BimbinganSempro::create()`, `BimbinganSempro::store()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; ada bimbingan sempro sebelumnya berstatus `'pending'` atau `'ditolak'`.
- **Data Uji (*Test Data*):** Status `'pending'`, `'ditolak'`, dan `'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getUnacceptedBimbingan()`, `create()`, dan `store()` saat bimbingan sebelumnya berstatus `'pending'`.
  2. Ubah status ke `'ditolak'` lalu ulangi pemanggilan `getUnacceptedBimbingan()`, `create()`, dan `store()`.
  3. Ubah status ke `'diterima'` lalu panggil `getUnacceptedBimbingan()`.
- **Hasil yang Diharapkan (*Expected Result*):** `create()` dan `store()` dialihkan ke `/mahasiswa/sempro/bimbingan` dengan pesan flash error spesifik saat masih ada bimbingan belum diterima; `getUnacceptedBimbingan()` mengembalikan `null` saat semua sudah `'diterima'`.

### `TC-MHS-BIM-SMP-011` — `canDelete()` dan `delete()` menolak penghapusan bimbingan sempro berstatus `ditolak` atau `diterima`, namun mengizinkan `pending`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganSemproModel::canDelete()`, `BimbinganSempro::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; record bimbingan sempro tersedia.
- **Data Uji (*Test Data*):** Status `'pending'`, `'ditolak'`, `'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Verifikasi nilai balik `canDelete('pending')`, `canDelete('ditolak')`, dan `canDelete('diterima')`.
  2. Panggil `delete($bimId)` untuk status `'ditolak'`, `'diterima'`, dan `'pending'`.
- **Hasil yang Diharapkan (*Expected Result*):** Hanya `'pending'` yang mengembalikan `true` dan berhasil di-soft delete; `'ditolak'` dan `'diterima'` ditolak dengan flash error dan `deleted_at` tetap `null`.

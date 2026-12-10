# Spesifikasi Test Case: Mahasiswa Bimbingan Skripsi

- **Modul / Kategori Scrum:** Mahasiswa Bimbingan Skripsi (`controllers/mahasiswa/BimbinganSkripsi.php`, `models/MahasiswaBimbinganModel.php`)
- **Group Key (CLI Runner):** `mahasiswa-bimbingan-skripsi`
- **File Script Otomatis:** `test/unit-test/case/MahasiswaBimbinganSkripsiTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary / State | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **14** | 2 | 7 | 2 | 3 | 10 | 4 |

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

### `TC-MHS-BIM-SKR-010` — `BimbinganSkripsi::index()` merender halaman dengan ambang minimum bimbingan skripsi 10 kali
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSkripsi::index()` (`controllers/mahasiswa/BimbinganSkripsi.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa` dengan tugas akhir aktif.
- **Data Uji (*Test Data*):** Request `GET /mahasiswa/skripsi/bimbingan`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new BimbinganSkripsi())->index()`.
  2. Periksa status HTTP 200 dan kemunculan indikator minimum `10` pada body HTML.
- **Hasil yang Diharapkan (*Expected Result*):** Halaman ter-render dengan HTTP 200 dan menampilkan target minimum bimbingan 10 sesi.

### `TC-MHS-BIM-SKR-011` — `getUnacceptedBimbingan()`, `create()`, dan `store()` memblokir pengajuan bimbingan skripsi baru saat ada bimbingan `pending` atau `ditolak`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganSkripsiModel::getUnacceptedBimbingan()`, `BimbinganSkripsi::create()`, `BimbinganSkripsi::store()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; ada bimbingan skripsi sebelumnya berstatus `'pending'` atau `'ditolak'`.
- **Data Uji (*Test Data*):** Status `'pending'`, `'ditolak'`, dan `'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getUnacceptedBimbingan()`, `create()`, dan `store()` saat bimbingan sebelumnya `'pending'`.
  2. Ubah status ke `'ditolak'` dan ulangi pengecekan.
  3. Ubah status ke `'diterima'` dan verifikasi `getUnacceptedBimbingan()` mengembalikan `null`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengajuan baru diblokir dan diarahkan ke `/mahasiswa/skripsi/bimbingan` dengan pesan flash error sesuai status sampai seluruh bimbingan sebelumnya berstatus `'diterima'`.

### `TC-MHS-BIM-SKR-012` — `canDelete()` dan `delete()` menolak penghapusan bimbingan skripsi berstatus `ditolak` atau `diterima`, namun mengizinkan `pending`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganSkripsiModel::canDelete()`, `BimbinganSkripsi::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; record bimbingan skripsi tersedia.
- **Data Uji (*Test Data*):** Status `'pending'`, `'ditolak'`, `'diterima'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Verifikasi `canDelete('pending') === true`, `canDelete('ditolak') === false`, `canDelete('diterima') === false`.
  2. Panggil `delete($bimId)` untuk ketiga status tersebut.
- **Hasil yang Diharapkan (*Expected Result*):** Status `'ditolak'` dan `'diterima'` ditolak dengan flash error; hanya status `'pending'` yang di-soft delete.

### `TC-MHS-BIM-SKR-013` — Controller `edit()` dan `update()` mengizinkan pengajuan ulang bimbingan skripsi ditolak (`-> pending`) dan memblokir status `diterima`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::edit()`, `BimbinganSkripsi::update()` (`controllers/mahasiswa/BimbinganSkripsi.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; record bimbingan skripsi tersedia.
- **Data Uji (*Test Data*):** Record bimbingan berstatus `'diterima'` dan `'pending'`/`'ditolak'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set status bimbingan ke `'diterima'` lalu panggil `edit()` dan `update()`.
  2. Set status bimbingan ke `'pending'`/`'ditolak'` lalu panggil `edit()` dan kirim `POST` pembaruan lewat `update()`.
- **Hasil yang Diharapkan (*Expected Result*):** Status `'diterima'` ditolak dengan redirect ke `/mahasiswa/skripsi/bimbingan` dan flash error; status selain `'diterima'` dapat dibuka (`HTTP 200`) dan diperbarui dengan status `'pending'`.

### `TC-MHS-BIM-SKR-014` — Menambah bimbingan skripsi setelah ACC sebelum daftar sidang mereset `skripsi_approval_status` ke `belum_diajukan`, tidak mereset jika sudah daftar atau tahap `sidang_skripsi`
- **Kategori:** State Transition
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganSkripsiModel::create()`, `BimbinganSkripsi::store()`
- **Prasyarat (*Preconditions*):** Tugas akhir berstatus `'bimbingan_skripsi'` dengan `skripsi_approval_status = 'disetujui'`; seluruh bimbingan sebelumnya berstatus `'diterima'`.
- **Data Uji (*Test Data*):**
  1. `status = 'bimbingan_skripsi'`, `skripsi_approval_status = 'disetujui'`, `skripsi_registered_at = NULL`.
  2. `status = 'bimbingan_skripsi'`, `skripsi_approval_status = 'disetujui'`, `skripsi_registered_at = '2026-11-20 09:00:00'`.
  3. `status = 'sidang_skripsi'`, `skripsi_approval_status = 'disetujui'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `BimbinganSkripsi::store()` saat `skripsi_registered_at` masih `NULL`.
  2. Jalankan `MahasiswaBimbinganSkripsiModel::create()` saat `skripsi_registered_at` sudah terisi.
  3. Jalankan `BimbinganSkripsi::store()` saat `tugas_akhir.status = 'sidang_skripsi'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Skenario 1: `skripsi_approval_status` di-reset ke `'belum_diajukan'`, `skripsi_approval_note` & `skripsi_registered_at` menjadi `NULL`, serta flash `success` mengingatkan mahasiswa untuk meminta persetujuan ulang.
  - Skenario 2: `skripsi_approval_status` tetap `'disetujui'` dan `skripsi_registered_at` tidak berubah.
  - Skenario 3: Pengajuan diblokir (`redirect` dengan flash error) dan tidak terjadi reset.

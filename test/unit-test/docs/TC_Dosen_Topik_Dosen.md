# Spesifikasi Test Case: Dosen Topik Dosen

- **Modul / Kategori Scrum:** Dosen Topik (`controllers/dosen/Topik.php`, `models/DosenTopikModel.php`)
- **Group Key (CLI Runner):** `dosen-topik`
- **File Script Otomatis:** `test/unit-test/case/DosenTopikDosenTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **10** | 2 | 5 | 2 | 1 | 6 | 4 |

---

## Daftar Skenario Pengujian

### `TC-DSN-TPK-001` — Akses modul Dosen Topik Dosen tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::__construct()` (`controllers/dosen/Topik.php`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses tanpa session ke controller Dosen Topik.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-DSN-TPK-002` — Akses modul Dosen Topik Dosen oleh role non-dosen ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::__construct()` (`controllers/dosen/Topik.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `admin` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller.
  2. Login sebagai `mahasiswa`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** HTTP `403` Forbidden.

### `TC-DSN-TPK-003` — Mengambil daftar topik aktif milik dosen yang sedang login
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::index()`, `DosenTopikModel::getByDosen()` (`models/DosenTopikModel.php`)
- **Prasyarat (*Preconditions*):** Terdapat topik milik dosen A dan topik milik dosen B di `topik_dosen`.
- **Data Uji (*Test Data*):** `$dosenAId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new DosenTopikModel())->getByDosen($dosenAId)`.
  2. Periksa seluruh item hasil memiliki `dosen_id === $dosenAId`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan hanya topik skripsi milik dosen A.

### `TC-DSN-TPK-004` — Mengambil detail topik berdasarkan ID valid milik dosen
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::edit()`, `DosenTopikModel::getByIdAndDosen()`
- **Prasyarat (*Preconditions*):** Topik dengan UUID valid dimiliki oleh dosen yang sedang login.
- **Data Uji (*Test Data*):** `$topikId` dan `$dosenId` pemilik topik.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new DosenTopikModel())->getByIdAndDosen($topikId, $dosenId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data topik yang cocok; mengembalikan `null` jika topik milik dosen lain.

### `TC-DSN-TPK-005` — Mengambil detail topik dengan UUID tidak valid menghasilkan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::edit()`, `DosenTopikModel::getByIdAndDosen()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen`.
- **Data Uji (*Test Data*):** ID `'invalid-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getByIdAndDosen('invalid-uuid', $dosenId)` dan `edit('invalid-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):** Model mengembalikan `null` dan controller memicu respons `404` / redirect aman.

### `TC-DSN-TPK-006` — Dosen berhasil menambahkan topik baru ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::store()`, `DosenTopikModel::create()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen`; tahun akademik aktif tersedia.
- **Data Uji (*Test Data*):** `judul = 'Deteksi Anomali Jaringan'`, `uraian = 'Deskripsi riset'`, `kuota_min = 1`, `kuota_max = 3`, `tahun_akademik_id`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` valid lalu panggil `store()`.
  2. Cek baris baru di `topik_dosen` dan flash `success`.
- **Hasil yang Diharapkan (*Expected Result*):** Topik tersimpan dengan `dosen_id` dosen login, `status = 'aktif'`, dan redirect ke `/dosen/topik`.

### `TC-DSN-TPK-007` — Validasi `store()` menolak jika field wajib kosong (`judul`, `uraian`, `kuota`)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::store()`, `Topik::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen`.
- **Data Uji (*Test Data*):** `$_POST = ['judul' => '', 'uraian' => '', 'kuota_min' => '', 'kuota_max' => '']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan input kosong.
  2. Periksa flash `errors`.
- **Hasil yang Diharapkan (*Expected Result*):** Validasi menolak input form tidak lengkap dan mengarahkan kembali ke form create.

### `TC-DSN-TPK-008` — Validasi menolak jika `kuota_max` lebih kecil dari `kuota_min`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen`.
- **Data Uji (*Test Data*):** `kuota_min = '5'`, `kuota_max = '2'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan `kuota_min = 5`, `kuota_max = 2`.
- **Hasil yang Diharapkan (*Expected Result*):** Ditolak dengan pesan `'Kuota maksimum tidak boleh lebih kecil dari kuota minimum.'`.

### `TC-DSN-TPK-009` — Dosen memperbarui data topik miliknya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::update()`, `DosenTopikModel::update()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen`; topik aktif milik dosen tersebut tersedia.
- **Data Uji (*Test Data*):** Pembaruan `judul`, `uraian`, `kuota_min`, `kuota_max`, `status`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` baru dan panggil `update($topikId)`.
  2. Baca ulang topik via `getByIdAndDosen($topikId, $dosenId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Data topik diperbarui di tabel `topik_dosen` dan redirect sukses.

### `TC-DSN-TPK-010` — Dosen menghapus (soft delete) topik yang belum digunakan
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::delete()`, `DosenTopikModel::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen`; topik belum direferensikan oleh `tugas_akhir`.
- **Data Uji (*Test Data*):** ID topik milik dosen aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `delete($topikId)`.
  2. Periksa kolom `deleted_at` di `topik_dosen`.
- **Hasil yang Diharapkan (*Expected Result*):** Topik ter-soft delete (`deleted_at` terisi) dan redirect ke `/dosen/topik`.

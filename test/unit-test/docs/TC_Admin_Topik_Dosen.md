# Spesifikasi Test Case: Admin Topik Dosen (Master Topik Skripsi / Riset Dosen)

- **Modul / Kategori Scrum:** Admin Topik Dosen (`controllers/admin/TopikDosen.php`, `models/TopikDosenModel.php`)
- **Group Key (CLI Runner):** `admin-topik-dosen`
- **File Script Otomatis:** `test/unit-test/case/AdminTopikDosenTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **7** | 2 | 3 | 2 | 4 | 3 |

---

## Daftar Skenario Pengujian

### `TC-ADM-TPK-001` — Akses modul Admin Topik Dosen tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TopikDosen::__construct()` (`controllers/admin/TopikDosen.php`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `TopikDosen::__construct()` tanpa session user.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi `new TopikDosen()` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login` dengan flash `login_error`.

### `TC-ADM-TPK-002` — Akses modul Admin Topik Dosen oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TopikDosen::__construct()` (`controllers/admin/TopikDosen.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `dosen` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `dosen`, instansiasi `new TopikDosen()`.
  2. Login sebagai `mahasiswa`, instansiasi `new TopikDosen()`.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua percobaan mengembalikan HTTP `403` Forbidden.

### `TC-ADM-TPK-003` — Validasi field wajib pada penambahan topik dosen
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TopikDosen::store()` (`controllers/admin/TopikDosen.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `$_POST = ['judul' => '', 'uraian' => '', 'dosen_id' => '', 'tahun_akademik_id' => '', 'kuota_min' => '3', 'kuota_max' => '1']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `(new TopikDosen())->store()` dengan payload tidak lengkap dan `kuota_max < kuota_min`.
  2. Periksa flash `errors` dan redirect URL.
- **Hasil yang Diharapkan (*Expected Result*):** Simpan ditolak, flash `errors` terisi untuk field yang melanggar, dan redirect ke `/admin/topik-dosen/create`.

### `TC-ADM-TPK-004` — Mengambil detail topik berdasarkan UUID tidak valid menghasilkan `null` / 404
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TopikDosenModel::getById()`, `TopikDosen::detail()` (`models/TopikDosenModel.php`, `controllers/admin/TopikDosen.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** ID `'not-a-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new TopikDosenModel())->getById('not-a-uuid')`.
  2. Panggil `(new TopikDosen())->detail('not-a-uuid')` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Model mengembalikan `null` dan controller memicu respons HTTP `404`.

### `TC-ADM-TPK-005` — Mengambil daftar master dosen dan tahun akademik untuk dropdown tidak boleh kosong
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TopikDosenModel::getAllDosen()`, `TopikDosenModel::getAllTahunAkademik()`
- **Prasyarat (*Preconditions*):** Master `dosen` dan `tahun_akademik` aktif tersedia di database seeder.
- **Data Uji (*Test Data*):** Pemanggilan langsung method dropdown pada `TopikDosenModel`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new TopikDosenModel())->getAllDosen()` dan `getAllTahunAkademik()`.
  2. Assert kedua array tidak kosong (`> 0`) dan memiliki field `id` serta `nama_lengkap` / `tahun`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array non-kosong berisi daftar dosen dan tahun akademik aktif yang valid.

### `TC-ADM-TPK-006` — Admin Topik Dosen dapat melakukan `store`, `detail`, `update`, dan `delete` untuk topik tanpa referensi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TopikDosen::store()`, `TopikDosen::detail()`, `TopikDosen::update()`, `TopikDosen::delete()`, `TopikDosenModel`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; UUID dosen dan tahun akademik valid tersedia.
- **Data Uji (*Test Data*):** Payload topik baru `judul = 'Analisis Malware Berbasis ML'`, `kuota_min = 1`, `kuota_max = 3`, `status = 'aktif'`; lalu update ke `status = 'nonaktif'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dan verifikasi record masuk ke tabel `topik_dosen`.
  2. Panggil `detail($id)` -> HTTP `200` dan judul tampil di output HTML.
  3. Jalankan `update($id)` dan verifikasi perubahan field di tabel `topik_dosen`.
  4. Jalankan `delete($id)` pada topik yang tidak direferensikan `kuota_topik`/`tugas_akhir` dan verifikasi `deleted_at` terisi.
- **Hasil yang Diharapkan (*Expected Result*):** Seluruh operasi CRUD berhasil dan redirect ke `/admin/topik-dosen` dengan flash `success`.

### `TC-ADM-TPK-007` — Admin Topik Dosen menolak penghapusan topik yang masih direferensikan oleh `kuota_topik` / `tugas_akhir`
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TopikDosenModel::isReferenced()`, `TopikDosen::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; topik aktif masih memiliki referensi pada tabel `kuota_topik` atau `tugas_akhir`.
- **Data Uji (*Test Data*):** ID topik dengan row aktif di `kuota_topik` dan ID topik lain dengan row aktif di `tugas_akhir`.
- **Langkah Pengujian (*Test Steps*):**
  1. Seed referensi `kuota_topik` pada topik A dan referensi `tugas_akhir` pada topik B.
  2. Panggil `delete($topikAId)` dan `delete($topikBId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Penghapusan ditolak (`deleted_at` tetap `null`) dengan flash `error` informatif bahwa topik masih digunakan.

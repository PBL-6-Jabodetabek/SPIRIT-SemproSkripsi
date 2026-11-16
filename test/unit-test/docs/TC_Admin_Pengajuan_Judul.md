# Spesifikasi Test Case: Admin Pengajuan Judul

- **Modul / Kategori Scrum:** Admin Pengajuan Judul (`controllers/admin/PengajuanJudul.php`, `models/AdminPengajuanJudulModel.php`)
- **Group Key (CLI Runner):** `admin-pengajuan-judul`
- **File Script Otomatis:** `test/unit-test/case/AdminPengajuanJudulTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **9** | 2 | 5 | 2 | 0 | 6 | 3 |

---

## Daftar Skenario Pengujian

### `TC-ADM-JUD-001` — Akses modul Admin Pengajuan Judul tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()` (`controllers/admin/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `controllers/admin/PengajuanJudul.php` tanpa session.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller Admin PengajuanJudul dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-JUD-002` — Akses modul Admin Pengajuan Judul oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()` (`controllers/admin/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Login dengan role `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `dosen` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `dosen`, instansiasi controller dalam `TestRuntime::run()`.
  2. Login sebagai `mahasiswa`, instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan HTTP `403` Forbidden.

### `TC-ADM-JUD-003` — Mengambil total count dan daftar paginasi pengajuan judul
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::index()`, `AdminPengajuanJudulModel::paginate()` (`models/AdminPengajuanJudulModel.php`)
- **Prasyarat (*Preconditions*):** Data `tugas_akhir` aktif beserta relasi `mahasiswa`, `prodi`, dan `tahun_akademik` tersedia.
- **Data Uji (*Test Data*):** `search = ''`, `page = 1`, `perPage = 10`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AdminPengajuanJudulModel())->paginate('', 1, 10)` dan `countAll()`.
  2. Verifikasi struktur item dan total halaman.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar pengajuan judul aktif beserta total count dan relasi metadata yang akurat.

### `TC-ADM-JUD-004` — Mengambil detail pengajuan judul lengkap berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanJudul::detail()`, `AdminPengajuanJudulModel::getById()` (`models/AdminPengajuanJudulModel.php`)
- **Prasyarat (*Preconditions*):** Record `tugas_akhir` aktif dengan UUID valid tersimpan.
- **Data Uji (*Test Data*):** UUID `tugas_akhir` valid dari data uji.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AdminPengajuanJudulModel())->getById($taId)`.
  2. Periksa field `judul`, `type`, `status`, dan informasi mahasiswa/pembimbing.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array detail lengkap pengajuan judul, mahasiswa terkait, prodi, dan pembimbing.

### `TC-ADM-JUD-005` — Mengambil detail pengajuan judul dengan UUID tidak valid menghasilkan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanJudul::detail()`, `AdminPengajuanJudulModel::getById()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** String non-UUID `'bukan-uuid'` dan UUID yang tidak ada.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `AdminPengajuanJudulModel::getById('bukan-uuid')`.
  2. Panggil `detail('bukan-uuid')` via controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Model mengembalikan `null` dan controller mengirim HTTP `404`.

### `TC-ADM-JUD-006` — Admin menambahkan pengajuan judul baru ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store()`, `AdminPengajuanJudulModel::create()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; ID mahasiswa, dosen, dan tahun akademik valid tersedia.
- **Data Uji (*Test Data*):** Payload `mahasiswa_id`, `judul = 'Implementasi Zero Trust'`, `type = 'mandiri'`, `tahun_akademik_id`, `abstrak`, `status = 'menunggu_verifikasi'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` dengan payload lengkap dan jalankan `store()`.
  2. Cek baris baru pada `$GLOBALS['conn']->tables['tugas_akhir']`.
- **Hasil yang Diharapkan (*Expected Result*):** Record `tugas_akhir` baru tersimpan lengkap dengan UUID v4 dan redirect sukses ke `/admin/pengajuan-judul`.

### `TC-ADM-JUD-007` — Validasi `store()` menolak jika field wajib kosong (mahasiswa, judul, tipe, tahun akademik)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store()`, `PengajuanJudul::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `$_POST = ['mahasiswa_id' => '', 'judul' => '', 'type' => '', 'tahun_akademik_id' => '']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `store()` dengan payload kosong.
  2. Periksa flash `errors` dan tidak adanya penambahan row pada `tugas_akhir`.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan, mengembalikan error validasi di session flash, dan redirect kembali ke form create.

### `TC-ADM-JUD-008` — Admin memperbarui data pengajuan judul
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::update()`, `AdminPengajuanJudulModel::update()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; record `tugas_akhir` valid tersedia.
- **Data Uji (*Test Data*):** Payload update mengubah `judul`, `abstrak`, dan `status` pada UUID valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` pembaruan dan panggil `update($taId)`.
  2. Baca kembali row melalui `AdminPengajuanJudulModel::getById($taId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Judul, abstrak, dan status pengajuan judul di `tugas_akhir` terbarui sesuai input dan redirect ke `/admin/pengajuan-judul`.

### `TC-ADM-JUD-009` — Admin melakukan soft delete pengajuan judul
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanJudul::delete()`, `AdminPengajuanJudulModel::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; record `tugas_akhir` aktif tersedia.
- **Data Uji (*Test Data*):** UUID `tugas_akhir` valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `delete($taId)` melalui controller.
  2. Periksa kolom `deleted_at` dan hasil `getById($taId)`.
- **Hasil yang Diharapkan (*Expected Result*):** `deleted_at` terisi timestamp dan record tidak lagi muncul dalam query aktif.

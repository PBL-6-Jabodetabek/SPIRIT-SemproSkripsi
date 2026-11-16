# Spesifikasi Test Case: Admin Lokasi Sidang (Master Ruangan & Lokasi Ujian)

- **Modul / Kategori Scrum:** Admin Lokasi (`controllers/admin/Lokasi.php`, `models/AdminLokasiModel.php`)
- **Group Key (CLI Runner):** `admin-lokasi`
- **File Script Otomatis:** `test/unit-test/case/AdminLokasiTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **14** | 2 | 6 | 4 | 2 | 10 | 4 |

---

## Daftar Skenario Pengujian

### `TC-ADM-LOK-001` — Akses modul Admin Lokasi tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Lokasi::__construct()` (`controllers/admin/Lokasi.php#L17-L21`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses ke `Lokasi::__construct()` tanpa sesi user.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi `new Lokasi()` di dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna tanpa sesi diarahkan ke `/login` (`redirectUrl === '/login'`) dengan flash `login_error`.

### `TC-ADM-LOK-002` — Akses modul Admin Lokasi oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Lokasi::__construct()` (`controllers/admin/Lokasi.php#L23-L27`)
- **Prasyarat (*Preconditions*):** Session aktif dengan role `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `dosen` dan akun `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `dosen`, instansiasi `new Lokasi()` dalam `TestRuntime::run()`.
  2. Login sebagai `mahasiswa`, instansiasi `new Lokasi()` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua akses menghasilkan HTTP status `403` Forbidden.

### `TC-ADM-LOK-003` — Mengambil daftar lokasi aktif dengan paginasi dan perhitungan total data
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::countAll()`, `AdminLokasiModel::getPaginated()` (`models/AdminLokasiModel.php#L70-L109`)
- **Prasyarat (*Preconditions*):** Minimal 3 data lokasi aktif tersedia pada tabel `lokasi` (seeder mock).
- **Data Uji (*Test Data*):** `search = null`, `page = 1`, `perPage = 2`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi `AdminLokasiModel`.
  2. Panggil `countAll()` dan `getPaginated(null, 1, 2)`.
- **Hasil yang Diharapkan (*Expected Result*):** `countAll()` mengembalikan total `>= 3`, dan `getPaginated()` mengembalikan maksimal 2 item berisi field `id`, `gedung`, `ruangan`, `jenis_pelaksanaan`, `tipe`, dan `keterangan`.

### `TC-ADM-LOK-004` — Pencarian lokasi berdasarkan nama gedung, ruangan, jenis, atau link
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminLokasiModel::getAll()` (`models/AdminLokasiModel.php#L43-L65`)
- **Prasyarat (*Preconditions*):** Data lokasi luring (misal gedung `Direktorat`) dan lokasi daring tersedia di tabel `lokasi`.
- **Data Uji (*Test Data*):** Keyword `'Direktorat'` dan `'daring'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AdminLokasiModel())->getAll('Direktorat')`.
  2. Panggil `(new AdminLokasiModel())->getAll('daring')`.
- **Hasil yang Diharapkan (*Expected Result*):** Pencarian mengembalikan record yang cocok tanpa error SQL dan hanya data dengan `deleted_at IS NULL`.

### `TC-ADM-LOK-005` — Mengambil detail lokasi lengkap berdasarkan ID integer valid
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::getById()` (`models/AdminLokasiModel.php#L114-L140`)
- **Prasyarat (*Preconditions*):** Terdapat record `lokasi` dengan ID integer aktif (`id = 1`).
- **Data Uji (*Test Data*):** `$id = 1`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AdminLokasiModel())->getById(1)`.
  2. Periksa struktur field dan pemetaan kolom `tipe` (`Daring` / `Luring`).
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array asosiatif record lokasi lengkap beserta label `tipe`.

### `TC-ADM-LOK-006` — Mengambil detail lokasi dengan ID <= 0 atau tidak ditemukan menghasilkan `null` / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminLokasiModel::getById()`, `Lokasi::detail()` (`controllers/admin/Lokasi.php#L151-L165`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `id = 0`, `id = -5`, dan `id = 999999`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `AdminLokasiModel::getById(0)` dan `getById(999999)`.
  2. Panggil `(new Lokasi())->detail('999999')` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Model mengembalikan `null` dan controller memicu HTTP status `404`.

### `TC-ADM-LOK-007` — Admin berhasil menambahkan lokasi baru luring dan daring (link valid)
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::create()`, `Lokasi::store()` (`controllers/admin/Lokasi.php#L202-L226`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; CSRF token valid jika melewati router atau panggil `store()` langsung.
- **Data Uji (*Test Data*):**
  - Luring: `gedung = 'Gedung C'`, `ruangan = 'C301'`, `jenis_pelaksanaan = 'luring'`, `keterangan = 'Lab Baru'`
  - Daring: `gedung = 'Daring'`, `ruangan = 'Zoom 01'`, `jenis_pelaksanaan = 'daring'`, `link = 'https://meet.google.com/abc-defg-hij'`
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` untuk payload luring lalu panggil `(new Lokasi())->store()`.
  2. Set `$_POST` untuk payload daring lalu panggil `(new Lokasi())->store()`.
  3. Verifikasi tabel `lokasi` dan `audit_trail`.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua lokasi tersimpan, tercatat di `audit_trail`, flash `success` terisi, dan redirect ke `/admin/lokasi`.

### `TC-ADM-LOK-008` — Validasi `store()` menolak jika gedung, ruangan, atau jenis pelaksanaan kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Lokasi::store()` (`controllers/admin/Lokasi.php#L70-L89`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `$_POST = ['gedung' => '', 'ruangan' => '', 'jenis_pelaksanaan' => '']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` kosong dan jalankan `(new Lokasi())->store()`.
  2. Periksa redirect dan flash `errors`.
- **Hasil yang Diharapkan (*Expected Result*):** Data tidak tersimpan, flash `errors` terisi, dan redirect kembali ke `/admin/lokasi/create`.

### `TC-ADM-LOK-009` — Validasi `store()` menolak jika gedung atau ruangan > 50 karakter
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `Lokasi::store()` (`controllers/admin/Lokasi.php#L73-L82`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `gedung = str_repeat('G', 51)`, `ruangan = str_repeat('R', 51)`, `jenis_pelaksanaan = 'luring'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Isi `$_POST` dengan panjang `gedung` dan `ruangan` masing-masing 51 karakter.
  2. Panggil `(new Lokasi())->store()`.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan karena melebihi batas VARCHAR(50), menyimpan flash `errors`, dan redirect ke `/admin/lokasi/create`.

### `TC-ADM-LOK-010` — Validasi `store()` menolak jenis daring tanpa link atau link invalid
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Lokasi::store()` (`controllers/admin/Lokasi.php#L90-L97`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `jenis_pelaksanaan = 'daring'` dengan `link = ''` dan `link = 'bukan-url-valid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji `store()` dengan `link` kosong pada tipe `daring`.
  2. Uji `store()` dengan `link = 'bukan-url-valid'` pada tipe `daring`.
- **Hasil yang Diharapkan (*Expected Result*):** Kedua percobaan gagal validasi dan redirect ke `/admin/lokasi/create` dengan error pada field `link`.

### `TC-ADM-LOK-011` — Validasi `store()` menolak duplikasi kombinasi gedung dan ruangan yang sudah aktif
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::isDuplicate()`, `Lokasi::store()` (`models/AdminLokasiModel.php#L145-L165`)
- **Prasyarat (*Preconditions*):** Lokasi dengan `gedung = 'Direktorat'` dan `ruangan = 'Ruang Rapat Lt. 2'` sudah aktif.
- **Data Uji (*Test Data*):** `$_POST = ['gedung' => 'Direktorat', 'ruangan' => 'Ruang Rapat Lt. 2', 'jenis_pelaksanaan' => 'luring']`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new AdminLokasiModel())->isDuplicate('Direktorat', 'Ruang Rapat Lt. 2')`.
  2. Jalankan `(new Lokasi())->store()` dengan payload duplikat tersebut.
- **Hasil yang Diharapkan (*Expected Result*):** `isDuplicate()` mengembalikan `true` dan `store()` menolak simpan serta mengembalikan flash error duplikasi.

### `TC-ADM-LOK-012` — Admin memperbarui data lokasi yang sudah ada
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::update()`, `Lokasi::update()` (`controllers/admin/Lokasi.php#L266-L304`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; record lokasi dengan ID valid tersedia.
- **Data Uji (*Test Data*):** `id = 1`, `gedung = 'Gedung AA'`, `ruangan = 'AA204'`, `jenis_pelaksanaan = 'luring'`, `keterangan = 'Diperbarui'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` payload update dan panggil `(new Lokasi())->update('1')`.
  2. Baca ulang record melalui `AdminLokasiModel::getById(1)`.
- **Hasil yang Diharapkan (*Expected Result*):** Data lokasi berubah sesuai input baru, tercatat di `audit_trail`, dan redirect ke `/admin/lokasi`.

### `TC-ADM-LOK-013` — Admin menghapus (soft delete) lokasi yang tidak digunakan dalam jadwal
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminLokasiModel::delete()`, `Lokasi::delete()` (`controllers/admin/Lokasi.php#L309-L341`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; lokasi tidak memiliki referensi aktif pada tabel `jadwal`.
- **Data Uji (*Test Data*):** ID lokasi baru yang belum terhubung ke baris `jadwal`.
- **Langkah Pengujian (*Test Steps*):**
  1. Buat atau pilih ID lokasi tanpa referensi jadwal.
  2. Panggil `(new Lokasi())->delete((string)$id)`.
  3. Periksa kolom `deleted_at` dan hasil `getById($id)`.
- **Hasil yang Diharapkan (*Expected Result*):** `deleted_at` terisi timestamp, `getById($id)` mengembalikan `null`, dan flash `success` muncul.

### `TC-ADM-LOK-014` — Admin `delete()` menolak penghapusan lokasi jika sedang direferensikan dalam jadwal sidang
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::isReferenced()`, `Lokasi::delete()` (`models/AdminLokasiModel.php#L313-L326`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; ID lokasi aktif direferensikan oleh minimal 1 row aktif pada tabel `jadwal`.
- **Data Uji (*Test Data*):** ID lokasi yang dipakai pada record `jadwal` aktif (`deleted_at IS NULL`).
- **Langkah Pengujian (*Test Steps*):**
  1. Pastikan ada baris `jadwal` aktif menunjuk `lokasi_id = $id`.
  2. Panggil `(new Lokasi())->delete((string)$id)`.
- **Hasil yang Diharapkan (*Expected Result*):** Penghapusan ditolak (`deleted_at` tetap `null`) dan flash `error` berisi peringatan bahwa lokasi sedang digunakan dalam jadwal sidang.

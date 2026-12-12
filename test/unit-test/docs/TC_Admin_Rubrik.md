# Spesifikasi Test Case: Admin Rubrik Penilaian CRUD & Komponen

- **Modul / Kategori Scrum:** Admin Rubrik (`controllers/admin/Rubrik.php`, `models/RubrikModel.php`)
- **Group Key (CLI Runner):** `admin-rubrik`
- **File Script Otomatis:** `test/unit-test/case/AdminRubrikTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **17** | 2 | 8 | 2 | 5 | 12 | 5 |

---

## Daftar Skenario Pengujian

### `TC-ADM-RBK-001` — Akses modul Admin Rubrik tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::__construct()` (`controllers/admin/Rubrik.php`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Request `GET /admin/rubrik` tanpa session.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi `new Rubrik()` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-RBK-002` — Akses modul Admin Rubrik oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::__construct()` (`controllers/admin/Rubrik.php`)
- **Prasyarat (*Preconditions*):** Login dengan role `dosen` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `dosen` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `dosen` dan instansiasi `new Rubrik()`.
  2. Ulangi dengan login `mahasiswa`.
- **Hasil yang Diharapkan (*Expected Result*):** Menghasilkan HTTP `403` Forbidden.

### `TC-ADM-RBK-003` — Mengambil daftar rubrik aktif beserta total komponen dan tahun akademik
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `RubrikModel::getAll()` (`models/RubrikModel.php`)
- **Prasyarat (*Preconditions*):** Data rubrik dan komponen terkait tersedia di tabel `rubrik`, `komponen_penilaian`, dan `tahun_akademik`.
- **Data Uji (*Test Data*):** `$search = null`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new RubrikModel())->getAll()`.
  2. Verifikasi kolom `tahun`, `semester`, dan `total_komponen`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array rubrik aktif dengan join ke `tahun_akademik` dan agregasi jumlah komponen.

### `TC-ADM-RBK-004` — Pencarian rubrik berdasarkan keyword nama atau tipe
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `RubrikModel::getAll($search)`
- **Prasyarat (*Preconditions*):** Minimal 2 rubrik dengan tipe `sempro` dan `skripsi` tersimpan.
- **Data Uji (*Test Data*):** Keyword `'sempro'` dan potongan nama rubrik.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new RubrikModel())->getAll('sempro')`.
  2. Periksa hasil yang dikembalikan hanya rubrik yang cocok dengan kata kunci.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan rubrik yang sesuai dengan kata kunci pencarian tanpa error SQL.

### `TC-ADM-RBK-005` — Mengambil detail rubrik berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `RubrikModel::getById()`
- **Prasyarat (*Preconditions*):** Record rubrik dengan UUID valid ada di database.
- **Data Uji (*Test Data*):** UUID rubrik valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new RubrikModel())->getById($rubrikId)`.
  2. Verifikasi daftar komponen terkait ikut dimuat.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail rubrik beserta array komponen penilai terkait.

### `TC-ADM-RBK-006` — Detail rubrik dengan UUID tidak valid memicu 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Rubrik::detail()` (`controllers/admin/Rubrik.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** String non-UUID `'invalid-rubrik-id'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new Rubrik())->detail('invalid-rubrik-id')` dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan respons HTTP `404` Not Found.

### `TC-ADM-RBK-007` — Menambahkan rubrik penilaian baru ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::create()`, `Rubrik::store()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; `tahun_akademik_id` aktif tersedia.
- **Data Uji (*Test Data*):** `nama = 'Rubrik Sempro 2026'`, `tipe = 'sempro'`, `tahun_akademik_id = $tahunId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` valid dan panggil `(new Rubrik())->store()`.
  2. Verifikasi baris baru di tabel `rubrik`.
- **Hasil yang Diharapkan (*Expected Result*):** Record rubrik tersimpan dengan UUID v4 valid dan redirect sukses ke `/admin/rubrik`.

### `TC-ADM-RBK-008` — Validasi `store()` menolak jika field nama kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::store()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `$_POST = ['nama' => '', 'tipe' => 'sempro', 'tahun_akademik_id' => $tahunId]`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `(new Rubrik())->store()` dengan `nama` kosong.
  2. Cek redirect URL dan flash `errors`.
- **Hasil yang Diharapkan (*Expected Result*):** Redirect kembali ke `/admin/rubrik/create` dengan flash error wajib isi `nama`.

### `TC-ADM-RBK-009` — Validasi `store()` menolak jika tipe rubrik bukan `sempro` atau `skripsi`
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `Rubrik::store()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** `$_POST = ['nama' => 'Rubrik Lain', 'tipe' => 'lainnya', 'tahun_akademik_id' => $tahunId]`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan `tipe = 'lainnya'`.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak tipe di luar whitelist (`sempro`, `skripsi`) dengan flash error dan redirect ke form create.

### `TC-ADM-RBK-010` — Memperbarui data rubrik penilaian
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::update()`, `Rubrik::update()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; UUID rubrik valid tersedia.
- **Data Uji (*Test Data*):** `nama = 'Rubrik Updated'`, `tipe = 'skripsi'`, `tahun_akademik_id = $tahunId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` pembaruan dan panggil `(new Rubrik())->update($rubrikId)`.
  2. Baca kembali via `RubrikModel::getById($rubrikId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Nilai `nama`, `tipe`, dan `tahun_akademik_id` berhasil diperbarui.

### `TC-ADM-RBK-011` — Soft delete rubrik beserta komponen aktifnya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::delete()`, `Rubrik::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; rubrik dan minimal 1 komponennya aktif.
- **Data Uji (*Test Data*):** UUID rubrik valid yang memiliki komponen terkait.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new Rubrik())->delete($rubrikId)`.
  2. Periksa `deleted_at` pada `rubrik` dan `komponen_penilaian`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengisi `deleted_at` pada rubrik dan seluruh komponen terkait sehingga tidak muncul di query aktif.

### `TC-ADM-RBK-012` — Menambahkan komponen penilaian dan auto-rebalance pada rubrik sempro
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::rebalanceSemproWeights()`, `RubrikModel::addComponent()`
- **Prasyarat (*Preconditions*):** Rubrik bertipe `'sempro'` tersedia.
- **Data Uji (*Test Data*):** Penambahan 2 komponen (`'Kualitas Presentasi'`, `'Penguasaan Materi'`) ke rubrik sempro.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `addComponent()` dua kali pada rubrik `sempro`.
  2. Ambil komponen via `getById()` dan jumlahkan nilai `bobot`.
- **Hasil yang Diharapkan (*Expected Result*):** Komponen tersimpan dan bobot terbagi rata otomatis (`auto-rebalance`) dengan total kumulatif 100%.

### `TC-ADM-RBK-013` — Menolak penambahan komponen pada rubrik skripsi jika total nilai maksimal melebihi 100
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::storeComponent()` (`controllers/admin/Rubrik.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; rubrik bertipe `'skripsi'` tersedia.
- **Data Uji (*Test Data*):** Penambahan komponen baru dengan `min_nilai = '0'` dan `max_nilai = '150'` (melebihi batas `100`).
- **Langkah Pengujian (*Test Steps*):**
  1. Set `$_POST` komponen skripsi dengan `max_nilai = '150'`.
  2. Panggil `Rubrik::storeComponent($rubrikId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Redirect kembali ke `/admin/rubrik/{rubrikId}/komponen/create` dan flash `errors` memuat pesan penolakan batas total nilai maksimal `100`.

### `TC-ADM-RBK-014` — Memperbarui dan menghapus komponen penilaian
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::updateComponent()`, `RubrikModel::deleteComponent()`
- **Prasyarat (*Preconditions*):** Komponen penilaian valid ada pada rubrik aktif.
- **Data Uji (*Test Data*):** Perubahan nama/bobot komponen dan penghapusan ID komponen valid.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `updateComponent()` untuk mengubah deskripsi dan bobot.
  2. Panggil `deleteComponent()` pada komponen target.
- **Hasil yang Diharapkan (*Expected Result*):** Komponen berhasil diperbarui lalu di-soft delete (`deleted_at` terisi) secara akurat.

### `TC-ADM-RBK-015` — `getAcademicYears()` mengembalikan daftar tahun akademik dan `store()` memvalidasi serta menyimpan `tahun_akademik_id` pilihan form
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminRubrikModel::getAcademicYears()`, `Rubrik::create()`, `Rubrik::store()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; minimal 1 tahun akademik aktif tersedia.
- **Data Uji (*Test Data*):** `tahun_akademik_id = 'invalid-year-id'` dan `tahun_akademik_id` valid dari `getAcademicYears()`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Rubrik::create()` untuk merender form dengan pilihan tahun akademik.
  2. Kirim `store()` dengan `tahun_akademik_id` invalid.
  3. Kirim `store()` dengan `tahun_akademik_id` valid.
- **Hasil yang Diharapkan (*Expected Result*):** Form create mengembalikan HTTP `200`; ID tahun invalid ditolak dengan pesan `'Tahun akademik wajib dipilih dan harus valid.'`; ID valid tersimpan dan redirect ke `/admin/rubrik/{id}`.

### `TC-ADM-RBK-016` — Validasi dual-mode `sempro` pada `Rubrik::store()` menuntut total bobot `100%` dan auto-fill `min_nilai = bobot`, `max_nilai = bobot * 5`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::store()`, `AdminRubrikModel::syncComponents()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; `tahun_akademik_id` valid tersedia.
- **Data Uji (*Test Data*):**
  1. `tipe = 'sempro'`, `komponen_bobot = ['40', '50']` (total `90%`).
  2. `tipe = 'sempro'`, `komponen_bobot = ['40', '60']` (total `100%`) dengan input `parameter_uji`, `min_nilai`, `max_nilai` yang di-spoof.
- **Langkah Pengujian (*Test Steps*):**
  1. Kirim `Rubrik::store()` dengan total bobot `90%`.
  2. Kirim `Rubrik::store()` dengan total bobot `100%` dan field `skripsi` yang di-spoof.
  3. Periksa komponen hasil penyimpanan di DB dan melalui `getComponents()`.
- **Hasil yang Diharapkan (*Expected Result*):** Total bobot != `100%` ditolak dengan pesan `'Total bobot komponen rubrik harus tepat 100%.'`; payload `100%` tersimpan dengan `parameter_uji = NULL`, `min_nilai` = `40` / `60`, `max_nilai` = `200` / `300`, dan `bobot` DB = `40` / `60` (dinormalisasi ke `0.4` / `0.6` saat dibaca).

### `TC-ADM-RBK-017` — Validasi dual-mode `skripsi` pada `Rubrik::store()` menuntut `min_nilai <= max_nilai`, `SUM(max_nilai) = 100`, dan auto-fill `bobot = max_nilai`
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::store()`, `AdminRubrikModel::syncComponents()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; `tahun_akademik_id` valid tersedia.
- **Data Uji (*Test Data*):**
  1. `min_nilai = ['60']`, `max_nilai = ['50']` (`min > max`).
  2. `min_nilai = ['20', '20']`, `max_nilai = ['40', '50']` (`SUM = 90`).
  3. `komponen_parameter_uji = ['A. Naskah', 'B. Sidang']`, `min_nilai = ['20', '21']`, `max_nilai = ['40', '60']` tanpa input `komponen_bobot`.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji masing-masing dari ketiga payload ke `Rubrik::store()`.
  2. Verifikasi komponen tersimpan untuk payload ke-3.
- **Hasil yang Diharapkan (*Expected Result*):** Payload ke-1 ditolak (`'Nilai minimum komponen ke-1 tidak boleh melebihi nilai maksimal.'`); payload ke-2 ditolak (`'Total nilai maksimal komponen rubrik skripsi harus tepat 100.'`); payload ke-3 menyimpan `parameter_uji`, `min_nilai`, `max_nilai`, dan mengisi otomatis `bobot = max_nilai` (`40` / `60`).

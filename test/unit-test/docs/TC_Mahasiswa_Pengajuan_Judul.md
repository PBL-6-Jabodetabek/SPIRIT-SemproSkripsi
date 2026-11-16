# Spesifikasi Test Case: Mahasiswa Pengajuan Judul

- **Modul / Kategori Scrum:** Mahasiswa Pengajuan Judul (`controllers/mahasiswa/PengajuanJudul.php`, `models/MahasiswaPengajuanJudulModel.php`)
- **Group Key (CLI Runner):** `mahasiswa-pengajuan-judul`
- **File Script Otomatis:** `test/unit-test/case/MahasiswaPengajuanJudulTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **9** | 2 | 3 | 2 | 2 | 7 | 2 |

---

## Daftar Skenario Pengujian

### `TC-MHS-JUD-001` — Akses modul Pengajuan Judul tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()` (`controllers/mahasiswa/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Session kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Akses tanpa session ke controller Pengajuan Judul.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-JUD-002` — Akses modul Pengajuan Judul oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()` (`controllers/mahasiswa/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `dosen`.
- **Data Uji (*Test Data*):** Akun `admin` dan `dosen`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller.
  2. Login sebagai `dosen`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** HTTP `403` Forbidden.

### `TC-MHS-JUD-003` — Halaman pengajuan judul menampilkan master data tahun akademik dan opsi dosen
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::index()` (`controllers/mahasiswa/PengajuanJudul.php`)
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; master dosen dan tahun akademik aktif tersedia.
- **Data Uji (*Test Data*):** Request `GET /mahasiswa/pengajuan-judul`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `index()` melalui controller di dalam `TestRuntime::run()`.
  2. Periksa HTTP `200` dan konten HTML output.
- **Hasil yang Diharapkan (*Expected Result*):** Halaman form/status merender opsi dosen pembimbing, tahun akademik aktif, dan informasi pengajuan.

### `TC-MHS-JUD-004` — Validasi `store()` menolak jika `judul` atau `abstrak` kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store()`, `PengajuanJudul::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa` yang belum mengajukan judul.
- **Data Uji (*Test Data*):** `$_POST = ['judul' => '', 'abstrak' => '', 'tahun_akademik_id' => $tahunId]`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan judul dan abstrak kosong.
  2. Periksa flash `errors`.
- **Hasil yang Diharapkan (*Expected Result*):** Redirect kembali dengan error validasi field wajib.

### `TC-MHS-JUD-005` — Validasi `store()` menolak jika jumlah dosen pembimbing bukan tepat 3 dosen
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store()`, `PengajuanJudul::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`.
- **Data Uji (*Test Data*):** `dosen_pembimbing = [$dosen1Id, $dosen2Id]` (hanya 2 pilihan, bukan 3).
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan 2 opsi dosen prioritas.
- **Hasil yang Diharapkan (*Expected Result*):** Ditolak dengan pesan jumlah dosen pembimbing wajib tepat 3 opsi prioritas.

### `TC-MHS-JUD-006` — Validasi `store()` menolak jika ada dosen pembimbing yang dipilih duplikat
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store()`, `PengajuanJudul::validate()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`.
- **Data Uji (*Test Data*):** `dosen_pembimbing = [$dosen1Id, $dosen1Id, $dosen2Id]`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan dosen prioritas 1 dan 2 bernilai sama.
- **Hasil yang Diharapkan (*Expected Result*):** Ditolak dengan pesan dosen pembimbing tidak boleh duplikat.

### `TC-MHS-JUD-007` — Mahasiswa berhasil menyimpan pengajuan judul mandiri ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPengajuanJudulModel::create()`, `PengajuanJudul::store()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; 3 UUID dosen berbeda dan `tahun_akademik_id` aktif tersedia.
- **Data Uji (*Test Data*):** Payload lengkap dengan `judul`, `abstrak`, `sumber_referensi`, `tahun_akademik_id`, dan 3 `dosen_pembimbing` unik.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `store()` dengan payload valid.
  2. Periksa baris baru di tabel `tugas_akhir`, `pembimbing_diajukan` (prioritas 1..3), dan `log_tugas_akhir`.
- **Hasil yang Diharapkan (*Expected Result*):** Seluruh record tersimpan dalam transaksi atomik dan redirect ke `/mahasiswa/pengajuan-judul` dengan flash `success`.

### `TC-MHS-JUD-008` — Mahasiswa yang sudah pernah mengajukan judul ditolak mengajukan kembali
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store()`, `MahasiswaPengajuanJudulModel::hasSubmitted()`
- **Prasyarat (*Preconditions*):** Mahasiswa sudah memiliki record `tugas_akhir` aktif.
- **Data Uji (*Test Data*):** Payload pengajuan judul kedua dari mahasiswa yang sama.
- **Langkah Pengujian (*Test Steps*):**
  1. Verifikasi `hasSubmitted($mhsId)` bernilai `true`.
  2. Panggil `store()` untuk kedua kalinya.
- **Hasil yang Diharapkan (*Expected Result*):** Menolak pengajuan kedua dengan flash pesan bahwa pengajuan hanya dapat dikirim satu kali.

### `TC-MHS-JUD-009` — Mengambil detail submission mahasiswa yang tersimpan
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaPengajuanJudulModel::getSubmissionForMahasiswa()`
- **Prasyarat (*Preconditions*):** Mahasiswa sudah memiliki submission `tugas_akhir`.
- **Data Uji (*Test Data*):** `$mahasiswaId`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new MahasiswaPengajuanJudulModel())->getSubmissionForMahasiswa($mhsId)`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail pengajuan judul lengkap beserta daftar dosen pembimbing yang diajukan.

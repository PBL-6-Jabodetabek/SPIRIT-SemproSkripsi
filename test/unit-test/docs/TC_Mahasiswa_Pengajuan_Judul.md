# Spesifikasi Test Case: Mahasiswa Pengajuan Judul

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Pengajuan Judul Mahasiswa (`controllers/mahasiswa/PengajuanJudul.php`, `models/MahasiswaPengajuanJudulModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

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
- **Komponen Target:** `PengajuanJudul::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-JUD-002` — Akses modul Pengajuan Judul oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-MHS-JUD-003` — Halaman pengajuan judul menampilkan master data tahun akademik dan opsi dosen
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::index()`
- **Hasil yang Diharapkan (*Expected Result*):** Form merender daftar dosen pembimbing, tahun akademik aktif, dan opsi topik.

### `TC-MHS-JUD-004` — Validasi store() menolak jika judul atau abstrak kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store(), PengajuanJudul::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Redirect kembali dengan error validasi field wajib.

### `TC-MHS-JUD-005` — Validasi store() menolak jika jumlah dosen pembimbing bukan tepat 3 dosen
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store(), PengajuanJudul::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Ditolak dengan pesan jumlah dosen pembimbing wajib tepat 3 opsi prioritas.

### `TC-MHS-JUD-006` — Validasi store() menolak jika ada dosen pembimbing yang dipilih duplikat
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store(), PengajuanJudul::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Ditolak dengan pesan dosen pembimbing tidak boleh duplikat.

### `TC-MHS-JUD-007` — Mahasiswa berhasil menyimpan pengajuan judul mandiri ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPengajuanJudulModel::create()`
- **Hasil yang Diharapkan (*Expected Result*):** Record `tugas_akhir`, `pembimbing_diajukan` (prioritas 1-3), dan `log_tugas_akhir` tersimpan secara atomik.

### `TC-MHS-JUD-008` — Mahasiswa yang sudah pernah mengajukan judul ditolak mengajukan kembali
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store(), MahasiswaPengajuanJudulModel::hasSubmitted()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak pengajuan kedua dan menampilkan flash message bahwa pengajuan hanya dapat dikirim satu kali.

### `TC-MHS-JUD-009` — Mengambil detail submission mahasiswa yang tersimpan
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaPengajuanJudulModel::getSubmissionForMahasiswa()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail pengajuan judul beserta nama dosen pembimbing yang diajukan.


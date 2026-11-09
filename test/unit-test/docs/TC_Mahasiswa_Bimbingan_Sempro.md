# Spesifikasi Test Case: Mahasiswa Bimbingan Sempro

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Bimbingan Sempro Mahasiswa (`controllers/mahasiswa/BimbinganSempro.php`, `models/MahasiswaBimbinganModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **9** | 2 | 5 | 1 | 1 | 6 | 3 |

---

## Daftar Skenario Pengujian

### `TC-MHS-BIM-SMP-001` — Akses modul Bimbingan Sempro tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-BIM-SMP-002` — Akses modul Bimbingan Sempro oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-MHS-BIM-SMP-003` — Mahasiswa mengambil data tugas akhir aktif & riwayat bimbingan sempro
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::index(), MahasiswaBimbinganModel::getActiveTugasAkhir()`
- **Hasil yang Diharapkan (*Expected Result*):** View menerima data tugas akhir aktif serta daftar bimbingan bertipe `'sempro'`.

### `TC-MHS-BIM-SMP-004` — Perhitungan nomor tahapan bimbingan sempro bertambah secara otomatis
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::getNextTahapan()`
- **Hasil yang Diharapkan (*Expected Result*):** Jika belum ada bimbingan, mengembalikan 1; jika sudah ada bimbingan ke-1, mengembalikan 2.

### `TC-MHS-BIM-SMP-005` — Mahasiswa membuat catatan bimbingan sempro baru berstatus pending
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::store(), MahasiswaBimbinganModel::create()`
- **Hasil yang Diharapkan (*Expected Result*):** Record bimbingan sempro tersimpan dengan status `'pending'` dan file upload dihapus sesuai pembaruan proses bisnis tanpa lampiran file.

### `TC-MHS-BIM-SMP-006` — Validasi store() menolak jika tanggal_bimbingan atau topik_bimbingan kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSempro::store(), BimbinganSempro::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Validasi gagal dan dialihkan kembali dengan pesan error input wajib.

### `TC-MHS-BIM-SMP-007` — Mahasiswa memperbarui catatan bimbingan sempro (status ditolak kembali pending)
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSempro::update(), MahasiswaBimbinganModel::update()`
- **Hasil yang Diharapkan (*Expected Result*):** Catatan bimbingan diperbarui dan status otomatis di-reset ke `'pending'`.

### `TC-MHS-BIM-SMP-008` — canModify() menolak pengubahan atau penghapusan bimbingan sempro yang sudah diterima
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::canModify()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `false` jika status bimbingan adalah `'diterima'`.

### `TC-MHS-BIM-SMP-009` — Mahasiswa soft delete bimbingan sempro yang masih pending
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSempro::delete(), MahasiswaBimbinganModel::delete()`
- **Hasil yang Diharapkan (*Expected Result*):** Record bimbingan di-soft delete (`deleted_at` terisi) dan redirect ke `/mahasiswa/sempro/bimbingan`.


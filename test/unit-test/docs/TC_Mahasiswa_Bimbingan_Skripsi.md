# Spesifikasi Test Case: Mahasiswa Bimbingan Skripsi

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Bimbingan Skripsi Mahasiswa (`controllers/mahasiswa/BimbinganSkripsi.php`, `models/MahasiswaBimbinganModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **9** | 2 | 5 | 1 | 1 | 6 | 3 |

---

## Daftar Skenario Pengujian

### `TC-MHS-BIM-SKR-001` — Akses modul Bimbingan Skripsi tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-MHS-BIM-SKR-002` — Akses modul Bimbingan Skripsi oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-MHS-BIM-SKR-003` — Mahasiswa mengambil data tugas akhir & riwayat bimbingan skripsi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::index(), MahasiswaBimbinganModel::getActiveTugasAkhir()`
- **Hasil yang Diharapkan (*Expected Result*):** View menerima data tugas akhir aktif serta daftar bimbingan bertipe `'skripsi'`.

### `TC-MHS-BIM-SKR-004` — Perhitungan nomor tahapan bimbingan skripsi bertambah secara otomatis
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::getNextTahapan()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan nomor tahapan berikutnya sesuai jumlah bimbingan skripsi yang ada.

### `TC-MHS-BIM-SKR-005` — Mahasiswa membuat catatan bimbingan skripsi baru berstatus pending
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::store(), MahasiswaBimbinganModel::create()`
- **Hasil yang Diharapkan (*Expected Result*):** Record bimbingan skripsi tersimpan dengan tipe `'skripsi'` dan status `'pending'`.

### `TC-MHS-BIM-SKR-006` — Validasi store() menolak jika tanggal_bimbingan atau topik_bimbingan kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `BimbinganSkripsi::store(), BimbinganSkripsi::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan jika data tanggal atau topik kosong.

### `TC-MHS-BIM-SKR-007` — Mahasiswa memperbarui catatan bimbingan skripsi
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSkripsi::update(), MahasiswaBimbinganModel::update()`
- **Hasil yang Diharapkan (*Expected Result*):** Catatan bimbingan diperbarui dan status otomatis di-reset ke `'pending'`.

### `TC-MHS-BIM-SKR-008` — canModify() menolak pengubahan catatan bimbingan skripsi yang berstatus diterima
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaBimbinganModel::canModify()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `false` jika status bimbingan skripsi adalah `'diterima'`.

### `TC-MHS-BIM-SKR-009` — Mahasiswa soft delete bimbingan skripsi yang masih pending
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `BimbinganSkripsi::delete(), MahasiswaBimbinganModel::delete()`
- **Hasil yang Diharapkan (*Expected Result*):** Record bimbingan di-soft delete dan dialihkan ke `/mahasiswa/skripsi/bimbingan`.


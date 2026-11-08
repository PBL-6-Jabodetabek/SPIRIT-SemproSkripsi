# Spesifikasi Test Case: Dosen Topik Dosen

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Pengelolaan Topik Dosen (`controllers/dosen/Topik.php`, `models/DosenTopikModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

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
- **Komponen Target:** `Topik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-DSN-TPK-002` — Akses modul Dosen Topik Dosen oleh role non-dosen ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-DSN-TPK-003` — Mengambil daftar topik aktif milik dosen yang sedang login
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::index(), DosenTopikModel::getByDosen()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array topik skripsi milik dosen yang bersangkutan.

### `TC-DSN-TPK-004` — Mengambil detail topik berdasarkan ID valid milik dosen
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::edit(), DosenTopikModel::getByIdAndDosen()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data topik yang cocok dengan ID topik dan ID dosen.

### `TC-DSN-TPK-005` — Mengambil detail topik dengan UUID tidak valid menghasilkan null / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::edit(), DosenTopikModel::getByIdAndDosen()`
- **Hasil yang Diharapkan (*Expected Result*):** Sistem menangani UUID invalid dengan melempar HTTP 404 / redirect aman.

### `TC-DSN-TPK-006` — Dosen berhasil menambahkan topik baru ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::store(), DosenTopikModel::create()`
- **Hasil yang Diharapkan (*Expected Result*):** Topik skripsi baru tersimpan dengan status aktif dan dialihkan ke `/dosen/topik`.

### `TC-DSN-TPK-007` — Validasi store() menolak jika field wajib kosong (judul, uraian, kuota)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::store(), Topik::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Validasi menolak input form yang tidak lengkap.

### `TC-DSN-TPK-008` — Validasi menolak jika kuota_max lebih kecil dari kuota_min
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Ditolak dengan pesan `'Kuota maksimum tidak boleh lebih kecil dari kuota minimum.'`.

### `TC-DSN-TPK-009` — Dosen memperbarui data topik miliknya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Topik::update(), DosenTopikModel::update()`
- **Hasil yang Diharapkan (*Expected Result*):** Informasi judul, deskripsi, kuota, atau status topik berhasil diperbarui di database.

### `TC-DSN-TPK-010` — Dosen menghapus (soft delete) topik yang belum digunakan
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Topik::delete(), DosenTopikModel::delete()`
- **Hasil yang Diharapkan (*Expected Result*):** Topik berhasil di-soft delete (`deleted_at` terisi).


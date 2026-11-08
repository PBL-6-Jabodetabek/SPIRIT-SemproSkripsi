# Spesifikasi Test Case: Admin Pengajuan Judul

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Pengelolaan Pengajuan Judul oleh Admin (`controllers/admin/PengajuanJudul.php`, `models/AdminPengajuanJudulModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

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
- **Komponen Target:** `PengajuanJudul::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-JUD-002` — Akses modul Admin Pengajuan Judul oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-ADM-JUD-003` — Mengambil total count dan daftar paginasi pengajuan judul
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::index(), AdminPengajuanJudulModel::paginate()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar seluruh pengajuan judul tugas akhir mahasiswa beserta pagination.

### `TC-ADM-JUD-004` — Mengambil detail pengajuan judul lengkap berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanJudul::detail(), AdminPengajuanJudulModel::getById()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data pengajuan judul, mahasiswa terkait, prodi, dan status pembimbing.

### `TC-ADM-JUD-005` — Mengambil detail pengajuan judul dengan UUID tidak valid menghasilkan null / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanJudul::detail(), AdminPengajuanJudulModel::getById()`
- **Hasil yang Diharapkan (*Expected Result*):** Sistem melempar HTTP 404 jika ID submission tidak ditemukan di database.

### `TC-ADM-JUD-006` — Admin menambahkan pengajuan judul baru ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store(), AdminPengajuanJudulModel::create()`
- **Hasil yang Diharapkan (*Expected Result*):** Record `tugas_akhir` baru tersimpan dengan atribut lengkap dan redirect sukses.

### `TC-ADM-JUD-007` — Validasi store() menolak jika field wajib kosong (mahasiswa, judul, tipe, tahun akademik)
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::store(), PengajuanJudul::validate()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan jika data formulir wajib belum diisi lengkap.

### `TC-ADM-JUD-008` — Admin memperbarui data pengajuan judul
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PengajuanJudul::update(), AdminPengajuanJudulModel::update()`
- **Hasil yang Diharapkan (*Expected Result*):** Memperbarui judul, abstrak, atau status pengajuan judul di tabel `tugas_akhir`.

### `TC-ADM-JUD-009` — Admin melakukan soft delete pengajuan judul
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PengajuanJudul::delete(), AdminPengajuanJudulModel::delete()`
- **Hasil yang Diharapkan (*Expected Result*):** Record pengajuan judul di-soft delete (`deleted_at` terisi).


# Spesifikasi Test Case: Admin Lokasi Sidang (Master Ruangan & Lokasi Ujian)

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Admin Lokasi Sidang (`controllers/admin/Lokasi.php`, `models/AdminLokasiModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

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
- **Komponen Target:** `Lokasi::__construct() [controllers/admin/Lokasi.php#L17-L21]`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna tanpa sesi diarahkan ke `/login` dengan flash error login.

### `TC-ADM-LOK-002` — Akses modul Admin Lokasi oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Lokasi::__construct() [controllers/admin/Lokasi.php#L23-L27]`
- **Hasil yang Diharapkan (*Expected Result*):** Akses oleh pengguna ber-role `dosen` atau `mahasiswa` menghasilkan status HTTP 403 Forbidden.

### `TC-ADM-LOK-003` — Mengambil daftar lokasi aktif dengan paginasi dan perhitungan total data
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::countAll(), AdminLokasiModel::getPaginated() [models/AdminLokasiModel.php#L70-L109]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan total count >= 3 dan paginasi data lokasi aktif dengan field gedung, ruangan, jenis_pelaksanaan, tipe, dan keterangan.

### `TC-ADM-LOK-004` — Pencarian lokasi berdasarkan nama gedung, ruangan, jenis, atau link
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminLokasiModel::getAll() [models/AdminLokasiModel.php#L43-L65]`
- **Hasil yang Diharapkan (*Expected Result*):** Pencarian dengan kata kunci `Direktorat` atau `daring` menyaring record yang cocok tanpa error SQL.

### `TC-ADM-LOK-005` — Mengambil detail lokasi lengkap berdasarkan ID integer valid
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::getById() [models/AdminLokasiModel.php#L114-L140]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan record lokasi aktif lengkap dengan pemetaan tipe Daring/Luring.

### `TC-ADM-LOK-006` — Mengambil detail lokasi dengan ID <= 0 atau tidak ditemukan menghasilkan null / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminLokasiModel::getById(), Lokasi::detail() [controllers/admin/Lokasi.php#L151-L165]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `null` pada model dan mengirim HTTP status 404 jika ID tidak ditemukan.

### `TC-ADM-LOK-007` — Admin berhasil menambahkan lokasi baru luring dan daring (link valid)
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::create(), Lokasi::store() [controllers/admin/Lokasi.php#L202-L226]`
- **Hasil yang Diharapkan (*Expected Result*):** Lokasi baru tersimpan ke database, dicatat pada jejak audit (`audit_trail`), dan diarahkan ke `/admin/lokasi` dengan pesan sukses.

### `TC-ADM-LOK-008` — Validasi store() menolak jika gedung, ruangan, atau jenis pelaksanaan kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Lokasi::store() [controllers/admin/Lokasi.php#L70-L89]`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan, menyimpan pesan error ke session flash, dan redirect ke `/admin/lokasi/create`.

### `TC-ADM-LOK-009` — Validasi store() menolak jika gedung atau ruangan > 50 karakter
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `Lokasi::store() [controllers/admin/Lokasi.php#L73-L82]`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan jika input string melebihi batas kolom database (VARCHAR 50).

### `TC-ADM-LOK-010` — Validasi store() menolak jenis daring tanpa link atau link invalid
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Lokasi::store() [controllers/admin/Lokasi.php#L90-L97]`
- **Hasil yang Diharapkan (*Expected Result*):** Jenis `daring` mewajibkan URL rapat online yang valid (misal format https://meet.google.com/xyz).

### `TC-ADM-LOK-011` — Validasi store() menolak duplikasi kombinasi gedung dan ruangan yang sudah aktif
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::isDuplicate(), Lokasi::store() [models/AdminLokasiModel.php#L145-L165]`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak input jika kombinasi gedung dan ruangan sudah terdaftar pada database aktif.

### `TC-ADM-LOK-012` — Admin memperbarui data lokasi yang sudah ada
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::update(), Lokasi::update() [controllers/admin/Lokasi.php#L266-L304]`
- **Hasil yang Diharapkan (*Expected Result*):** Memperbarui data lokasi dan mencatat perubahan ke audit trail.

### `TC-ADM-LOK-013` — Admin menghapus (soft delete) lokasi yang tidak digunakan dalam jadwal
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminLokasiModel::delete(), Lokasi::delete() [controllers/admin/Lokasi.php#L309-L341]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengisi timestamp `deleted_at = CURRENT_TIMESTAMP` dan mengembalikan respon sukses.

### `TC-ADM-LOK-014` — Admin delete() menolak penghapusan lokasi jika sedang direferensikan dalam jadwal sidang
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminLokasiModel::isReferenced(), Lokasi::delete() [models/AdminLokasiModel.php#L313-L326]`
- **Hasil yang Diharapkan (*Expected Result*):** Mencegah penghapusan lokasi jika sedang digunakan pada tabel `jadwal` dengan pesan peringatan yang informatif.

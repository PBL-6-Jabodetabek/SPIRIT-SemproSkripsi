# Spesifikasi Test Case: Admin Rubrik Penilaian CRUD & Komponen

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Admin Rubrik Penilaian (`controllers/admin/Rubrik.php`, `models/RubrikModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **14** | 2 | 7 | 2 | 3 | 8 | 6 |

---

## Daftar Skenario Pengujian

### `TC-ADM-RBK-001` — Akses modul Admin Rubrik tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-RBK-002` — Akses modul Admin Rubrik oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-ADM-RBK-003` — Mengambil daftar rubrik aktif beserta total komponen dan tahun akademik
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `RubrikModel::getAll()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array rubrik aktif dengan join ke tabel tahun akademik dan aggregasi komponen.

### `TC-ADM-RBK-004` — Pencarian rubrik berdasarkan keyword nama atau tipe
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `RubrikModel::getAll($search)`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan rubrik yang sesuai dengan kata kunci pencarian.

### `TC-ADM-RBK-005` — Mengambil detail rubrik berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `RubrikModel::getById()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan detail rubrik dan daftar komponen terkait.

### `TC-ADM-RBK-006` — Detail rubrik dengan UUID tidak valid memicu 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Rubrik::detail()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan respons HTTP 404 Not Found.

### `TC-ADM-RBK-007` — Menambahkan rubrik penilaian baru ke database
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::create()`
- **Hasil yang Diharapkan (*Expected Result*):** Record rubrik tersimpan dan mengembalikan UUID valid.

### `TC-ADM-RBK-008` — Validasi store() menolak jika field nama kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Rubrik::store()`
- **Hasil yang Diharapkan (*Expected Result*):** Redirect kembali ke form create dengan flash error.

### `TC-ADM-RBK-009` — Validasi store() menolak jika tipe rubrik bukan sempro atau skripsi
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `Rubrik::store()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak tipe yang tidak terdaftar dalam whitelist tipe penilaian.

### `TC-ADM-RBK-010` — Memperbarui data rubrik penilaian
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::update()`
- **Hasil yang Diharapkan (*Expected Result*):** Nilai `nama`, `tipe`, dan `tahun_akademik_id` berhasil diperbarui.

### `TC-ADM-RBK-011` — Soft delete rubrik beserta komponen aktifnya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::delete()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengisi `deleted_at` pada rubrik dan komponennya sehingga tidak muncul pada query aktif.

### `TC-ADM-RBK-012` — Menambahkan komponen penilaian dan auto-rebalance pada rubrik sempro
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::rebalanceSemproWeights(), RubrikModel::addComponent()`
- **Hasil yang Diharapkan (*Expected Result*):** Komponen tersimpan dan bobot terbagi rata (auto-rebalance) hingga total 100%.

### `TC-ADM-RBK-013` — Menolak penambahan komponen pada rubrik skripsi jika total bobot melebihi 100%
- **Kategori:** Boundary
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::addComponent()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `false` jika bobot kumulatif melebihi batas 100.00%.

### `TC-ADM-RBK-014` — Memperbarui dan menghapus komponen penilaian
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `RubrikModel::updateComponent(), RubrikModel::deleteComponent()`
- **Hasil yang Diharapkan (*Expected Result*):** Komponen berhasil diupdate dan di-soft delete secara akurat.


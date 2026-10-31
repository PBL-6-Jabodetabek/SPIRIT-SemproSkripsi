# Spesifikasi Test Case: Admin Topik Dosen (Master Topik Skripsi / Riset Dosen)

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Admin Topik Dosen (`controllers/admin/AdminTopikDosen.php`, `models/TopikDosenModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **5** | 2 | 2 | 1 | 3 | 2 |

---

## Daftar Skenario Pengujian

### `TC-ADM-TPK-001` — Akses modul Admin Topik Dosen tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminTopikDosen::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-TPK-002` — Akses modul Admin Topik Dosen oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminTopikDosen::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-ADM-TPK-003` — Validasi field wajib pada penambahan topik dosen
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminTopikDosen::store()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan jika judul, dosen pembimbing, atau tahun akademik kosong.

### `TC-ADM-TPK-004` — Mengambil detail topik berdasarkan UUID tidak valid menghasilkan null / 404
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TopikDosenModel::getById(), AdminTopikDosen::detail()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `null` dan memicu respons 404.

### `TC-ADM-TPK-005` — Mengambil daftar master dosen dan tahun akademik untuk dropdown
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TopikDosenModel::getAllDosen(), TopikDosenModel::getAllTahunAkademik()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array daftar dosen dan tahun akademik yang valid.


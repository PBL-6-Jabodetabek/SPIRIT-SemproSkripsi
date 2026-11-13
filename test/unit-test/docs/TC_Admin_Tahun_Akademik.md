# Spesifikasi Test Case: Admin Tahun Akademik (Master Periode Akademik & Semester Aktif)

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Admin Tahun Akademik (`controllers/admin/TahunAkademik.php`, `models/TahunAkademikModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **6** | 2 | 2 | 1 | 1 | 3 | 3 |

---

## Daftar Skenario Pengujian

### `TC-ADM-TAK-001` — Akses modul Admin Tahun Akademik tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-TAK-002` — Akses modul Admin Tahun Akademik oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademik::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP 403 Forbidden.

### `TC-ADM-TAK-003` — Validasi format tahun dan semester pada form tambah
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `TahunAkademik::store()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan jika tahun bukan angka 4 digit atau semester bukan Ganjil/Genap.

### `TC-ADM-TAK-004` — Menolak penambahan tahun akademik duplikat
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `TahunAkademikModel::isDuplicate()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `true` ketika tahun dan semester yang sama sudah ada di database.

### `TC-ADM-TAK-005` — Mengambil detail tahun akademik berdasarkan UUID
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TahunAkademikModel::getById()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data tahun akademik atau null jika tidak ditemukan.

### `TC-ADM-TAK-006` — Detail tahun akademik dengan UUID tidak valid memicu 404
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `TahunAkademik::detail()`
- **Hasil yang Diharapkan (*Expected Result*):** Respons HTTP 404 Not Found.


# Spesifikasi Test Case: Jejak Audit (Audit Trail & Activity Logging)

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Jejak Audit (`controllers/admin/AuditTrail.php`, `models/AuditTrailModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Keamanan | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **6** | 2 | 2 | 1 | 1 | 3 | 3 |

---

## Daftar Skenario Pengujian

### `TC-ADM-ADT-001` — Akses modul Jejak Audit tanpa login ditolak dan diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrail::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-ADT-002` — Akses modul Jejak Audit oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrail::__construct()`
- **Hasil yang Diharapkan (*Expected Result*):** HTTP status 403 Forbidden.

### `TC-ADM-ADT-003` — Pencatatan log aktivitas sistem (INSERT, UPDATE, DELETE)
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrailModel::log()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan UUID log baru yang tersimpan secara valid.

### `TC-ADM-ADT-004` — Penyensoran data sensitif (password, password_hash) pada payload log
- **Kategori:** Keamanan / Security
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AuditTrailModel::sanitizeData()` (melalui `AuditTrailModel::log()`)
- **Hasil yang Diharapkan (*Expected Result*):** Field sensitif seperti `password` dan `password_hash` diganti menjadi string `'********'`.

### `TC-ADM-ADT-005` — Normalisasi nilai aksi tidak valid menjadi UPDATE
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AuditTrailModel::log()`
- **Hasil yang Diharapkan (*Expected Result*):** Aksi selain INSERT/UPDATE/DELETE dinormalisasi otomatis menjadi `'UPDATE'`.

### `TC-ADM-ADT-006` — Detail jejak audit dengan ID tidak valid mengembalikan null / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AuditTrailModel::getById(), AuditTrail::detail()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `null` dan controller memicu respons 404.


# Spesifikasi Test Case: Admin Mahasiswa CRUD (Master Data Akun & Profil Mahasiswa)

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Admin Mahasiswa (`controllers/admin/Mahasiswa.php`, `models/MahasiswaModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Boundary | Prioritas P0 | Prioritas P1 | Prioritas P2 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **14** | 2 | 6 | 4 | 2 | 7 | 6 | 1 |

---

## Daftar Skenario Pengujian

### `TC-ADM-MHS-001` — Akses modul Admin Mahasiswa tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::__construct()`
- **Prasyarat (*Preconditions*):** Belum melakukan login (`Auth::check() === false`).
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-ADM-MHS-002` — Akses modul Admin Mahasiswa oleh non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::__construct()`
- **Prasyarat (*Preconditions*):** Login dengan role `dosen` atau `mahasiswa`.
- **Hasil yang Diharapkan (*Expected Result*):** Menghasilkan HTTP status code 403 Forbidden.

### `TC-ADM-MHS-003` — Mengambil daftar mahasiswa dengan pagination dan perhitungan total data
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getPaginated()`, `MahasiswaModel::countAll()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data mahasiswa aktif dan jumlah total data yang valid.

### `TC-ADM-MHS-004` — Pencarian mahasiswa berdasarkan keyword
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getAll()`
- **Data Uji (*Test Data*):** Keyword nama `'Ahmad'`, NIM `'2207411001'`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan record mahasiswa yang sesuai keyword.

### `TC-ADM-MHS-005` — Mengambil detail mahasiswa berdasarkan UUID valid
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getById()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan array asosiatif lengkap profil mahasiswa dan akun `users`.

### `TC-ADM-MHS-006` — Mengambil detail mahasiswa dengan UUID tidak valid menghasilkan null / 404
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `MahasiswaModel::getById()`
- **Data Uji (*Test Data*):** UUID fiktif.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `null` dan controller memicu 404.

### `TC-ADM-MHS-007` — Menambahkan akun mahasiswa baru secara atomik
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::store()`, `MahasiswaModel::create()`
- **Hasil yang Diharapkan (*Expected Result*):** Akun user dan baris mahasiswa terbuat secara bersamaan (atomik) dan redirect ke `/admin/mahasiswa`.

### `TC-ADM-MHS-008` — Gagal menambah mahasiswa jika field wajib kosong
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::store()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan dan menyimpan error flash messages.

### `TC-ADM-MHS-009` — Gagal menambah mahasiswa jika password kurang dari 8 karakter
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `Mahasiswa::store()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan dengan pesan `'Password minimal terdiri dari 8 karakter.'`.

### `TC-ADM-MHS-010` — Gagal menambah mahasiswa jika NIM atau Email sudah terdaftar
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaModel::isNimExists()`, `MahasiswaModel::isEmailExists()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak simpan dengan error keunikan NIM/Email.

### `TC-ADM-MHS-011` — Memperbarui data mahasiswa tanpa mengubah password
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::update()`, `MahasiswaModel::update()`
- **Hasil yang Diharapkan (*Expected Result*):** Data profil mahasiswa terupdate, password lama tetap dipertahankan.

### `TC-ADM-MHS-012` — Memperbarui data mahasiswa sekaligus mengganti password baru & status aktif
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `Mahasiswa::update()`
- **Hasil yang Diharapkan (*Expected Result*):** Profil dan password baru terupdate.

### `TC-ADM-MHS-013` — Gagal memperbarui jika NIM atau Email bentrok dengan mahasiswa lain
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaModel::isNimExists()`, `MahasiswaModel::isEmailExists()`
- **Hasil yang Diharapkan (*Expected Result*):** Menolak update dan mengembalikan flash error bentrok.

### `TC-ADM-MHS-014` — Soft delete akun mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `Mahasiswa::delete()`, `MahasiswaModel::delete()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengisi `deleted_at` pada mahasiswa dan users, serta menonaktifkan `is_active`.

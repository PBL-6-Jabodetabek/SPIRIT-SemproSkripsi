# Spesifikasi Test Case: Penjadwalan Sidang & Seminar (Admin, Dosen, Mahasiswa)

Dokumen ini mendefinisikan skenario pengujian komprehensif untuk modul **Penjadwalan Sidang & Seminar (`controllers/admin/Penjadwalan.php`, `controllers/dosen/Penjadwalan.php`, `controllers/mahasiswa/Penjadwalan.php`, `models/*PenjadwalanModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **14** | 6 | 7 | 1 | 12 | 2 |

---

## Daftar Skenario Pengujian

### A. Admin Penjadwalan (`TC-ADM-JDW`)

#### `TC-ADM-JDW-001` — Akses modul Admin Penjadwalan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalan::__construct() [controllers/admin/Penjadwalan.php#L20-L24]`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

#### `TC-ADM-JDW-002` — Akses modul Admin Penjadwalan oleh role non-admin ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalan::__construct() [controllers/admin/Penjadwalan.php#L26-L30]`
- **Hasil yang Diharapkan (*Expected Result*):** Dosen dan mahasiswa ditolak dengan HTTP 403 Forbidden.

#### `TC-ADM-JDW-003` — Mengambil dropdown options: Tahun Akademik aktif, Master Lokasi, Dosen Penguji, dan Mahasiswa
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalanModel::getActiveTahunAkademik(), getLokasiOptions(), getDosenOptions(), getStudentOptions()`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data master yang valid untuk mengisi formulir penjadwalan.

#### `TC-ADM-JDW-004` — Mengambil seluruh jadwal aktif (getAll) beserta data mahasiswa, tugas akhir, dan lokasi
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminPenjadwalanModel::getAll() [models/AdminPenjadwalanModel.php#L57-L118]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan relasi jadwal lengkap tanpa soft delete.

#### `TC-ADM-JDW-005` — Pencarian jadwal berdasarkan keyword judul atau nama mahasiswa
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminPenjadwalanModel::getAll()`
- **Hasil yang Diharapkan (*Expected Result*):** Menyaring daftar jadwal sesuai kata kunci pencarian.

#### `TC-ADM-JDW-006` — Mengambil detail jadwal dengan ID non-UUID menghasilkan null / false
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminPenjadwalanModel::getById() [models/AdminPenjadwalanModel.php#L123-L127]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan `null` jika ID bukan format UUID v4 yang valid.

---

### B. Dosen Penjadwalan (`TC-DSN-JDW`)

#### `TC-DSN-JDW-001` — Akses modul Dosen Penjadwalan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenjadwalan::__construct() [controllers/dosen/Penjadwalan.php#L15-L19]`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

#### `TC-DSN-JDW-002` — Akses modul Dosen Penjadwalan oleh role non-dosen ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenjadwalan::__construct() [controllers/dosen/Penjadwalan.php#L20-L24]`
- **Hasil yang Diharapkan (*Expected Result*):** Admin dan mahasiswa ditolak dengan HTTP 403 Forbidden.

#### `TC-DSN-JDW-003` — Dosen mengambil jadwal sidang di mana dirinya ditugaskan sebagai penguji aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenjadwalanModel::getSchedulesForExaminer() [models/DosenPenjadwalanModel.php#L24-L84]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar jadwal ujian di mana dosen tercatat di tabel `penguji`.

#### `TC-DSN-JDW-004` — DosenIdForUser() mengembalikan ID dosen yang cocok berdasarkan user_id aktif
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `DosenPenjadwalanModel::dosenIdForUser() [models/DosenPenjadwalanModel.php#L15-L22]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan UUID dosen yang terikat dengan user ID autentikasi.

---

### C. Mahasiswa Penjadwalan (`TC-MHS-JDW`)

#### `TC-MHS-JDW-001` — Akses modul Mahasiswa Penjadwalan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalan::__construct() [controllers/mahasiswa/Penjadwalan.php#L16-L20]`
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

#### `TC-MHS-JDW-002` — Akses modul Mahasiswa Penjadwalan oleh role non-mahasiswa ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalan::__construct() [controllers/mahasiswa/Penjadwalan.php#L22-L26]`
- **Hasil yang Diharapkan (*Expected Result*):** Admin dan dosen ditolak dengan HTTP 403 Forbidden.

#### `TC-MHS-JDW-003` — Mahasiswa mengambil data profil mahasiswa berdasarkan user_id aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalanModel::getMahasiswaByUserId() [models/MahasiswaPenjadwalanModel.php#L15-L29]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan data mahasiswa aktif lengkap dengan prodi dan kelas.

#### `TC-MHS-JDW-004` — Mahasiswa mengambil jadwal sidang sempro/skripsi miliknya
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaPenjadwalanModel::getSchedulesForStudent() [models/MahasiswaPenjadwalanModel.php#L35-L100]`
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan jadwal sidang terkait tugas akhir mahasiswa bersangkutan.

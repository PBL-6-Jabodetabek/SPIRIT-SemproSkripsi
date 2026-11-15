# Spesifikasi Test Case: Dosen Penjadwalan (Jadwal Menguji)

- **Modul / Kategori Scrum:** Dosen Penjadwalan (`controllers/dosen/Penjadwalan.php`, `models/DosenPenjadwalanModel.php`)
- **Group Key (CLI Runner):** `dosen-penjadwalan`
- **File Script Otomatis:** `test/unit-test/case/DosenPenjadwalanTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **4** | 2 | 2 | 0 | 3 | 1 |

---

## Daftar Skenario Pengujian

### `TC-DSN-JDW-001` — Akses modul Dosen Penjadwalan tanpa login diarahkan ke `/login`
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenjadwalan::__construct()` (`controllers/dosen/Penjadwalan.php#L15-L19`)
- **Prasyarat (*Preconditions*):** Session autentikasi kosong (`Auth::check() === false`).
- **Data Uji (*Test Data*):** Instansiasi controller tanpa login.
- **Langkah Pengujian (*Test Steps*):**
  1. Reset state melalui `BackendTestCase::resetState()`.
  2. Instansiasi controller Dosen Penjadwalan dalam `TestRuntime::run()`.
- **Hasil yang Diharapkan (*Expected Result*):** Pengguna diarahkan ke `/login`.

### `TC-DSN-JDW-002` — Akses modul Dosen Penjadwalan oleh role non-dosen ditolak dengan HTTP 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenjadwalan::__construct()` (`controllers/dosen/Penjadwalan.php#L20-L24`)
- **Prasyarat (*Preconditions*):** Login sebagai `admin` atau `mahasiswa`.
- **Data Uji (*Test Data*):** Akun `admin` dan `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Login sebagai `admin`, instansiasi controller.
  2. Login sebagai `mahasiswa`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Admin dan mahasiswa ditolak dengan HTTP `403` Forbidden.

### `TC-DSN-JDW-003` — Dosen mengambil jadwal sidang di mana dirinya ditugaskan sebagai penguji aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenPenjadwalanModel::getSchedulesForExaminer()` (`models/DosenPenjadwalanModel.php#L24-L84`)
- **Prasyarat (*Preconditions*):** Dosen login tercatat di tabel `penguji` untuk minimal 1 `jadwal` aktif.
- **Data Uji (*Test Data*):** `$dosenId` yang terhubung pada tabel `penguji`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `(new DosenPenjadwalanModel())->getSchedulesForExaminer($dosenId)`.
  2. Verifikasi jadwal dosen lain yang tidak menguji tidak ikut terambil.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan daftar jadwal ujian di mana dosen tercatat sebagai penguji aktif.

### `TC-DSN-JDW-004` — `dosenIdForUser()` mengembalikan ID dosen yang cocok berdasarkan `user_id` aktif
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `DosenPenjadwalanModel::dosenIdForUser()` (`models/DosenPenjadwalanModel.php#L15-L22`)
- **Prasyarat (*Preconditions*):** Akun user role `dosen` terhubung dengan record aktif pada tabel `dosen`.
- **Data Uji (*Test Data*):** `$userId` milik dosen seeder dan UUID acak tidak terdaftar.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `dosenIdForUser($userId)` untuk user valid.
  2. Panggil `dosenIdForUser('invalid-user-id')`.
- **Hasil yang Diharapkan (*Expected Result*):** Mengembalikan UUID `dosen.id` yang cocok untuk user valid dan `null` untuk ID tidak valid.

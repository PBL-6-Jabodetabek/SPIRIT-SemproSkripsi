# Spesifikasi Test Case: Revisi Sempro (Mahasiswa, Dosen, Admin)

- **Modul / Kategori Scrum:** Revisi Seminar Proposal (`controllers/{mahasiswa,dosen,admin}/RevisiSempro.php`, `models/{Mahasiswa,Dosen,Admin}RevisiSemproModel.php`)
- **Group Key (CLI Runner):** `revisi-sempro`
- **File Script Otomatis:** `test/unit-test/case/RevisiSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Keamanan | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **8** | 1 | 1 | 4 | 2 | 7 | 1 |

---

## Daftar Skenario Pengujian

### `TC-REV-SEM-001` — RBAC 3 role (Mahasiswa, Dosen, Admin) pada modul Revisi Sempro
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaRevisiSemproController`, `DosenRevisiSemproController`, `AdminRevisiSemproController`
- **Prasyarat (*Preconditions*):** Sesi tamu maupun login silang antar role (`admin`, `dosen`, `mahasiswa`).
- **Data Uji (*Test Data*):** Sesi kosong dan ketiga role pengguna.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi ketiga controller tanpa login.
  2. Login sebagai tiap role dan instansiasi dua controller milik role lain.
- **Hasil yang Diharapkan (*Expected Result*):** Tamu diarahkan ke `/login`; akses lintas role ditolak HTTP `403`.

### `TC-REV-SEM-002` — Validasi `ajukan()` Mahasiswa dan tampilan catatan penguji pada `index()`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaRevisiSemproController::index()`, `ajukan()`
- **Prasyarat (*Preconditions*):** Login sebagai `mahasiswa`; tugas akhir pada status `bimbingan_proposal` lalu `revisi_proposal`.
- **Data Uji (*Test Data*):** Status TA tidak eligible, `catatan_perubahan` kosong, tanpa unggahan file, dan unggahan `.txt` non-PDF.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `ajukan()` saat status TA masih `bimbingan_proposal`.
  2. Ubah status TA ke `revisi_proposal` dan panggil `index()`.
  3. Uji `ajukan()` dengan catatan kosong, tanpa file, dan file `.txt`.
- **Hasil yang Diharapkan (*Expected Result*):** `index()` merender catatan penguji (HTTP `200`); seluruh input invalid ditolak dengan flash error yang sesuai.

### `TC-REV-SEM-003` — Pengajuan revisi baru & pengajuan ulang (`ajukanRevisi`) mengganti draft lama
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `MahasiswaRevisiSemproModel::ajukanRevisi()`, `getRevisiSempro()`
- **Prasyarat (*Preconditions*):** Tugas akhir mahasiswa berstatus `revisi_proposal`.
- **Data Uji (*Test Data*):** Draft v1 (`rev-1.pdf`), simulasi penolakan (`catatan_dosen`), dan draft v2 (`rev-2.pdf`).
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `ajukanRevisi()` pertama -> cek return `null` dan `status_code = menunggu_review`.
  2. Setel `catatan_dosen` (status menjadi `ditolak`), lalu jalankan `ajukanRevisi()` kedua.
- **Hasil yang Diharapkan (*Expected Result*):** Pengajuan ulang mengembalikan path draft lama untuk pembersihan S3, mereset `catatan_dosen = null`, dan mengembalikan `status_code = menunggu_review`.

### `TC-REV-SEM-004` — Anti-IDOR Dosen Revisi Sempro pada `getDaftarRevisi()` & `detail()`
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenRevisiSemproController::detail()`, `DosenRevisiSemproModel::getDaftarRevisi()`, `getDetail()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen1`; terdapat revisi milik `dosen1` dan revisi milik `dosen2`.
- **Data Uji (*Test Data*):** `$rev1Id` (milik sendiri), `$rev2Id` (milik dosen lain), dan `'not-a-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `getDaftarRevisi($dosen1Id)` dan `detail($rev1Id)`.
  2. Panggil `detail($rev2Id)` dan `detail('not-a-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):** Hanya revisi milik sendiri tampil dan merender HTTP `200`; revisi dosen lain dan non-UUID diarahkan ke `/dosen/sempro/revisi` dengan flash error.

### `TC-REV-SEM-005` — Dosen `tolak()` wajib catatan perbaikan dan mempertahankan status `revisi_proposal`
- **Kategori:** Negatif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenRevisiSemproController::tolak()`, `DosenRevisiSemproModel::tolakRevisi()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen1`; terdapat pengajuan revisi berstatus menunggu.
- **Data Uji (*Test Data*):** `catatan_dosen = ''` dan `catatan_dosen = 'Tambahkan uji skalabilitas pada Bab III.'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Kirim `tolak()` dengan catatan kosong.
  2. Kirim `tolak()` dengan catatan terisi.
- **Hasil yang Diharapkan (*Expected Result*):** Catatan kosong ditolak; catatan terisi menyimpan status revisi `ditolak` + catatan dosen sementara `tugas_akhir.status` tetap `revisi_proposal`.

### `TC-REV-SEM-006` — Dosen `terima()` menyetujui revisi dan memajukan status TA ke `bimbingan_skripsi`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `DosenRevisiSemproController::terima()`, `DosenRevisiSemproModel::terimaRevisi()`
- **Prasyarat (*Preconditions*):** Login sebagai `dosen1`; revisi milik `dosen1` dan revisi milik `dosen2` tersedia.
- **Data Uji (*Test Data*):** `$rev1Id` dengan catatan persetujuan, serta `$rev2Id` untuk uji Anti-IDOR.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `terima($rev1Id)`.
  2. Panggil `terima($rev2Id)`.
- **Hasil yang Diharapkan (*Expected Result*):** Revisi milik sendiri menjadi `status = true` dan `tugas_akhir.status` berubah ke `bimbingan_skripsi`; percobaan `terima()` pada revisi dosen lain ditolak.

### `TC-REV-SEM-007` — Admin `store()`, `index()` filter, dan `update()` sinkronisasi transisi status TA
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `AdminRevisiSemproController::store()`, `update()`, `AdminRevisiSemproModel`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; tugas akhir berstatus `revisi_proposal`.
- **Data Uji (*Test Data*):** Payload invalid (`bad`), payload valid (`status = 0`), update `status = 1`, lalu revert `status = 0`.
- **Langkah Pengujian (*Test Steps*):**
  1. Uji `store()` dengan UUID invalid lalu payload valid.
  2. Filter `getAll(['status' => 'menunggu'])`.
  3. Panggil `update()` dengan `status = 1` lalu revert ke `status = 0`.
- **Hasil yang Diharapkan (*Expected Result*):** Input invalid ditolak; `store()` valid tersimpan; `update()` `status = 1` memajukan TA ke `bimbingan_skripsi` dan revert `status = 0` mengembalikan ke `revisi_proposal`.

### `TC-REV-SEM-008` — Admin guard UUID pada `detail()`/`edit()` dan penghapusan record pada `delete()`
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `AdminRevisiSemproController::detail()`, `edit()`, `delete()`, `AdminRevisiSemproModel::delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; record revisi `$rev1Id` tersedia.
- **Data Uji (*Test Data*):** `'bukan-uuid'` dan `$rev1Id`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `detail('bukan-uuid')` dan `edit('bukan-uuid')`.
  2. Panggil `detail($rev1Id)` lalu `delete($rev1Id)`.
- **Hasil yang Diharapkan (*Expected Result*):** UUID tidak valid redirect dengan flash error; detail valid merender HTTP `200`; `delete()` menghapus record dari `revisi_sempro`.

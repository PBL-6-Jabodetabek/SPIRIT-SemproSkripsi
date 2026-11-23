# Spesifikasi Test Case — Penilaian & Hasil Sidang Skripsi (Admin, Dosen, Mahasiswa)

- **Modul:**
  - Admin: `controllers/admin/PenilaianSkripsi.php`, `models/AdminPenilaianSkripsiModel.php`, `controllers/admin/HasilSkripsi.php`
  - Dosen: `controllers/dosen/PenilaianSkripsi.php`, `models/DosenPenilaianSkripsiModel.php`, `controllers/dosen/HasilSkripsi.php`
  - Mahasiswa: `controllers/mahasiswa/HasilSkripsi.php`
- **Skrip Uji:**
  - `test/unit-test/case/AdminPenilaianSkripsiTest.php` (`--group=admin-penilaian-skripsi`, 7 cases)
  - `test/unit-test/case/DosenPenilaianSkripsiTest.php` (`--group=dosen-penilaian-skripsi`, 10 cases)
- **Total Test Cases:** 17 (`TC-ADM-PNSK-001` – `TC-ADM-PNSK-007`, `TC-DSN-PNSK-001` – `TC-DSN-PNSK-010`)

---

## A. Admin Penilaian & Hasil Skripsi (`TC-ADM-PNSK-001` – `TC-ADM-PNSK-007`)

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-ADM-PNSK-001` | RBAC | P0 | `Admin\PenilaianSkripsi`, `Admin\HasilSkripsi` | Sesi tamu, `dosen`, `mahasiswa`, `admin` | Uji lintas role dan panggil `detail`, `edit`, `update`, `delete` dengan `'bukan-uuid'`. | Tamu `/login`; `dosen`/`mahasiswa` HTTP `403`; UUID invalid mengembalikan HTTP `404`. |
| `TC-ADM-PNSK-002` | Positif | P1 | `AdminPenilaianSkripsiModel::getSummaryAndList()`, `getCreatableScheduleOptions()`, `index()`, `create()` | 1 jadwal skripsi aktif belum dinilai dengan rubrik skripsi 2 komponen (`max_nilai = 50`) | Panggil `getSummaryAndList()`, `getCreatableScheduleOptions()`, `index()`, dan `create()`. | `summary.total = 1`, `summary.belum = 1`, opsi jadwal tersedia, `index()` & `create()` HTTP `200`. |
| `TC-ADM-PNSK-003` | Negatif | P0 | `Admin\PenilaianSkripsi::store()` | Login admin | Kirim `jadwal_id` invalid, komponen kosong saat `mode=final`, dan skor `55 > max_nilai (50)`. | Seluruhnya ditolak dengan redirect ke `/create` dan flash error yang sesuai. |
| `TC-ADM-PNSK-004` | Positif | P0 | `Admin\PenilaianSkripsi::store()` (`mode=draft`) | Login admin | Simpan 1 komponen nilai + catatan revisi dengan `mode=draft`. | Skor tersimpan di `nilai_skripsi`, `tugas_akhir.status` tetap `sidang_skripsi`, `jadwal.status` tetap `TRUE`, counter `summary.draft = 1`. |
| `TC-ADM-PNSK-005` | Positif | P0 | `Admin\PenilaianSkripsi::store()` (`mode=final`), `detail()`, `Admin\HasilSkripsi::index()` | Login admin, `min_skripsi = 70` | Simpan nilai `45 + 40 = 85` (`>= 70`) dalam mode `final`, lalu render `detail()` dan `Admin\HasilSkripsi::index()`. | `tugas_akhir.status` menjadi `revisi_skripsi`, `jadwal.status = FALSE`, `detail()` & `HasilSkripsi::index()` HTTP `200`. |
| `TC-ADM-PNSK-006` | Positif | P0 | `Admin\PenilaianSkripsi::edit()`, `update()` | Login admin, 8 bimbingan skripsi `diterima` | Perbarui nilai menjadi `30 + 25 = 55` (`< 70`) dalam mode `final`. | `tugas_akhir.status` kembali `bimbingan_skripsi`, `status_hasil = 'Tidak Diterima'`, `min_bimbingan_baru = 9`. |
| `TC-ADM-PNSK-007` | Positif | P0 | `Admin\PenilaianSkripsi::delete()`, `deleteAssessment()` | Login admin | 1. Hapus penilaian saat status `revisi_skripsi`.<br>2. Ubah status ke `lulus` lalu coba hapus. | Saat `revisi_skripsi`, penilaian terhapus (`tugas_akhir.status = 'sidang_skripsi'`, `jadwal.status = TRUE`); saat `lulus`, penghapusan ditolak (`tidak dapat dihapus`). |

---

## B. Dosen Penilaian & Hasil Skripsi + Mahasiswa Hasil Skripsi (`TC-DSN-PNSK-001` – `TC-DSN-PNSK-010`)

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-DSN-PNSK-001` | RBAC | P0 | `Dosen\PenilaianSkripsi`, `Dosen\HasilSkripsi`, `Mahasiswa\HasilSkripsi` | Sesi tamu, `mahasiswa`, `dosen` | Uji RBAC 3 controller dan `legacyRedirect()` tanpa & dengan `jadwal_id`. | Tamu `/login`; lintas role `403`; `legacyRedirect()` mengarah ke `/dosen/skripsi/penjadwalan` atau `/dosen/skripsi/penjadwalan/{id}/nilai`. |
| `TC-DSN-PNSK-002` | RBAC | P0 | `Dosen\PenilaianSkripsi::index()`, `start()`, `saveDraft()`, `close()` | 1) UUID invalid.<br>2) Dosen login sebagai Anggota Penguji.<br>3) Dosen bukan penguji. | Panggil seluruh aksi pada setiap skenario. | UUID invalid `404`; Anggota Penguji bisa `index()` (`200`) tapi ditolak `403` saat `start`/`saveDraft`/`close`; non-penguji `403` pada `index()`. |
| `TC-DSN-PNSK-003` | Boundary | P0 | `Dosen\PenilaianSkripsi::start()` & `startSession()` | 1) Jadwal 3 hari ke depan.<br>2) Jadwal sudah lewat `waktu_mulai`. | Panggil `start()` pada kedua jadwal sebagai Ketua Penguji. | Jadwal masa depan ditolak dengan flash error; jadwal aktif berhasil dimulai (`isStarted = true`). |
| `TC-DSN-PNSK-004` | Negatif | P0 | `Dosen\PenilaianSkripsi::saveDraft()`, `close()` | Sesi sudah dimulai oleh Ketua Penguji | Kirim skor `60 > 50`, skor `-5 < 0`, dan `close()` dengan komponen 2 kosong. | Masing-masing ditolak dengan pesan validasi yang tepat. |
| `TC-DSN-PNSK-005` | Positif | P0 | `Dosen\PenilaianSkripsi::saveDraft()`, `close()`, `Dosen\HasilSkripsi::index()` | Sesi dimulai oleh Ketua Penguji, `min_skripsi = 70` | Simpan draft `42 + 43 = 85`, tutup sesi via `close()`, lalu buka `Dosen\HasilSkripsi::index()`. | `tugas_akhir.status = 'revisi_skripsi'`, `jadwal.status = FALSE`, hasil muncul pada `getExaminerResultsList()` dan `index()` HTTP `200`. |
| `TC-DSN-PNSK-006` | Positif | P0 | `Dosen\PenilaianSkripsi::close()` | Sesi dimulai oleh Ketua Penguji, 8 bimbingan | Tutup sesi dengan skor `25 + 30 = 55` (`< 70`). | `tugas_akhir.status = 'bimbingan_skripsi'`, `status_hasil = 'Tidak Diterima'`, `min_bimbingan_baru = 9`. |
| `TC-DSN-PNSK-007` | RBAC | P0 | `Mahasiswa\HasilSkripsi::index()` & `getStudentSkripsiResult()` | 1) Sebelum sesi ditutup.<br>2) Setelah Ketua Penguji menutup sesi (`90`). | Periksa hasil mahasiswa sebelum dan sesudah penutupan sesi, lalu render `index()`. | Sebelum tutup: `sessionClosed = false`, status `Menunggu`; sesudah tutup: `sessionClosed = true`, total `90`, status `Diterima`, catatan revisi tampil, HTTP `200`. |
| `TC-DSN-PNSK-008` | RBAC | P0 | `Mahasiswa\HasilSkripsi::konfirmasi()` & `routes/web.php` | Sesi tamu, `admin`, `dosen`, dan `mahasiswa` tanpa profil aktif | Cek registrasi `POST /mahasiswa/skripsi/hasil/konfirmasi`, rute tunggal `GET /pengajuan-skripsi`, serta RBAC 4 kondisi sesi. | Rute POST-only terdaftar; `/pengajuan-skripsi` tidak duplikat; tamu `/login`; `admin`/`dosen`/mahasiswa tanpa profil ditolak `403`. |
| `TC-DSN-PNSK-009` | Positif | P0 | `Mahasiswa\HasilSkripsi::konfirmasi()` | Mahasiswa login dengan `tugas_akhir` berstatus `revisi_skripsi` & jadwal ditutup | Kirim `action_type = 'invalid_action'`, lalu `action_type = 'terima'` dengan `ta_id` valid. | Input invalid ditolak dengan flash error; `terima` mengubah status ke `lulus` dan mencatat `log_tugas_akhir` tanpa fatal error. |
| `TC-DSN-PNSK-010` | Keamanan | P0 | `Mahasiswa\HasilSkripsi::konfirmasi()` (Anti-IDOR & State Guard) | Mahasiswa login (`mhs1`, status `bimbingan_proposal`) & TA milik `mhs2` (`bimbingan_skripsi`) | Kirim `POST` `action_type = 'terima'` dengan `ta_id` milik `mhs2`, lalu dengan `ta_id` sendiri saat masih `bimbingan_proposal`. | Status `mhs2` tetap `bimbingan_skripsi` (Anti-IDOR horizontal) dan status `mhs1` tetap `bimbingan_proposal` (tidak bisa self-graduation). |

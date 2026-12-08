# Spesifikasi Test Case — Penilaian Sidang Skripsi & Hasil Skripsi Mahasiswa

- **Modul:**
  - Admin: `controllers/admin/PenilaianSkripsi.php`, `models/AdminPenilaianSkripsiModel.php`
  - Dosen: `controllers/dosen/PenilaianSkripsi.php`, `models/DosenPenilaianSkripsiModel.php`
  - Mahasiswa: `controllers/mahasiswa/HasilSkripsi.php`
- **Skrip Uji:**
  - `test/unit-test/case/AdminPenilaianSkripsiTest.php` (`--group=admin-penilaian-skripsi`, 7 cases)
  - `test/unit-test/case/DosenPenilaianSkripsiTest.php` (`--group=dosen-penilaian-skripsi`, 13 cases)
- **Total Test Cases:** 20 (`TC-ADM-PNSK-001` – `TC-ADM-PNSK-007`, `TC-DSN-PNSK-001` – `TC-DSN-PNSK-013`)

---

## A. Admin Penilaian Skripsi (`TC-ADM-PNSK-001` – `TC-ADM-PNSK-007`)

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-ADM-PNSK-001` | RBAC | P0 | `Admin\PenilaianSkripsi` | Sesi tamu, `dosen`, `mahasiswa`, `admin` | Uji lintas role dan panggil `detail`, `edit`, `update`, `delete` dengan `'bukan-uuid'`. | Tamu `/login`; `dosen`/`mahasiswa` HTTP `403`; UUID invalid mengembalikan HTTP `404`. |
| `TC-ADM-PNSK-002` | Positif | P1 | `AdminPenilaianSkripsiModel::getSummaryAndList()`, `getCreatableScheduleOptions()`, `index()`, `create()` | 1 jadwal skripsi aktif belum dinilai dengan rubrik NA/NB (`parameter_uji`, `min_nilai..max_nilai`) | Panggil `getSummaryAndList()`, `getCreatableScheduleOptions()`, `index()`, dan `create()`. | `summary.total = 1`, `summary.belum = 1`, opsi jadwal tersedia, `index()` & `create()` HTTP `200`. |
| `TC-ADM-PNSK-003` | Negatif | P0 | `Admin\PenilaianSkripsi::store()` | Login admin | Kirim `jadwal_id` invalid, komponen kosong saat `mode=final`, skor `< min_nilai` (`5 < 10`), dan skor `> max_nilai` (`45 > 40`). | Seluruhnya ditolak dengan redirect ke `/create` dan flash error yang sesuai (`di bawah batas minimum` / `melebihi batas`). |
| `TC-ADM-PNSK-004` | Positif | P0 | `Admin\PenilaianSkripsi::store()` (`mode=draft`) | Login admin | Simpan 1 komponen nilai (`34`) + catatan revisi dengan `mode=draft`. | Skor tersimpan sebagai baris JSONB di `nilai_skripsi`, `tugas_akhir.status` tetap `sidang_skripsi`, `jadwal.status` tetap `TRUE`, counter `summary.draft = 1`. |
| `TC-ADM-PNSK-005` | Positif | P0 | `Admin\PenilaianSkripsi::store()` (`mode=final`), `detail()` | Login admin, `min_skripsi = 75` | Simpan nilai `35 + 50 = 85` (`>= 75`) dalam mode `final`, lalu periksa `result_snapshot` & render `detail()`. | `tugas_akhir.status` menjadi `revisi_skripsi`, `jadwal.status = FALSE`, `session_closed` & `huruf_mutu = 'A'` tersimpan, `detail()` HTTP `200`. |
| `TC-ADM-PNSK-006` | Positif | P0 | `Admin\PenilaianSkripsi::edit()`, `update()` | Login admin, 10 bimbingan skripsi `diterima` | Perbarui nilai menjadi `25 + 30 = 55` (`< 75`) dalam mode `final`. | `tugas_akhir.status` kembali `bimbingan_skripsi`, `status_hasil = 'Tidak Diterima'`, `min_bimbingan_baru = 11`. |
| `TC-ADM-PNSK-007` | Positif | P0 | `Admin\PenilaianSkripsi::delete()`, `deleteAssessment()` | Login admin | 1. Hapus penilaian saat status `revisi_skripsi`.<br>2. Tandai `session_closed` + ubah status ke `lulus` lalu coba hapus. | Saat `revisi_skripsi`, penilaian terhapus (`tugas_akhir.status = 'sidang_skripsi'`, `jadwal.status = TRUE`); saat `lulus`, penghapusan ditolak (`tidak dapat dihapus`). |

---

## B. Dosen Penilaian Skripsi & Mahasiswa Hasil Skripsi (`TC-DSN-PNSK-001` – `TC-DSN-PNSK-013`)

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-DSN-PNSK-001` | RBAC | P0 | `Dosen\PenilaianSkripsi`, `Mahasiswa\HasilSkripsi` | Sesi tamu, `mahasiswa`, `dosen` | Uji RBAC kedua controller dan `legacyRedirect()` tanpa & dengan `jadwal_id`. | Tamu `/login`; lintas role `403`; `legacyRedirect()` mengarah ke `/dosen/skripsi/penjadwalan` atau `/dosen/skripsi/penjadwalan/{id}/nilai`. |
| `TC-DSN-PNSK-002` | RBAC | P0 | `Dosen\PenilaianSkripsi::index()`, `start()`, `saveDraft()`, `sendDraft()`, `close()` | 1) UUID invalid.<br>2) Dosen login sebagai Anggota Penguji (`Penguji 2`).<br>3) Dosen bukan panel. | Panggil seluruh aksi pada setiap skenario. | UUID invalid `404`; Anggota Penguji bisa `index()` (`200`) & `saveDraft()` (`302`), ditolak `403` saat `start`/`sendDraft`/`close`; non-panel `403` pada `index()` & `saveDraft()`. |
| `TC-DSN-PNSK-003` | Boundary | P0 | `Dosen\PenilaianSkripsi::start()` & `startSession()` | 1) Jadwal 3 hari ke depan.<br>2) Jadwal sudah lewat `waktu_mulai`. | Panggil `start()` pada kedua jadwal sebagai Ketua Penguji. | Jadwal masa depan ditolak dengan flash error; jadwal aktif berhasil dimulai (`isStarted = true`). |
| `TC-DSN-PNSK-004` | Negatif | P0 | `Dosen\PenilaianSkripsi::saveDraft()`, `close()` | Sesi dimulai Ketua Penguji, panel 4 penilai | Kirim skor `45 > 40`, `-5 < min_nilai`, `close()` saat panel belum lengkap, dan `close()` saat `>= 75` tanpa konfirmasi draf. | Masing-masing ditolak dengan pesan validasi (`melebihi batas maksimum`, `di bawah batas minimum`, `belum lengkap`, `belum mengonfirmasi draf`). |
| `TC-DSN-PNSK-005` | Positif | P0 | `Dosen\PenilaianSkripsi::saveDraft()`, `sendDraft()`, `close()`, `calculatePanelAggregation()` | 4 penilai (Ketua, Penguji 2, Penguji 3 = `84`; Pembimbing = `90`), `min_skripsi = 75` | Simpan draft 4 penilai (`NRP=84, NRB=90, NS=86, Mutu=A/4.0`), kirim draf, mahasiswa konfirmasi `terima`, lalu Ketua `close()`. | `tugas_akhir.status = 'revisi_skripsi'`, `jadwal.status = FALSE`, hasil tercatat di `getExaminerResultsList()`. |
| `TC-DSN-PNSK-006` | Positif | P0 | `Dosen\PenilaianSkripsi::close()` | Sesi dimulai Ketua Penguji, 10 bimbingan, 4 penilai skor `25 + 30 = 55` | Tutup sesi dengan skor `NS = 55 < 75`. | `tugas_akhir.status = 'bimbingan_skripsi'`, `status_hasil = 'Tidak Diterima'`, `min_bimbingan_baru = 11`. |
| `TC-DSN-PNSK-007` | RBAC | P0 | `Mahasiswa\HasilSkripsi::index()` & `getStudentSkripsiResult()` | 1) Sebelum sesi ditutup.<br>2) Setelah 4 penilai lengkap (`90`), draf dikonfirmasi, & sesi ditutup. | Periksa hasil mahasiswa sebelum dan sesudah penutupan sesi, lalu render `index()`. | Sebelum tutup: `sessionClosed = false`, status `Menunggu`; sesudah tutup: `sessionClosed = true`, `ns = 90`, `huruf_mutu = 'A'`, status `Diterima`, catatan revisi tampil, HTTP `200`. |
| `TC-DSN-PNSK-008` | RBAC | P0 | `Mahasiswa\HasilSkripsi::konfirmasi()` & `routes/web.php` | Sesi tamu, `admin`, `dosen`, dan `mahasiswa` tanpa profil aktif | Cek registrasi `POST /mahasiswa/skripsi/hasil/konfirmasi` serta RBAC 4 kondisi sesi. | Rute POST-only terdaftar; `/pengajuan-skripsi` legacy dihapus; tamu `/login`; `admin`/`dosen`/mahasiswa tanpa profil ditolak `403`. |
| `TC-DSN-PNSK-009` | Positif | P0 | `Mahasiswa\HasilSkripsi::konfirmasi()` | Mahasiswa login dengan draf terkirim (`draft_decision = 'lulus'`, `session_closed = NULL`) | Kirim `action_type = 'invalid_action'`, lalu `action_type = 'terima'` dan lanjutkan `closeSession()`. | Input invalid ditolak; `terima` mencatat `student_confirmation_action = 'terima'` lalu `closeSession()` mengubah status TA menjadi `lulus`. |
| `TC-DSN-PNSK-010` | Keamanan | P0 | `Mahasiswa\HasilSkripsi::konfirmasi()` (Anti-IDOR & State Guard) | Mahasiswa login (`mhs1`, status `bimbingan_proposal`) & TA milik `mhs2` (`bimbingan_skripsi`) | Kirim `POST` `action_type = 'terima'` dengan `ta_id` milik `mhs2`, lalu dengan `ta_id` sendiri saat masih `bimbingan_proposal`. | Status `mhs2` tetap `bimbingan_skripsi` (Anti-IDOR horizontal) dan status `mhs1` tetap `bimbingan_proposal` (tidak bisa self-graduation). |
| `TC-DSN-PNSK-011` | Positif | P0 | `Mahasiswa\HasilSkripsi::konfirmasi()` & `closeSession()` | Mahasiswa login dengan draf terkirim (`lulus_revisi`) | Kirim `action_type = 'tolak'` lalu jalankan `closeSession()`. | `student_confirmation_action = 'tolak'`, log tercatat, lalu `closeSession()` mengembalikan status TA ke `bimbingan_skripsi` (+1 bimbingan). |
| `TC-DSN-PNSK-012` | Keamanan | P0 | `DosenPenilaianSkripsiModel::confirmStudentSkripsiResult()` (`SEC-HIGH-005`) | 4 skenario status draf & penutupan | Uji saat draf belum dikirim, saat `draft_decision = 'tidak_lulus'`, saat `session_closed` terisi, dan saat status sudah `lulus`. | Keempatnya ditolak dengan pesan guard spesifik (`belum dikirim`, `Tidak Diterima`, `sudah ditutup`, `status tugas akhir saat ini (lulus)`). |
| `TC-DSN-PNSK-013` | Keamanan | P0 | `DosenPenilaianSkripsiModel::confirmStudentSkripsiResult()` | UUID invalid & 2 mahasiswa dengan `kelompok_id` sama | Uji `ta_id = 'invalid-ta'` dan percobaan konfirmasi silang oleh rekan sekelompok. | Parameter invalid ditolak dan rekan sekelompok yang berbeda pemilik ditolak untuk mencegah horizontal IDOR. |

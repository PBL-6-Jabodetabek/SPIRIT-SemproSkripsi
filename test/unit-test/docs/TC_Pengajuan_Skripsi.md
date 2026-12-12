# Spesifikasi Test Case — Pengajuan Skripsi (Dosen Pembimbing)

- **Modul:** Persetujuan Maju Sidang Skripsi oleh Dosen Pembimbing (`controllers/dosen/PengajuanSkripsi.php`, `models/DosenPengajuanSkripsiModel.php`)
- **Skrip Uji:** `test/unit-test/case/PengajuanSkripsiTest.php`
- **Grup CLI Runner:** `pengajuan-skripsi` (`php test/unit-test/run.php --group=pengajuan-skripsi`)
- **Total Test Cases:** 6 (`TC-PJS-001` – `TC-PJS-006`)

---

## Matriks Test Cases

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-PJS-001` | RBAC | P0 | `Dosen\PengajuanSkripsi::__construct()` | Sesi tamu, role `admin`, `mahasiswa` | Akses controller dosen sebagai tamu, `mahasiswa`, dan `admin`. | Tamu diarahkan 302 ke `/login`; lintas role ditolak HTTP `403`. |
| `TC-PJS-002` | Positif | P0 | `DosenPengajuanSkripsiModel::getRequestsForDosen()`, `parseSertifikat()`, `getSertifikatSummary()` | Mahasiswa bimbingan dosen 1 memiliki 10 bimbingan skripsi `diterima`, 3 sertifikat (`valid`, `pending`, `tidak_valid`), dan log `Pengajuan Mau Sidang Skripsi`; mahasiswa 2 bimbingan dosen 2 | Panggil `getRequestsForDosen($dosen1Id)` tanpa filter, dengan filter `status=menunggu`, `status=disetujui`, `nama=NamaTidakAda`, serta render `Dosen\PengajuanSkripsi::index()`. | Hanya mahasiswa bimbingan dosen 1 yang tampil; `status_persetujuan = 'menunggu'`, `bimbingan_count = 10`, `min_bimbingan = 10`, `sertifikat_summary` tepat (`total=3, valid=1, pending=1, rejected=1`); filter bekerja akurat; `index()` HTTP `200`. |
| `TC-PJS-003` | RBAC | P0 | `Dosen\PengajuanSkripsi::detail()`, `approve()`, `reject()` | Login sebagai dosen 1; `ta2Id` milik mahasiswa bimbingan dosen 2 | 1. Panggil `detail`, `approve`, `reject` dengan `'invalid-uuid'`.<br>2. Panggil `detail($ta2Id)`, `approve($ta2Id)`, `reject($ta2Id)`. | UUID tidak valid mengembalikan HTTP `404`; akses detail TA bimbingan dosen lain mengembalikan `404`; upaya `approve`/`reject` lintas bimbingan ditolak dengan flash error dan redirect. |
| `TC-PJS-004` | Negatif | P0 | `Dosen\PengajuanSkripsi::approve()` & `approveSubmission()` | 1) Mahasiswa bimbingan memiliki 9 bimbingan (`< 10`).<br>2) Mahasiswa memiliki 10 bimbingan namun 0 sertifikat. | Kirim `POST` `approve($ta1Id)` pada kedua skenario. | Pengajuan ditolak dengan flash error yang menyebutkan jumlah bimbingan (`9/10 kali`) atau kewajiban unggah `minimal 1 sertifikat`. |
| `TC-PJS-005` | Positif | P0 | `Dosen\PengajuanSkripsi::approve()` & `detail()` | Mahasiswa bimbingan memiliki 10 bimbingan `diterima` dan minimal 1 sertifikat | Kirim `POST` `approve($ta1Id)` dengan `catatan` valid, lalu cek `getRequestDetail()` & render `detail()`. | Redirect dengan flash `success`; log `Pengajuan sidang disetujui pembimbing` dan `audit_trail` tercatat; `status_persetujuan` berubah menjadi `disetujui`; `detail()` HTTP `200`. |
| `TC-PJS-006` | Negatif | P0 | `Dosen\PengajuanSkripsi::reject()` & `getRejectionHistory()` | Mahasiswa bimbingan berstatus `sidang_skripsi` dengan 10 bimbingan | 1. Kirim `POST` `reject($ta1Id)` dengan `catatan = '   '`.<br>2. Kirim `POST` `reject($ta1Id)` dengan catatan perbaikan valid. | Catatan kosong ditolak dengan flash error wajib diisi; catatan valid mengembalikan `tugas_akhir.status` ke `bimbingan_skripsi`, menaikkan `min_bimbingan` dari `10` menjadi `11` (`rejection_count = 1`), dan membuat `bimbingan_cukup = false`. |

**Standar Ambang Minimal Bimbingan Skripsi:** Seluruh model (`DosenPengajuanSkripsiModel`, `MahasiswaPendaftaranSkripsiModel`, `AdminPendaftaranSkripsiModel`, `MahasiswaBimbinganSkripsiModel`) dan controller (`BimbinganSkripsi`) menggunakan ambang minimal `10 + jumlah penolakan`.

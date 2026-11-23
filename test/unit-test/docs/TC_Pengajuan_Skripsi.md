# Spesifikasi Test Case — Pengajuan Skripsi (Mahasiswa & Dosen)

- **Modul:** Pengajuan Maju Sidang Skripsi (`controllers/mahasiswa/PengajuanSkripsi.php`, `controllers/dosen/PengajuanSkripsi.php`, `models/DosenPengajuanSkripsiModel.php`)
- **Skrip Uji:** `test/unit-test/case/PengajuanSkripsiTest.php`
- **Grup CLI Runner:** `pengajuan-skripsi` (`php test/unit-test/run.php --group=pengajuan-skripsi`)
- **Total Test Cases:** 6 (`TC-PJS-001` – `TC-PJS-006`)

---

## Matriks Test Cases

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-PJS-001` | RBAC | P0 | `Mahasiswa\PengajuanSkripsi::__construct()`, `index()` & `Dosen\PengajuanSkripsi::__construct()` | Sesi tamu, role `admin`, `dosen`, `mahasiswa` | 1. Akses controller mahasiswa sebagai tamu & role `dosen`, lalu sebagai `mahasiswa`.<br>2. Akses controller dosen sebagai tamu, `mahasiswa`, dan `admin`. | Tamu diarahkan 302 ke `/login`; lintas role ditolak HTTP `403`; mahasiswa menerima HTTP `200` pada `index()`. |
| `TC-PJS-002` | Positif | P0 | `DosenPengajuanSkripsiModel::getRequestsForDosen()`, `parseSertifikat()`, `getSertifikatSummary()` | Mahasiswa bimbingan dosen 1 memiliki 8 bimbingan skripsi `diterima`, 3 sertifikat (`valid`, `pending`, `tidak_valid`), dan log `Pengajuan Mau Sidang Skripsi`; mahasiswa 2 bimbingan dosen 2 | Panggil `getRequestsForDosen($dosen1Id)` tanpa filter, dengan filter `status=menunggu`, `status=disetujui`, `nama=NamaTidakAda`, serta render `Dosen\PengajuanSkripsi::index()`. | Hanya mahasiswa bimbingan dosen 1 yang tampil; `keputusan_status = 'menunggu'`, `jumlah_bimbingan = 8`, `sertifikat_summary` tepat (`total=3, valid=1, pending=1, rejected=1`); filter bekerja akurat; `index()` HTTP `200`. |
| `TC-PJS-003` | RBAC | P0 | `Dosen\PengajuanSkripsi::detail()`, `approve()`, `reject()` | Login sebagai dosen 1; `ta2Id` milik mahasiswa bimbingan dosen 2 | 1. Panggil `detail`, `approve`, `reject` dengan `'invalid-uuid'`.<br>2. Panggil `detail($ta2Id)`, `approve($ta2Id)`, `reject($ta2Id)`. | UUID tidak valid mengembalikan HTTP `404`; akses detail TA bimbingan dosen lain mengembalikan `404`; upaya `approve`/`reject` lintas bimbingan ditolak dengan flash error dan redirect. |
| `TC-PJS-004` | Negatif | P0 | `Dosen\PengajuanSkripsi::approve()` & `approveSubmission()` | 1) Mahasiswa bimbingan memiliki 7 bimbingan (`< 8`).<br>2) Mahasiswa memiliki 8 bimbingan namun 0 sertifikat. | Kirim `POST` `approve($ta1Id)` pada kedua skenario. | Pengajuan ditolak dengan flash error yang menyebutkan jumlah bimbingan (`baru 7`) atau kewajiban unggah `minimal 1 sertifikat pendukung`. |
| `TC-PJS-005` | Positif | P0 | `Dosen\PengajuanSkripsi::approve()` & `detail()` | Mahasiswa bimbingan memiliki 8 bimbingan `diterima` dan minimal 1 sertifikat | Kirim `POST` `approve($ta1Id)` dengan `catatan` valid, lalu cek `getRequestDetail()` & render `detail()`. | Redirect dengan flash `success`; log `Pengajuan sidang disetujui pembimbing` dan `audit_trail` tercatat; `keputusan_status` berubah menjadi `disetujui`; `detail()` HTTP `200`. |
| `TC-PJS-006` | Negatif | P0 | `Dosen\PengajuanSkripsi::reject()` & `getRejectionHistory()` | Mahasiswa bimbingan berstatus `sidang_skripsi` dengan 8 bimbingan | 1. Kirim `POST` `reject($ta1Id)` dengan `catatan = '   '`.<br>2. Kirim `POST` `reject($ta1Id)` dengan catatan perbaikan valid. | Catatan kosong ditolak dengan flash error wajib diisi; catatan valid mengembalikan `tugas_akhir.status` ke `bimbingan_skripsi`, menaikkan `min_bimbingan` dari `8` menjadi `9` (`rejection_count = 1`), dan membuat `bimbingan_cukup = false`. |

---

## Catatan Temuan QA (Untuk Laporan QA — Tidak Mengubah Kode Aplikasi)

1. **Duplikasi Rute `/pengajuan-skripsi` (`routes/web.php#L60` vs `routes/web.php#L136-L139`):**
   - `routes/web.php#L60` mendaftarkan `GET /pengajuan-skripsi` ke `mahasiswa/PengajuanSkripsi@index`, sedangkan `routes/web.php#L136-L139` kembali mendaftarkan `GET /pengajuan-skripsi` yang melakukan redirect `302` ke `/mahasiswa/skripsi/pendaftaran`.
2. **Inkonsistensi Aturan Minimal Bimbingan Skripsi (`8` vs `10`):**
   - `controllers/mahasiswa/BimbinganSkripsi.php#L16` menetapkan `minimumBimbingan = 10`, sedangkan `models/DosenPengajuanSkripsiModel.php#L142,#L262,#L360` menggunakan ambang dasar `8 + rejection_count`.

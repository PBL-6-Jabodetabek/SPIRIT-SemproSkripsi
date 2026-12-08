# Spesifikasi Test Case — Pendaftaran Sidang Skripsi (Mahasiswa & Admin)

- **Modul:**
  - Mahasiswa: `controllers/mahasiswa/PendaftaranSkripsi.php`, `models/MahasiswaPendaftaranSkripsiModel.php`
  - Admin: `controllers/admin/PendaftaranSkripsi.php`, `models/AdminPendaftaranSkripsiModel.php`
- **Skrip Uji:**
  - `test/unit-test/case/MahasiswaPendaftaranSkripsiTest.php` (`--group=mahasiswa-pendaftaran-skripsi`, 6 cases)
  - `test/unit-test/case/AdminPendaftaranSkripsiTest.php` (`--group=admin-pendaftaran-skripsi`, 7 cases)
- **Total Test Cases:** 13 (`TC-MHS-PSKR-001` – `TC-MHS-PSKR-006`, `TC-ADM-PSKR-001` – `TC-ADM-PSKR-007`)

---

## A. Mahasiswa Pendaftaran Skripsi (`TC-MHS-PSKR-001` – `TC-MHS-PSKR-006`)

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-MHS-PSKR-001` | RBAC | P0 | `Mahasiswa\PendaftaranSkripsi::__construct()`, `index()` | Sesi tamu, `admin`, `dosen`, `mahasiswa` | Akses controller untuk masing-masing role dan render `index()` sebagai mahasiswa. | Tamu redirect 302 `/login`; `admin`/`dosen` HTTP `403`; mahasiswa HTTP `200`. |
| `TC-MHS-PSKR-002` | Boundary | P0 | `Mahasiswa\PendaftaranSkripsi::ajukan()` & `daftar()` | 1) `open_skripsi` di masa depan.<br>2) `close_skripsi` di masa lalu. | Panggil `ajukan()` saat periode belum dibuka dan `daftar()` saat periode sudah berakhir. | Kedua aksi ditolak dengan redirect ke `/mahasiswa/skripsi/pendaftaran` dan flash error periode belum dibuka / telah ditutup. |
| `TC-MHS-PSKR-003` | Negatif | P0 | `Mahasiswa\PendaftaranSkripsi::ajukan()` | 1) Bimbingan 9 (`< 10`).<br>2) Sertifikat kosong.<br>3) Seluruh sertifikat berstatus `tidak_valid`. | Panggil `ajukan()` pada setiap kondisi. | Pengajuan ditolak dengan pesan flash spesifik (`bimbingan 9/10`, `belum unggah minimal 1 sertifikat`, `sertifikat ditolak oleh admin`). |
| `TC-MHS-PSKR-004` | Positif | P0 | `Mahasiswa\PendaftaranSkripsi::ajukan()` & `ajukanSidang()` | Periode aktif, 10 bimbingan `diterima`, 1 sertifikat `pending` | Panggil `ajukan()` sebagai mahasiswa login. | Flash `success` pengiriman notice `Pengajuan Mau Sidang Skripsi`; status persetujuan menjadi `menunggu`; `audit_trail` bertambah. |
| `TC-MHS-PSKR-005` | RBAC | P0 | `Mahasiswa\PendaftaranSkripsi::daftar()` | 1) Mode perorangan menyisipkan ID mahasiswa lain.<br>2) Mode kelompok dengan anggota 2 belum memenuhi syarat. | Kirim `POST anggota_kelompok` dengan ID di luar kelompok dan dengan anggota yang belum `siap_daftar`. | Ditolak dengan pesan Anti-IDOR (`tidak termasuk dalam kelompok`) dan penolakan anggota yang belum memenuhi komponen verifikasi. |
| `TC-MHS-PSKR-006` | Positif | P0 | `Mahasiswa\PendaftaranSkripsi::daftar()`, `index()`, `getJadwalSkripsiByMahasiswa()` | Mahasiswa memiliki 10 bimbingan, sertifikat `valid`, dan persetujuan pembimbing (`disetujui`) | 1. Kirim `POST daftar()`.<br>2. Seed jadwal skripsi aktif + penguji, lalu panggil `getJadwalSkripsiByMahasiswa()` & `index()`. | `tugas_akhir.status` berubah ke `sidang_skripsi` dengan flash `success`; jadwal aktif beserta peran penguji (`ketua`) tampil dan `index()` merender HTTP `200`. |

---

## B. Admin Pendaftaran Skripsi (`TC-ADM-PSKR-001`, `TC-ADM-PSKR-002`, `TC-ADM-PSKR-005` – `TC-ADM-PSKR-007`)

> Catatan: Verifikasi sertifikat (`verifySertifikat()`) telah dipindahkan dari `Admin\PendaftaranSkripsi` ke modul khusus `Admin\VerifikasiBerkas` (`/admin/verifikasi/{id}/verifikasi-sertifikat`) dan diuji di `test/unit-test/case/AdminVerifikasiBerkasTest.php`.

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-ADM-PSKR-001` | RBAC | P0 | `Admin\PendaftaranSkripsi::__construct()` & guard UUID | Sesi tamu, `dosen`, `mahasiswa`, `admin` | Uji akses lintas role, lalu panggil `detail`, `edit`, `update`, `delete` dengan `'bukan-uuid'`. | Tamu `/login`; `dosen`/`mahasiswa` HTTP `403`; semua action dengan UUID tidak valid mengembalikan HTTP `404`. |
| `TC-ADM-PSKR-002` | Positif | P1 | `AdminPendaftaranSkripsiModel::getSummaryAndList()` & `index()` | 2 TA skripsi: 1 menunggu verifikasi sertifikat, 1 memiliki jadwal skripsi aktif | Panggil `getSummaryAndList()` tanpa filter, filter `status=Jadwal Ditentukan`, filter `q=Anomali`, serta render `index()`. | `summary` tepat (`total=2, Menunggu Verifikasi Sertifikat=1, Jadwal Ditentukan=1`); filter dan `index()` HTTP `200`. |
| `TC-ADM-PSKR-005` | Positif | P0 | `Admin\PendaftaranSkripsi::create()`, `store()`, `edit()`, `update()` | Login sebagai admin; TA berstatus `bimbingan_skripsi` | Render `create()`, uji `store()` dengan UUID invalid, simpan `store()` valid, render `edit()`, dan perbarui pembimbing via `update()`. | `store()` valid memindahkan status ke `sidang_skripsi` dan menetapkan pembimbing; `update()` memperbarui `dosen_pembimbing_id` dan mencatat log. |
| `TC-ADM-PSKR-006` | Positif | P0 | `Admin\PendaftaranSkripsi::delete()` & `deleteRegistration()` | Login sebagai admin; TA berstatus `sidang_skripsi` | Panggil `delete($ta1Id)`. | Redirect ke `/admin/skripsi/pendaftaran`, flash `success` pembatalan, `tugas_akhir.status` kembali ke `bimbingan_skripsi`, dan `audit_trail` tercatat. |
| `TC-ADM-PSKR-007` | Boundary | P1 | `Admin\PendaftaranSkripsi::detail()` & `getRegistrationDetail()` | Login sebagai admin | Panggil `getRegistrationDetail($ta1Id)`, render `detail($ta1Id)`, dan uji UUID valid yang tidak ada di DB. | Detail memuat 10 bimbingan, sertifikat, keputusan dosen (`Disetujui Pembimbing`), render HTTP `200`, serta UUID tak ditemukan mengembalikan `404`. |

# Spesifikasi Test Case: Admin Pendaftaran Sempro

- **Modul / Kategori Scrum:** Admin Pendaftaran Sempro (`controllers/admin/PendaftaranSempro.php`, `models/AdminPendaftaranSemproModel.php`)
- **Group Key (CLI Runner):** `admin-pendaftaran-sempro`
- **File Script Otomatis:** `test/unit-test/case/AdminPendaftaranSemproTest.php`

---

## Ringkasan Eksekutif

| Total Test Case | RBAC | Positif | Negatif | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **5** | 1 | 3 | 1 | 4 | 1 |

---

## Daftar Skenario Pengujian

### `TC-ADM-PSEM-001` — Akses Admin Pendaftaran Sempro tanpa login ke `/login` dan role non-admin ditolak 403
- **Kategori:** RBAC
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::__construct()` (`controllers/admin/PendaftaranSempro.php`)
- **Prasyarat (*Preconditions*):** Session kosong atau login dengan role `dosen` / `mahasiswa`.
- **Data Uji (*Test Data*):** Sesi kosong, akun `dosen`, akun `mahasiswa`.
- **Langkah Pengujian (*Test Steps*):**
  1. Instansiasi controller tanpa sesi login.
  2. Login sebagai `dosen` dan `mahasiswa`, instansiasi controller.
- **Hasil yang Diharapkan (*Expected Result*):** Sesi kosong redirect `/login`; non-admin mendapat HTTP `403`.

### `TC-ADM-PSEM-002` — Parameter UUID tidak valid pada `detail`/`edit`/`update` menghasilkan 404 dan pada `delete` menghasilkan flash error
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `PendaftaranSempro::detail()`, `edit()`, `update()`, `delete()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`.
- **Data Uji (*Test Data*):** ID `'not-a-uuid'`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `detail('not-a-uuid')`, `edit('not-a-uuid')`, dan `update('not-a-uuid')`.
  2. Panggil `delete('not-a-uuid')`.
- **Hasil yang Diharapkan (*Expected Result*):** `detail`/`edit`/`update` mengembalikan HTTP `404`; `delete` menyetel flash `error` dan redirect ke `/admin/pendaftaran-sempro`.

### `TC-ADM-PSEM-003` — `store()` memvalidasi input dan dapat mendaftarkan TA hingga stage `siap_dijadwalkan`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::store()`, `AdminPendaftaranSemproModel::saveRegistration()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; TA belum terdaftar sempro + pembimbing valid tersedia.
- **Data Uji (*Test Data*):** Payload kosong (ditolak) dan payload lengkap `tugas_akhir_id`, `dosen_pembimbing_id`, `stage = 'siap_dijadwalkan'`, `draft_proposal_key`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `store()` dengan payload kosong -> cek flash `errors`.
  2. Jalankan `store()` dengan payload lengkap stage `siap_dijadwalkan` -> cek status TA (`'seminar_proposal'`) dan log tersimpan.
- **Hasil yang Diharapkan (*Expected Result*):** Input kosong ditolak; input valid mendaftarkan TA ke `'seminar_proposal'` dan redirect sukses.

### `TC-ADM-PSEM-004` — `update()` dapat mengubah pembimbing/tahapan dan memblokir penurunan status bila sudah ada jadwal sempro aktif
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::update()`, `AdminPendaftaranSemproModel::saveRegistration()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; TA berstatus `'seminar_proposal'` memiliki jadwal sempro aktif pada tabel `jadwal`.
- **Data Uji (*Test Data*):** Perubahan `stage = 'draft_tersimpan'` pada TA yang sudah dijadwalkan vs TA tanpa jadwal aktif.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `update($taId)` untuk menurunkan stage saat jadwal sempro aktif -> cek penolakan.
  2. Hapus/kosongkan jadwal lalu jalankan `update($taId)` mengubah dosen pembimbing & stage.
- **Hasil yang Diharapkan (*Expected Result*):** Penurunan status diblokir jika jadwal sempro aktif; pembaruan berhasil ketika tidak ada jadwal aktif.

### `TC-ADM-PSEM-005` — `delete()` mereset status ke `bimbingan_proposal` + mengosongkan draft, dan menolak hapus jika sudah ada jadwal sempro
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `PendaftaranSempro::delete()`, `AdminPendaftaranSemproModel::deleteRegistration()`
- **Prasyarat (*Preconditions*):** Login sebagai `admin`; skenario dengan jadwal sempro aktif vs tanpa jadwal sempro aktif.
- **Data Uji (*Test Data*):** `$taWithSchedule` dan `$taNoSchedule`.
- **Langkah Pengujian (*Test Steps*):**
  1. Jalankan `delete($taWithSchedule)` -> cek penolakan dan flash `error`.
  2. Jalankan `delete($taNoSchedule)` -> cek status kembali `'bimbingan_proposal'` dan `draft_proposal` menjadi `null`.
- **Hasil yang Diharapkan (*Expected Result*):** Penghapusan diblokir bila ada jadwal aktif; bila belum dijadwalkan, status direset ke `'bimbingan_proposal'` dan `draft_proposal` dibersihkan.

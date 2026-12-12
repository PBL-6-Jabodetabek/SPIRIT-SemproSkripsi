# Spesifikasi Test Case: Log Tugas Akhir & Notifikasi

Dokumen ini mendefinisikan skenario pengujian unit untuk modul **Log Tugas Akhir (`models/LogTugasAkhirModel.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**, mencakup pencatatan log umum/per-penerima, deduplikasi penerima, validasi input batas, dan pengosongan antrean email.

---

## Ringkasan Eksekutif

| Total Test Case | Positif | Boundary | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: |
| **3** | 2 | 1 | 1 | 2 |

---

## Daftar Skenario Pengujian

### `TC-LTA-001` — Pencatatan log umum dan deduplikasi penerima unik pada `notify()`
- **Kategori:** Positif
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `models/LogTugasAkhirModel.php` (`LogTugasAkhirModel::notify()`)
- **Data Uji (*Test Data*):**
  - `tugasAkhirId`: `'77777777-7777-4777-8777-777777777001'`
  - `actorUserId`: `'22222222-2222-4222-8222-222222222201'`
  - Daftar penerima berisi 2 penerima duplikat (`$rcp1`), 1 UUID tidak valid (`'bukan-uuid'`), dan 1 penerima kedua valid (`$rcp2`)
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `LogTugasAkhirModel::notify()` dengan array penerima kosong `[]`.
  2. Panggil `LogTugasAkhirModel::notify()` dengan daftar penerima yang memuat duplikat dan UUID tidak valid.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Pemanggilan pertama menambah tepat 1 baris log umum; pemanggilan kedua menyaring duplikat dan UUID invalid sehingga hanya menambah 2 baris unik (total bertambah 3 baris).

---

### `TC-LTA-002` — Pengabaian UUID/pesan kosong dan normalisasi tipe log ke whitelist pada `notify()`
- **Kategori:** Boundary
- **Prioritas:** P1 (High)
- **Komponen Target:** `models/LogTugasAkhirModel.php` (`LogTugasAkhirModel::notify()`)
- **Data Uji (*Test Data*):**
  - `tugasAkhirId` tidak valid: `'invalid-ta'`
  - Pesan kosong/spasi: `'   '`
  - Tipe tidak dikenal: `'unknown_type'`, `status_lama`: `''`, `status_baru`: `''`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `notify()` dengan `tugasAkhirId` invalid, lalu dengan pesan berisi spasi saja.
  2. Panggil `notify()` dengan parameter valid namun `tipe = 'unknown_type'` dan `status_lama = ''`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Pemanggilan dengan UUID/pesan kosong tidak menambah baris apa pun ke `log_tugas_akhir`.
  - Pemanggilan dengan `tipe` di luar whitelist menormalkan `tipe` menjadi `'lainnya'` dan `status_lama` kosong menjadi `'belum_ada'`.

---

### `TC-LTA-003` — Keamanan `flushPendingEmails()` di dalam maupun di luar transaksi PDO
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `models/LogTugasAkhirModel.php` (`LogTugasAkhirModel::flushPendingEmails()`)
- **Langkah Pengujian (*Test Steps*):**
  1. Mulai transaksi dengan `$conn->beginTransaction()`, panggil `LogTugasAkhirModel::flushPendingEmails($conn)`, lalu `$conn->commit()`.
  2. Panggil kembali `LogTugasAkhirModel::flushPendingEmails($conn)` di luar transaksi.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Kedua pemanggilan berjalan tanpa *exception* dan mengembalikan `0` saat tidak ada email tertunda.

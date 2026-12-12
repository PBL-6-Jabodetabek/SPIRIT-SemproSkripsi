# Spesifikasi Test Case: Login Rate Limiting & Brute-Force Guard

Dokumen ini mendefinisikan skenario pengujian keamanan untuk mekanisme **Login Rate Limiting (`models/LoginModel.php`, `controllers/Login.php`)** berbasis `audit_trail` pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**.

---

## Ringkasan Eksekutif

| Total Test Case | Keamanan | Prioritas P0 |
| :---: | :---: | :---: |
| **3** | 3 | 3 |

---

## Daftar Skenario Pengujian

### `TC-RATE-001` — Pemblokiran kombinasi IP + email pada kegagalan ke-5 dan reset setelah LOGIN sukses
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `models/LoginModel.php` (`LoginModel::getLoginRateLimitRemainingSeconds()`)
- **Prasyarat (*Preconditions*):**
  - State `audit_trail` di-reset ke kondisi bersih.
- **Data Uji (*Test Data*):**
  - IP: `'203.0.113.10'`
  - Email: `'admin@spirit.ac.id'`
- **Langkah Pengujian (*Test Steps*):**
  1. Sisipkan 4 record `LOGIN_FAILED` (`reason: 'invalid_credentials'`) untuk IP + email uji, lalu periksa sisa waktu blokir.
  2. Sisipkan record `LOGIN_FAILED` ke-5, lalu periksa sisa waktu blokir.
  3. Sisipkan 1 record `LOGIN` (`status: 'success'`) terbaru untuk IP + email yang sama, lalu periksa ulang sisa waktu blokir.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Setelah 4 kegagalan, sisa waktu blokir bernilai `0`; pada kegagalan ke-5, sisa waktu blokir `> 0` dan `<= 300` detik; setelah event `LOGIN` sukses, counter ter-reset dan mengembalikan `0`.

---

### `TC-RATE-002` — Pemblokiran per-IP pada kegagalan ke-15 lintas email dan pengabaian log `rate_limited`
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `models/LoginModel.php` (`LoginModel::getLoginRateLimitRemainingSeconds()`)
- **Data Uji (*Test Data*):**
  - IP: `'198.51.100.77'`
  - 14 email berbeda (`user1@spirit.ac.id` s.d. `user14@spirit.ac.id`) + 3 log `reason: 'rate_limited'` + percobaan ke-15 (`user15@spirit.ac.id`)
- **Langkah Pengujian (*Test Steps*):**
  1. Sisipkan 14 record `LOGIN_FAILED` dengan email berbeda dari IP yang sama, ditambah 3 record `LOGIN_FAILED` dengan `reason: 'rate_limited'`.
  2. Periksa sisa blokir untuk `'other@spirit.ac.id'`.
  3. Sisipkan 1 kegagalan nyata ke-15 (`invalid_credentials`), lalu periksa sisa blokir untuk `'fresh@spirit.ac.id'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Log `rate_limited` tidak dihitung menuju ambang batas (tetap `0` setelah 14 kegagalan nyata); pada kegagalan nyata ke-15, IP terblokir (`> 0`) meskipun menggunakan email baru.

---

### `TC-RATE-003` — Penolakan kredensial sah di `Login::authenticate()` saat kombinasi IP + email terblokir
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `controllers/Login.php` (`Login::authenticate()`)
- **Data Uji (*Test Data*):**
  - `$_SERVER['REMOTE_ADDR'] = '192.0.2.55'`
  - 5 record `LOGIN_FAILED` untuk `'admin@spirit.ac.id'`
  - `$_POST`: `['email' => 'admin@spirit.ac.id', 'password' => 'Password123!']`
- **Langkah Pengujian (*Test Steps*):**
  1. Isi `audit_trail` dengan 5 kegagalan login untuk IP dan email target.
  2. Jalankan `(new Login())->authenticate()` dengan kredensial yang sebenarnya valid.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Redirect ke `/login`, flash `login_error` memuat `'Terlalu banyak percobaan login'`, dan `Auth::check()` bernilai `false`.

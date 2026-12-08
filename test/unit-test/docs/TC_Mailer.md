# Spesifikasi Test Case: Mailer & HTML Email Notification

Dokumen ini mendefinisikan skenario pengujian unit untuk modul **Mailer (`core/Mailer.php`, `config/mail.php`)** pada platform **SPIRIT Academic (`SPIRIT-SemproSkripsi`)**, mencakup konfigurasi SMTP/enablement, sanitasi HTML notifikasi (Anti-XSS & pencegahan kebocoran payload internal), serta perilaku *fail-safe* pengiriman email.

---

## Ringkasan Eksekutif

| Total Test Case | Positif | Negatif | Keamanan | Prioritas P0 | Prioritas P1 |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **3** | 1 | 1 | 1 | 1 | 2 |

---

## Daftar Skenario Pengujian

### `TC-MAIL-001` — Membaca konfigurasi mail dan status nonaktif aman saat `MAIL_ENABLED` false
- **Kategori:** Positif
- **Prioritas:** P1 (High)
- **Komponen Target:** `core/Mailer.php` (`Mailer::isEnabled()`, `Mailer::config()`)
- **Prasyarat (*Preconditions*):**
  - Berkas `config/mail.php` tersedia dan environment pengujian menonaktifkan `MAIL_ENABLED`.
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Mailer::config()`.
  2. Verifikasi keberadaan kunci konfigurasi `enabled` dan `host`.
  3. Panggil `Mailer::isEnabled()`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - `Mailer::config()` mengembalikan array valid yang memuat kunci `enabled` dan `host`, serta `Mailer::isEnabled()` mengembalikan `false`.

---

### `TC-MAIL-002` — Sanitasi XSS, penyembunyian payload JSON mentah, dan pembuatan URL aksi pada `renderNotificationHtml()`
- **Kategori:** Keamanan
- **Prioritas:** P0 (Critical)
- **Komponen Target:** `core/Mailer.php` (`Mailer::renderNotificationHtml()`)
- **Data Uji (*Test Data*):**
  - `recipient_name`: `'<script>alert(1)</script>'`
  - `message`: `'Bimbingan <b>disetujui</b>'`
  - `judul`: `'Analisis "Keamanan" & Audit'`
  - `tipe`: `'skripsi'`
  - `target_url`: `'/mahasiswa/skripsi/pendaftaran'`
  - `keterangan`: `'{"internal_json":true,"secret":"skip"}'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Mailer::renderNotificationHtml()` dengan data uji di atas.
  2. Periksa HTML keluaran untuk escaping tag `<script>`, label `'Sidang Skripsi'`, URL target, dan ketiadaan string `'internal_json'`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Payload XSS ter-escape menjadi `&lt;script&gt;alert(1)&lt;/script&gt;`, tidak ada tag `<script>` mentah, keterangan JSON internal tidak bocor ke email, dan URL `/mahasiswa/skripsi/pendaftaran` terpasang dengan benar.

---

### `TC-MAIL-003` — Perilaku *fail-safe* `sendNotification()` saat mailer nonaktif atau email tidak valid
- **Kategori:** Negatif
- **Prioritas:** P1 (High)
- **Komponen Target:** `core/Mailer.php` (`Mailer::sendNotification()`)
- **Data Uji (*Test Data*):**
  - Email tidak valid: `'invalid-email'`
  - Email valid saat mailer nonaktif: `'mahasiswa@pnj.ac.id'`
- **Langkah Pengujian (*Test Steps*):**
  1. Panggil `Mailer::sendNotification('invalid-email', 'Mahasiswa', ['message' => 'Test'])`.
  2. Panggil `Mailer::sendNotification('mahasiswa@pnj.ac.id', 'Mahasiswa', ['message' => 'Test'])`.
- **Hasil yang Diharapkan (*Expected Result*):**
  - Kedua pemanggilan mengembalikan `false` secara aman tanpa melempar *exception*.

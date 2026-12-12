# Spesifikasi Test Case: Upload MIME Detection Fallback

- **Modul:** Validasi Upload File & Fallback `ext-fileinfo` (`controllers/Profile.php`, `controllers/admin/PendaftaranSempro.php`, `controllers/mahasiswa/PendaftaranSempro.php`, `controllers/mahasiswa/RevisiSempro.php`)
- **Skrip Otomatis:** `test/unit-test/case/UploadMimeDetectionTest.php`
- **Group CLI:** `--group=upload-mime-detection` (alias: `mime`)

| ID | Kategori | Prioritas | Ringkasan Skenario | Hasil yang Diharapkan |
|---|---|---|---|---|
| `TC-MIME-001` | Positif | P0 | `Profile::detectMimeType()` mendeteksi magic bytes PDF, JPEG, PNG, dan WEBP | Mengembalikan `application/pdf`, `image/jpeg`, `image/png`, dan `image/webp` secara akurat dari header biner berkas. |
| `TC-MIME-002` | Keamanan | P0 | Penolakan file teks/PHP yang menyamar dengan ekstensi `.pdf` pada 4 controller upload | Seluruh controller menolak mengenali file teks `<?php ... ?>` sebagai `application/pdf` maupun MIME gambar yang diizinkan. |
| `TC-MIME-003` | Boundary | P1 | Penanganan file tidak ada pada `detectMimeType()` | Fallback ekstensi mengembalikan MIME terpetakan (`.pdf` -> `application/pdf`) atau `application/octet-stream` untuk ekstensi tak dikenal tanpa fatal error. |
| `TC-MIME-004` | Positif | P0 | Konsistensi deteksi header `%PDF-1.7` pada `AdminPendaftaranSempro`, `MahasiswaPendaftaranSempro`, dan `MahasiswaRevisiSempro` | Ketiga controller mengembalikan `application/pdf` secara konsisten. |

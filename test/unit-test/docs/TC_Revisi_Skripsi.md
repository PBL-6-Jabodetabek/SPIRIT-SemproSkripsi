# Spesifikasi Test Case — Revisi Skripsi Multi-Role (Mahasiswa, Dosen, Admin)

- **Modul:**
  - Mahasiswa: `controllers/mahasiswa/RevisiSkripsi.php`, `models/MahasiswaRevisiSkripsiModel.php`
  - Dosen: `controllers/dosen/RevisiSkripsi.php`, `models/DosenRevisiSkripsiModel.php`
  - Admin: `controllers/admin/RevisiSkripsi.php`, `models/AdminRevisiSkripsiModel.php`
- **Skrip Uji:** `test/unit-test/case/RevisiSkripsiTest.php`
- **Grup CLI Runner:** `revisi-skripsi` (`php test/unit-test/run.php --group=revisi-skripsi`)
- **Total Test Cases:** 8 (`TC-REV-SKR-001` – `TC-REV-SKR-008`)

---

## Matriks Test Cases

| ID | Kategori | Prioritas | Target | Prasyarat | Langkah & Data Uji | Hasil yang Diharapkan |
|---|---|---|---|---|---|---|
| `TC-REV-SKR-001` | RBAC | P0 | 3 Controller `RevisiSkripsi` + `Admin\RevisiSkripsi::legacyRedirect()` | Sesi tamu, `admin`, `dosen`, `mahasiswa` | Uji konstruktor seluruh controller untuk setiap role serta panggil `legacyRedirect()` sebagai admin. | Tamu `/login`; lintas role HTTP `403`; `legacyRedirect()` mengarahkan 302 ke `/admin/skripsi/revisi`. |
| `TC-REV-SKR-002` | Negatif | P0 | `Mahasiswa\RevisiSkripsi::index()`, `ajukan()` | 1) TA berstatus `sidang_skripsi`.<br>2) TA berstatus `revisi_skripsi` dengan log catatan ketua penguji. | 1. Panggil `ajukan()` pada tahap salah.<br>2. Render `index()` dan cek `getCatatanPenguji()`.<br>3. Uji catatan kosong, tanpa file, dan file `.docx`. | Ditolak pada tahap salah, catatan kosong, tanpa file, dan non-PDF; `index()` HTTP `200` dengan catatan penguji terbaca. |
| `TC-REV-SKR-003` | Positif | P0 | `MahasiswaRevisiSkripsiModel::ajukanRevisi()`, `getRevisiSkripsi()` | TA berstatus `revisi_skripsi` | Ajukan revisi pertama, beri `catatan_dosen` (simulasi tolak), lalu ajukan ulang dengan draft baru. | Ajuan pertama mengembalikan `null` dan status `menunggu_review`; ajuan ulang mengembalikan path file lama dan mereset `catatan_dosen = null`. |
| `TC-REV-SKR-004` | Keamanan | P0 | `Dosen\RevisiSkripsi::index()`, `detail()` | 2 record revisi: milik bimbingan dosen 1 & dosen 2 | Login dosen 1; cek `getDaftarRevisi()`, buka `detail($rev1Id)`, `detail($rev2Id)`, dan `detail('invalid-uuid')`. | Hanya revisi milik dosen 1 yang tampil; `detail($rev1Id)` HTTP `200`; revisi dosen 2 & UUID invalid diarahkan kembali dengan flash error. |
| `TC-REV-SKR-005` | Negatif | P0 | `Dosen\RevisiSkripsi::tolak()` & `tolakRevisi()` | Login dosen 1; revisi menunggu review | Kirim `catatan_dosen` kosong lalu kirim catatan perbaikan valid. | Catatan kosong ditolak; catatan valid menyimpan `catatan_dosen`, menjaga `revisi.status = false` dan `tugas_akhir.status = 'revisi_skripsi'`. |
| `TC-REV-SKR-006` | Positif | P0 | `Dosen\RevisiSkripsi::terima()` & `terimaRevisi()` | Login dosen 1 | Setujui revisi 1 via `terima($rev1Id)`, lalu coba `terima($rev2Id)` milik dosen lain. | Revisi 1 berstatus `true` dan `tugas_akhir.status` maju ke `lulus`; upaya pada revisi dosen lain ditolak (Anti-IDOR). |
| `TC-REV-SKR-007` | Positif | P0 | `Admin\RevisiSkripsi::index()`, `create()`, `store()`, `update()` | Login admin | Render `index()` & `create()`, uji `store()` invalid & valid (`status=1`), lalu `update()` toggle `status=1` <-> `status=0`. | `store()` invalid ditolak; `store()` valid dengan `status=1` memajukan TA ke `lulus`; `update()` menyinkronkan `revisi_skripsi` <-> `lulus`. |
| `TC-REV-SKR-008` | Positif | P1 | `Admin\RevisiSkripsi::detail()`, `edit()`, `delete()` | Login admin | Uji `detail`/`edit` dengan `'bukan-uuid'` dan UUID valid, lalu hapus via `delete($rev1Id)`. | UUID invalid diarahkan dengan flash error; UUID valid HTTP `200`; `delete()` menghapus record revisi skripsi (`getById() === null`). |

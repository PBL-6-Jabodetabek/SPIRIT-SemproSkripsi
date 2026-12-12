# Spesifikasi Test Case: Core Components (`Router`, `Env`, `Loader`)

- **Modul:** Core Engine (`core/Router.php`, `core/Env.php`, `core/Loader.php`)
- **Skrip Otomatis:** `test/unit-test/case/CoreComponentsTest.php`
- **Group CLI:** `--group=core-components` (alias: `core`, `router`)

| ID | Kategori | Prioritas | Ringkasan Skenario | Hasil yang Diharapkan |
|---|---|---|---|---|
| `TC-CORE-001` | Positif | P0 | `Router::group()`, parameter dinamis `{category}/{id}`, dan `Router::current()` | Rute cocok, parameter diteruskan berurutan, dan `Router::current()['path']` menyimpan pola rute aktif. |
| `TC-CORE-002` | Negatif | P0 | Penegakan HTTP 405 Method Not Allowed & handler `Router::fallback()` | Akses `GET` ke rute `POST`-only mengembalikan HTTP 405 beserta header `Allow: POST`; URI tidak terdaftar memicu `fallback()`. |
| `TC-CORE-003` | Keamanan | P0 | Verifikasi Anti-CSRF via header `HTTP_X_CSRF_TOKEN` pada `Router::dispatch()` | Token salah ditolak HTTP 403; token sesi valid via header mengizinkan handler `POST` berjalan. |
| `TC-CORE-004` | Positif | P1 | Registrasi 12 rute CRUD oleh `Router::resource()` | Mendaftarkan seluruh 12 kombinasi URI CRUD (`index`, `create`, `store`, `detail`, `edit`, `update`, `delete`). |
| `TC-CORE-005` | Positif | P1 | Parsing berkas `.env` pada `loadEnv()` & konversi tipe di `env()` | Mengabaikan komentar `#`, membersihkan tanda kutip, tidak menimpa env yang sudah ada, dan mengonversi `(true)`/`false`/`null`/default. |
| `TC-CORE-006` | Positif | P1 | Ekstraksi variabel view pada `Loader::view()` | Mengekstrak array `$data` ke scope template PHP dan merender output tanpa error. |
| `TC-CORE-007` | Positif | P1 | Pemetaan file aplikasi & prosedur pada `TestFailureDiagnostics::formatFailureDetails()` | Memetakan file `[Controller]`/`[Model]`/`[Core]` serta `Origin` prosedur aplikasi saat exception dilempar. |

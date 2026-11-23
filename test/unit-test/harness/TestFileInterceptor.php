<?php

declare(strict_types=1);

/**
 * Stream wrapper in-memory untuk:
 * 1) Menandai config/database.php telah di-include tanpa menyentuh file asli
 * 2) Menginstrumentasi header(), http_response_code(), dan exit() pada file Controller di memori
 * 3) Menangani class aliasing agar controller dengan nama identik (contoh: PengajuanJudul, TopikDosen)
 *    dapat berjalan serentak dalam satu runtime PHP tanpa fatal collision.
 */
class TestFileInterceptor
{
    public $context;
    private $handle = null;
    private ?string $content = null;
    private int $pos = 0;

    private static function unwrap(): void
    {
        @stream_wrapper_restore('file');
    }

    private static function wrap(): void
    {
        @stream_wrapper_unregister('file');
        @stream_wrapper_register('file', self::class);
    }

    public function stream_open(string $path, string $mode, int $options, ?string &$opened_path): bool
    {
        self::unwrap();
        $real = realpath($path) ?: $path;
        $norm = str_replace('\\', '/', $real);

        if (str_ends_with($norm, '/config/database.php')) {
            $this->content = '<?php global $conn; ';
            $this->pos     = 0;
            $opened_path   = $real;
            self::wrap();
            return true;
        }

        if (str_contains($norm, '/models/') && str_ends_with($norm, '.php')) {
            $raw = (string)file_get_contents($real);
            $raw = preg_replace('/\bprivate\s+PDO\s+\$db\s*;/', 'private $db;', $raw);
            $this->content = $raw;
            $this->pos     = 0;
            $opened_path   = $real;
            self::wrap();
            return true;
        }

        if (str_contains($norm, '/controllers/') && str_ends_with($norm, '.php')) {
            $raw = @file_get_contents($real);
            if ($raw === false) {
                self::wrap();
                return false;
            }
            // Rename class Dosen/Mahasiswa di root controllers/ jika bentrok dengan controllers/admin/
            if (str_ends_with($norm, '/controllers/Dosen.php')) {
                $raw = preg_replace('/\bclass\s+Dosen\b/', 'class PublicDosenRedirectController', $raw);
            } elseif (str_ends_with($norm, '/controllers/Mahasiswa.php')) {
                $raw = preg_replace('/\bclass\s+Mahasiswa\b/', 'class PublicMahasiswaRedirectController', $raw);
            } elseif (str_ends_with($norm, '/controllers/admin/TopikDosen.php')) {
                $raw = preg_replace('/\bclass\s+TopikDosen\b/', 'class AdminTopikDosen', $raw);
                $raw .= "\nif (!class_exists('TopikDosen', false)) { class_alias('AdminTopikDosen', 'TopikDosen'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/TopikDosen.php')) {
                $raw = preg_replace('/\bclass\s+TopikDosen\b/', 'class DosenTopikDosen', $raw);
                $raw .= "\nif (!class_exists('TopikDosen', false)) { class_alias('DosenTopikDosen', 'TopikDosen'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/TopikDosen.php')) {
                $raw = preg_replace('/\bclass\s+TopikDosen\b/', 'class MahasiswaTopikDosen', $raw);
                $raw .= "\nif (!class_exists('TopikDosen', false)) { class_alias('MahasiswaTopikDosen', 'TopikDosen'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/PengajuanJudul.php')) {
                $raw = preg_replace('/\bclass\s+PengajuanJudul\b/', 'class AdminPengajuanJudul', $raw);
                $raw .= "\nif (!class_exists('PengajuanJudul', false)) { class_alias('AdminPengajuanJudul', 'PengajuanJudul'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/PengajuanJudul.php')) {
                $raw = preg_replace('/\bclass\s+PengajuanJudul\b/', 'class DosenPengajuanJudul', $raw);
                $raw .= "\nif (!class_exists('PengajuanJudul', false)) { class_alias('DosenPengajuanJudul', 'PengajuanJudul'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/PengajuanJudul.php')) {
                $raw = preg_replace('/\bclass\s+PengajuanJudul\b/', 'class MahasiswaPengajuanJudul', $raw);
                $raw .= "\nif (!class_exists('PengajuanJudul', false)) { class_alias('MahasiswaPengajuanJudul', 'PengajuanJudul'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/PenjadwalanSempro.php')) {
                $raw = preg_replace('/\bclass\s+PenjadwalanSempro\b/', 'class AdminPenjadwalanSempro', $raw);
                $raw .= "\nif (!class_exists('PenjadwalanSempro', false)) { class_alias('AdminPenjadwalanSempro', 'PenjadwalanSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/PenjadwalanSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PenjadwalanSkripsi\b/', 'class AdminPenjadwalanSkripsi', $raw);
                $raw .= "\nif (!class_exists('PenjadwalanSkripsi', false)) { class_alias('AdminPenjadwalanSkripsi', 'PenjadwalanSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/PenjadwalanSempro.php')) {
                $raw = preg_replace('/\bclass\s+PenjadwalanSempro\b/', 'class DosenPenjadwalanSempro', $raw);
                $raw .= "\nif (!class_exists('PenjadwalanSempro', false)) { class_alias('DosenPenjadwalanSempro', 'PenjadwalanSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/PenjadwalanSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PenjadwalanSkripsi\b/', 'class DosenPenjadwalanSkripsi', $raw);
                $raw .= "\nif (!class_exists('PenjadwalanSkripsi', false)) { class_alias('DosenPenjadwalanSkripsi', 'PenjadwalanSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/PendaftaranSempro.php')) {
                $raw = preg_replace('/\bclass\s+PendaftaranSempro\b/', 'class AdminPendaftaranSempro', $raw);
                $raw .= "\nif (!class_exists('PendaftaranSempro', false)) { class_alias('AdminPendaftaranSempro', 'PendaftaranSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/PendaftaranSempro.php')) {
                $raw = preg_replace('/\bclass\s+PendaftaranSempro\b/', 'class MahasiswaPendaftaranSempro', $raw);
                $raw .= "\nif (!class_exists('PendaftaranSempro', false)) { class_alias('MahasiswaPendaftaranSempro', 'PendaftaranSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/BimbinganSempro.php')) {
                $raw = preg_replace('/\bclass\s+BimbinganSempro\b/', 'class AdminBimbinganSemproController', $raw);
                $raw .= "\nif (!class_exists('BimbinganSempro', false)) { class_alias('AdminBimbinganSemproController', 'BimbinganSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/BimbinganSempro.php')) {
                $raw = preg_replace('/\bclass\s+BimbinganSempro\b/', 'class DosenBimbinganSemproController', $raw);
                $raw .= "\nif (!class_exists('BimbinganSempro', false)) { class_alias('DosenBimbinganSemproController', 'BimbinganSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/BimbinganSempro.php')) {
                $raw = preg_replace('/\bclass\s+BimbinganSempro\b/', 'class MahasiswaBimbinganSempro', $raw);
                $raw .= "\nif (!class_exists('BimbinganSempro', false)) { class_alias('MahasiswaBimbinganSempro', 'BimbinganSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/BimbinganSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+BimbinganSkripsi\b/', 'class AdminBimbinganSkripsiController', $raw);
                $raw .= "\nif (!class_exists('BimbinganSkripsi', false)) { class_alias('AdminBimbinganSkripsiController', 'BimbinganSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/BimbinganSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+BimbinganSkripsi\b/', 'class DosenBimbinganSkripsiController', $raw);
                $raw .= "\nif (!class_exists('BimbinganSkripsi', false)) { class_alias('DosenBimbinganSkripsiController', 'BimbinganSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/BimbinganSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+BimbinganSkripsi\b/', 'class MahasiswaBimbinganSkripsi', $raw);
                $raw .= "\nif (!class_exists('BimbinganSkripsi', false)) { class_alias('MahasiswaBimbinganSkripsi', 'BimbinganSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/PenilaianSempro.php')) {
                $raw = preg_replace('/\bclass\s+PenilaianSempro\b/', 'class AdminPenilaianSemproController', $raw);
                $raw .= "\nif (!class_exists('PenilaianSempro', false)) { class_alias('AdminPenilaianSemproController', 'PenilaianSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/PenilaianSempro.php')) {
                $raw = preg_replace('/\bclass\s+PenilaianSempro\b/', 'class DosenPenilaianSemproController', $raw);
                $raw .= "\nif (!class_exists('PenilaianSempro', false)) { class_alias('DosenPenilaianSemproController', 'PenilaianSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/HasilSeminar.php')) {
                $raw = preg_replace('/\bclass\s+HasilSeminar\b/', 'class AdminHasilSeminarController', $raw);
                $raw .= "\nif (!class_exists('HasilSeminar', false)) { class_alias('AdminHasilSeminarController', 'HasilSeminar'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/HasilSeminar.php')) {
                $raw = preg_replace('/\bclass\s+HasilSeminar\b/', 'class DosenHasilSeminarController', $raw);
                $raw .= "\nif (!class_exists('HasilSeminar', false)) { class_alias('DosenHasilSeminarController', 'HasilSeminar'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/RevisiSempro.php')) {
                $raw = preg_replace('/\bclass\s+RevisiSempro\b/', 'class MahasiswaRevisiSemproController', $raw);
                $raw .= "\nif (!class_exists('RevisiSempro', false)) { class_alias('MahasiswaRevisiSemproController', 'RevisiSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/RevisiSempro.php')) {
                $raw = preg_replace('/\bclass\s+RevisiSempro\b/', 'class DosenRevisiSemproController', $raw);
                $raw .= "\nif (!class_exists('RevisiSempro', false)) { class_alias('DosenRevisiSemproController', 'RevisiSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/RevisiSempro.php')) {
                $raw = preg_replace('/\bclass\s+RevisiSempro\b/', 'class AdminRevisiSemproController', $raw);
                $raw .= "\nif (!class_exists('RevisiSempro', false)) { class_alias('AdminRevisiSemproController', 'RevisiSempro'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/PengajuanSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PengajuanSkripsi\b/', 'class MahasiswaPengajuanSkripsiController', $raw);
                $raw .= "\nif (!class_exists('PengajuanSkripsi', false)) { class_alias('MahasiswaPengajuanSkripsiController', 'PengajuanSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/PengajuanSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PengajuanSkripsi\b/', 'class DosenPengajuanSkripsiController', $raw);
                $raw .= "\nif (!class_exists('PengajuanSkripsi', false)) { class_alias('DosenPengajuanSkripsiController', 'PengajuanSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/PendaftaranSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PendaftaranSkripsi\b/', 'class MahasiswaPendaftaranSkripsiController', $raw);
                $raw .= "\nif (!class_exists('PendaftaranSkripsi', false)) { class_alias('MahasiswaPendaftaranSkripsiController', 'PendaftaranSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/PendaftaranSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PendaftaranSkripsi\b/', 'class AdminPendaftaranSkripsiController', $raw);
                $raw .= "\nif (!class_exists('PendaftaranSkripsi', false)) { class_alias('AdminPendaftaranSkripsiController', 'PendaftaranSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/PenilaianSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PenilaianSkripsi\b/', 'class AdminPenilaianSkripsiController', $raw);
                $raw .= "\nif (!class_exists('PenilaianSkripsi', false)) { class_alias('AdminPenilaianSkripsiController', 'PenilaianSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/PenilaianSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+PenilaianSkripsi\b/', 'class DosenPenilaianSkripsiController', $raw);
                $raw .= "\nif (!class_exists('PenilaianSkripsi', false)) { class_alias('DosenPenilaianSkripsiController', 'PenilaianSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/HasilSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+HasilSkripsi\b/', 'class AdminHasilSkripsiController', $raw);
                $raw .= "\nif (!class_exists('HasilSkripsi', false)) { class_alias('AdminHasilSkripsiController', 'HasilSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/HasilSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+HasilSkripsi\b/', 'class DosenHasilSkripsiController', $raw);
                $raw .= "\nif (!class_exists('HasilSkripsi', false)) { class_alias('DosenHasilSkripsiController', 'HasilSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/HasilSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+HasilSkripsi\b/', 'class MahasiswaHasilSkripsiController', $raw);
                $raw .= "\nif (!class_exists('HasilSkripsi', false)) { class_alias('MahasiswaHasilSkripsiController', 'HasilSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/mahasiswa/RevisiSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+RevisiSkripsi\b/', 'class MahasiswaRevisiSkripsiController', $raw);
                $raw .= "\nif (!class_exists('RevisiSkripsi', false)) { class_alias('MahasiswaRevisiSkripsiController', 'RevisiSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/dosen/RevisiSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+RevisiSkripsi\b/', 'class DosenRevisiSkripsiController', $raw);
                $raw .= "\nif (!class_exists('RevisiSkripsi', false)) { class_alias('DosenRevisiSkripsiController', 'RevisiSkripsi'); }\n";
            } elseif (str_ends_with($norm, '/controllers/admin/RevisiSkripsi.php')) {
                $raw = preg_replace('/\bclass\s+RevisiSkripsi\b/', 'class AdminRevisiSkripsiController', $raw);
                $raw .= "\nif (!class_exists('RevisiSkripsi', false)) { class_alias('AdminRevisiSkripsiController', 'RevisiSkripsi'); }\n";
            }
            // Instrumentasi header(), http_response_code(), dan exit di memori
            $raw = preg_replace('/\bheader\s*\(/', '\\TestRuntime::header(', $raw);
            $raw = preg_replace('/\bhttp_response_code\s*\(/', '\\TestRuntime::httpResponseCode(', $raw);
            $raw = preg_replace('/\bexit\s*(?:\(\s*([^)]*)\s*\))?\s*;/', '\\TestRuntime::terminate($1);', $raw);
            $raw = preg_replace(
                '/catch\s*\(\s*\\\\?Throwable\s+(\$[a-zA-Z0-9_]+)\s*\)\s*\{/',
                'catch (Throwable $1) { if ($1 instanceof \\TestExitException) { throw $1; }',
                $raw
            );

            $this->content = $raw;
            $this->pos     = 0;
            $opened_path   = $real;
            self::wrap();
            return true;
        }

        $this->handle = fopen($path, $mode);
        if ($this->handle) {
            $opened_path = $real;
        }
        self::wrap();
        return (bool)$this->handle;
    }

    public function stream_read(int $count): string|false
    {
        if ($this->content !== null) {
            $chunk     = substr($this->content, $this->pos, $count);
            $this->pos += strlen($chunk);
            return $chunk;
        }
        return fread($this->handle, $count);
    }

    public function stream_eof(): bool
    {
        if ($this->content !== null) {
            return $this->pos >= strlen($this->content);
        }
        return feof($this->handle);
    }

    public function stream_stat(): array|false
    {
        if ($this->content !== null) {
            return [
                'size'  => strlen($this->content),
                'mode'  => 0100644,
                'mtime' => time(),
            ];
        }
        return fstat($this->handle);
    }

    public function url_stat(string $path, int $flags): array|false
    {
        self::unwrap();
        $res = @stat($path);
        self::wrap();
        return $res;
    }

    public function stream_close(): void
    {
        if ($this->handle !== null) {
            fclose($this->handle);
            $this->handle = null;
        }
    }

    public function stream_set_option(int $option, int $arg1, ?int $arg2): bool
    {
        return false;
    }

    public static function install(): void
    {
        self::wrap();
    }
}


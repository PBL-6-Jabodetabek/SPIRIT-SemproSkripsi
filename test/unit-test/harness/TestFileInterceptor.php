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
    /**
     * Peta suffix file controller ke [namaKelasAsli, namaKelasAliasUnik] agar seluruh
     * controller lintas role (admin/dosen/mahasiswa) dapat dimuat serentak tanpa tabrakan simbol.
     */
    private const CONTROLLER_ALIASES = [
        '/controllers/admin/TopikDosen.php'          => ['TopikDosen', 'AdminTopikDosen'],
        '/controllers/dosen/TopikDosen.php'          => ['TopikDosen', 'DosenTopikDosen'],
        '/controllers/mahasiswa/TopikDosen.php'      => ['TopikDosen', 'MahasiswaTopikDosen'],
        '/controllers/admin/PengajuanJudul.php'      => ['PengajuanJudul', 'AdminPengajuanJudul'],
        '/controllers/dosen/PengajuanJudul.php'      => ['PengajuanJudul', 'DosenPengajuanJudul'],
        '/controllers/mahasiswa/PengajuanJudul.php'  => ['PengajuanJudul', 'MahasiswaPengajuanJudul'],
        '/controllers/admin/PenjadwalanSempro.php'   => ['PenjadwalanSempro', 'AdminPenjadwalanSempro'],
        '/controllers/admin/PenjadwalanSkripsi.php'  => ['PenjadwalanSkripsi', 'AdminPenjadwalanSkripsi'],
        '/controllers/dosen/PenjadwalanSempro.php'   => ['PenjadwalanSempro', 'DosenPenjadwalanSempro'],
        '/controllers/dosen/PenjadwalanSkripsi.php'  => ['PenjadwalanSkripsi', 'DosenPenjadwalanSkripsi'],
        '/controllers/admin/PendaftaranSempro.php'   => ['PendaftaranSempro', 'AdminPendaftaranSempro'],
        '/controllers/mahasiswa/PendaftaranSempro.php' => ['PendaftaranSempro', 'MahasiswaPendaftaranSempro'],
        '/controllers/admin/BimbinganSempro.php'     => ['BimbinganSempro', 'AdminBimbinganSemproController'],
        '/controllers/dosen/BimbinganSempro.php'     => ['BimbinganSempro', 'DosenBimbinganSemproController'],
        '/controllers/mahasiswa/BimbinganSempro.php' => ['BimbinganSempro', 'MahasiswaBimbinganSempro'],
        '/controllers/admin/BimbinganSkripsi.php'    => ['BimbinganSkripsi', 'AdminBimbinganSkripsiController'],
        '/controllers/dosen/BimbinganSkripsi.php'    => ['BimbinganSkripsi', 'DosenBimbinganSkripsiController'],
        '/controllers/mahasiswa/BimbinganSkripsi.php' => ['BimbinganSkripsi', 'MahasiswaBimbinganSkripsi'],
        '/controllers/admin/PenilaianSempro.php'     => ['PenilaianSempro', 'AdminPenilaianSemproController'],
        '/controllers/dosen/PenilaianSempro.php'     => ['PenilaianSempro', 'DosenPenilaianSemproController'],
        '/controllers/admin/HasilSeminar.php'        => ['HasilSeminar', 'AdminHasilSeminarController'],
        '/controllers/dosen/HasilSeminar.php'        => ['HasilSeminar', 'DosenHasilSeminarController'],
        '/controllers/mahasiswa/RevisiSempro.php'    => ['RevisiSempro', 'MahasiswaRevisiSemproController'],
        '/controllers/dosen/RevisiSempro.php'        => ['RevisiSempro', 'DosenRevisiSemproController'],
        '/controllers/admin/RevisiSempro.php'        => ['RevisiSempro', 'AdminRevisiSemproController'],
        '/controllers/dosen/PengajuanSkripsi.php'    => ['PengajuanSkripsi', 'DosenPengajuanSkripsiController'],
        '/controllers/mahasiswa/PendaftaranSkripsi.php' => ['PendaftaranSkripsi', 'MahasiswaPendaftaranSkripsiController'],
        '/controllers/admin/PendaftaranSkripsi.php'  => ['PendaftaranSkripsi', 'AdminPendaftaranSkripsiController'],
        '/controllers/admin/PenilaianSkripsi.php'    => ['PenilaianSkripsi', 'AdminPenilaianSkripsiController'],
        '/controllers/dosen/PenilaianSkripsi.php'    => ['PenilaianSkripsi', 'DosenPenilaianSkripsiController'],
        '/controllers/admin/HasilSkripsi.php'        => ['HasilSkripsi', 'AdminHasilSkripsiController'],
        '/controllers/dosen/HasilSkripsi.php'        => ['HasilSkripsi', 'DosenHasilSkripsiController'],
        '/controllers/mahasiswa/HasilSkripsi.php'    => ['HasilSkripsi', 'MahasiswaHasilSkripsiController'],
        '/controllers/mahasiswa/RevisiSkripsi.php'   => ['RevisiSkripsi', 'MahasiswaRevisiSkripsiController'],
        '/controllers/dosen/RevisiSkripsi.php'       => ['RevisiSkripsi', 'DosenRevisiSkripsiController'],
        '/controllers/admin/RevisiSkripsi.php'       => ['RevisiSkripsi', 'AdminRevisiSkripsiController'],
    ];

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
            $raw = @file_get_contents($real);
            if ($raw === false) {
                self::wrap();
                return false;
            }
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
            foreach (self::CONTROLLER_ALIASES as $suffix => [$originalClass, $aliasClass]) {
                if (str_ends_with($norm, $suffix)) {
                    $raw = preg_replace('/\bclass\s+' . preg_quote($originalClass, '/') . '\b/', 'class ' . $aliasClass, $raw);
                    $raw .= "\nif (!class_exists('{$originalClass}', false)) { class_alias('{$aliasClass}', '{$originalClass}'); }\n";
                    break;
                }
            }
            // Instrumentasi header(), http_response_code(), exit(), dan die() di memori
            $raw = preg_replace('/(?<!->|::|function\s)\bheader\s*\(/', '\\TestRuntime::header(', $raw);
            $raw = preg_replace('/(?<!->|::|function\s)\bhttp_response_code\s*\(/', '\\TestRuntime::httpResponseCode(', $raw);
            $raw = preg_replace('/\b(?:exit|die)\s*(?:\(\s*([^)]*)\s*\))?\s*;/', '\\TestRuntime::terminate($1);', $raw);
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

    public function stream_write(string $data): int|false
    {
        if ($this->handle !== null) {
            return fwrite($this->handle, $data);
        }
        return false;
    }

    public function stream_tell(): int
    {
        if ($this->content !== null) {
            return $this->pos;
        }
        return $this->handle !== null ? (int) ftell($this->handle) : 0;
    }

    public function stream_seek(int $offset, int $whence = SEEK_SET): bool
    {
        if ($this->handle !== null) {
            return fseek($this->handle, $offset, $whence) === 0;
        }
        return false;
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


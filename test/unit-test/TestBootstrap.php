<?php

declare(strict_types=1);

ob_start();

if (!defined('BASE_URL')) {
    define('BASE_URL', '');
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

/**
 * Exception internal untuk menangkap pemanggilan exit/die dari Controller tanpa menghentikan proses test runner.
 */
class TestExitException extends Exception {}

/**
 * Representasi respons eksekusi Controller pada lingkungan pengujian Backend.
 */
class TestResponse
{
    public int $statusCode;
    public array $headers;
    public ?string $redirectUrl;
    public string $body;
    public array $session;

    public function __construct(int $statusCode, array $headers, ?string $redirectUrl, string $body, array $session)
    {
        $this->statusCode  = $statusCode;
        $this->headers     = $headers;
        $this->redirectUrl = $redirectUrl;
        $this->body        = $body;
        $this->session     = $session;
    }
}

/**
 * Runtime hook untuk menangkap header(), http_response_code(), dan exit() dari Controller.
 */
class TestRuntime
{
    public static array $headers = [];
    public static int $statusCode = 200;

    public static function reset(): void
    {
        self::$headers    = [];
        self::$statusCode = 200;
    }

    public static function header(string $header, bool $replace = true, int $responseCode = 0): void
    {
        if ($replace) {
            $prefix = strtolower( strtok($header, ':') ?: '' );
            self::$headers = array_values(array_filter(
                self::$headers,
                fn(string $h) => strtolower(strtok($h, ':') ?: '') !== $prefix
            ));
        }
        self::$headers[] = $header;

        if ($responseCode > 0) {
            self::$statusCode = $responseCode;
        } elseif (stripos($header, 'Location:') === 0 && self::$statusCode === 200) {
            self::$statusCode = 302;
        }
    }

    public static function httpResponseCode(?int $code = null): int
    {
        if ($code !== null) {
            self::$statusCode = $code;
        }
        return self::$statusCode;
    }

    public static function terminate($status = 0): never
    {
        throw new TestExitException((string)$status);
    }

    public static function getRedirectUrl(): ?string
    {
        foreach (self::$headers as $h) {
            if (stripos($h, 'Location:') === 0) {
                return trim(substr($h, strlen('Location:')));
            }
        }
        return null;
    }

    /**
     * Mengeksekusi closure Controller dan menangkap output, redirect, status HTTP, serta session.
     */
    public static function run(callable $callback): TestResponse
    {
        self::reset();
        $level = ob_get_level();
        ob_start();
        try {
            $callback();
        } catch (TestExitException $e) {
            // Normal controller exit after redirect or error view
        } finally {
            $outputs = [];
            while (ob_get_level() > $level) {
                $outputs[] = (string)ob_get_clean();
            }
            $body = implode('', array_reverse($outputs));
        }

        return new TestResponse(
            self::$statusCode,
            self::$headers,
            self::getRedirectUrl(),
            $body,
            $_SESSION ?? []
        );
    }
}

/**
 * In-Memory Stateful Database Engine untuk menguji seluruh Model & Controller SPIRIT Academic
 * secara deterministik (mendukung transaksi, constraint VARCHAR/UNIQUE/FK, soft-delete, dan pencarian ILIKE).
 */
class TestMockPDO extends PDO
{
    public array $tables = [
        'users'       => [],
        'prodi'       => [],
        'dosen'       => [],
        'mahasiswa'   => [],
        'admin'       => [],
        'audit_trail' => [],
    ];

    private bool $inTx = false;
    private ?array $txSnapshot = null;
    private static array $cachedHashes = [];

    private static function hash(string $plain): string
    {
        if (!isset(self::$cachedHashes[$plain])) {
            self::$cachedHashes[$plain] = password_hash($plain, PASSWORD_BCRYPT);
        }
        return self::$cachedHashes[$plain];
    }

    public function __construct()
    {
        // Tidak memanggil parent::__construct() agar bekerja murni di memori
        $this->resetSeedData();
    }

    public function resetSeedData(): void
    {
        $now = '2026-10-29 08:00:00';

        $prodiTiId  = '11111111-1111-4111-8111-111111111101';
        $prodiTmdId = '11111111-1111-4111-8111-111111111102';
        $prodiTmjId = '11111111-1111-4111-8111-111111111103';
        $prodiRksId = '11111111-1111-4111-8111-111111111104';
        $prodiTkjId = '11111111-1111-4111-8111-111111111105';

        $this->tables['prodi'] = [
            $prodiTiId => [
                'id'         => $prodiTiId,
                'kode_prodi' => 'TI',
                'nama_prodi' => 'Teknik Informatika',
                'jenjang'    => 'D4',
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            $prodiTmdId => [
                'id'         => $prodiTmdId,
                'kode_prodi' => 'TMD',
                'nama_prodi' => 'Teknik Multimedia Digital',
                'jenjang'    => 'D4',
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            $prodiTmjId => [
                'id'         => $prodiTmjId,
                'kode_prodi' => 'TMJ',
                'nama_prodi' => 'Teknik Multimedia dan Jaringan',
                'jenjang'    => 'D4',
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            $prodiRksId => [
                'id'         => $prodiRksId,
                'kode_prodi' => 'RKS',
                'nama_prodi' => 'Rekayasa Keamanan Siber',
                'jenjang'    => 'D4',
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ],
            $prodiTkjId => [
                'id'         => $prodiTkjId,
                'kode_prodi' => 'TKJ',
                'nama_prodi' => 'Teknik Komputer dan Jaringan',
                'jenjang'    => 'D1',
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ];

        $adminUserId   = '22222222-2222-4222-8222-222222222201';
        $dosen1UserId  = '22222222-2222-4222-8222-222222222202';
        $dosen2UserId  = '22222222-2222-4222-8222-222222222203';
        $mhs1UserId    = '22222222-2222-4222-8222-222222222204';
        $mhs2UserId    = '22222222-2222-4222-8222-222222222205';
        $inactiveUid   = '22222222-2222-4222-8222-222222222206';
        $deletedUid    = '22222222-2222-4222-8222-222222222207';
        $unlinkedDsnUid = '22222222-2222-4222-8222-222222222208';
        $unlinkedMhsUid = '22222222-2222-4222-8222-222222222209';
        $unsupportedUid = '22222222-2222-4222-8222-222222222210';

        $this->tables['users'] = [
            $adminUserId => [
                'id'            => $adminUserId,
                'email'         => 'admin@spirit.ac.id',
                'password_hash' => self::hash('admin#123'),
                'role'          => 'admin',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $dosen1UserId => [
                'id'            => $dosen1UserId,
                'email'         => 'dosen@spirit.ac.id',
                'password_hash' => self::hash('dosen#123'),
                'role'          => 'dosen',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $dosen2UserId => [
                'id'            => $dosen2UserId,
                'email'         => 'dosen2@spirit.ac.id',
                'password_hash' => self::hash('dosen#123'),
                'role'          => 'dosen',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $mhs1UserId => [
                'id'            => $mhs1UserId,
                'email'         => 'mahasiswa@spirit.ac.id',
                'password_hash' => self::hash('mahasiswa#123'),
                'role'          => 'mahasiswa',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $mhs2UserId => [
                'id'            => $mhs2UserId,
                'email'         => 'mahasiswa2@spirit.ac.id',
                'password_hash' => self::hash('mahasiswa#123'),
                'role'          => 'mahasiswa',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $inactiveUid => [
                'id'            => $inactiveUid,
                'email'         => 'nonaktif@spirit.ac.id',
                'password_hash' => self::hash('dosen#123'),
                'role'          => 'dosen',
                'is_active'     => false,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $deletedUid => [
                'id'            => $deletedUid,
                'email'         => 'deleted@spirit.ac.id',
                'password_hash' => self::hash('dosen#123'),
                'role'          => 'dosen',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => '2026-10-29 09:00:00',
            ],
            $unlinkedDsnUid => [
                'id'            => $unlinkedDsnUid,
                'email'         => 'dosen.unlinked@spirit.ac.id',
                'password_hash' => self::hash('dosen#123'),
                'role'          => 'dosen',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $unlinkedMhsUid => [
                'id'            => $unlinkedMhsUid,
                'email'         => 'mhs.unlinked@spirit.ac.id',
                'password_hash' => self::hash('mahasiswa#123'),
                'role'          => 'mahasiswa',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
            $unsupportedUid => [
                'id'            => $unsupportedUid,
                'email'         => 'guest@spirit.ac.id',
                'password_hash' => self::hash('guest#123'),
                'role'          => 'guest',
                'is_active'     => true,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ],
        ];

        $this->tables['admin'] = [
            '33333333-3333-4333-8333-333333333301' => [
                'id'           => '33333333-3333-4333-8333-333333333301',
                'user_id'      => $adminUserId,
                'nama_lengkap' => 'Super Administrator',
                'created_at'   => $now,
                'updated_at'   => null,
                'deleted_at'   => null,
            ],
        ];

        $dosen1Id = '44444444-4444-4444-8444-444444444401';
        $dosen2Id = '44444444-4444-4444-8444-444444444402';

        $this->tables['dosen'] = [
            $dosen1Id => [
                'id'             => $dosen1Id,
                'nip'            => '198501012010121001',
                'nidn'           => '0001018501',
                'nama_lengkap'   => 'Budi Santoso',
                'gelar_depan'    => 'Dr.',
                'gelar_belakang' => 'S.Kom., M.T.',
                'peminatan'      => 'Rekayasa Perangkat Lunak',
                'prodi_id'       => $prodiTiId,
                'user_id'        => $dosen1UserId,
                'created_at'     => $now,
                'updated_at'     => null,
                'deleted_at'     => null,
            ],
            $dosen2Id => [
                'id'             => $dosen2Id,
                'nip'            => '198705052012122002',
                'nidn'           => '0005058702',
                'nama_lengkap'   => 'Ratna Sari',
                'gelar_depan'    => null,
                'gelar_belakang' => 'M.Kom.',
                'peminatan'      => 'Multimedia Interaktif',
                'prodi_id'       => $prodiTmdId,
                'user_id'        => $dosen2UserId,
                'created_at'     => $now,
                'updated_at'     => null,
                'deleted_at'     => null,
            ],
        ];

        $mhs1Id = '55555555-5555-4555-8555-555555555501';
        $mhs2Id = '55555555-5555-4555-8555-555555555502';

        $this->tables['mahasiswa'] = [
            $mhs1Id => [
                'id'           => $mhs1Id,
                'user_id'      => $mhs1UserId,
                'prodi_id'     => $prodiTiId,
                'nim'          => '2207411001',
                'nama_lengkap' => 'Ahmad Fauzi',
                'kelas'        => 'TI-6A',
                'angkatan'     => '2022',
                'alamat'       => 'Jl. Margonda Raya No. 100, Depok',
                'no_telp'      => '081234567890',
                'nama_ortu'    => 'Sulaiman',
                'no_telp_ortu' => '081298765432',
                'sertifikat'   => json_encode([['key' => 'mahasiswa/sertifikat/sample.pdf', 'name' => 'sample.pdf', 'size' => 12345, 'mime' => 'application/pdf', 'url' => 'https://s3.example.com/sample.pdf', 'uploaded_at' => $now]]),
                'kelompok_id'  => null,
                'created_at'   => $now,
                'updated_at'   => null,
                'deleted_at'   => null,
            ],
            $mhs2Id => [
                'id'           => $mhs2Id,
                'user_id'      => $mhs2UserId,
                'prodi_id'     => $prodiTmdId,
                'nim'          => '2207421002',
                'nama_lengkap' => 'Dewi Lestari',
                'kelas'        => 'TMD-6B',
                'angkatan'     => '2022',
                'alamat'       => 'Jl. Lenteng Agung Raya No. 20, Jakarta Selatan',
                'no_telp'      => '081399887766',
                'nama_ortu'    => 'Hartono',
                'no_telp_ortu' => '081311223344',
                'sertifikat'   => null,
                'kelompok_id'  => null,
                'created_at'   => $now,
                'updated_at'   => null,
                'deleted_at'   => null,
            ],
        ];

        $this->tables['audit_trail'] = [];

        $this->inTx = false;
        $this->txSnapshot = null;
    }

    public function beginTransaction(): bool
    {
        $this->inTx = true;
        $this->txSnapshot = $this->tables;
        return true;
    }

    public function commit(): bool
    {
        $this->inTx = false;
        $this->txSnapshot = null;
        return true;
    }

    public function rollBack(): bool
    {
        if ($this->inTx && $this->txSnapshot !== null) {
            $this->tables = $this->txSnapshot;
        }
        $this->inTx = false;
        $this->txSnapshot = null;
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->inTx;
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new TestMockStatement($this, $query);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $stmt = new TestMockStatement($this, $query);
        $stmt->execute([]);
        return $stmt;
    }

    private function assertMaxLen(?string $val, int $max, string $column): void
    {
        if ($val !== null && strlen($val) > $max) {
            throw new PDOException("SQLSTATE[22001]: String data, right truncated: 7 ERROR: value too long for type character varying({$max}) (column: {$column})");
        }
    }

    public function executePrepared(string $sql, array $params): array
    {
        $norm = preg_replace('/\s+/', ' ', trim($sql));
        $now  = date('Y-m-d H:i:s');

        // 1. LoginModel::findActiveUserByEmail
        if (stripos($norm, 'SELECT id, email, password_hash, role FROM users WHERE LOWER(email) = LOWER(?)') !== false) {
            $email = strtolower((string)($params[0] ?? ''));
            foreach ($this->tables['users'] as $u) {
                if (strtolower($u['email']) === $email && $u['is_active'] === true && $u['deleted_at'] === null) {
                    return [[
                        'id'            => $u['id'],
                        'email'         => $u['email'],
                        'password_hash' => $u['password_hash'],
                        'role'          => $u['role'],
                    ]];
                }
            }
            return [];
        }

        // 1B. Fallback user query for AuditTrailModel
        if (stripos($norm, 'SELECT id FROM users WHERE') !== false) {
            foreach ($this->tables['users'] as $u) {
                if ($u['deleted_at'] === null) {
                    if (stripos($norm, "role = 'admin'") !== false && $u['role'] !== 'admin') {
                        continue;
                    }
                    return [['id' => $u['id']]];
                }
            }
            return [];
        }

        // 2. ProfileModel::getProfile -> SELECT users by id
        if (stripos($norm, 'SELECT id AS user_id, email, role, is_active, created_at, updated_at FROM users') !== false) {
            $id = (string)($params[0] ?? '');
            $u  = $this->tables['users'][$id] ?? null;
            if ($u && $u['deleted_at'] === null) {
                return [[
                    'user_id'    => $u['id'],
                    'email'      => $u['email'],
                    'role'       => $u['role'],
                    'is_active'  => $u['is_active'],
                    'created_at' => $u['created_at'],
                    'updated_at' => $u['updated_at'],
                ]];
            }
            return [];
        }

        // 3. ProfileModel::getProfile -> SELECT admin by user_id
        if (stripos($norm, 'SELECT id AS admin_id, nama_lengkap FROM admin WHERE user_id = ?') !== false) {
            $uid = (string)($params[0] ?? '');
            foreach ($this->tables['admin'] as $a) {
                if ($a['user_id'] === $uid && $a['deleted_at'] === null) {
                    return [[
                        'admin_id'     => $a['id'],
                        'nama_lengkap' => $a['nama_lengkap'],
                    ]];
                }
            }
            return [];
        }

        // 4. ProfileModel::getProfile -> SELECT dosen by user_id
        if (stripos($norm, 'd.id AS dosen_id') !== false && stripos($norm, 'WHERE d.user_id = ?') !== false) {
            $uid = (string)($params[0] ?? '');
            foreach ($this->tables['dosen'] as $d) {
                if ($d['user_id'] === $uid && $d['deleted_at'] === null) {
                    $p = $this->tables['prodi'][$d['prodi_id']] ?? null;
                    return [[
                        'dosen_id'       => $d['id'],
                        'nip'            => $d['nip'],
                        'nidn'           => $d['nidn'],
                        'nama_lengkap'   => $d['nama_lengkap'],
                        'gelar_depan'    => $d['gelar_depan'],
                        'gelar_belakang' => $d['gelar_belakang'],
                        'peminatan'      => $d['peminatan'] ?? null,
                        'prodi_id'       => $d['prodi_id'],
                        'nama_prodi'     => $p['nama_prodi'] ?? null,
                        'kode_prodi'     => $p['kode_prodi'] ?? null,
                        'jenjang'        => $p['jenjang'] ?? null,
                    ]];
                }
            }
            return [];
        }

        // 5. ProfileModel::getProfile -> SELECT mahasiswa by user_id
        if (stripos($norm, 'm.id AS mahasiswa_id') !== false && stripos($norm, 'WHERE m.user_id = ?') !== false) {
            $uid = (string)($params[0] ?? '');
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['user_id'] === $uid && $m['deleted_at'] === null) {
                    $p = $this->tables['prodi'][$m['prodi_id']] ?? null;
                    return [[
                        'mahasiswa_id' => $m['id'],
                        'nim'          => $m['nim'],
                        'nama_lengkap' => $m['nama_lengkap'],
                        'kelas'        => $m['kelas'],
                        'angkatan'     => $m['angkatan'],
                        'alamat'       => $m['alamat'] ?? null,
                        'no_telp'      => $m['no_telp'] ?? null,
                        'nama_ortu'    => $m['nama_ortu'],
                        'no_telp_ortu' => $m['no_telp_ortu'],
                        'prodi_id'     => $m['prodi_id'],
                        'sertifikat'   => $m['sertifikat'],
                        'kelompok_id'  => $m['kelompok_id'],
                        'nama_prodi'   => $p['nama_prodi'] ?? null,
                        'kode_prodi'   => $p['kode_prodi'] ?? null,
                        'jenjang'      => $p['jenjang'] ?? null,
                    ]];
                }
            }
            return [];
        }

        // 6. Check existence in users (isEmailExists)
        if (stripos($norm, 'SELECT 1 FROM users WHERE LOWER(email) = LOWER(?)') !== false) {
            $email   = strtolower((string)($params[0] ?? ''));
            $exclude = $params[1] ?? null;
            foreach ($this->tables['users'] as $u) {
                if ($u['deleted_at'] === null && strtolower($u['email']) === $email) {
                    if ($exclude === null || $u['id'] !== $exclude) {
                        return [[1]];
                    }
                }
            }
            return [];
        }

        // 7. Check existence in dosen (isNipExists / isNidnExists)
        if (stripos($norm, 'SELECT 1 FROM dosen WHERE nip = ?') !== false) {
            $nip     = (string)($params[0] ?? '');
            $exclude = $params[1] ?? null;
            foreach ($this->tables['dosen'] as $d) {
                if ($d['deleted_at'] === null && $d['nip'] === $nip) {
                    if ($exclude === null || $d['id'] !== $exclude) {
                        return [[1]];
                    }
                }
            }
            return [];
        }
        if (stripos($norm, 'SELECT 1 FROM dosen WHERE nidn = ?') !== false) {
            $nidn    = (string)($params[0] ?? '');
            $exclude = $params[1] ?? null;
            foreach ($this->tables['dosen'] as $d) {
                if ($d['deleted_at'] === null && $d['nidn'] === $nidn) {
                    if ($exclude === null || $d['id'] !== $exclude) {
                        return [[1]];
                    }
                }
            }
            return [];
        }

        // 8. Check existence in mahasiswa (isNimExists)
        if (stripos($norm, 'SELECT 1 FROM mahasiswa WHERE') !== false && stripos($norm, 'nim') !== false) {
            $nim     = strtolower((string)($params[0] ?? ''));
            $exclude = $params[1] ?? null;
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['deleted_at'] === null && strtolower($m['nim']) === $nim) {
                    if ($exclude === null || $m['id'] !== $exclude) {
                        return [[1]];
                    }
                }
            }
            return [];
        }

        // 9. Check existence in prodi (isKodeProdiExists)
        if (stripos($norm, 'SELECT 1 FROM prodi WHERE LOWER(kode_prodi) = LOWER(?)') !== false) {
            $kode    = strtolower((string)($params[0] ?? ''));
            $exclude = $params[1] ?? null;
            foreach ($this->tables['prodi'] as $p) {
                if ($p['deleted_at'] === null && strtolower($p['kode_prodi']) === $kode) {
                    if ($exclude === null || $p['id'] !== $exclude) {
                        return [[1]];
                    }
                }
            }
            return [];
        }

        // 10. ProfileModel::getDefaultProdiId
        if (stripos($norm, 'SELECT id FROM prodi WHERE deleted_at IS NULL LIMIT 1') !== false) {
            foreach ($this->tables['prodi'] as $p) {
                if ($p['deleted_at'] === null) {
                    return [['id' => $p['id']]];
                }
            }
            return [];
        }

        // 11. DosenModel::getAllProdi / MahasiswaModel::getAllProdi
        if (stripos($norm, 'SELECT id, kode_prodi, nama_prodi, jenjang FROM prodi WHERE deleted_at IS NULL ORDER BY nama_prodi ASC') !== false) {
            $rows = array_values(array_filter($this->tables['prodi'], fn($p) => $p['deleted_at'] === null));
            usort($rows, fn($a, $b) => strcmp($a['nama_prodi'], $b['nama_prodi']));
            return array_map(fn($p) => [
                'id'         => $p['id'],
                'kode_prodi' => $p['kode_prodi'],
                'nama_prodi' => $p['nama_prodi'],
                'jenjang'    => $p['jenjang'],
            ], $rows);
        }

        // 12. DosenModel::getById / countAll / getPaginated / getAll
        if (stripos($norm, 'FROM dosen d JOIN users u ON d.user_id = u.id') !== false) {
            if (stripos($norm, 'WHERE d.id = ?') !== false) {
                $id = (string)($params[0] ?? '');
                $d  = $this->tables['dosen'][$id] ?? null;
                if (!$d || $d['deleted_at'] !== null) {
                    return [];
                }
                $u = $this->tables['users'][$d['user_id']] ?? null;
                if (!$u) {
                    return [];
                }
                $p = $this->tables['prodi'][$d['prodi_id']] ?? null;
                return [[
                    'id'             => $d['id'],
                    'nip'            => $d['nip'],
                    'nidn'           => $d['nidn'],
                    'nama_lengkap'   => $d['nama_lengkap'],
                    'gelar_depan'    => $d['gelar_depan'],
                    'gelar_belakang' => $d['gelar_belakang'],
                    'peminatan'      => $d['peminatan'] ?? null,
                    'prodi_id'       => $d['prodi_id'],
                    'user_id'        => $d['user_id'],
                    'created_at'     => $d['created_at'],
                    'updated_at'     => $d['updated_at'],
                    'email'          => $u['email'],
                    'is_active'      => $u['is_active'],
                    'role'           => $u['role'],
                    'kode_prodi'     => $p['kode_prodi'] ?? null,
                    'nama_prodi'     => $p['nama_prodi'] ?? null,
                    'jenjang'        => $p['jenjang'] ?? null,
                ]];
            }

            $keyword = !empty($params[0]) ? strtolower(trim((string)$params[0], '%')) : null;
            $rows    = [];
            foreach ($this->tables['dosen'] as $d) {
                if ($d['deleted_at'] !== null) {
                    continue;
                }
                $u = $this->tables['users'][$d['user_id']] ?? null;
                if (!$u || $u['deleted_at'] !== null) {
                    continue;
                }
                $p = $this->tables['prodi'][$d['prodi_id']] ?? null;
                $row = [
                    'id'             => $d['id'],
                    'nip'            => $d['nip'],
                    'nidn'           => $d['nidn'],
                    'nama_lengkap'   => $d['nama_lengkap'],
                    'gelar_depan'    => $d['gelar_depan'],
                    'gelar_belakang' => $d['gelar_belakang'],
                    'peminatan'      => $d['peminatan'] ?? null,
                    'prodi_id'       => $d['prodi_id'],
                    'user_id'        => $d['user_id'],
                    'created_at'     => $d['created_at'],
                    'updated_at'     => $d['updated_at'],
                    'email'          => $u['email'],
                    'is_active'      => $u['is_active'],
                    'role'           => $u['role'],
                    'kode_prodi'     => $p['kode_prodi'] ?? null,
                    'nama_prodi'     => $p['nama_prodi'] ?? null,
                    'jenjang'        => $p['jenjang'] ?? null,
                ];
                if ($keyword !== null && $keyword !== '') {
                    $haystack = strtolower(implode(' ', [
                        $row['nama_lengkap'],
                        $row['nip'],
                        $row['nidn'],
                        $row['email'],
                        (string)$row['nama_prodi'],
                    ]));
                    if (strpos($haystack, $keyword) === false) {
                        continue;
                    }
                }
                $rows[] = $row;
            }

            usort($rows, fn($a, $b) => strcmp($a['nama_lengkap'], $b['nama_lengkap']));

            if (stripos($norm, 'SELECT COUNT(*) FROM') === 0) {
                return [['count' => count($rows)]];
            }

            if (preg_match('/LIMIT\s+(\d+)\s+OFFSET\s+(\d+)/i', $norm, $m)) {
                $rows = array_slice($rows, (int)$m[2], (int)$m[1]);
            }
            return $rows;
        }

                // 12B. MahasiswaModel::getById / countAll / getPaginated / getAll
        if (stripos($norm, 'FROM mahasiswa m JOIN users u ON m.user_id = u.id') !== false) {
            if (stripos($norm, 'WHERE m.id = ?') !== false) {
                $id = (string)($params[0] ?? '');
                $m  = $this->tables['mahasiswa'][$id] ?? null;
                if (!$m || $m['deleted_at'] !== null) {
                    return [];
                }
                $u = $this->tables['users'][$m['user_id']] ?? null;
                if (!$u) {
                    return [];
                }
                $p = $this->tables['prodi'][$m['prodi_id']] ?? null;
                return [[
                    'id'           => $m['id'],
                    'nim'          => $m['nim'],
                    'nama_lengkap' => $m['nama_lengkap'],
                    'kelas'        => $m['kelas'],
                    'angkatan'     => $m['angkatan'],
                    'alamat'       => $m['alamat'] ?? null,
                    'no_telp'      => $m['no_telp'] ?? null,
                    'nama_ortu'    => $m['nama_ortu'],
                    'no_telp_ortu' => $m['no_telp_ortu'],
                    'prodi_id'     => $m['prodi_id'],
                    'user_id'      => $m['user_id'],
                    'sertifikat'   => $m['sertifikat'],
                    'kelompok_id'  => $m['kelompok_id'] ?? null,
                    'created_at'   => $m['created_at'],
                    'updated_at'   => $m['updated_at'],
                    'email'        => $u['email'],
                    'is_active'    => $u['is_active'],
                    'role'         => $u['role'],
                    'kode_prodi'   => $p['kode_prodi'] ?? null,
                    'nama_prodi'   => $p['nama_prodi'] ?? null,
                    'jenjang'      => $p['jenjang'] ?? null,
                ]];
            }

            $keyword = !empty($params[0]) ? strtolower(trim((string)$params[0], '%')) : null;
            $rows    = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['deleted_at'] !== null) {
                    continue;
                }
                $u = $this->tables['users'][$m['user_id']] ?? null;
                if (!$u || $u['deleted_at'] !== null) {
                    continue;
                }
                $p = $this->tables['prodi'][$m['prodi_id']] ?? null;
                $row = [
                    'id'           => $m['id'],
                    'nim'          => $m['nim'],
                    'nama_lengkap' => $m['nama_lengkap'],
                    'kelas'        => $m['kelas'],
                    'angkatan'     => $m['angkatan'],
                    'alamat'       => $m['alamat'] ?? null,
                    'no_telp'      => $m['no_telp'] ?? null,
                    'nama_ortu'    => $m['nama_ortu'],
                    'no_telp_ortu' => $m['no_telp_ortu'],
                    'prodi_id'     => $m['prodi_id'],
                    'user_id'      => $m['user_id'],
                    'sertifikat'   => $m['sertifikat'],
                    'kelompok_id'  => $m['kelompok_id'] ?? null,
                    'created_at'   => $m['created_at'],
                    'updated_at'   => $m['updated_at'],
                    'email'        => $u['email'],
                    'is_active'    => $u['is_active'],
                    'role'         => $u['role'],
                    'kode_prodi'   => $p['kode_prodi'] ?? null,
                    'nama_prodi'   => $p['nama_prodi'] ?? null,
                    'jenjang'      => $p['jenjang'] ?? null,
                ];
                if ($keyword !== null && $keyword !== '') {
                    $haystack = strtolower(implode(' ', [
                        $row['nama_lengkap'],
                        $row['nim'],
                        $row['kelas'],
                        $row['angkatan'],
                        $row['email'],
                        (string)$row['nama_prodi'],
                    ]));
                    if (strpos($haystack, $keyword) === false) {
                        continue;
                    }
                }
                $rows[] = $row;
            }

            usort($rows, fn($a, $b) => strcmp($a['nama_lengkap'], $b['nama_lengkap']));

            if (stripos($norm, 'SELECT COUNT(*)') === 0) {
                return [['count' => count($rows)]];
            }

            if (preg_match('/LIMIT\s+(\d+)\s+OFFSET\s+(\d+)/i', $norm, $match)) {
                $rows = array_slice($rows, (int)$match[2], (int)$match[1]);
            }
            return $rows;
        }

        // 13. ProdiModel::getById / countAll / getPaginated / getAll
        if (stripos($norm, 'FROM prodi p WHERE') !== false) {
            $calcRelations = function (string $prodiId): array {
                $mCount = 0;
                foreach ($this->tables['mahasiswa'] as $m) {
                    if ($m['prodi_id'] === $prodiId && $m['deleted_at'] === null) {
                        $mCount++;
                    }
                }
                $dCount = 0;
                foreach ($this->tables['dosen'] as $d) {
                    if ($d['prodi_id'] === $prodiId && $d['deleted_at'] === null) {
                        $dCount++;
                    }
                }
                return [$mCount, $dCount];
            };

            if (stripos($norm, 'WHERE p.id = ?') !== false) {
                $id = (string)($params[0] ?? '');
                $p  = $this->tables['prodi'][$id] ?? null;
                if (!$p || $p['deleted_at'] !== null) {
                    return [];
                }
                [$mCount, $dCount] = $calcRelations($id);
                return [[
                    'id'              => $p['id'],
                    'kode_prodi'      => $p['kode_prodi'],
                    'nama_prodi'      => $p['nama_prodi'],
                    'jenjang'         => $p['jenjang'],
                    'created_at'      => $p['created_at'],
                    'updated_at'      => $p['updated_at'],
                    'total_mahasiswa' => $mCount,
                    'total_dosen'     => $dCount,
                ]];
            }

            $keyword = !empty($params[0]) ? strtolower(trim((string)$params[0], '%')) : null;
            $rows    = [];
            foreach ($this->tables['prodi'] as $p) {
                if ($p['deleted_at'] !== null) {
                    continue;
                }
                if ($keyword !== null && $keyword !== '') {
                    $haystack = strtolower($p['kode_prodi'] . ' ' . $p['nama_prodi'] . ' ' . $p['jenjang']);
                    if (strpos($haystack, $keyword) === false) {
                        continue;
                    }
                }
                [$mCount, $dCount] = $calcRelations($p['id']);
                $rows[] = [
                    'id'              => $p['id'],
                    'kode_prodi'      => $p['kode_prodi'],
                    'nama_prodi'      => $p['nama_prodi'],
                    'jenjang'         => $p['jenjang'],
                    'created_at'      => $p['created_at'],
                    'updated_at'      => $p['updated_at'],
                    'total_mahasiswa' => $mCount,
                    'total_dosen'     => $dCount,
                ];
            }

            usort($rows, fn($a, $b) => strcmp($a['nama_prodi'], $b['nama_prodi']));

            if (stripos($norm, 'SELECT COUNT(*) FROM') === 0) {
                return [['count' => count($rows)]];
            }

            if (preg_match('/LIMIT\s+(\d+)\s+OFFSET\s+(\d+)/i', $norm, $m)) {
                $rows = array_slice($rows, (int)$m[2], (int)$m[1]);
            }
            return $rows;
        }

        // 14. ProdiModel::countRelations
        if (stripos($norm, 'SELECT COUNT(*) FROM mahasiswa WHERE prodi_id = ? AND deleted_at IS NULL') !== false) {
            $pid   = (string)($params[0] ?? '');
            $count = 0;
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['prodi_id'] === $pid && $m['deleted_at'] === null) {
                    $count++;
                }
            }
            return [['count' => $count]];
        }
        if (stripos($norm, 'SELECT COUNT(*) FROM dosen WHERE prodi_id = ? AND deleted_at IS NULL') !== false) {
            $pid   = (string)($params[0] ?? '');
            $count = 0;
            foreach ($this->tables['dosen'] as $d) {
                if ($d['prodi_id'] === $pid && $d['deleted_at'] === null) {
                    $count++;
                }
            }
            return [['count' => $count]];
        }

        // 15. ProfileModel::updateProfile existence checks
        if (stripos($norm, 'SELECT id FROM admin WHERE user_id = ?') !== false) {
            $uid = (string)($params[0] ?? '');
            foreach ($this->tables['admin'] as $a) {
                if ($a['user_id'] === $uid && $a['deleted_at'] === null) {
                    return [['id' => $a['id']]];
                }
            }
            return [];
        }
        if (stripos($norm, 'SELECT id FROM dosen WHERE user_id = ?') !== false) {
            $uid = (string)($params[0] ?? '');
            foreach ($this->tables['dosen'] as $d) {
                if ($d['user_id'] === $uid && $d['deleted_at'] === null) {
                    return [['id' => $d['id']]];
                }
            }
            return [];
        }
        if (stripos($norm, 'SELECT id FROM mahasiswa WHERE user_id = ?') !== false) {
            $uid = (string)($params[0] ?? '');
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['user_id'] === $uid && $m['deleted_at'] === null) {
                    return [['id' => $m['id']]];
                }
            }
            return [];
        }

        // 16. INSERT INTO users
        if (stripos($norm, 'INSERT INTO users') !== false) {
            $id    = (string)$params[0];
            $email = (string)$params[1];
            $hash  = (string)$params[2];
            $this->assertMaxLen($email, 255, 'users.email');

            if (stripos($norm, "'dosen'") !== false) {
                $role     = 'dosen';
                $isActive = ($params[3] === 'true' || $params[3] === true || $params[3] === 1);
            } elseif (stripos($norm, "'mahasiswa'") !== false) {
                $role     = 'mahasiswa';
                $isActive = ($params[3] === 'true' || $params[3] === true || $params[3] === 1);
            } else {
                $role     = (string)$params[3];
                $isActive = true;
            }

            $this->tables['users'][$id] = [
                'id'            => $id,
                'email'         => $email,
                'password_hash' => $hash,
                'role'          => $role,
                'is_active'     => $isActive,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ];
            return [];
        }

        // 17. INSERT INTO dosen
        if (stripos($norm, 'INSERT INTO dosen') !== false) {
            $id            = (string)$params[0];
            $nip           = (string)$params[1];
            $nidn          = (string)$params[2];
            $namaLengkap   = (string)$params[3];
            $gelarDepan    = $params[4] !== null ? (string)$params[4] : null;
            $gelarBelakang = $params[5] !== null ? (string)$params[5] : null;
            if (count($params) >= 9) {
                $peminatan = $params[6] !== null ? (string)$params[6] : null;
                $prodiId   = $params[7] ?? null;
                $userId    = (string)$params[8];
            } else {
                $peminatan = null;
                $prodiId   = $params[6] ?? null;
                $userId    = (string)$params[7];
            }

            $this->assertMaxLen($nip, 20, 'dosen.nip');
            $this->assertMaxLen($nidn, 20, 'dosen.nidn');
            $this->assertMaxLen($namaLengkap, 150, 'dosen.nama_lengkap');
            $this->assertMaxLen($gelarDepan, 50, 'dosen.gelar_depan');
            $this->assertMaxLen($gelarBelakang, 50, 'dosen.gelar_belakang');
            $this->assertMaxLen($peminatan, 100, 'dosen.peminatan');

            if (!$prodiId || !isset($this->tables['prodi'][$prodiId])) {
                throw new PDOException('SQLSTATE[23503]: Foreign key violation: prodi_id is null or invalid');
            }

            $this->tables['dosen'][$id] = [
                'id'             => $id,
                'nip'            => $nip,
                'nidn'           => $nidn,
                'nama_lengkap'   => $namaLengkap,
                'gelar_depan'    => $gelarDepan,
                'gelar_belakang' => $gelarBelakang,
                'peminatan'      => $peminatan,
                'prodi_id'       => $prodiId,
                'user_id'        => $userId,
                'created_at'     => $now,
                'updated_at'     => null,
                'deleted_at'     => null,
            ];
            return [];
        }

        // 18. INSERT INTO mahasiswa
        if (stripos($norm, 'INSERT INTO mahasiswa') !== false) {
            $id          = (string)$params[0];
            $userId      = (string)$params[1];
            $prodiId     = (string)$params[2];
            $nim         = (string)$params[3];
            $namaLengkap = (string)$params[4];
            $kelas       = (string)$params[5];
            $angkatan    = (string)$params[6];
            if (count($params) >= 11) {
                $alamat     = $params[7] !== null ? (string)$params[7] : null;
                $noTelp     = $params[8] !== null ? (string)$params[8] : null;
                $namaOrtu   = (string)$params[9];
                $noTelpOrtu = (string)$params[10];
            } else {
                $alamat     = null;
                $noTelp     = null;
                $namaOrtu   = (string)$params[7];
                $noTelpOrtu = (string)$params[8];
            }

            $this->assertMaxLen($nim, 20, 'mahasiswa.nim');
            $this->assertMaxLen($namaLengkap, 150, 'mahasiswa.nama_lengkap');
            $this->assertMaxLen($kelas, 20, 'mahasiswa.kelas');
            $this->assertMaxLen($angkatan, 20, 'mahasiswa.angkatan');
            $this->assertMaxLen($noTelp, 20, 'mahasiswa.no_telp');
            $this->assertMaxLen($namaOrtu, 150, 'mahasiswa.nama_ortu');
            $this->assertMaxLen($noTelpOrtu, 20, 'mahasiswa.no_telp_ortu');

            $this->tables['mahasiswa'][$id] = [
                'id'           => $id,
                'user_id'      => $userId,
                'prodi_id'     => $prodiId,
                'nim'          => $nim,
                'nama_lengkap' => $namaLengkap,
                'kelas'        => $kelas,
                'angkatan'     => $angkatan,
                'alamat'       => $alamat,
                'no_telp'      => $noTelp,
                'nama_ortu'    => $namaOrtu,
                'no_telp_ortu' => $noTelpOrtu,
                'sertifikat'   => null,
                'kelompok_id'  => null,
                'created_at'   => $now,
                'updated_at'   => null,
                'deleted_at'   => null,
            ];
            return [];
        }

        // 19. INSERT INTO prodi
        if (stripos($norm, 'INSERT INTO prodi') !== false) {
            $id        = (string)$params[0];
            $kodeProdi = (string)$params[1];
            $namaProdi = (string)$params[2];
            $jenjang   = (string)$params[3];

            $this->assertMaxLen($kodeProdi, 10, 'prodi.kode_prodi');
            $this->assertMaxLen($namaProdi, 100, 'prodi.nama_prodi');
            $this->assertMaxLen($jenjang, 5, 'prodi.jenjang');

            $this->tables['prodi'][$id] = [
                'id'         => $id,
                'kode_prodi' => $kodeProdi,
                'nama_prodi' => $namaProdi,
                'jenjang'    => $jenjang,
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        // 19B. INSERT INTO audit_trail
        if (stripos($norm, 'INSERT INTO audit_trail') !== false) {
            $id = (string)$params[0];
            $this->tables['audit_trail'][$id] = [
                'id'         => $id,
                'user_id'    => $params[1] ?? null,
                'action'     => $params[2] ?? 'UPDATE',
                'table_name' => $params[3] ?? '',
                'new_data'   => $params[4] ?? '{}',
                'old_data'   => $params[5] ?? '{}',
                'created_at' => $now,
            ];
            return [];
        }

        // 20. UPDATE dosen (DosenModel::update by id OR ProfileModel::updateProfile by user_id OR DosenModel::delete)
        if (stripos($norm, 'UPDATE dosen SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)$params[0];
            if (isset($this->tables['dosen'][$id])) {
                $this->tables['dosen'][$id]['deleted_at'] = $now;
            }
            return [];
        }
        if (stripos($norm, 'UPDATE dosen SET') !== false && stripos($norm, 'WHERE id = ?') !== false) {
            $hasPeminatan = count($params) >= 8;
            $id = (string)($hasPeminatan ? $params[7] : $params[6]);
            if (isset($this->tables['dosen'][$id])) {
                $this->assertMaxLen((string)$params[0], 20, 'dosen.nip');
                $this->assertMaxLen((string)$params[1], 20, 'dosen.nidn');
                $this->assertMaxLen((string)$params[2], 150, 'dosen.nama_lengkap');
                $this->assertMaxLen($params[3] !== null ? (string)$params[3] : null, 50, 'dosen.gelar_depan');
                $this->assertMaxLen($params[4] !== null ? (string)$params[4] : null, 50, 'dosen.gelar_belakang');
                if ($hasPeminatan) {
                    $this->assertMaxLen($params[5] !== null ? (string)$params[5] : null, 100, 'dosen.peminatan');
                }

                $this->tables['dosen'][$id]['nip']            = (string)$params[0];
                $this->tables['dosen'][$id]['nidn']           = (string)$params[1];
                $this->tables['dosen'][$id]['nama_lengkap']   = (string)$params[2];
                $this->tables['dosen'][$id]['gelar_depan']    = $params[3];
                $this->tables['dosen'][$id]['gelar_belakang'] = $params[4];
                if ($hasPeminatan) {
                    $this->tables['dosen'][$id]['peminatan']  = $params[5];
                    $this->tables['dosen'][$id]['prodi_id']   = (string)$params[6];
                } else {
                    $this->tables['dosen'][$id]['prodi_id']   = (string)$params[5];
                }
                $this->tables['dosen'][$id]['updated_at']     = $now;
            }
            return [];
        }
        if (stripos($norm, 'UPDATE dosen SET') !== false && stripos($norm, 'WHERE user_id = ?') !== false) {
            $hasPeminatan = count($params) >= 7;
            $uid = (string)($hasPeminatan ? $params[6] : $params[5]);
            foreach ($this->tables['dosen'] as $id => $d) {
                if ($d['user_id'] === $uid && $d['deleted_at'] === null) {
                    $this->assertMaxLen((string)$params[0], 20, 'dosen.nip');
                    $this->assertMaxLen((string)$params[1], 20, 'dosen.nidn');
                    $this->assertMaxLen((string)$params[2], 150, 'dosen.nama_lengkap');
                    $this->assertMaxLen($params[3] !== null ? (string)$params[3] : null, 50, 'dosen.gelar_depan');
                    $this->assertMaxLen($params[4] !== null ? (string)$params[4] : null, 50, 'dosen.gelar_belakang');
                    if ($hasPeminatan) {
                        $this->assertMaxLen($params[5] !== null ? (string)$params[5] : null, 100, 'dosen.peminatan');
                    }

                    $this->tables['dosen'][$id]['nip']            = (string)$params[0];
                    $this->tables['dosen'][$id]['nidn']           = (string)$params[1];
                    $this->tables['dosen'][$id]['nama_lengkap']   = (string)$params[2];
                    $this->tables['dosen'][$id]['gelar_depan']    = $params[3];
                    $this->tables['dosen'][$id]['gelar_belakang'] = $params[4];
                    if ($hasPeminatan) {
                        $this->tables['dosen'][$id]['peminatan']  = $params[5];
                    }
                    $this->tables['dosen'][$id]['updated_at']     = $now;
                }
            }
            return [];
        }

        // 21. UPDATE mahasiswa (ProfileModel::updateProfile by user_id)
        if (stripos($norm, 'UPDATE mahasiswa SET') !== false && stripos($norm, 'WHERE user_id = ?') !== false) {
            $hasAlamatNoTelp = count($params) >= 9;
            $uid = (string)end($params);
            foreach ($this->tables['mahasiswa'] as $id => $m) {
                if ($m['user_id'] === $uid && $m['deleted_at'] === null) {
                    $this->assertMaxLen((string)$params[0], 20, 'mahasiswa.nim');
                    $this->assertMaxLen((string)$params[1], 150, 'mahasiswa.nama_lengkap');
                    $this->assertMaxLen((string)$params[2], 20, 'mahasiswa.kelas');
                    $this->assertMaxLen((string)$params[3], 20, 'mahasiswa.angkatan');
                    if ($hasAlamatNoTelp) {
                        $this->assertMaxLen($params[5] !== null ? (string)$params[5] : null, 20, 'mahasiswa.no_telp');
                        $this->assertMaxLen((string)$params[6], 150, 'mahasiswa.nama_ortu');
                        $this->assertMaxLen((string)$params[7], 20, 'mahasiswa.no_telp_ortu');
                    } else {
                        $this->assertMaxLen((string)$params[4], 150, 'mahasiswa.nama_ortu');
                        $this->assertMaxLen((string)$params[5], 20, 'mahasiswa.no_telp_ortu');
                    }

                    $this->tables['mahasiswa'][$id]['nim']          = (string)$params[0];
                    $this->tables['mahasiswa'][$id]['nama_lengkap'] = (string)$params[1];
                    $this->tables['mahasiswa'][$id]['kelas']        = (string)$params[2];
                    $this->tables['mahasiswa'][$id]['angkatan']     = (string)$params[3];
                    if ($hasAlamatNoTelp) {
                        $this->tables['mahasiswa'][$id]['alamat']       = $params[4];
                        $this->tables['mahasiswa'][$id]['no_telp']      = $params[5];
                        $this->tables['mahasiswa'][$id]['nama_ortu']    = (string)$params[6];
                        $this->tables['mahasiswa'][$id]['no_telp_ortu'] = (string)$params[7];
                    } else {
                        $this->tables['mahasiswa'][$id]['nama_ortu']    = (string)$params[4];
                        $this->tables['mahasiswa'][$id]['no_telp_ortu'] = (string)$params[5];
                    }
                    $this->tables['mahasiswa'][$id]['updated_at']   = $now;
                }
            }
            return [];
        }

                // 21B. UPDATE mahasiswa (MahasiswaModel::update by id OR delete)
        if (stripos($norm, 'UPDATE mahasiswa SET') !== false && stripos($norm, 'WHERE id = ?') !== false) {
            if (stripos($norm, 'deleted_at = CURRENT_TIMESTAMP') !== false) {
                $id = (string)$params[0];
                if (isset($this->tables['mahasiswa'][$id])) {
                    $this->tables['mahasiswa'][$id]['deleted_at'] = $now;
                }
                return [];
            }
            $id = (string)end($params);
            if (isset($this->tables['mahasiswa'][$id])) {
                $this->tables['mahasiswa'][$id]['prodi_id']     = (string)$params[0];
                $this->tables['mahasiswa'][$id]['nim']          = (string)$params[1];
                $this->tables['mahasiswa'][$id]['nama_lengkap'] = (string)$params[2];
                $this->tables['mahasiswa'][$id]['kelas']        = (string)$params[3];
                $this->tables['mahasiswa'][$id]['angkatan']     = (string)$params[4];
                $this->tables['mahasiswa'][$id]['alamat']       = $params[5] ?? null;
                $this->tables['mahasiswa'][$id]['no_telp']      = $params[6] ?? null;
                $this->tables['mahasiswa'][$id]['nama_ortu']    = (string)$params[7];
                $this->tables['mahasiswa'][$id]['no_telp_ortu'] = (string)$params[8];
                $this->tables['mahasiswa'][$id]['updated_at']   = $now;
            }
            return [];
        }

        // 22. UPDATE users
        if (stripos($norm, 'UPDATE users SET deleted_at = CURRENT_TIMESTAMP, is_active = FALSE WHERE id = ?') !== false) {
            $uid = (string)$params[0];
            if (isset($this->tables['users'][$uid])) {
                $this->tables['users'][$uid]['deleted_at'] = $now;
                $this->tables['users'][$uid]['is_active']  = false;
            }
            return [];
        }
        if (stripos($norm, 'UPDATE users SET') !== false) {
            if (count($params) === 4) {
                // email, password_hash, is_active, id
                $uid = (string)$params[3];
                if (isset($this->tables['users'][$uid])) {
                    $this->tables['users'][$uid]['email']         = (string)$params[0];
                    $this->tables['users'][$uid]['password_hash'] = (string)$params[1];
                    $this->tables['users'][$uid]['is_active']     = ($params[2] === 'true' || $params[2] === true || $params[2] === 1);
                    $this->tables['users'][$uid]['updated_at']    = $now;
                }
            } elseif (count($params) === 3 && stripos($norm, 'password_hash') !== false) {
                // email, password_hash, id (ProfileModel)
                $uid = (string)$params[2];
                if (isset($this->tables['users'][$uid])) {
                    $this->tables['users'][$uid]['email']         = (string)$params[0];
                    $this->tables['users'][$uid]['password_hash'] = (string)$params[1];
                    $this->tables['users'][$uid]['updated_at']    = $now;
                }
            } elseif (count($params) === 3 && stripos($norm, 'is_active') !== false) {
                // email, is_active, id (DosenModel / MahasiswaModel without password)
                $uid = (string)$params[2];
                if (isset($this->tables['users'][$uid])) {
                    $this->tables['users'][$uid]['email']      = (string)$params[0];
                    $this->tables['users'][$uid]['is_active']  = ($params[1] === 'true' || $params[1] === true || $params[1] === 1);
                    $this->tables['users'][$uid]['updated_at'] = $now;
                }
            } elseif (count($params) === 2) {
                // email, id (ProfileModel without password)
                $uid = (string)$params[1];
                if (isset($this->tables['users'][$uid])) {
                    $this->tables['users'][$uid]['email']      = (string)$params[0];
                    $this->tables['users'][$uid]['updated_at'] = $now;
                }
            }
            return [];
        }

        // 23. UPDATE prodi
        if (stripos($norm, 'UPDATE prodi SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)$params[0];
            if (isset($this->tables['prodi'][$id]) && $this->tables['prodi'][$id]['deleted_at'] === null) {
                $this->tables['prodi'][$id]['deleted_at'] = $now;
            }
            return [];
        }
        if (stripos($norm, 'UPDATE prodi SET kode_prodi = ?') !== false) {
            $id = (string)$params[3];
            if (isset($this->tables['prodi'][$id]) && $this->tables['prodi'][$id]['deleted_at'] === null) {
                $this->assertMaxLen((string)$params[0], 10, 'prodi.kode_prodi');
                $this->assertMaxLen((string)$params[1], 100, 'prodi.nama_prodi');
                $this->assertMaxLen((string)$params[2], 5, 'prodi.jenjang');

                $this->tables['prodi'][$id]['kode_prodi'] = (string)$params[0];
                $this->tables['prodi'][$id]['nama_prodi'] = (string)$params[1];
                $this->tables['prodi'][$id]['jenjang']    = (string)$params[2];
                $this->tables['prodi'][$id]['updated_at'] = $now;
            }
            return [];
        }

        return [];
    }
}

/**
 * In-Memory Mock Statement yang mengeksekusi query SQL pada database mock engine.
 */
class TestMockStatement extends PDOStatement
{
    private $pdo;
    private string $sql;
    private array $rows = [];
    private int $cursor = 0;

    public function __construct($pdo, string $sql)
    {
        $this->pdo = $pdo;
        $this->sql = $sql;
    }

    public function execute(?array $params = null): bool
    {
        $this->rows   = $this->pdo->executePrepared($this->sql, $params ?? []);
        $this->cursor = 0;
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        if (!isset($this->rows[$this->cursor])) {
            return false;
        }
        $row = $this->rows[$this->cursor++];
        if ($mode === PDO::FETCH_COLUMN) {
            return reset($row);
        }
        return $row;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        if ($mode === PDO::FETCH_COLUMN) {
            return array_map(fn(array $r) => reset($r), $this->rows);
        }
        return $this->rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if (!isset($this->rows[$this->cursor])) {
            return false;
        }
        $row  = array_values($this->rows[$this->cursor++]);
        return $row[$column] ?? false;
    }
}

/**
 * Stream wrapper in-memory untuk:
 * 1) Menandai config/database.php telah di-include tanpa menyentuh file asli
 * 2) Menginstrumentasi header(), http_response_code(), dan exit() pada file Controller di memori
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
            $raw = file_get_contents($real);
            // Rename class Dosen/Mahasiswa di root controllers/ jika bentrok dengan controllers/admin/
            if (str_ends_with($norm, '/controllers/Dosen.php')) {
                $raw = preg_replace('/\bclass\s+Dosen\b/', 'class PublicDosenRedirectController', $raw);
            } elseif (str_ends_with($norm, '/controllers/Mahasiswa.php')) {
                $raw = preg_replace('/\bclass\s+Mahasiswa\b/', 'class PublicMahasiswaRedirectController', $raw);
            }
            // Instrumentasi header(), http_response_code(), dan exit di memori
            $raw = preg_replace('/\bheader\s*\(/', '\\TestRuntime::header(', $raw);
            $raw = preg_replace('/\bhttp_response_code\s*\(/', '\\TestRuntime::httpResponseCode(', $raw);
            $raw = preg_replace('/\bexit\s*(?:\(\s*([^)]*)\s*\))?\s*;/', '\\TestRuntime::terminate($1);', $raw);
            $raw = preg_replace(
                '/catch\s*\(\s*Throwable\s+(\$[a-zA-Z0-9_]+)\s*\)\s*\{/',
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

// Pasang interceptor & inisialisasi koneksi Mock PDO
global $conn;
$conn = new TestMockPDO();
TestFileInterceptor::install();

$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/core/Env.php';
require_once $projectRoot . '/core/Loader.php';
require_once $projectRoot . '/core/Auth.php';

// Muat semua Model & Controller
require_once $projectRoot . '/models/LoginModel.php';
require_once $projectRoot . '/models/DosenModel.php';
require_once $projectRoot . '/models/MahasiswaModel.php';
require_once $projectRoot . '/models/ProfileModel.php';
require_once $projectRoot . '/models/ProdiModel.php';

require_once $projectRoot . '/controllers/Login.php';
require_once $projectRoot . '/controllers/Logout.php';
require_once $projectRoot . '/controllers/Dashboard.php';
require_once $projectRoot . '/controllers/Forbidden.php';
require_once $projectRoot . '/controllers/Profile.php';
require_once $projectRoot . '/controllers/Dosen.php';
require_once $projectRoot . '/controllers/Mahasiswa.php';
require_once $projectRoot . '/controllers/admin/Dosen.php';
require_once $projectRoot . '/controllers/admin/Mahasiswa.php';
require_once $projectRoot . '/controllers/admin/Prodi.php';

/**
 * Helper Assertion & Registry untuk Backend Test Suite SPIRIT Academic.
 */
class BackendTestCase
{
    public static function resetState(): PDO
    {
        global $conn;
        if ($conn instanceof PDO && method_exists($conn, 'resetSeedData')) {
            $conn->resetSeedData();
        }
        Auth::startSession();
        $_SESSION = [];
        $_POST    = [];
        $_GET     = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        TestRuntime::reset();
        return $conn;
    }

    public static function loginAs(string $role): array
    {
        Auth::startSession();
        $map = [
            'admin' => [
                'id'    => '22222222-2222-4222-8222-222222222201',
                'email' => 'admin@spirit.ac.id',
                'role'  => 'admin',
            ],
            'dosen' => [
                'id'    => '22222222-2222-4222-8222-222222222202',
                'email' => 'dosen@spirit.ac.id',
                'role'  => 'dosen',
            ],
            'mahasiswa' => [
                'id'    => '22222222-2222-4222-8222-222222222204',
                'email' => 'mahasiswa@spirit.ac.id',
                'role'  => 'mahasiswa',
            ],
        ];
        $user = $map[strtolower($role)] ?? $map['admin'];
        $_SESSION['auth'] = $user;
        return $user;
    }

    public static function assertTrue(bool $condition, string $message = 'Expected condition to be true'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public static function assertFalse(bool $condition, string $message = 'Expected condition to be false'): void
    {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    public static function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $expStr = var_export($expected, true);
            $actStr = var_export($actual, true);
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected {$expStr}, got {$actStr}");
        }
    }

    public static function assertNull(mixed $actual, string $message = ''): void
    {
        if ($actual !== null) {
            $actStr = var_export($actual, true);
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected null, got {$actStr}");
        }
    }

    public static function assertContainsString(string $needle, string $haystack, string $message = ''): void
    {
        if (strpos($haystack, $needle) === false) {
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected string '{$needle}' to be found in '{$haystack}'");
        }
    }

    public static function assertInArray(mixed $needle, array $haystack, string $message = ''): void
    {
        if (!in_array($needle, $haystack, true)) {
            throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected '" . (string)$needle . "' in array: " . json_encode($haystack));
        }
    }
}

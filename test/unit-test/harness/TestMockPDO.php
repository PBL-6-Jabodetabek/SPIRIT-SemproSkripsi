<?php

declare(strict_types=1);

use Ramsey\Uuid\Uuid;

require_once __DIR__ . '/TestMockStatement.php';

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
        'lokasi'      => [],
        'jadwal'      => [],
        'penguji'     => [],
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

        $tahunAkademikId = '88888888-8888-4888-8888-888888888801';
        $this->tables['tahun_akademik'] = [
            $tahunAkademikId => [
                'id'         => $tahunAkademikId,
                'tahun'      => '2026',
                'semester'   => 'ganjil',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ];

        $rubrik1Id = '99999999-9999-4999-8999-999999999901';
        $rubrik2Id = '99999999-9999-4999-8999-999999999902';
        $this->tables['rubrik'] = [
            $rubrik1Id => [
                'id'                => $rubrik1Id,
                'tahun_akademik_id' => $tahunAkademikId,
                'nama'              => 'Rubrik Seminar Proposal 2026',
                'tipe'              => 'sempro',
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ],
            $rubrik2Id => [
                'id'                => $rubrik2Id,
                'tahun_akademik_id' => $tahunAkademikId,
                'nama'              => 'Rubrik Sidang Skripsi 2026',
                'tipe'              => 'skripsi',
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ],
        ];

        $komponen1Id = 'aaaaaaa1-aaaa-4aaa-8aaa-aaaaaaaaaa01';
        $this->tables['komponen_penilaian'] = [
            $komponen1Id => [
                'id'         => $komponen1Id,
                'rubrik_id'  => $rubrik1Id,
                'nama'       => 'Penyajian Proposal',
                'bobot'      => 1.0,
                'max_nilai'  => '100',
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ],
        ];

        $topikDosenId = 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01';
        $this->tables['topik_dosen'] = [
            $topikDosenId => [
                'id'                => $topikDosenId,
                'dosen_id'          => $dosen1Id,
                'tahun_akademik_id' => $tahunAkademikId,
                'judul'             => 'Implementasi Deep Learning untuk Deteksi Kerentanan',
                'uraian'            => 'Penelitian deteksi kerentanan berbasis AI',
                'kuota_min'         => 1,
                'kuota_max'         => 3,
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ],
        ];

        $this->tables['kuota_topik'] = [];
        $this->tables['tugas_akhir'] = [];
        $this->tables['pembimbing_diajukan'] = [];
        $this->tables['pembimbing'] = [];
        $this->tables['log_tugas_akhir'] = [];
        $this->tables['kelompok'] = [];
        $this->tables['bimbingan'] = [];

        $this->tables['lokasi'] = [
            1 => [
                'id'                => 1,
                'gedung'            => 'Gedung AA',
                'ruangan'           => 'Ruang 201',
                'jenis_pelaksanaan' => 'luring',
                'link'              => null,
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ],
            2 => [
                'id'                => 2,
                'gedung'            => 'Gedung GS',
                'ruangan'           => 'Ruang 105',
                'jenis_pelaksanaan' => 'luring',
                'link'              => null,
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ],
            3 => [
                'id'                => 3,
                'gedung'            => 'Online',
                'ruangan'           => 'Zoom Room A',
                'jenis_pelaksanaan' => 'daring',
                'link'              => 'https://meet.google.com/abc-defg-hij',
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ],
        ];
        $this->tables['jadwal'] = [];
        $this->tables['penguji'] = [];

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

        // === TAHUN AKADEMIK ===
        if (stripos($norm, 'SELECT 1 FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            return isset($this->tables['tahun_akademik'][$id]) && $this->tables['tahun_akademik'][$id]['deleted_at'] === null ? [[1]] : [];
        }
        if (stripos($norm, 'FROM tahun_akademik') !== false && stripos($norm, 'is_active = TRUE') !== false) {
            foreach ($this->tables['tahun_akademik'] as $ta) {
                if ($ta['is_active'] && $ta['deleted_at'] === null) {
                    return [$ta];
                }
            }
            return [];
        }
        if (stripos($norm, 'SELECT id, tahun, semester, is_active FROM tahun_akademik WHERE deleted_at IS NULL') !== false) {
            $res = [];
            foreach ($this->tables['tahun_akademik'] as $ta) {
                if ($ta['deleted_at'] === null) $res[] = $ta;
            }
            return $res;
        }

        // === RUBRIK ===
        if (stripos($norm, 'SELECT r.id, r.nama, r.tipe, r.tahun_akademik_id, ta.tahun, ta.semester') !== false) {
            $res = [];
            $search = null;
            if (count($params) >= 3) {
                $search = str_replace('%', '', strtolower((string)$params[0]));
            }
            foreach ($this->tables['rubrik'] as $r) {
                if ($r['deleted_at'] !== null) continue;
                $ta = $this->tables['tahun_akademik'][$r['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                if ($search !== null && $search !== '') {
                    $matchName = str_contains(strtolower($r['nama']), $search);
                    $matchType = str_contains(strtolower($r['tipe']), $search);
                    $matchYear = str_contains((string)$ta['tahun'], $search);
                    if (!$matchName && !$matchType && !$matchYear) continue;
                }
                $compCount = 0;
                foreach ($this->tables['komponen_penilaian'] as $kp) {
                    if ($kp['rubrik_id'] === $r['id'] && $kp['deleted_at'] === null) $compCount++;
                }
                $res[] = [
                    'id' => $r['id'],
                    'nama' => $r['nama'],
                    'tipe' => $r['tipe'],
                    'tahun_akademik_id' => $r['tahun_akademik_id'],
                    'tahun' => $ta['tahun'],
                    'semester' => $ta['semester'],
                    'total_komponen' => $compCount,
                ];
            }
            return $res;
        }

        if (stripos($norm, 'FROM rubrik r JOIN tahun_akademik ta') !== false && stripos($norm, 'WHERE r.id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            $r = $this->tables['rubrik'][$id] ?? null;
            if ($r && $r['deleted_at'] === null) {
                $ta = $this->tables['tahun_akademik'][$r['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                return [[
                    'id' => $r['id'],
                    'nama' => $r['nama'],
                    'tipe' => $r['tipe'],
                    'tahun_akademik_id' => $r['tahun_akademik_id'],
                    'created_at' => $r['created_at'],
                    'updated_at' => $r['updated_at'],
                    'tahun' => $ta['tahun'],
                    'semester' => $ta['semester'],
                ]];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO rubrik') !== false) {
            $id = (string)$params[0];
            $this->tables['rubrik'][$id] = [
                'id' => $id,
                'tahun_akademik_id' => (string)$params[1],
                'nama' => (string)$params[2],
                'tipe' => (string)$params[3],
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE rubrik SET tahun_akademik_id = ?, nama = ?, tipe = ?') !== false) {
            $taId = (string)$params[0];
            $nama = (string)$params[1];
            $tipe = (string)$params[2];
            $id   = (string)$params[3];
            if (isset($this->tables['rubrik'][$id]) && $this->tables['rubrik'][$id]['deleted_at'] === null) {
                $this->tables['rubrik'][$id]['tahun_akademik_id'] = $taId;
                $this->tables['rubrik'][$id]['nama'] = $nama;
                $this->tables['rubrik'][$id]['tipe'] = $tipe;
                $this->tables['rubrik'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE rubrik SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)$params[0];
            if (isset($this->tables['rubrik'][$id])) {
                $this->tables['rubrik'][$id]['deleted_at'] = $now;
            }
            return [];
        }

        // === KOMPONEN PENILAIAN ===
        if (stripos($norm, 'SELECT id, nama, bobot, max_nilai, created_at, updated_at FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false) {
            $rubrikId = (string)($params[0] ?? '');
            $res = [];
            foreach ($this->tables['komponen_penilaian'] as $kp) {
                if ($kp['rubrik_id'] === $rubrikId && $kp['deleted_at'] === null) {
                    $res[] = $kp;
                }
            }
            return $res;
        }

        if (stripos($norm, 'FROM komponen_penilaian WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            $rubrikId = (string)($params[1] ?? '');
            $kp = $this->tables['komponen_penilaian'][$id] ?? null;
            if ($kp && $kp['rubrik_id'] === $rubrikId && $kp['deleted_at'] === null) {
                return [$kp];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO komponen_penilaian') !== false) {
            $id = (string)$params[0];
            $this->tables['komponen_penilaian'][$id] = [
                'id' => $id,
                'rubrik_id' => (string)$params[1],
                'nama' => (string)$params[2],
                'bobot' => (float)$params[3],
                'max_nilai' => (string)$params[4],
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE komponen_penilaian SET nama = ?, bobot = ?, max_nilai = ?') !== false) {
            $id = (string)$params[3];
            $rubrikId = (string)$params[4];
            if (isset($this->tables['komponen_penilaian'][$id]) && $this->tables['komponen_penilaian'][$id]['rubrik_id'] === $rubrikId) {
                $this->tables['komponen_penilaian'][$id]['nama'] = (string)$params[0];
                $this->tables['komponen_penilaian'][$id]['bobot'] = (float)$params[1];
                $this->tables['komponen_penilaian'][$id]['max_nilai'] = (string)$params[2];
                $this->tables['komponen_penilaian'][$id]['updated_at'] = $now;
            }
            return [];
        }

        if (stripos($norm, 'UPDATE komponen_penilaian SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND rubrik_id = ?') !== false) {
            $id = (string)$params[0];
            $rubrikId = (string)$params[1];
            if (isset($this->tables['komponen_penilaian'][$id]) && $this->tables['komponen_penilaian'][$id]['rubrik_id'] === $rubrikId) {
                $this->tables['komponen_penilaian'][$id]['deleted_at'] = $now;
            }
            return [];
        }

        if (stripos($norm, 'UPDATE komponen_penilaian SET deleted_at = CURRENT_TIMESTAMP WHERE rubrik_id = ?') !== false) {
            $rubrikId = (string)$params[0];
            foreach ($this->tables['komponen_penilaian'] as &$kp) {
                if ($kp['rubrik_id'] === $rubrikId) $kp['deleted_at'] = $now;
            }
            unset($kp);
            return [];
        }

        if (stripos($norm, 'UPDATE komponen_penilaian SET bobot = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)$params[1];
            if (isset($this->tables['komponen_penilaian'][$id])) {
                $this->tables['komponen_penilaian'][$id]['bobot'] = (float)$params[0];
                $this->tables['komponen_penilaian'][$id]['updated_at'] = $now;
            }
            return [];
        }

        // === PENGAJUAN JUDUL / TUGAS AKHIR ===
        if (stripos($norm, 'SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL') !== false) {
            $userId = (string)($params[0] ?? '');
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['user_id'] === $userId && $m['deleted_at'] === null) {
                    return [['id' => $m['id']]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL') !== false) {
            $userId = (string)($params[0] ?? '');
            foreach ($this->tables['dosen'] as $d) {
                if ($d['user_id'] === $userId && $d['deleted_at'] === null) {
                    return [['id' => $d['id']]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT 1 FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL') !== false) {
            $mhsId = (string)($params[0] ?? '');
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['mahasiswa_id'] === $mhsId && $ta['deleted_at'] === null) {
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT 1 FROM dosen d JOIN users u ON u.id = d.user_id') !== false) {
            $dId = (string)($params[0] ?? '');
            if (isset($this->tables['dosen'][$dId]) && $this->tables['dosen'][$dId]['deleted_at'] === null) {
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'FROM topik_dosen td JOIN dosen d ON d.id = td.dosen_id') !== false
            && stripos($norm, 'WHERE td.id = ?') === false
            && stripos($norm, 'WHERE td.tahun_akademik_id = ?') === false) {
            $res = [];
            foreach ($this->tables['topik_dosen'] as $td) {
                if ($td['deleted_at'] !== null) continue;
                $d = $this->tables['dosen'][$td['dosen_id']] ?? null;
                $res[] = [
                    'id' => $td['id'],
                    'judul' => $td['judul'],
                    'dosen_id' => $td['dosen_id'],
                    'kuota_min' => $td['kuota_min'],
                    'kuota_max' => $td['kuota_max'],
                    'gelar_depan' => $d['gelar_depan'] ?? null,
                    'gelar_belakang' => $d['gelar_belakang'] ?? null,
                    'kuota_terpakai' => 0,
                    'dosen_nama' => $d['nama_lengkap'] ?? 'Dosen',
                ];
            }
            return $res;
        }

        if (stripos($norm, 'SELECT dosen_id FROM topik_dosen WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            $td = $this->tables['topik_dosen'][$id] ?? null;
            return $td && $td['deleted_at'] === null ? [['dosen_id' => $td['dosen_id']]] : [];
        }

        if (stripos($norm, 'SELECT d.id, d.nama_lengkap, d.nip, d.nidn FROM dosen d') !== false) {
            $res = [];
            foreach ($this->tables['dosen'] as $d) {
                if ($d['deleted_at'] === null) {
                    $res[] = ['id' => $d['id'], 'nama_lengkap' => $d['nama_lengkap'], 'nip' => $d['nip'], 'nidn' => $d['nidn']];
                }
            }
            return $res;
        }

        if (stripos($norm, 'SELECT m.id, m.nim, m.nama_lengkap FROM mahasiswa m') !== false) {
            $currentId = (string)($params[0] ?? '');
            $res = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['id'] !== $currentId && $m['deleted_at'] === null) {
                    $res[] = ['id' => $m['id'], 'nim' => $m['nim'], 'nama_lengkap' => $m['nama_lengkap']];
                }
            }
            return $res;
        }

        if (stripos($norm, 'SELECT m.nama_lengkap, m.nim FROM mahasiswa m WHERE m.kelompok_id =') !== false) {
            return [];
        }

        if (stripos($norm, 'SELECT k.id AS kelompok_id, ta.id AS tugas_akhir_id') !== false) {
            return [];
        }

        if (stripos($norm, 'SELECT id FROM mahasiswa WHERE id = ? AND kelompok_id IS NULL AND deleted_at IS NULL FOR UPDATE') !== false) {
            $id = (string)($params[0] ?? '');
            return isset($this->tables['mahasiswa'][$id]) && $this->tables['mahasiswa'][$id]['deleted_at'] === null ? [['id' => $id]] : [];
        }

        if (stripos($norm, 'INSERT INTO tugas_akhir') !== false) {
            $id = (string)$params[0];
            $this->tables['tugas_akhir'][$id] = [
                'id' => $id,
                'mahasiswa_id' => (string)$params[1],
                'topik_dosen_id' => !empty($params[2]) ? (string)$params[2] : null,
                'judul' => (string)$params[3],
                'type' => (string)$params[4],
                'dosen_pembimbing_id' => !empty($params[5]) ? (string)$params[5] : null,
                'tahun_akademik_id' => (string)$params[6],
                'status' => 'pengajuan_judul',
                'sub_judul' => (string)$params[7],
                'abstrak' => (string)$params[8],
                'sumber_referensi' => (string)$params[9],
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'INSERT INTO pembimbing_diajukan') !== false) {
            $id = (string)$params[0];
            $this->tables['pembimbing_diajukan'][$id] = [
                'id' => $id,
                'dosen_id' => (string)$params[1],
                'mahasiswa_id' => (string)$params[2],
                'tugas_akhir_id' => (string)$params[3],
                'urutan' => (int)$params[4],
                'status' => (string)$params[5],
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'INSERT INTO log_tugas_akhir') !== false) {
            $id = (string)$params[0];
            $this->tables['log_tugas_akhir'][$id] = [
                'id' => $id,
                'tugas_akhir_id' => (string)$params[1],
                'user_id' => (string)$params[2],
                'tipe' => 'lainnya',
                'aktivitas' => (string)$params[3],
                'status_lama' => (string)($params[4] ?? ''),
                'status_baru' => (string)($params[5] ?? ''),
                'keterangan' => (string)($params[6] ?? ''),
                'created_at' => $now,
            ];
            return [];
        }

        if (stripos($norm, 'FROM tugas_akhir ta LEFT JOIN topik_dosen td') !== false && stripos($norm, 'WHERE ta.mahasiswa_id = ?') !== false) {
            $mhsId = (string)($params[0] ?? '');
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['mahasiswa_id'] === $mhsId && $ta['deleted_at'] === null) {
                    $th = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                    $td = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                    return [[
                        'id' => $ta['id'],
                        'judul' => $ta['judul'],
                        'sub_judul' => $ta['sub_judul'],
                        'abstrak' => $ta['abstrak'],
                        'sumber_referensi_json' => $ta['sumber_referensi'],
                        'type' => $ta['type'],
                        'status' => $ta['status'],
                        'created_at' => $ta['created_at'],
                        'deleted_at' => $ta['deleted_at'],
                        'topik_dosen_judul' => $td['judul'] ?? null,
                        'tahun' => $th['tahun'],
                        'semester' => $th['semester'],
                    ]];
                }
            }
            return [];
        }

        if (stripos($norm, 'FROM pembimbing_diajukan pd JOIN dosen d ON d.id = pd.dosen_id WHERE pd.tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $res = [];
            foreach ($this->tables['pembimbing_diajukan'] as $pd) {
                if ($pd['tugas_akhir_id'] === $taId && $pd['deleted_at'] === null) {
                    $d = $this->tables['dosen'][$pd['dosen_id']] ?? null;
                    $res[] = [
                        'urutan' => $pd['urutan'],
                        'status' => $pd['status'],
                        'nama_lengkap' => $d['nama_lengkap'] ?? 'Dosen',
                        'dosen_id' => $pd['dosen_id'],
                    ];
                }
            }
            usort($res, fn($a, $b) => $a['urutan'] <=> $b['urutan']);
            return $res;
        }

        // === DOSEN PENGAJUAN BIMBINGAN ===
        if (stripos($norm, 'FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id') !== false && stripos($norm, 'current_pd.dosen_id = ?') !== false) {
            $dosenId = (string)($params[0] ?? '');
            $filterTaskId = null;
            if (stripos($norm, 'AND ta.id = ?') !== false) {
                $filterTaskId = (string)($params[1] ?? '');
            }
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['deleted_at'] !== null || $ta['dosen_pembimbing_id'] !== null) continue;
                if ($filterTaskId !== null && $ta['id'] !== $filterTaskId) continue;
                $pendingPds = [];
                foreach ($this->tables['pembimbing_diajukan'] as $pd) {
                    if ($pd['tugas_akhir_id'] === $ta['id'] && $pd['status'] === 'pending' && $pd['deleted_at'] === null) {
                        $pendingPds[] = $pd;
                    }
                }
                if (!$pendingPds) continue;
                usort($pendingPds, fn($a, $b) => $a['urutan'] <=> $b['urutan']);
                $firstPending = $pendingPds[0];
                if ($firstPending['dosen_id'] !== $dosenId) continue;

                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $u = $m ? ($this->tables['users'][$m['user_id']] ?? null) : null;
                $p = $m ? ($this->tables['prodi'][$m['prodi_id']] ?? null) : null;
                $td = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;

                $res[] = [
                    'id' => $ta['id'],
                    'judul' => $ta['judul'],
                    'sub_judul' => $ta['sub_judul'],
                    'abstrak' => $ta['abstrak'],
                    'sumber_referensi_json' => $ta['sumber_referensi'],
                    'type' => $ta['type'],
                    'status' => $ta['status'],
                    'created_at' => $ta['created_at'],
                    'mahasiswa_nama' => $m['nama_lengkap'] ?? 'Mahasiswa',
                    'nim' => $m['nim'] ?? '',
                    'kelas' => $m['kelas'] ?? '',
                    'kelompok_id' => $m['kelompok_id'] ?? null,
                    'email' => $u['email'] ?? '',
                    'nama_prodi' => $p['nama_prodi'] ?? '',
                    'topik_dosen_judul' => $td['judul'] ?? null,
                    'topik_owner_id' => $td['dosen_id'] ?? null,
                ];
            }
            return $res;
        }

        if (stripos($norm, 'SELECT ta.id, ta.mahasiswa_id, ta.status, m.kelompok_id FROM tugas_akhir ta JOIN mahasiswa m') !== false) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            if ($ta && $ta['deleted_at'] === null && $ta['dosen_pembimbing_id'] === null) {
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                return [[
                    'id' => $ta['id'],
                    'mahasiswa_id' => $ta['mahasiswa_id'],
                    'status' => $ta['status'],
                    'kelompok_id' => $m['kelompok_id'] ?? null,
                ]];
            }
            return [];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET dosen_pembimbing_id = ?, status = 'bimbingan_proposal'") !== false) {
            $dosenId = (string)$params[0];
            $id = (string)$params[1];
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['dosen_pembimbing_id'] = $dosenId;
                $this->tables['tugas_akhir'][$id]['status'] = 'bimbingan_proposal';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)') !== false) {
            $id = (string)$params[0];
            $this->tables['pembimbing'][$id] = [
                'id' => $id,
                'dosen_id' => (string)$params[1],
                'mahasiswa_id' => (string)$params[2],
                'created_at' => $now,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, "UPDATE pembimbing_diajukan SET status = CASE WHEN dosen_id = ? THEN 'diterima'") !== false) {
            $dosenId = (string)$params[0];
            $taId = (string)$params[1];
            $affected = 0;
            foreach ($this->tables['pembimbing_diajukan'] as &$pd) {
                if ($pd['tugas_akhir_id'] === $taId && $pd['status'] === 'pending' && $pd['deleted_at'] === null) {
                    $pd['status'] = $pd['dosen_id'] === $dosenId ? 'diterima' : 'ditolak';
                    $pd['updated_at'] = $now;
                    $affected++;
                }
            }
            unset($pd);
            return $affected > 0 ? [[$affected]] : [];
        }

        if (stripos($norm, "UPDATE pembimbing_diajukan SET status = 'ditolak'") !== false) {
            $taId = (string)$params[0];
            $dosenId = (string)$params[1];
            $affected = 0;
            foreach ($this->tables['pembimbing_diajukan'] as &$pd) {
                if ($pd['tugas_akhir_id'] === $taId && $pd['dosen_id'] === $dosenId && $pd['status'] === 'pending' && $pd['deleted_at'] === null) {
                    $pd['status'] = 'ditolak';
                    $pd['updated_at'] = $now;
                    $affected++;
                }
            }
            unset($pd);
            return $affected > 0 ? [[$affected]] : [];
        }

        // === BIMBINGAN MAHASISWA (SEMPRO & SKRIPSI) ===
        if (stripos($norm, 'FROM tugas_akhir ta') !== false && stripos($norm, 'tak.tahun AS tahun_akademik_tahun') !== false && stripos($norm, 'WHERE ta.mahasiswa_id = ?') !== false) {
            $mhsId = (string)($params[0] ?? '');
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['mahasiswa_id'] === $mhsId && $ta['deleted_at'] === null) {
                    $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                    $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                    return [[
                        'id' => $ta['id'],
                        'mahasiswa_id' => $ta['mahasiswa_id'],
                        'topik_dosen_id' => $ta['topik_dosen_id'],
                        'judul' => $ta['judul'],
                        'sub_judul' => $ta['sub_judul'],
                        'abstrak' => $ta['abstrak'],
                        'type' => $ta['type'],
                        'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
                        'tahun_akademik_id' => $ta['tahun_akademik_id'],
                        'status' => $ta['status'],
                        'created_at' => $ta['created_at'],
                        'updated_at' => $ta['updated_at'],
                        'deleted_at' => $ta['deleted_at'],
                        'tahun_akademik_tahun' => $tak['tahun'],
                        'tahun_akademik_semester' => $tak['semester'],
                        'dosen_nama' => $d['nama_lengkap'] ?? null,
                        'gelar_depan' => $d['gelar_depan'] ?? null,
                        'gelar_belakang' => $d['gelar_belakang'] ?? null,
                        'dosen_nidn' => $d['nidn'] ?? null,
                        'dosen_nip' => $d['nip'] ?? null,
                    ]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT id FROM pembimbing WHERE mahasiswa_id = ?') !== false) {
            $mhsId = (string)($params[0] ?? '');
            foreach ($this->tables['pembimbing'] as $p) {
                if ($p['mahasiswa_id'] === $mhsId && ($p['deleted_at'] ?? null) === null) {
                    return [['id' => $p['id']]];
                }
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO pembimbing') !== false) {
            $id = (string)$params[0];
            $this->tables['pembimbing'][$id] = [
                'id' => $id,
                'dosen_id' => (string)$params[1],
                'mahasiswa_id' => (string)$params[2],
                'created_at' => $now,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'FROM bimbingan b') !== false && stripos($norm, 'WHERE b.tugas_akhir_id = ? AND b.tipe = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $tipe = (string)($params[1] ?? '');
            $res = [];
            foreach ($this->tables['bimbingan'] as $b) {
                if ($b['tugas_akhir_id'] === $taId && $b['tipe'] === $tipe && ($b['deleted_at'] ?? null) === null) {
                    $p = $this->tables['pembimbing'][$b['pembimbing_id']] ?? null;
                    $d = $p ? ($this->tables['dosen'][$p['dosen_id']] ?? null) : null;
                    $res[] = array_merge($b, [
                        'dosen_nama' => $d['nama_lengkap'] ?? null,
                        'gelar_depan' => $d['gelar_depan'] ?? null,
                        'gelar_belakang' => $d['gelar_belakang'] ?? null,
                    ]);
                }
            }
            usort($res, fn($a, $b) => strcmp($b['tanggal_bimbingan'], $a['tanggal_bimbingan']));
            return $res;
        }

        if (stripos($norm, 'SELECT COALESCE(MAX(tahapan), 0) + 1 AS next_tahapan FROM bimbingan') !== false) {
            $taId = (string)($params[0] ?? '');
            $tipe = (string)($params[1] ?? '');
            $max = 0;
            foreach ($this->tables['bimbingan'] as $b) {
                if ($b['tugas_akhir_id'] === $taId && $b['tipe'] === $tipe && ($b['deleted_at'] ?? null) === null) {
                    if ((int)$b['tahapan'] > $max) $max = (int)$b['tahapan'];
                }
            }
            return [['next_tahapan' => $max + 1]];
        }

        if (stripos($norm, 'FROM bimbingan b JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id') !== false && stripos($norm, 'WHERE b.id = ? AND b.tipe = ? AND ta.mahasiswa_id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            $tipe = (string)($params[1] ?? '');
            $mhsId = (string)($params[2] ?? '');
            $b = $this->tables['bimbingan'][$id] ?? null;
            if ($b && $b['tipe'] === $tipe && ($b['deleted_at'] ?? null) === null) {
                $ta = $this->tables['tugas_akhir'][$b['tugas_akhir_id']] ?? null;
                if ($ta && $ta['mahasiswa_id'] === $mhsId && $ta['deleted_at'] === null) {
                    $p = $this->tables['pembimbing'][$b['pembimbing_id']] ?? null;
                    $d = $p ? ($this->tables['dosen'][$p['dosen_id']] ?? null) : null;
                    $tak = $this->tables['tahun_akademik'][$b['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                    return [array_merge($b, [
                        'dosen_nama' => $d['nama_lengkap'] ?? null,
                        'gelar_depan' => $d['gelar_depan'] ?? null,
                        'gelar_belakang' => $d['gelar_belakang'] ?? null,
                        'dosen_nidn' => $d['nidn'] ?? null,
                        'dosen_nip' => $d['nip'] ?? null,
                        'tugas_akhir_judul' => $ta['judul'],
                        'tugas_akhir_sub_judul' => $ta['sub_judul'],
                        'tugas_akhir_abstrak' => $ta['abstrak'],
                        'tugas_akhir_status' => $ta['status'],
                        'tahun_akademik_tahun' => $tak['tahun'],
                        'tahun_akademik_semester' => $tak['semester'],
                    ])];
                }
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO bimbingan') !== false) {
            $id = (string)$params[0];
            $this->tables['bimbingan'][$id] = [
                'id' => $id,
                'pembimbing_id' => (string)$params[1],
                'tugas_akhir_id' => (string)$params[2],
                'tahun_akademik_id' => (string)$params[3],
                'tahapan' => (int)$params[4],
                'status' => 'pending',
                'tipe' => (string)$params[5],
                'tanggal_bimbingan' => (string)$params[6],
                'topik_bimbingan' => (string)$params[7],
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE bimbingan SET topik_bimbingan = ?') !== false) {
            $id = (string)end($params);
            if (isset($this->tables['bimbingan'][$id])) {
                $this->tables['bimbingan'][$id]['topik_bimbingan'] = (string)$params[0];
                $this->tables['bimbingan'][$id]['tanggal_bimbingan'] = (string)$params[1];
                $this->tables['bimbingan'][$id]['status'] = (string)$params[2];
                $this->tables['bimbingan'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE bimbingan SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['bimbingan'][$id])) {
                $this->tables['bimbingan'][$id]['deleted_at'] = $now;
                return [[1]];
            }
            return [];
        }

        // === TOPIK DOSEN (DOSEN & MAHASISWA & ADMIN) ===
        if (stripos($norm, 'FROM topik_dosen td JOIN tahun_akademik ta') !== false && stripos($norm, 'WHERE td.dosen_id = ?') !== false) {
            $dosenId = (string)($params[0] ?? '');
            $res = [];
            foreach ($this->tables['topik_dosen'] as $td) {
                if ($td['dosen_id'] === $dosenId && $td['deleted_at'] === null) {
                    $ta = $this->tables['tahun_akademik'][$td['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                    $res[] = array_merge($td, [
                        'tahun' => $ta['tahun'],
                        'semester' => $ta['semester'],
                        'kuota_terisi' => 0,
                    ]);
                }
            }
            return $res;
        }

        if (stripos($norm, 'FROM topik_dosen td JOIN tahun_akademik ta') !== false && stripos($norm, 'WHERE td.id = ? AND td.dosen_id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            $dosenId = (string)($params[1] ?? '');
            $td = $this->tables['topik_dosen'][$id] ?? null;
            if ($td && $td['dosen_id'] === $dosenId && $td['deleted_at'] === null) {
                $ta = $this->tables['tahun_akademik'][$td['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                return [array_merge($td, [
                    'tahun' => $ta['tahun'],
                    'semester' => $ta['semester'],
                    'kuota_terisi' => 0,
                ])];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO topik_dosen') !== false) {
            $id = (string)$params[0];
            $this->tables['topik_dosen'][$id] = [
                'id' => $id,
                'dosen_id' => (string)$params[1],
                'tahun_akademik_id' => (string)$params[2],
                'judul' => (string)$params[3],
                'uraian' => (string)$params[4],
                'kuota_min' => (int)$params[5],
                'kuota_max' => (int)$params[6],
                'created_at' => (string)($params[7] ?? $now),
                'updated_at' => (string)($params[8] ?? null),
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE topik_dosen SET tahun_akademik_id = ?') !== false) {
            $id = (string)$params[5];
            $dosenId = (string)$params[6];
            if (isset($this->tables['topik_dosen'][$id]) && $this->tables['topik_dosen'][$id]['dosen_id'] === $dosenId) {
                $this->tables['topik_dosen'][$id]['tahun_akademik_id'] = (string)$params[0];
                $this->tables['topik_dosen'][$id]['judul'] = (string)$params[1];
                $this->tables['topik_dosen'][$id]['uraian'] = (string)$params[2];
                $this->tables['topik_dosen'][$id]['kuota_min'] = (int)$params[3];
                $this->tables['topik_dosen'][$id]['kuota_max'] = (int)$params[4];
                $this->tables['topik_dosen'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'SELECT 1 FROM kuota_topik WHERE topik_dosen_id = ?') !== false) {
            return [];
        }

        if (stripos($norm, 'SELECT 1 FROM tugas_akhir WHERE topik_dosen_id = ?') !== false) {
            $topikId = (string)($params[0] ?? '');
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['topik_dosen_id'] ?? null) === $topikId && $ta['deleted_at'] === null) {
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, 'UPDATE topik_dosen SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND dosen_id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            $dosenId = (string)($params[1] ?? '');
            if (isset($this->tables['topik_dosen'][$id]) && $this->tables['topik_dosen'][$id]['dosen_id'] === $dosenId) {
                $this->tables['topik_dosen'][$id]['deleted_at'] = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'FROM topik_dosen td JOIN dosen d ON d.id = td.dosen_id') !== false && stripos($norm, 'WHERE td.tahun_akademik_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $res = [];
            foreach ($this->tables['topik_dosen'] as $td) {
                if ($td['tahun_akademik_id'] === $taId && $td['deleted_at'] === null) {
                    $d = $this->tables['dosen'][$td['dosen_id']] ?? null;
                    $res[] = [
                        'id' => $td['id'],
                        'judul' => $td['judul'],
                        'dosen_id' => $td['dosen_id'],
                        'kuota_min' => $td['kuota_min'],
                        'kuota_max' => $td['kuota_max'],
                        'gelar_depan' => $d['gelar_depan'] ?? null,
                        'gelar_belakang' => $d['gelar_belakang'] ?? null,
                        'kuota_terpakai' => 0,
                        'dosen_nama' => $d['nama_lengkap'] ?? '',
                    ];
                }
            }
            return $res;
        }

        if (stripos($norm, 'FROM topik_dosen td JOIN dosen d ON d.id = td.dosen_id') !== false && stripos($norm, 'WHERE td.id = ? AND td.tahun_akademik_id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            $taId = (string)($params[1] ?? '');
            $td = $this->tables['topik_dosen'][$id] ?? null;
            if ($td && $td['tahun_akademik_id'] === $taId && $td['deleted_at'] === null) {
                $d = $this->tables['dosen'][$td['dosen_id']] ?? null;
                $p = $d ? ($this->tables['prodi'][$d['prodi_id']] ?? null) : null;
                $th = $this->tables['tahun_akademik'][$td['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                return [[
                    'id' => $td['id'],
                    'judul' => $td['judul'],
                    'uraian' => $td['uraian'],
                    'kuota_min' => $td['kuota_min'],
                    'kuota_max' => $td['kuota_max'],
                    'nama_lengkap' => $d['nama_lengkap'] ?? '',
                    'gelar_depan' => $d['gelar_depan'] ?? null,
                    'gelar_belakang' => $d['gelar_belakang'] ?? null,
                    'nip' => $d['nip'] ?? null,
                    'nidn' => $d['nidn'] ?? null,
                    'nama_prodi' => $p['nama_prodi'] ?? null,
                    'tahun' => $th['tahun'],
                    'semester' => $th['semester'],
                    'kuota_terisi' => 0,
                ]];
            }
            return [];
        }

        if (stripos($norm, 'SELECT 1 FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL LIMIT 1') !== false) {
            $mhsId = (string)($params[0] ?? '');
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['mahasiswa_id'] === $mhsId && $ta['deleted_at'] === null) {
                    return [[1]];
                }
            }
            return [];
        }

        // === ADMIN PENGAJUAN JUDUL ===
        if (stripos($norm, 'SELECT COUNT(*) FROM tugas_akhir ta LEFT JOIN mahasiswa m') !== false) {
            $count = 0;
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['deleted_at'] === null) $count++;
            }
            return [[$count]];
        }

        if (stripos($norm, 'SELECT ta.id, ta.judul, ta.type, ta.status, ta.created_at, m.nama_lengkap AS mahasiswa_nama') !== false) {
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['deleted_at'] === null) {
                    $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                    $td = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                    $th = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                    $res[] = [
                        'id' => $ta['id'],
                        'judul' => $ta['judul'],
                        'type' => $ta['type'],
                        'status' => $ta['status'],
                        'created_at' => $ta['created_at'],
                        'mahasiswa_nama' => $m['nama_lengkap'] ?? '',
                        'nim' => $m['nim'] ?? '',
                        'topik_dosen_judul' => $td['judul'] ?? null,
                        'tahun' => $th['tahun'],
                        'semester' => $th['semester'],
                    ];
                }
            }
            return $res;
        }

        if (stripos($norm, 'FROM tugas_akhir ta LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id') !== false && stripos($norm, 'WHERE ta.id = ? AND ta.deleted_at IS NULL LIMIT 1') !== false) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            if ($ta && $ta['deleted_at'] === null) {
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $td = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $th = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                return [[
                    'id' => $ta['id'],
                    'mahasiswa_id' => $ta['mahasiswa_id'],
                    'topik_dosen_id' => $ta['topik_dosen_id'],
                    'judul' => $ta['judul'],
                    'type' => $ta['type'],
                    'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
                    'tahun_akademik_id' => $ta['tahun_akademik_id'],
                    'status' => $ta['status'],
                    'sub_judul' => $ta['sub_judul'],
                    'abstrak' => $ta['abstrak'],
                    'sumber_referensi_json' => $ta['sumber_referensi'],
                    'created_at' => $ta['created_at'],
                    'updated_at' => $ta['updated_at'],
                    'mahasiswa_nama' => $m['nama_lengkap'] ?? '',
                    'nim' => $m['nim'] ?? '',
                    'topik_dosen_judul' => $td['judul'] ?? null,
                    'pembimbing_nama' => $d['nama_lengkap'] ?? null,
                    'tahun' => $th['tahun'],
                    'semester' => $th['semester'],
                ]];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO tugas_akhir') !== false) {
            $id = (string)$params[0];
            $this->tables['tugas_akhir'][$id] = [
                'id' => $id,
                'mahasiswa_id' => (string)$params[1],
                'topik_dosen_id' => (string)($params[2] ?: null),
                'judul' => (string)$params[3],
                'type' => (string)$params[4],
                'dosen_pembimbing_id' => (string)($params[5] ?: null),
                'tahun_akademik_id' => (string)$params[6],
                'status' => (string)$params[7],
                'sub_judul' => (string)($params[8] ?? ''),
                'abstrak' => (string)($params[9] ?? ''),
                'sumber_referensi' => (string)($params[10] ?? '[]'),
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET mahasiswa_id = ?') !== false) {
            $id = (string)$params[10];
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['mahasiswa_id'] = (string)$params[0];
                $this->tables['tugas_akhir'][$id]['topik_dosen_id'] = (string)($params[1] ?: null);
                $this->tables['tugas_akhir'][$id]['judul'] = (string)$params[2];
                $this->tables['tugas_akhir'][$id]['type'] = (string)$params[3];
                $this->tables['tugas_akhir'][$id]['dosen_pembimbing_id'] = (string)($params[4] ?: null);
                $this->tables['tugas_akhir'][$id]['tahun_akademik_id'] = (string)$params[5];
                $this->tables['tugas_akhir'][$id]['status'] = (string)$params[6];
                $this->tables['tugas_akhir'][$id]['sub_judul'] = (string)($params[7] ?? '');
                $this->tables['tugas_akhir'][$id]['abstrak'] = (string)($params[8] ?? '');
                $this->tables['tugas_akhir'][$id]['sumber_referensi'] = (string)($params[9] ?? '[]');
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['deleted_at'] = $now;
                return [[1]];
            }
            return [];
        }

        // ====================================================================
        // Lokasi & Penjadwalan Query Handlers
        // ====================================================================

        // Lokasi isDuplicate
        if (stripos($norm, 'SELECT 1 FROM lokasi WHERE LOWER(gedung) = LOWER(?) AND LOWER(ruangan) = LOWER(?)') !== false) {
            $g = strtolower(trim((string)($params[0] ?? '')));
            $r = strtolower(trim((string)($params[1] ?? '')));
            $excludeId = isset($params[2]) ? (int)$params[2] : null;
            foreach ($this->tables['lokasi'] as $loc) {
                if ($loc['deleted_at'] === null && strtolower($loc['gedung']) === $g && strtolower($loc['ruangan']) === $r) {
                    if ($excludeId === null || (int)$loc['id'] !== $excludeId) {
                        return [[1]];
                    }
                }
            }
            return [];
        }

        // Lokasi Next ID
        if (stripos($norm, 'SELECT COALESCE(MAX(id), 0) + 1 FROM lokasi') !== false) {
            $maxId = 0;
            foreach ($this->tables['lokasi'] as $loc) {
                if ((int)$loc['id'] > $maxId) {
                    $maxId = (int)$loc['id'];
                }
            }
            return [[$maxId + 1]];
        }

        // Lokasi Insert
        if (stripos($norm, 'INSERT INTO lokasi') !== false) {
            $id = (int)($params[':id'] ?? $params[0] ?? (count($this->tables['lokasi']) + 1));
            $g  = (string)($params[':gedung'] ?? $params[1] ?? '');
            $r  = (string)($params[':ruangan'] ?? $params[2] ?? '');
            $j  = (string)($params[':jenis_pelaksanaan'] ?? $params[3] ?? 'luring');
            $l  = ($params[':link'] ?? $params[4] ?? null);
            $this->assertMaxLen($g, 50, 'gedung');
            $this->assertMaxLen($r, 50, 'ruangan');
            $this->tables['lokasi'][$id] = [
                'id'                => $id,
                'gedung'            => $g,
                'ruangan'           => $r,
                'jenis_pelaksanaan' => $j,
                'link'              => $l,
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ];
            return [[1]];
        }

        // Lokasi GetById
        if (stripos($norm, 'FROM lokasi') !== false && stripos($norm, 'WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (int)($params[0] ?? 0);
            $loc = $this->tables['lokasi'][$id] ?? null;
            if ($loc && $loc['deleted_at'] === null) {
                return [[
                    'id'                => $loc['id'],
                    'gedung'            => $loc['gedung'],
                    'ruangan'           => $loc['ruangan'],
                    'jenis_pelaksanaan' => $loc['jenis_pelaksanaan'],
                    'link'              => $loc['link'],
                    'nama'              => $loc['gedung'] . ' - ' . $loc['ruangan'],
                    'tipe'              => $loc['jenis_pelaksanaan'] === 'daring' ? 'Online' : 'Offline',
                    'keterangan'        => $loc['link'],
                    'created_at'        => $loc['created_at'],
                    'updated_at'        => $loc['updated_at'],
                ]];
            }
            return [];
        }

        // Lokasi CountAll
        if (stripos($norm, 'SELECT COUNT(*) FROM lokasi') !== false) {
            $rows = array_filter($this->tables['lokasi'], fn($loc) => $loc['deleted_at'] === null);
            if (!empty($params[0])) {
                $kw = str_replace('%', '', strtolower((string)$params[0]));
                $rows = array_filter($rows, function ($loc) use ($kw) {
                    return str_contains(strtolower($loc['gedung']), $kw)
                        || str_contains(strtolower($loc['ruangan']), $kw)
                        || str_contains(strtolower($loc['jenis_pelaksanaan']), $kw)
                        || ($loc['link'] && str_contains(strtolower($loc['link']), $kw));
                });
            }
            return [[count($rows)]];
        }

        // Lokasi GetPaginated / GetAll
        if (stripos($norm, 'SELECT') !== false && stripos($norm, 'FROM lokasi') !== false && stripos($norm, 'ORDER BY gedung') !== false) {
            $rows = array_values(array_filter($this->tables['lokasi'], fn($loc) => $loc['deleted_at'] === null));
            if (!empty($params[0])) {
                $kw = str_replace('%', '', strtolower((string)$params[0]));
                $rows = array_values(array_filter($rows, function ($loc) use ($kw) {
                    return str_contains(strtolower($loc['gedung']), $kw)
                        || str_contains(strtolower($loc['ruangan']), $kw)
                        || str_contains(strtolower($loc['jenis_pelaksanaan']), $kw)
                        || ($loc['link'] && str_contains(strtolower($loc['link']), $kw));
                }));
            }
            usort($rows, fn($a, $b) => strcmp($a['gedung'] . $a['ruangan'], $b['gedung'] . $b['ruangan']));
            $result = [];
            foreach ($rows as $loc) {
                $result[] = [
                    'id'                => $loc['id'],
                    'gedung'            => $loc['gedung'],
                    'ruangan'           => $loc['ruangan'],
                    'jenis_pelaksanaan' => $loc['jenis_pelaksanaan'],
                    'link'              => $loc['link'],
                    'nama'              => $loc['gedung'] . ' - ' . $loc['ruangan'],
                    'tipe'              => $loc['jenis_pelaksanaan'] === 'daring' ? 'Online' : 'Offline',
                    'keterangan'        => $loc['link'],
                    'created_at'        => $loc['created_at'],
                    'updated_at'        => $loc['updated_at'],
                ];
            }
            return $result;
        }

        // Lokasi Update
        if (stripos($norm, 'UPDATE lokasi SET') !== false && stripos($norm, 'gedung = :gedung') !== false) {
            $id = (int)($params[':id'] ?? 0);
            if (isset($this->tables['lokasi'][$id]) && $this->tables['lokasi'][$id]['deleted_at'] === null) {
                $g = (string)($params[':gedung'] ?? '');
                $r = (string)($params[':ruangan'] ?? '');
                $j = (string)($params[':jenis_pelaksanaan'] ?? 'luring');
                $l = ($params[':link'] ?? null);
                $this->assertMaxLen($g, 50, 'gedung');
                $this->assertMaxLen($r, 50, 'ruangan');
                $this->tables['lokasi'][$id]['gedung']            = $g;
                $this->tables['lokasi'][$id]['ruangan']           = $r;
                $this->tables['lokasi'][$id]['jenis_pelaksanaan'] = $j;
                $this->tables['lokasi'][$id]['link']              = $l;
                $this->tables['lokasi'][$id]['updated_at']         = $now;
                return [[1]];
            }
            return [];
        }

        // Lokasi Delete
        if (stripos($norm, 'UPDATE lokasi SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (int)($params[0] ?? 0);
            if (isset($this->tables['lokasi'][$id]) && $this->tables['lokasi'][$id]['deleted_at'] === null) {
                $this->tables['lokasi'][$id]['deleted_at'] = $now;
                return [[1]];
            }
            return [];
        }

        // Lokasi isReferenced in Jadwal
        if (stripos($norm, 'SELECT COUNT(*) FROM jadwal WHERE lokasi_id = ? AND deleted_at IS NULL') !== false) {
            $lokasiId = (int)($params[0] ?? 0);
            $count = 0;
            foreach ($this->tables['jadwal'] as $j) {
                if ($j['deleted_at'] === null && (int)$j['lokasi_id'] === $lokasiId) {
                    $count++;
                }
            }
            return [[$count]];
        }

        // DosenPenjadwalanModel::getSchedulesForExaminer
        if (stripos($norm, 'FROM jadwal j') !== false && stripos($norm, 'pg.dosen_id = ?') !== false) {
            $dosenId = (string)($params[0] ?? '');
            $result = [];
            foreach ($this->tables['jadwal'] as $j) {
                if ($j['deleted_at'] !== null || empty($j['status'])) continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || $ta['deleted_at'] !== null) continue;
                $isPenguji = false;
                $peranPenguji = 'penguji_1';
                foreach ($this->tables['penguji'] as $pg) {
                    if ($pg['deleted_at'] === null && $pg['tugas_akhir_id'] === $ta['id'] && $pg['dosen_id'] === $dosenId) {
                        $isPenguji = true;
                        $peranPenguji = $pg['peran'] ?? 'penguji_1';
                        break;
                    }
                }
                if (!$isPenguji) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $p = $m ? ($this->tables['prodi'][$m['prodi_id']] ?? null) : null;
                $dp = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $loc = $this->tables['lokasi'][$j['lokasi_id']] ?? null;
                $result[] = [
                    'jadwal_id'          => $j['id'],
                    'tugas_akhir_id'     => $j['tugas_akhir_id'],
                    'type'               => $j['type'],
                    'jadwal_aktif'       => $j['status'],
                    'tanggal'            => $j['tanggal'],
                    'waktu_mulai'        => $j['waktu_mulai'],
                    'waktu_selesai'      => $j['waktu_selesai'],
                    'judul'              => $ta['judul'],
                    'mahasiswa_id'       => $ta['mahasiswa_id'],
                    'nama_lengkap'       => $m['nama_lengkap'] ?? '',
                    'nim'                => $m['nim'] ?? '',
                    'kelas'              => $m['kelas'] ?? '',
                    'kelompok_id'        => $m['kelompok_id'] ?? null,
                    'nama_prodi'         => $p['nama_prodi'] ?? '',
                    'pembimbing_nama'    => $dp['nama_lengkap'] ?? '',
                    'pembimbing_gelar_depan' => $dp['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $dp['gelar_belakang'] ?? null,
                    'gedung'             => $loc['gedung'] ?? '',
                    'ruangan'            => $loc['ruangan'] ?? '',
                    'jenis_pelaksanaan'  => $loc['jenis_pelaksanaan'] ?? 'luring',
                    'link'               => $loc['link'] ?? null,
                    'peran_penguji'      => $peranPenguji,
                ];
            }
            return $result;
        }

        // MahasiswaPenjadwalanModel::getMahasiswaByUserId
        if (stripos($norm, 'FROM mahasiswa m LEFT JOIN prodi p ON p.id = m.prodi_id') !== false && stripos($norm, 'WHERE m.user_id = ?') !== false) {
            $userId = (string)($params[0] ?? '');
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['user_id'] === $userId && $m['deleted_at'] === null) {
                    $p = $this->tables['prodi'][$m['prodi_id']] ?? null;
                    return [[
                        'id'           => $m['id'],
                        'nama_lengkap' => $m['nama_lengkap'],
                        'nim'          => $m['nim'],
                        'kelas'        => $m['kelas'],
                        'kelompok_id'  => $m['kelompok_id'] ?? null,
                        'prodi'        => $p['nama_prodi'] ?? '-',
                    ]];
                }
            }
            return [];
        }

        // MahasiswaPenjadwalanModel::getSchedulesForStudent
        if (stripos($norm, 'FROM mahasiswa m JOIN LATERAL') !== false || (stripos($norm, 'FROM mahasiswa m') !== false && stripos($norm, 'WHERE m.id = ?') !== false && stripos($norm, 'jadwal j') !== false)) {
            $mhsId = (string)($params[0] ?? '');
            $result = [];
            foreach ($this->tables['jadwal'] as $j) {
                if ($j['deleted_at'] !== null) continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || $ta['deleted_at'] !== null || $ta['mahasiswa_id'] !== $mhsId) continue;
                $m = $this->tables['mahasiswa'][$mhsId] ?? null;
                $th = $this->tables['tahun_akademik'][$j['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                $loc = $this->tables['lokasi'][$j['lokasi_id']] ?? null;
                $result[] = [
                    'jadwal_id'                => $j['id'],
                    'jadwal_tugas_akhir_id'     => $j['tugas_akhir_id'],
                    'jadwal_aktif'             => $j['status'],
                    'type'                     => $j['type'],
                    'tanggal'                  => $j['tanggal'],
                    'waktu_mulai'              => $j['waktu_mulai'],
                    'waktu_selesai'            => $j['waktu_selesai'],
                    'judul'                    => $ta['judul'],
                    'status_tugas_akhir'       => $ta['status'],
                    'mahasiswa_tugas_akhir_id' => $ta['id'],
                    'status_mahasiswa'         => $ta['status'],
                    'kelompok_id'              => $m['kelompok_id'] ?? null,
                    'tahun'                    => $th['tahun'] ?? '2026',
                    'semester'                 => $th['semester'] ?? 'ganjil',
                    'gedung'                   => $loc['gedung'] ?? '',
                    'ruangan'                  => $loc['ruangan'] ?? '',
                    'jenis_pelaksanaan'        => $loc['jenis_pelaksanaan'] ?? 'luring',
                    'lokasi_link'              => $loc['link'] ?? null,
                ];
            }
            return $result;
        }

        // AdminPenjadwalanModel: getActiveTahunAkademik
        if (stripos($norm, 'FROM tahun_akademik') !== false && stripos($norm, 'ORDER BY is_active DESC') !== false) {
            foreach ($this->tables['tahun_akademik'] as $th) {
                if ($th['deleted_at'] === null && ($th['is_active'] ?? true)) {
                    return [[
                        'id'       => $th['id'],
                        'tahun'    => $th['tahun'],
                        'semester' => $th['semester'],
                    ]];
                }
            }
            return [];
        }

        // AdminPenjadwalanModel: getDosenOptions
        if (stripos($norm, 'SELECT id, nama_lengkap, gelar_depan, gelar_belakang FROM dosen WHERE deleted_at IS NULL') !== false) {
            $rows = array_values(array_filter($this->tables['dosen'], fn($d) => $d['deleted_at'] === null));
            usort($rows, fn($a, $b) => strcmp($a['nama_lengkap'], $b['nama_lengkap']));
            return $rows;
        }

        // AdminPenjadwalanModel: getLokasiOptions
        if (stripos($norm, 'SELECT id, gedung, ruangan, jenis_pelaksanaan, link FROM lokasi WHERE deleted_at IS NULL') !== false) {
            $rows = array_values(array_filter($this->tables['lokasi'], fn($l) => $l['deleted_at'] === null));
            usort($rows, fn($a, $b) => strcmp($a['gedung'] . $a['ruangan'], $b['gedung'] . $b['ruangan']));
            return $rows;
        }

        // AdminPenjadwalanModel: getStudentOptions
        if (stripos($norm, 'FROM tugas_akhir ta JOIN mahasiswa m') !== false && stripos($norm, 'status_ta') !== false) {
            $result = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['deleted_at'] !== null || $ta['status'] === 'tidak_lulus') continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || $m['deleted_at'] !== null) continue;
                $p = $this->tables['prodi'][$m['prodi_id']] ?? null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $result[] = [
                    'tugas_akhir_id' => $ta['id'],
                    'status_ta'      => $ta['status'],
                    'judul'          => $ta['judul'],
                    'nama'           => $m['nama_lengkap'],
                    'nim'            => $m['nim'],
                    'prodi'          => $p['nama_prodi'] ?? '-',
                    'dosen_nama'     => $d['nama_lengkap'] ?? '',
                    'gelar_depan'    => $d['gelar_depan'] ?? null,
                    'gelar_belakang' => $d['gelar_belakang'] ?? null,
                ];
            }
            return $result;
        }

        // AdminPenjadwalanModel: getAll schedules
        if (stripos($norm, 'FROM jadwal j JOIN tugas_akhir ta') !== false && stripos($norm, 'pg.dosen_id') === false) {
            $result = [];
            foreach ($this->tables['jadwal'] as $j) {
                if ($j['deleted_at'] !== null) continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || $ta['deleted_at'] !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $u = $m ? ($this->tables['users'][$m['user_id']] ?? null) : null;
                $p = $m ? ($this->tables['prodi'][$m['prodi_id']] ?? null) : null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $tak = $this->tables['tahun_akademik'][$j['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                $loc = $this->tables['lokasi'][$j['lokasi_id']] ?? null;
                $result[] = [
                    'id'                     => $j['id'],
                    'tugas_akhir_id'         => $j['tugas_akhir_id'],
                    'lokasi_id'              => $j['lokasi_id'],
                    'status'                 => $j['status'],
                    'type'                   => $j['type'],
                    'tahun_akademik_id'      => $j['tahun_akademik_id'],
                    'tanggal'                => $j['tanggal'],
                    'waktu_mulai'            => $j['waktu_mulai'],
                    'waktu_selesai'          => $j['waktu_selesai'],
                    'created_at'             => $j['created_at'],
                    'mahasiswa_id'           => $ta['mahasiswa_id'],
                    'nim'                    => $m['nim'] ?? '',
                    'nama'                   => $m['nama_lengkap'] ?? '',
                    'kelas'                  => $m['kelas'] ?? '',
                    'angkatan'               => $m['angkatan'] ?? '',
                    'email'                  => $u['email'] ?? '',
                    'prodi'                  => $p['nama_prodi'] ?? '',
                    'judul'                  => $ta['judul'],
                    'dosen_nama'             => $d['nama_lengkap'] ?? '',
                    'gelar_depan'            => $d['gelar_depan'] ?? null,
                    'gelar_belakang'         => $d['gelar_belakang'] ?? null,
                    'tahun_akademik_tahun'   => $tak['tahun'] ?? '2026',
                    'tahun_akademik_semester'=> $tak['semester'] ?? 'ganjil',
                    'gedung'                 => $loc['gedung'] ?? '',
                    'ruangan'                => $loc['ruangan'] ?? '',
                    'jenis_pelaksanaan'      => $loc['jenis_pelaksanaan'] ?? 'luring',
                    'lokasi_link'            => $loc['link'] ?? null,
                ];
            }
            return $result;
        }

        return [];
    }
}

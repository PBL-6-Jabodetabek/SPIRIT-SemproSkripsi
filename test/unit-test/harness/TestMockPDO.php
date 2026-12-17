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
        'users'               => [],
        'prodi'               => [],
        'dosen'               => [],
        'mahasiswa'           => [],
        'admin'               => [],
        'audit_trail'         => [],
        'tahun_akademik'      => [],
        'rubrik'              => [],
        'komponen_penilaian'  => [],
        'topik_dosen'         => [],
        'kuota_topik'         => [],
        'kelompok'            => [],
        'tugas_akhir'         => [],
        'pembimbing_diajukan' => [],
        'pembimbing'          => [],
        'bimbingan'           => [],
        'log_tugas_akhir'     => [],
        'lokasi'              => [],
        'jadwal'              => [],
        'penguji'             => [],
        'nilai_sempro'        => [],
        'revisi_sempro'       => [],
        'nilai_skripsi'       => [],
        'revisi_skripsi'      => [],
        'surat_keputusan'     => [],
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
        $this->tables['nilai_sempro'] = [];
        $this->tables['revisi_sempro'] = [];
        $this->tables['nilai_skripsi'] = [];
        $this->tables['revisi_skripsi'] = [];
        $this->tables['surat_keputusan'] = [];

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

    public function exec(string $statement): int|false
    {
        $norm = preg_replace('/\s+/', ' ', trim($statement));
        if (stripos($norm, 'LOCK TABLE') === 0) {
            return 0;
        }
        if (stripos($norm, 'UPDATE tahun_akademik SET is_active = FALSE WHERE deleted_at IS NULL') !== false) {
            $count = 0;
            foreach ($this->tables['tahun_akademik'] as $id => $ta) {
                if (($ta['deleted_at'] ?? null) === null && !empty($ta['is_active'])) {
                    $this->tables['tahun_akademik'][$id]['is_active'] = false;
                    $count++;
                }
            }
            return $count;
        }
        return 0;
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

        // 1A. Auth::check() live session revocation lookup
        if (stripos($norm, 'SELECT is_active, deleted_at, password_hash FROM users WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['users'][$id])) {
                $u = $this->tables['users'][$id];
                return [[
                    'is_active'     => $u['is_active'],
                    'deleted_at'    => $u['deleted_at'],
                    'password_hash' => $u['password_hash'],
                ]];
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

            $hasSearch = stripos($norm, 'ILIKE ?') !== false;
            $hasProdi = stripos($norm, 'm.prodi_id = ?') !== false;
            $filterActive = stripos($norm, 'u.is_active = TRUE') !== false
                ? true
                : (stripos($norm, 'u.is_active = FALSE') !== false ? false : null);
            $keyword = $hasSearch && !empty($params[0]) ? strtolower(trim((string)$params[0], '%')) : null;
            $prodiIdFilter = $hasProdi && !empty($params) ? (string)$params[count($params) - 1] : null;
            $rows    = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if ($m['deleted_at'] !== null) {
                    continue;
                }
                $u = $this->tables['users'][$m['user_id']] ?? null;
                if (!$u || $u['deleted_at'] !== null) {
                    continue;
                }
                if ($filterActive !== null && ((bool)$u['is_active']) !== $filterActive) {
                    continue;
                }
                if ($prodiIdFilter !== null && (string)($m['prodi_id'] ?? '') !== $prodiIdFilter) {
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

        // 19B. INSERT INTO audit_trail (AuditTrailModel::logAuthEvent & legacy)
        if (stripos($norm, 'INSERT INTO audit_trail') !== false) {
            $id = (string)$params[0];
            if (stripos($norm, "'users'") !== false) {
                $this->tables['audit_trail'][$id] = [
                    'id'          => $id,
                    'user_id'     => $params[1] ?? null,
                    'action'      => $params[2] ?? 'LOGIN',
                    'table_name'  => 'users',
                    'record_id'   => $params[3] ?? null,
                    'old_data'    => null,
                    'new_data'    => $params[4] ?? '{}',
                    'description' => $params[5] ?? null,
                    'ip_address'  => $params[6] ?? null,
                    'user_agent'  => $params[7] ?? null,
                    'request_method' => $params[8] ?? null,
                    'request_url' => $params[9] ?? null,
                    'status'      => $params[10] ?? 'success',
                    'created_at'  => $now,
                ];
            } else {
                $this->tables['audit_trail'][$id] = [
                    'id'         => $id,
                    'user_id'    => $params[1] ?? null,
                    'action'     => $params[2] ?? 'UPDATE',
                    'table_name' => $params[3] ?? '',
                    'new_data'   => $params[4] ?? '{}',
                    'old_data'   => $params[5] ?? '{}',
                    'created_at' => $now,
                ];
            }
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
        if (stripos($norm, 'UPDATE dosen SET') !== false && stripos($norm, 'WHERE id = ? AND user_id = ?') !== false) {
            $did = (string) ($params[4] ?? '');
            $uid = (string) ($params[5] ?? '');
            if (isset($this->tables['dosen'][$did]) && $this->tables['dosen'][$did]['user_id'] === $uid && $this->tables['dosen'][$did]['deleted_at'] === null) {
                $this->assertMaxLen((string) $params[0], 150, 'dosen.nama_lengkap');
                $this->assertMaxLen($params[1] !== null ? (string) $params[1] : null, 50, 'dosen.gelar_depan');
                $this->assertMaxLen($params[2] !== null ? (string) $params[2] : null, 50, 'dosen.gelar_belakang');
                $this->assertMaxLen($params[3] !== null ? (string) $params[3] : null, 100, 'dosen.peminatan');

                $this->tables['dosen'][$did]['nama_lengkap']   = (string) $params[0];
                $this->tables['dosen'][$did]['gelar_depan']    = $params[1];
                $this->tables['dosen'][$did]['gelar_belakang'] = $params[2];
                $this->tables['dosen'][$did]['peminatan']      = $params[3];
                $this->tables['dosen'][$did]['updated_at']     = $now;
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
            // ProfileModel::updateProfile(): nama_lengkap, gelar_depan, gelar_belakang, peminatan, id, user_id
            if (stripos($norm, 'WHERE id = ? AND user_id = ?') !== false) {
                $did = (string) ($params[4] ?? '');
                $uid = (string) ($params[5] ?? '');
                if (isset($this->tables['dosen'][$did]) && $this->tables['dosen'][$did]['user_id'] === $uid && $this->tables['dosen'][$did]['deleted_at'] === null) {
                    $this->assertMaxLen((string) $params[0], 150, 'dosen.nama_lengkap');
                    $this->assertMaxLen($params[1] !== null ? (string) $params[1] : null, 50, 'dosen.gelar_depan');
                    $this->assertMaxLen($params[2] !== null ? (string) $params[2] : null, 50, 'dosen.gelar_belakang');
                    $this->assertMaxLen($params[3] !== null ? (string) $params[3] : null, 100, 'dosen.peminatan');

                    $this->tables['dosen'][$did]['nama_lengkap']   = (string) $params[0];
                    $this->tables['dosen'][$did]['gelar_depan']    = $params[1];
                    $this->tables['dosen'][$did]['gelar_belakang'] = $params[2];
                    $this->tables['dosen'][$did]['peminatan']      = $params[3];
                    $this->tables['dosen'][$did]['updated_at']     = $now;
                }
                return [];
            }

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

        // 21. UPDATE mahasiswa (ProfileModel::updateProfile by id & user_id OR legacy user_id)
        if (stripos($norm, 'UPDATE mahasiswa SET') !== false && stripos($norm, 'WHERE id = ? AND user_id = ?') !== false) {
            $mid = (string) ($params[7] ?? '');
            $uid = (string) ($params[8] ?? '');
            if (isset($this->tables['mahasiswa'][$mid]) && $this->tables['mahasiswa'][$mid]['user_id'] === $uid && $this->tables['mahasiswa'][$mid]['deleted_at'] === null) {
                $this->assertMaxLen((string) $params[0], 150, 'mahasiswa.nama_lengkap');
                $this->assertMaxLen($params[2] !== null ? (string) $params[2] : null, 20, 'mahasiswa.no_telp');
                $this->assertMaxLen((string) $params[3], 150, 'mahasiswa.nama_ortu');
                $this->assertMaxLen((string) $params[4], 20, 'mahasiswa.no_telp_ortu');

                $this->tables['mahasiswa'][$mid]['nama_lengkap'] = (string) $params[0];
                $this->tables['mahasiswa'][$mid]['alamat']       = $params[1];
                $this->tables['mahasiswa'][$mid]['no_telp']      = $params[2];
                $this->tables['mahasiswa'][$mid]['nama_ortu']    = (string) $params[3];
                $this->tables['mahasiswa'][$mid]['no_telp_ortu'] = (string) $params[4];
                $this->tables['mahasiswa'][$mid]['foto_profile'] = $params[5];
                $this->tables['mahasiswa'][$mid]['sertifikat']   = $params[6];
                $this->tables['mahasiswa'][$mid]['updated_at']   = $now;
            }
            return [];
        }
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

        // 21B. UPDATE mahasiswa (kelompok_id attach/reset OR MahasiswaModel::update/delete by id)
        if (stripos($norm, 'UPDATE mahasiswa SET kelompok_id = NULL') !== false && stripos($norm, 'WHERE id = ?') !== false) {
            $id = (string)$params[0];
            if (isset($this->tables['mahasiswa'][$id])) {
                $this->tables['mahasiswa'][$id]['kelompok_id'] = null;
                $this->tables['mahasiswa'][$id]['updated_at']  = $now;
            }
            return [];
        }
        if (stripos($norm, 'UPDATE mahasiswa SET kelompok_id = ?') !== false && stripos($norm, 'WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['mahasiswa'][$id])) {
                $this->tables['mahasiswa'][$id]['kelompok_id'] = $params[0];
                $this->tables['mahasiswa'][$id]['updated_at']  = $now;
            }
            return [];
        }
        if (stripos($norm, 'UPDATE mahasiswa SET') !== false && stripos($norm, 'WHERE id = ?') !== false) {
            if (stripos($norm, 'deleted_at = CURRENT_TIMESTAMP') !== false) {
                $id = (string)$params[0];
                if (isset($this->tables['mahasiswa'][$id])) {
                    $this->tables['mahasiswa'][$id]['deleted_at'] = $now;
                }
                return [];
            }
            if (stripos($norm, 'sertifikat = NULL') !== false) {
                $id = (string)($params[0] ?? '');
                if (isset($this->tables['mahasiswa'][$id])) {
                    $this->tables['mahasiswa'][$id]['sertifikat'] = null;
                    $this->tables['mahasiswa'][$id]['updated_at'] = $now;
                }
                return [[1]];
            }
            if (stripos($norm, 'sertifikat = ?') !== false) {
                $id = (string)($params[1] ?? '');
                if (isset($this->tables['mahasiswa'][$id])) {
                    $this->tables['mahasiswa'][$id]['sertifikat'] = $params[0];
                    $this->tables['mahasiswa'][$id]['updated_at'] = $now;
                }
                return [[1]];
            }
            $id = (string)end($params);
            if (isset($this->tables['mahasiswa'][$id])) {
                $this->tables['mahasiswa'][$id]['prodi_id']     = (string)$params[0];
                $this->tables['mahasiswa'][$id]['nim']          = (string)$params[1];
                $this->tables['mahasiswa'][$id]['nama_lengkap'] = (string)$params[2];
                if (count($params) === 8) {
                    $this->tables['mahasiswa'][$id]['alamat']       = $params[3] ?? null;
                    $this->tables['mahasiswa'][$id]['no_telp']      = $params[4] ?? null;
                    $this->tables['mahasiswa'][$id]['nama_ortu']    = (string)$params[5];
                    $this->tables['mahasiswa'][$id]['no_telp_ortu'] = (string)$params[6];
                } else {
                    $this->tables['mahasiswa'][$id]['kelas']        = (string)$params[3];
                    $this->tables['mahasiswa'][$id]['angkatan']     = (string)$params[4];
                    $this->tables['mahasiswa'][$id]['alamat']       = $params[5] ?? null;
                    $this->tables['mahasiswa'][$id]['no_telp']      = $params[6] ?? null;
                    $this->tables['mahasiswa'][$id]['nama_ortu']    = (string)$params[7];
                    $this->tables['mahasiswa'][$id]['no_telp_ortu'] = (string)$params[8];
                }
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
        if (stripos($norm, 'SELECT 1 FROM tahun_akademik WHERE tahun = ? AND LOWER(semester::text) = LOWER(?)') !== false) {
            $tahun     = (int)($params[0] ?? 0);
            $semester  = strtolower(trim((string)($params[1] ?? '')));
            $excludeId = isset($params[2]) ? (string)$params[2] : null;
            foreach ($this->tables['tahun_akademik'] as $ta) {
                if (($ta['deleted_at'] ?? null) === null
                    && (int)$ta['tahun'] === $tahun
                    && strtolower((string)$ta['semester']) === $semester
                    && ($excludeId === null || $ta['id'] !== $excludeId)
                ) {
                    return [[1]];
                }
            }
            return [];
        }
        if (stripos($norm, 'FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tahun_akademik'][$id] ?? null;
            if ($ta && ($ta['deleted_at'] ?? null) === null) {
                return [array_merge($ta, [
                    'tanggal_buka_regis_sempro'  => $ta['open_sempro'] ?? null,
                    'tanggal_tutup_regis_sempro' => $ta['close_sempro'] ?? null,
                    'tanggal_buka_regis_skripsi' => $ta['open_skripsi'] ?? null,
                    'tanggal_tutup_regis_skripsi'=> $ta['close_skripsi'] ?? null,
                    'nilai_minimum_sempro'       => $ta['min_sempro'] ?? null,
                    'nilai_minimum_skripsi'      => $ta['min_skripsi'] ?? null,
                ])];
            }
            return [];
        }
        if (stripos($norm, 'INSERT INTO tahun_akademik') !== false) {
            $id = (string)($params[':id'] ?? $params[0] ?? '');
            $this->tables['tahun_akademik'][$id] = [
                'id'            => $id,
                'tahun'         => (int)($params[':tahun'] ?? 0),
                'semester'      => (string)($params[':semester'] ?? 'Ganjil'),
                'is_active'     => !empty($params[':is_active']),
                'open_sempro'   => $params[':open_sempro'] ?? null,
                'close_sempro'  => $params[':close_sempro'] ?? null,
                'open_skripsi'  => $params[':open_skripsi'] ?? null,
                'close_skripsi' => $params[':close_skripsi'] ?? null,
                'min_sempro'    => $params[':min_sempro'] ?? null,
                'min_skripsi'   => $params[':min_skripsi'] ?? null,
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ];
            return [];
        }
        if (stripos($norm, 'UPDATE tahun_akademik SET is_active = FALSE WHERE id != ? AND deleted_at IS NULL') !== false) {
            $excludeId = (string)($params[0] ?? '');
            foreach ($this->tables['tahun_akademik'] as $tid => $ta) {
                if ($tid !== $excludeId && ($ta['deleted_at'] ?? null) === null) {
                    $this->tables['tahun_akademik'][$tid]['is_active'] = false;
                }
            }
            return [[1]];
        }
        if (stripos($norm, 'UPDATE tahun_akademik SET tahun = :tahun') !== false) {
            $id = (string)($params[':id'] ?? '');
            if (isset($this->tables['tahun_akademik'][$id]) && ($this->tables['tahun_akademik'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['tahun_akademik'][$id]['tahun']         = (int)($params[':tahun'] ?? 0);
                $this->tables['tahun_akademik'][$id]['semester']      = (string)($params[':semester'] ?? 'Ganjil');
                $this->tables['tahun_akademik'][$id]['is_active']     = !empty($params[':is_active']);
                $this->tables['tahun_akademik'][$id]['open_sempro']   = $params[':open_sempro'] ?? null;
                $this->tables['tahun_akademik'][$id]['close_sempro']  = $params[':close_sempro'] ?? null;
                $this->tables['tahun_akademik'][$id]['open_skripsi']  = $params[':open_skripsi'] ?? null;
                $this->tables['tahun_akademik'][$id]['close_skripsi'] = $params[':close_skripsi'] ?? null;
                $this->tables['tahun_akademik'][$id]['min_sempro']    = $params[':min_sempro'] ?? null;
                $this->tables['tahun_akademik'][$id]['min_skripsi']   = $params[':min_skripsi'] ?? null;
                $this->tables['tahun_akademik'][$id]['updated_at']    = $now;
                return [[1]];
            }
            return [];
        }
        if (stripos($norm, 'UPDATE tahun_akademik SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tahun_akademik'][$id])) {
                $this->tables['tahun_akademik'][$id]['deleted_at'] = $now;
                return [[1]];
            }
            return [];
        }
        if (preg_match('/^SELECT COUNT\(\*\) FROM (topik_dosen|tugas_akhir|jadwal|bimbingan|rubrik) WHERE tahun_akademik_id = \? AND deleted_at IS NULL$/i', $norm, $m)) {
            $tbl   = strtolower($m[1]);
            $taId  = (string)($params[0] ?? '');
            $count = 0;
            foreach (($this->tables[$tbl] ?? []) as $r) {
                if (($r['tahun_akademik_id'] ?? null) === $taId && ($r['deleted_at'] ?? null) === null) {
                    $count++;
                }
            }
            return [[$count]];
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
        if (stripos($norm, 'FROM rubrik r JOIN tahun_akademik ta') !== false && stripos($norm, 'LOWER(r.tipe::text) = LOWER(?)') !== false) {
            $tipe = strtolower(trim((string) ($params[0] ?? '')));
            $res = [];
            foreach ($this->tables['rubrik'] as $r) {
                if (($r['deleted_at'] ?? null) !== null) continue;
                if (strtolower((string) ($r['tipe'] ?? '')) !== $tipe) continue;
                $ta = $this->tables['tahun_akademik'][$r['tahun_akademik_id']] ?? null;
                if (!$ta || ($ta['deleted_at'] ?? null) !== null) continue;
                $res[] = [
                    'id'                    => $r['id'],
                    'nama'                  => $r['nama'],
                    'tipe'                  => $r['tipe'],
                    'tahun_akademik_id'     => $r['tahun_akademik_id'],
                    'tahun'                 => $ta['tahun'],
                    'semester'              => $ta['semester'],
                    'tahun_akademik_aktif'  => $ta['is_active'] ?? false,
                ];
            }
            return $res;
        }

        if (stripos($norm, 'SELECT id, nama, tipe, tahun_akademik_id FROM rubrik WHERE tahun_akademik_id = ?') !== false) {
            $taId = (string) ($params[0] ?? '');
            $res = [];
            foreach ($this->tables['rubrik'] as $r) {
                if (($r['deleted_at'] ?? null) === null && ($r['tahun_akademik_id'] ?? '') === $taId) {
                    $res[] = [
                        'id'                => $r['id'],
                        'nama'              => $r['nama'],
                        'tipe'              => $r['tipe'],
                        'tahun_akademik_id' => $r['tahun_akademik_id'],
                        'created_at'        => $r['created_at'] ?? $now,
                    ];
                }
            }
            usort($res, fn ($a, $b) => strcmp((string) $b['created_at'], (string) $a['created_at']));
            return $res;
        }

        if (stripos($norm, 'SELECT 1 FROM rubrik WHERE id = ? AND LOWER(tipe::text) = LOWER(?) AND deleted_at IS NULL') !== false) {
            $id = (string) ($params[0] ?? '');
            $tipe = strtolower(trim((string) ($params[1] ?? '')));
            $r = $this->tables['rubrik'][$id] ?? null;
            if ($r && ($r['deleted_at'] ?? null) === null && strtolower((string) ($r['tipe'] ?? '')) === $tipe) {
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE rubrik SET tahun_akademik_id = ?, created_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $taId = (string) ($params[0] ?? '');
            $id   = (string) ($params[1] ?? '');
            $tipe = strtolower(trim((string) ($params[2] ?? '')));
            if (isset($this->tables['rubrik'][$id])
                && ($this->tables['rubrik'][$id]['deleted_at'] ?? null) === null
                && strtolower((string) ($this->tables['rubrik'][$id]['tipe'] ?? '')) === $tipe
            ) {
                $this->tables['rubrik'][$id]['tahun_akademik_id'] = $taId;
                $this->tables['rubrik'][$id]['created_at'] = $now;
                $this->tables['rubrik'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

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
        if ((stripos($norm, 'SELECT id, nama, parameter_uji, bobot, min_nilai, max_nilai, created_at, updated_at FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false
                || stripos($norm, 'SELECT id, nama, parameter_uji, bobot, max_nilai, created_at, updated_at FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false
                || stripos($norm, 'SELECT id, nama, bobot, max_nilai, created_at, updated_at FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false)
        ) {
            $rubrikId = (string)($params[0] ?? '');
            $res = [];
            foreach ($this->tables['komponen_penilaian'] as $kp) {
                if ($kp['rubrik_id'] === $rubrikId && $kp['deleted_at'] === null) {
                    $res[] = array_merge($kp, [
                        'parameter_uji' => $kp['parameter_uji'] ?? null,
                        'min_nilai'     => $kp['min_nilai'] ?? 0,
                    ]);
                }
            }
            return $res;
        }

        if (stripos($norm, 'SELECT id FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false) {
            $rubrikId = (string)($params[0] ?? '');
            $matched = [];
            foreach ($this->tables['komponen_penilaian'] as $kp) {
                if (($kp['rubrik_id'] ?? '') === $rubrikId && ($kp['deleted_at'] ?? null) === null) {
                    $matched[] = $kp;
                }
            }
            usort($matched, static function (array $a, array $b): int {
                return strcmp((string)($a['created_at'] ?? ''), (string)($b['created_at'] ?? ''))
                    ?: strcmp((string)($a['id'] ?? ''), (string)($b['id'] ?? ''));
            });
            return array_map(static fn (array $kp): array => ['id' => $kp['id']], $matched);
        }

        if (stripos($norm, 'FROM komponen_penilaian WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            $rubrikId = (string)($params[1] ?? '');
            $kp = $this->tables['komponen_penilaian'][$id] ?? null;
            if ($kp && $kp['rubrik_id'] === $rubrikId && $kp['deleted_at'] === null) {
                return [array_merge($kp, [
                    'parameter_uji' => $kp['parameter_uji'] ?? null,
                    'min_nilai'     => $kp['min_nilai'] ?? 0,
                ])];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO komponen_penilaian') !== false) {
            $id = (string)$params[0];
            $hasMinNilai = stripos($norm, 'min_nilai') !== false && count($params) >= 7;
            $hasParamUji = stripos($norm, 'parameter_uji') !== false && count($params) >= 6;
            $this->tables['komponen_penilaian'][$id] = [
                'id'            => $id,
                'rubrik_id'     => (string)$params[1],
                'nama'          => (string)$params[2],
                'parameter_uji' => ($hasMinNilai || $hasParamUji) ? ($params[3] !== null ? (string)$params[3] : null) : null,
                'bobot'         => ($hasMinNilai || $hasParamUji) ? (float)$params[4] : (float)$params[3],
                'min_nilai'     => $hasMinNilai ? (float)$params[5] : 0.0,
                'max_nilai'     => $hasMinNilai ? (string)$params[6] : ($hasParamUji ? (string)$params[5] : (string)$params[4]),
                'created_at'    => $now,
                'updated_at'    => null,
                'deleted_at'    => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE komponen_penilaian SET nama = ?, parameter_uji = ?, bobot = ?, min_nilai = ?, max_nilai = ?') !== false
            || stripos($norm, 'UPDATE komponen_penilaian SET nama = ?, parameter_uji = ?, bobot = ?, max_nilai = ?') !== false
            || stripos($norm, 'UPDATE komponen_penilaian SET nama = ?, bobot = ?, max_nilai = ?') !== false
        ) {
            $hasMinNilai = stripos($norm, 'min_nilai') !== false && count($params) >= 7;
            $hasParamUji = stripos($norm, 'parameter_uji') !== false && count($params) >= 6;
            $id = $hasMinNilai ? (string)$params[5] : ($hasParamUji ? (string)$params[4] : (string)$params[3]);
            $rubrikId = $hasMinNilai ? (string)$params[6] : ($hasParamUji ? (string)$params[5] : (string)$params[4]);
            if (isset($this->tables['komponen_penilaian'][$id]) && $this->tables['komponen_penilaian'][$id]['rubrik_id'] === $rubrikId) {
                $this->tables['komponen_penilaian'][$id]['nama'] = (string)$params[0];
                if ($hasMinNilai) {
                    $this->tables['komponen_penilaian'][$id]['parameter_uji'] = $params[1] !== null ? (string)$params[1] : null;
                    $this->tables['komponen_penilaian'][$id]['bobot'] = (float)$params[2];
                    $this->tables['komponen_penilaian'][$id]['min_nilai'] = (float)$params[3];
                    $this->tables['komponen_penilaian'][$id]['max_nilai'] = (string)$params[4];
                } elseif ($hasParamUji) {
                    $this->tables['komponen_penilaian'][$id]['parameter_uji'] = $params[1] !== null ? (string)$params[1] : null;
                    $this->tables['komponen_penilaian'][$id]['bobot'] = (float)$params[2];
                    $this->tables['komponen_penilaian'][$id]['max_nilai'] = (string)$params[3];
                } else {
                    $this->tables['komponen_penilaian'][$id]['bobot'] = (float)$params[1];
                    $this->tables['komponen_penilaian'][$id]['max_nilai'] = (string)$params[2];
                }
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

        if (stripos($norm, 'UPDATE komponen_penilaian SET bobot = ?, max_nilai = 100, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false
            || stripos($norm, 'UPDATE komponen_penilaian SET bobot = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL') !== false
        ) {
            $id = (string)$params[1];
            if (isset($this->tables['komponen_penilaian'][$id])) {
                $this->tables['komponen_penilaian'][$id]['bobot'] = (float)$params[0];
                if (stripos($norm, 'max_nilai = 100') !== false) {
                    $this->tables['komponen_penilaian'][$id]['max_nilai'] = '100';
                }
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

        if (stripos($norm, 'SELECT m.id FROM mahasiswa m JOIN users u ON u.id = m.user_id') !== false && stripos($norm, 'FOR UPDATE OF m') !== false) {
            $id = (string)($params[0] ?? '');
            $m = $this->tables['mahasiswa'][$id] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) return [];
            $u = $this->tables['users'][$m['user_id'] ?? ''] ?? null;
            if (!$u || ($u['deleted_at'] ?? null) !== null || empty($u['is_active'])) return [];
            if (stripos($norm, 'm.kelompok_id = ?') !== false) {
                return (($m['kelompok_id'] ?? null) === (string)($params[1] ?? '')) ? [['id' => $id]] : [];
            }
            return empty($m['kelompok_id']) ? [['id' => $id]] : [];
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
            $vals = [];
            if (preg_match('/VALUES\s*\((.*)\)/i', $norm, $vm)) {
                preg_match_all("/'[^']*'|[^,\s][^,]*/", $vm[1], $toks);
                $pIdx = 0;
                foreach ($toks[0] as $tok) {
                    $t = trim($tok);
                    if ($t === '?') {
                        $vals[] = $params[$pIdx++] ?? '';
                    } elseif (strcasecmp($t, 'CURRENT_TIMESTAMP') === 0) {
                        $vals[] = $now;
                    } elseif (strlen($t) >= 2 && $t[0] === "'" && substr($t, -1) === "'") {
                        $vals[] = substr($t, 1, -1);
                    } else {
                        $vals[] = $t;
                    }
                }
            }
            $id = (string)($vals[0] ?? $params[0]);
            if (count($vals) >= 13) {
                // Layout 13 kolom (LogTugasAkhirModel::notify): recipient_user_id, recipient_role, ..., target_url, is_read, created_at
                $this->tables['log_tugas_akhir'][$id] = [
                    'id'                => $id,
                    'tugas_akhir_id'    => (string)$vals[1],
                    'user_id'           => (string)$vals[2],
                    'recipient_user_id' => (string)$vals[3],
                    'recipient_role'    => (string)$vals[4],
                    'tipe'              => (string)$vals[5],
                    'aktivitas'         => (string)$vals[6],
                    'status_lama'       => (string)$vals[7],
                    'status_baru'       => (string)$vals[8],
                    'keterangan'        => (string)$vals[9],
                    'target_url'        => (string)$vals[10],
                    'is_read'           => false,
                    'created_at'        => (string)$vals[12],
                ];
                return [];
            }
            $this->tables['log_tugas_akhir'][$id] = [
                'id'             => $id,
                'tugas_akhir_id' => (string)($vals[1] ?? ''),
                'user_id'        => (string)($vals[2] ?? ''),
                'tipe'           => (string)($vals[3] ?? 'lainnya'),
                'aktivitas'      => (string)($vals[4] ?? ''),
                'status_lama'    => (string)($vals[5] ?? ''),
                'status_baru'    => (string)($vals[6] ?? ''),
                'keterangan'     => (string)($vals[7] ?? ''),
                'created_at'     => (string)($vals[8] ?? $now),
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

        // === BIMBINGAN MAHASISWA (SEMPRO & SKRIPSI) & PENDAFTARAN SEMPRO/SKRIPSI ===
        if (stripos($norm, 'FROM tugas_akhir ta') !== false && stripos($norm, 'tak.tahun AS tahun_akademik_tahun') !== false && stripos($norm, 'WHERE ta.mahasiswa_id = ?') !== false && stripos($norm, 'ta.id AS tugas_akhir_id') === false) {
            $mhsId = (string)($params[0] ?? '');
            $matches = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['mahasiswa_id'] === $mhsId && $ta['deleted_at'] === null) {
                    $m   = $this->tables['mahasiswa'][$mhsId] ?? [];
                    $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil', 'open_sempro' => null, 'close_sempro' => null, 'min_sempro' => null, 'open_skripsi' => null, 'close_skripsi' => null, 'min_skripsi' => null];
                    $td  = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                    $d   = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                    $matches[] = array_merge($ta, [
                        'nim'                      => $m['nim'] ?? '',
                        'mahasiswa_nama'           => $m['nama_lengkap'] ?? '',
                        'kelompok_id'              => $m['kelompok_id'] ?? null,
                        'mahasiswa_sertifikat_raw' => $m['sertifikat'] ?? null,
                        'tahun_akademik_tahun'     => $tak['tahun'],
                        'tahun_akademik_semester'  => $tak['semester'],
                        'open_sempro'              => $tak['open_sempro'] ?? null,
                        'close_sempro'             => $tak['close_sempro'] ?? null,
                        'min_sempro'               => $tak['min_sempro'] ?? null,
                        'open_skripsi'             => $tak['open_skripsi'] ?? null,
                        'close_skripsi'            => $tak['close_skripsi'] ?? null,
                        'min_skripsi'              => $tak['min_skripsi'] ?? null,
                        'topik_judul'              => $td['judul'] ?? null,
                        'dosen_nama'               => $d['nama_lengkap'] ?? null,
                        'gelar_depan'              => $d['gelar_depan'] ?? null,
                        'gelar_belakang'           => $d['gelar_belakang'] ?? null,
                        'dosen_nidn'               => $d['nidn'] ?? null,
                        'dosen_nip'                => $d['nip'] ?? null,
                    ]);
                }
            }
            if (!empty($matches)) {
                $matches = array_reverse($matches);
                usort($matches, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
                return [$matches[0]];
            }
            return [];
        }

        if (stripos($norm, 'SELECT id FROM pembimbing WHERE mahasiswa_id = ?') !== false) {
            $mhsId   = (string)($params[0] ?? '');
            $dosenId = isset($params[1]) ? (string)$params[1] : null;
            foreach ($this->tables['pembimbing'] as $p) {
                if ($p['mahasiswa_id'] === $mhsId
                    && ($p['deleted_at'] ?? null) === null
                    && ($dosenId === null || ($p['dosen_id'] ?? null) === $dosenId)
                ) {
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

        if (stripos($norm, "FROM bimbingan WHERE tugas_akhir_id = ? AND tipe = ? AND deleted_at IS NULL AND status != 'diterima'") !== false) {
            $taId = (string)($params[0] ?? '');
            $tipe = (string)($params[1] ?? '');
            $candidates = [];
            foreach ($this->tables['bimbingan'] as $b) {
                if (
                    ($b['tugas_akhir_id'] ?? '') === $taId
                    && ($b['tipe'] ?? '') === $tipe
                    && ($b['deleted_at'] ?? null) === null
                    && ($b['status'] ?? '') !== 'diterima'
                ) {
                    $candidates[] = $b;
                }
            }
            usort($candidates, static function (array $a, array $b): int {
                $cmp = ((int)($b['tahapan'] ?? 0)) <=> ((int)($a['tahapan'] ?? 0));
                if ($cmp !== 0) {
                    return $cmp;
                }
                return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
            });
            if (empty($candidates)) {
                return [];
            }
            $top = $candidates[0];
            return [[
                'id'                => $top['id'],
                'tahapan'           => $top['tahapan'],
                'status'            => $top['status'],
                'topik_bimbingan'   => $top['topik_bimbingan'] ?? '',
                'tanggal_bimbingan' => $top['tanggal_bimbingan'] ?? '',
                'catatan'           => $top['catatan'] ?? null,
            ]];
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

        if (stripos($norm, 'SELECT id FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false
            || stripos($norm, 'SELECT id, status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false
            || stripos($norm, 'SELECT id, status, sempro_approval_status, sempro_registered_at FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false
            || stripos($norm, 'SELECT id, status, skripsi_approval_status, skripsi_registered_at FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false
            || stripos($norm, 'SELECT id, mahasiswa_id, status, dosen_pembimbing_id FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false
        ) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            return ($ta && ($ta['deleted_at'] ?? null) === null) ? [$ta] : [];
        }

        if (stripos($norm, "SELECT id FROM bimbingan WHERE tugas_akhir_id = ? AND tipe = ? AND status != 'diterima' AND deleted_at IS NULL") !== false) {
            $taId = (string)($params[0] ?? '');
            $tipe = (string)($params[1] ?? '');
            foreach ($this->tables['bimbingan'] as $b) {
                if (($b['deleted_at'] ?? null) === null && ($b['tugas_akhir_id'] ?? '') === $taId && ($b['tipe'] ?? '') === $tipe && ($b['status'] ?? '') !== 'diterima') {
                    return [['id' => $b['id']]];
                }
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO bimbingan') !== false) {
            $id = (string)$params[0];
            $hasNewFields = stripos($norm, 'lokasi') !== false;
            $status = stripos($norm, "'diterima'") !== false ? 'diterima' : 'pending';
            $this->tables['bimbingan'][$id] = [
                'id' => $id,
                'pembimbing_id' => (string)$params[1],
                'tugas_akhir_id' => (string)$params[2],
                'tahun_akademik_id' => (string)$params[3],
                'tahapan' => (int)$params[4],
                'status' => $status,
                'tipe' => (string)$params[5],
                'tanggal_bimbingan' => (string)$params[6],
                'topik_bimbingan' => $hasNewFields ? (string)($params[8] ?? '') : (string)($params[7] ?? ''),
                'lokasi' => $hasNewFields ? (string)($params[7] ?? '') : null,
                'tujuan' => $hasNewFields ? (string)($params[8] ?? '') : null,
                'hasil' => $hasNewFields ? (string)($params[9] ?? '') : null,
                'biaya' => $hasNewFields ? (string)($params[10] ?? '0.00') : '0.00',
                'created_at' => $now,
                'updated_at' => null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE bimbingan SET lokasi = ?, tujuan = ?, hasil = ?, biaya = ?') !== false) {
            $id = (string)end($params);
            if (isset($this->tables['bimbingan'][$id]) && ($this->tables['bimbingan'][$id]['deleted_at'] ?? null) === null && $this->tables['bimbingan'][$id]['status'] !== 'diterima') {
                $this->tables['bimbingan'][$id]['lokasi'] = (string)$params[0];
                $this->tables['bimbingan'][$id]['tujuan'] = (string)$params[1];
                $this->tables['bimbingan'][$id]['hasil'] = (string)$params[2];
                $this->tables['bimbingan'][$id]['biaya'] = (string)$params[3];
                $this->tables['bimbingan'][$id]['tanggal_bimbingan'] = (string)$params[4];
                $this->tables['bimbingan'][$id]['status'] = (string)$params[5];
                $this->tables['bimbingan'][$id]['topik_bimbingan'] = (string)$params[1];
                $this->tables['bimbingan'][$id]['updated_at'] = $now;
                return [[1]];
            }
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
            $requirePending = stripos($norm, "status = 'pending'") !== false;
            if (isset($this->tables['bimbingan'][$id]) && ($this->tables['bimbingan'][$id]['deleted_at'] ?? null) === null) {
                if ($requirePending && ($this->tables['bimbingan'][$id]['status'] ?? '') !== 'pending') {
                    return [];
                }
                $this->tables['bimbingan'][$id]['deleted_at'] = $now;
                return [[1]];
            }
            return [];
        }

        // === TOPIK DOSEN (DOSEN & MAHASISWA & ADMIN) ===
        if (stripos($norm, 'FROM dosen d JOIN users u ON d.user_id = u.id') !== false && stripos($norm, 'WHERE d.deleted_at IS NULL') !== false) {
            $res = [];
            foreach ($this->tables['dosen'] as $d) {
                $u = $this->tables['users'][$d['user_id'] ?? ''] ?? null;
                if (($d['deleted_at'] ?? null) === null && $u && ($u['deleted_at'] ?? null) === null) {
                    $p = $this->tables['prodi'][$d['prodi_id'] ?? ''] ?? null;
                    $res[] = [
                        'id'             => $d['id'],
                        'nip'            => $d['nip'] ?? null,
                        'nidn'           => $d['nidn'] ?? null,
                        'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                        'gelar_depan'    => $d['gelar_depan'] ?? null,
                        'gelar_belakang' => $d['gelar_belakang'] ?? null,
                        'nama_prodi'     => $p['nama_prodi'] ?? null,
                    ];
                }
            }
            return $res;
        }

        if (stripos($norm, 'SELECT 1 FROM dosen WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            return (isset($this->tables['dosen'][$id]) && ($this->tables['dosen'][$id]['deleted_at'] ?? null) === null) ? [[1]] : [];
        }

        if (stripos($norm, 'FROM topik_dosen td JOIN dosen d ON td.dosen_id = d.id') !== false && stripos($norm, 'WHERE td.id = ? AND td.deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            $td = $this->tables['topik_dosen'][$id] ?? null;
            if ($td && ($td['deleted_at'] ?? null) === null) {
                $d  = $this->tables['dosen'][$td['dosen_id']] ?? [];
                $p  = $this->tables['prodi'][$d['prodi_id'] ?? ''] ?? [];
                $ta = $this->tables['tahun_akademik'][$td['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'Ganjil', 'is_active' => true];
                $terisi = 0;
                foreach (($this->tables['kuota_topik'] ?? []) as $kt) {
                    if (($kt['topik_dosen_id'] ?? null) === $id) {
                        $terisi++;
                    }
                }
                return [array_merge($td, [
                    'kuota_terisi'      => $terisi,
                    'nama_lengkap'      => $d['nama_lengkap'] ?? '',
                    'gelar_depan'       => $d['gelar_depan'] ?? null,
                    'gelar_belakang'    => $d['gelar_belakang'] ?? null,
                    'nip'               => $d['nip'] ?? null,
                    'nidn'              => $d['nidn'] ?? null,
                    'peminatan'         => $d['peminatan'] ?? null,
                    'nama_prodi'        => $p['nama_prodi'] ?? null,
                    'kode_prodi'        => $p['kode_prodi'] ?? null,
                    'tahun_akademik'    => $ta['tahun'],
                    'semester_akademik' => $ta['semester'],
                    'ta_is_active'      => $ta['is_active'],
                ])];
            }
            return [];
        }

        if (stripos($norm, 'FROM topik_dosen td JOIN tahun_akademik ta') !== false && stripos($norm, 'WHERE td.dosen_id = ?') !== false) {
            $dosenId = (string)($params[0] ?? '');
            $res = [];
            foreach ($this->tables['topik_dosen'] as $td) {
                if ($td['dosen_id'] === $dosenId && $td['deleted_at'] === null) {
                    $ta = $this->tables['tahun_akademik'][$td['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                    $terisi = 0;
                    foreach (($this->tables['kuota_topik'] ?? []) as $kt) {
                        if (($kt['topik_dosen_id'] ?? null) === $td['id']) $terisi++;
                    }
                    $res[] = array_merge($td, [
                        'tahun' => $ta['tahun'],
                        'semester' => $ta['semester'],
                        'kuota_terisi' => $terisi,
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
                $terisi = 0;
                foreach (($this->tables['kuota_topik'] ?? []) as $kt) {
                    if (($kt['topik_dosen_id'] ?? null) === $id) $terisi++;
                }
                return [array_merge($td, [
                    'tahun' => $ta['tahun'],
                    'semester' => $ta['semester'],
                    'kuota_terisi' => $terisi,
                ])];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO topik_dosen') !== false) {
            $pos = array_key_exists(0, $params) ? $params : array_values($params);
            $id = (string)($pos[0] ?? '');
            $this->tables['topik_dosen'][$id] = [
                'id' => $id,
                'dosen_id' => (string)($pos[1] ?? ''),
                'tahun_akademik_id' => (string)($pos[2] ?? ''),
                'judul' => (string)($pos[3] ?? ''),
                'uraian' => (string)($pos[4] ?? ''),
                'kuota_min' => (int)($pos[5] ?? 1),
                'kuota_max' => (int)($pos[6] ?? 1),
                'created_at' => (string)($pos[7] ?? $now),
                'updated_at' => $pos[8] ?? null,
                'deleted_at' => null,
            ];
            return [];
        }

        if (stripos($norm, 'UPDATE topik_dosen SET dosen_id = ?') !== false) {
            $pos = array_key_exists(0, $params) ? $params : array_values($params);
            $id = (string)($pos[6] ?? '');
            if (isset($this->tables['topik_dosen'][$id]) && ($this->tables['topik_dosen'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['topik_dosen'][$id]['dosen_id']          = (string)($pos[0] ?? '');
                $this->tables['topik_dosen'][$id]['tahun_akademik_id'] = (string)($pos[1] ?? '');
                $this->tables['topik_dosen'][$id]['judul']             = (string)($pos[2] ?? '');
                $this->tables['topik_dosen'][$id]['uraian']            = (string)($pos[3] ?? '');
                $this->tables['topik_dosen'][$id]['kuota_min']         = (int)($pos[4] ?? 1);
                $this->tables['topik_dosen'][$id]['kuota_max']         = (int)($pos[5] ?? 1);
                $this->tables['topik_dosen'][$id]['updated_at']        = $now;
                return [[1]];
            }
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

        if (stripos($norm, 'EXISTS (SELECT 1 FROM tugas_akhir WHERE topik_dosen_id = ?') !== false) {
            $topikId = (string)($params[0] ?? '');
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['topik_dosen_id'] ?? null) === $topikId && ($ta['deleted_at'] ?? null) === null) {
                    return [[1]];
                }
            }
            foreach (($this->tables['kuota_topik'] ?? []) as $kt) {
                if (($kt['topik_dosen_id'] ?? null) === $topikId) {
                    return [[1]];
                }
            }
            return [[0]];
        }

        if (stripos($norm, 'SELECT 1 FROM kuota_topik WHERE topik_dosen_id = ?') !== false) {
            $topikId = (string)($params[0] ?? '');
            foreach (($this->tables['kuota_topik'] ?? []) as $kt) {
                if (($kt['topik_dosen_id'] ?? null) === $topikId) {
                    return [[1]];
                }
            }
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

        if (stripos($norm, 'UPDATE topik_dosen SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['topik_dosen'][$id]) && ($this->tables['topik_dosen'][$id]['deleted_at'] ?? null) === null) {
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
        if ((stripos($norm, 'SELECT COUNT(DISTINCT COALESCE(m.kelompok_id::TEXT, ta.id::TEXT)) FROM tugas_akhir ta') !== false
                || stripos($norm, 'SELECT COUNT(*) FROM tugas_akhir ta LEFT JOIN mahasiswa m') !== false)
        ) {
            $seen = [];
            $count = 0;
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) === null) {
                    $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
                    $key = !empty($m['kelompok_id']) ? (string)$m['kelompok_id'] : (string)$ta['id'];
                    if (!isset($seen[$key])) {
                        $seen[$key] = true;
                        $count++;
                    }
                }
            }
            return [[$count]];
        }

        if ((stripos($norm, 'SELECT DISTINCT ON (COALESCE(m.kelompok_id::TEXT, ta.id::TEXT)) ta.id, ta.judul') !== false
                || stripos($norm, 'SELECT ta.id, ta.judul, ta.type, ta.status, ta.created_at, m.nama_lengkap AS mahasiswa_nama') !== false)
        ) {
            $seen = [];
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) === null) {
                    $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                    $key = !empty($m['kelompok_id']) ? (string)$m['kelompok_id'] : (string)$ta['id'];
                    if (isset($seen[$key])) continue;
                    $seen[$key] = true;
                    $td = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                    $th = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                    $res[] = [
                        'id'                => $ta['id'],
                        'judul'             => $ta['judul'],
                        'type'              => $ta['type'],
                        'status'            => $ta['status'],
                        'created_at'        => $ta['created_at'],
                        'mahasiswa_nama'    => $m['nama_lengkap'] ?? '',
                        'nim'               => $m['nim'] ?? '',
                        'kelompok_id'       => $m['kelompok_id'] ?? null,
                        'topik_dosen_judul' => $td['judul'] ?? null,
                        'tahun'             => $th['tahun'],
                        'semester'          => $th['semester'],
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
            if (stripos($norm, "VALUES (?, 'Daring'") !== false) {
                $id = (int)($params[0] ?? (count($this->tables['lokasi']) + 1));
                $this->tables['lokasi'][$id] = [
                    'id'                => $id,
                    'gedung'            => 'Daring',
                    'ruangan'           => 'Seminar Proposal',
                    'jenis_pelaksanaan' => 'daring',
                    'link'              => (string)($params[1] ?? ''),
                    'created_at'        => $now,
                    'updated_at'        => null,
                    'deleted_at'        => null,
                ];
                return [[1]];
            }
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
        if (stripos($norm, 'SELECT') !== false && stripos($norm, 'FROM lokasi') !== false && stripos($norm, 'ORDER BY gedung') !== false && stripos($norm, 'AND jenis_pelaksanaan') === false) {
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

        // DosenPenjadwalanModel::getSchedulesForExaminer / getSchedulesForExaminerByType
        if (stripos($norm, 'FROM jadwal j') !== false && stripos($norm, 'pg.dosen_id = ?') !== false && stripos($norm, 'SELECT 1 FROM tugas_akhir ta') === false) {
            $dosenId = (string)($params[0] ?? '');
            $typeFilter = (stripos($norm, 'AND j.type = ?') !== false && isset($params[1])) ? (string)$params[1] : null;
            $allowClosedWithResult = stripos($norm, 'OR EXISTS (') !== false && stripos($norm, 'FROM log_tugas_akhir lt') !== false;
            $resultEvents = $allowClosedWithResult ? array_filter([(string)($params[2] ?? ''), (string)($params[3] ?? '')]) : [];
            $result = [];
            foreach ($this->tables['jadwal'] as $j) {
                if ($j['deleted_at'] !== null) continue;
                if ($typeFilter !== null && $j['type'] !== $typeFilter) continue;
                $isActive = !empty($j['status']);
                if (!$isActive) {
                    $hasClosedColumn = !empty($j['session_closed']) || !empty($j['final_decision']);
                    if ($hasClosedColumn) {
                        // Allowed via session_closed / final_decision
                    } else {
                        if (!$allowClosedWithResult) continue;
                        $hasClosedLog = false;
                        foreach ($this->tables['log_tugas_akhir'] as $lt) {
                            if (($lt['tipe'] ?? '') === $j['type']
                                && in_array((string)($lt['aktivitas'] ?? ''), $resultEvents, true)
                                && str_contains((string)($lt['keterangan'] ?? ''), (string)$j['id'])
                            ) {
                                $hasClosedLog = true;
                                break;
                            }
                        }
                        if (!$hasClosedLog) continue;
                    }
                }
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || $ta['deleted_at'] !== null) continue;
                $isPenguji = false;
                $peranPenguji = 'penguji_1';
                foreach ($this->tables['penguji'] as $pg) {
                    if ($pg['deleted_at'] === null && $pg['tugas_akhir_id'] === $ta['id'] && $pg['dosen_id'] === $dosenId) {
                        if (empty($pg['kategori']) || $pg['kategori'] === $j['type']) {
                            $isPenguji = true;
                            $peranPenguji = $pg['peran'] ?? 'penguji_1';
                            break;
                        }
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

        // DosenPenilaianSempro / DosenPenilaianSkripsiModel::getSessionLogs & getSessionStatusesForSchedules
        if ((stripos($norm, 'SELECT aktivitas, keterangan, created_at FROM log_tugas_akhir WHERE tipe =') !== false
                || stripos($norm, 'SELECT aktivitas, created_at, keterangan FROM log_tugas_akhir WHERE tipe =') !== false)
            && stripos($norm, 'AND aktivitas IN (?, ?, ?)') !== false
        ) {
            $tipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $allowedAkt = [(string)($params[0] ?? ''), (string)($params[1] ?? ''), (string)($params[2] ?? '')];
            $filterTa = stripos($norm, 'tugas_akhir_id = ? OR keterangan LIKE ?') !== false ? (string)($params[3] ?? '') : null;
            $filterLike = $filterTa !== null ? trim((string)($params[4] ?? ''), '%') : null;
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $lt) {
                if (($lt['tipe'] ?? '') !== $tipe || !in_array((string)($lt['aktivitas'] ?? ''), $allowedAkt, true)) continue;
                if ($filterTa !== null) {
                    $matches = (($lt['tugas_akhir_id'] ?? '') === $filterTa)
                        || ($filterLike !== '' && str_contains((string)($lt['keterangan'] ?? ''), $filterLike));
                    if (!$matches) continue;
                }
                $rows[] = [
                    'aktivitas'  => $lt['aktivitas'],
                    'keterangan' => $lt['keterangan'] ?? '',
                    'created_at' => $lt['created_at'] ?? $now,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$a['created_at'], (string)$b['created_at']));
            return $rows;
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

        // MahasiswaPendaftaranSemproModel::getJadwalSemproByMahasiswa & MahasiswaPendaftaranSkripsiModel::getJadwalSkripsiByMahasiswa
        if (stripos($norm, 'FROM mahasiswa m JOIN LATERAL') !== false || (stripos($norm, 'FROM mahasiswa m') !== false && stripos($norm, 'WHERE m.id = ?') !== false && stripos($norm, 'jadwal j') !== false)) {
            $mhsId       = (string)($params[0] ?? '');
            $onlySempro  = stripos($norm, "j.type = 'sempro'") !== false;
            $onlySkripsi = stripos($norm, "j.type = 'skripsi'") !== false;
            $onlyActive  = stripos($norm, 'j.status = TRUE') !== false;
            $mSelf       = $this->tables['mahasiswa'][$mhsId] ?? null;
            $selfKel     = $mSelf['kelompok_id'] ?? null;
            $result      = [];
            foreach ($this->tables['jadwal'] as $j) {
                if ($j['deleted_at'] !== null) continue;
                if ($onlySempro && ($j['type'] ?? '') !== 'sempro') continue;
                if ($onlySkripsi && ($j['type'] ?? '') !== 'skripsi') continue;
                if ($onlyActive && empty($j['status'])) continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || $ta['deleted_at'] !== null) continue;
                $taMhs = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $matchesSelf = ($ta['mahasiswa_id'] === $mhsId);
                $matchesGroup = ($selfKel !== null && $taMhs && ($taMhs['kelompok_id'] ?? null) === $selfKel);
                if (!$matchesSelf && !$matchesGroup) continue;
                $m = $mSelf ?? $taMhs;
                $dp = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $th = $this->tables['tahun_akademik'][$j['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                $loc = $this->tables['lokasi'][$j['lokasi_id']] ?? null;
                $result[] = [
                    'jadwal_id'                 => $j['id'],
                    'jadwal_tugas_akhir_id'     => $j['tugas_akhir_id'],
                    'jadwal_aktif'              => $j['status'],
                    'type'                      => $j['type'],
                    'tanggal'                   => $j['tanggal'],
                    'waktu_mulai'               => $j['waktu_mulai'],
                    'waktu_selesai'             => $j['waktu_selesai'],
                    'tugas_akhir_id'            => $ta['id'],
                    'judul'                     => $ta['judul'],
                    'status_tugas_akhir'        => $ta['status'],
                    'mahasiswa_tugas_akhir_id'  => $ta['id'],
                    'status_mahasiswa'          => $ta['status'],
                    'kelompok_id'               => $m['kelompok_id'] ?? null,
                    'pembimbing_nama'           => $dp['nama_lengkap'] ?? '',
                    'pembimbing_gelar_depan'    => $dp['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $dp['gelar_belakang'] ?? null,
                    'tahun'                     => $th['tahun'] ?? '2026',
                    'semester'                  => $th['semester'] ?? 'ganjil',
                    'gedung'                    => $loc['gedung'] ?? '',
                    'ruangan'                   => $loc['ruangan'] ?? '',
                    'jenis_pelaksanaan'         => $loc['jenis_pelaksanaan'] ?? 'luring',
                    'lokasi_link'               => $loc['link'] ?? null,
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
        if ((stripos($norm, 'SELECT d.id, d.nama_lengkap, d.gelar_depan, d.gelar_belakang') !== false && stripos($norm, 'FROM dosen d WHERE d.deleted_at IS NULL') !== false)
            || stripos($norm, 'SELECT id, nama_lengkap, gelar_depan, gelar_belakang FROM dosen WHERE deleted_at IS NULL') !== false
        ) {
            $rows = array_values(array_filter($this->tables['dosen'], fn($d) => $d['deleted_at'] === null));
            usort($rows, fn($a, $b) => strcmp($a['nama_lengkap'], $b['nama_lengkap']));
            return array_map(fn($d) => array_merge($d, ['kuota_bimbingan' => 10, 'bimbingan_terpakai' => 0]), $rows);
        }

        // AdminPenjadwalanModel: getLokasiOptions / getLokasiOptionsByType
        if (stripos($norm, 'SELECT id, gedung, ruangan, jenis_pelaksanaan, link FROM lokasi WHERE deleted_at IS NULL') !== false) {
            $jenisFilter = null;
            if (stripos($norm, 'jenis_pelaksanaan = ?') !== false && isset($params[0])) {
                $jenisFilter = strtolower((string)$params[0]);
            } elseif (stripos($norm, "jenis_pelaksanaan = 'daring'") !== false) {
                $jenisFilter = 'daring';
            } elseif (stripos($norm, "jenis_pelaksanaan = 'luring'") !== false) {
                $jenisFilter = 'luring';
            }
            $rows = array_values(array_filter($this->tables['lokasi'], function ($l) use ($jenisFilter) {
                if ($l['deleted_at'] !== null) return false;
                if ($jenisFilter !== null && strtolower((string)($l['jenis_pelaksanaan'] ?? '')) !== $jenisFilter) return false;
                return true;
            }));
            usort($rows, fn($a, $b) => strcmp($a['gedung'] . $a['ruangan'], $b['gedung'] . $b['ruangan']));
            return $rows;
        }

        // AdminPenjadwalanModel: getStudentOptions / getStudentOptionsByType
        if (stripos($norm, 'ta.id AS tugas_akhir_id') !== false && stripos($norm, 'FROM tugas_akhir ta JOIN mahasiswa m') !== false && stripos($norm, 'status_ta') !== false && stripos($norm, 'WHERE ta.mahasiswa_id = ?') === false && stripos($norm, 'WHERE ta.id = ?') === false && stripos($norm, 'sempro_bimbingan_count') === false && stripos($norm, 'jumlah_nilai') === false) {
            $allowedStatuses = null;
            if (stripos($norm, "('pengajuan_seminar', 'seminar_proposal')") !== false || stripos($norm, "('seminar_proposal')") !== false) {
                $allowedStatuses = ['pengajuan_seminar', 'seminar_proposal'];
            } elseif (stripos($norm, "('bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi')") !== false || stripos($norm, "('sidang_skripsi')") !== false) {
                $allowedStatuses = ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi'];
            }
            $result = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['deleted_at'] !== null || $ta['status'] === 'tidak_lulus') continue;
                if ($allowedStatuses !== null && !in_array($ta['status'], $allowedStatuses, true)) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || $m['deleted_at'] !== null) continue;
                $p = $this->tables['prodi'][$m['prodi_id']] ?? null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $result[] = [
                    'tugas_akhir_id'    => $ta['id'],
                    'status_ta'         => $ta['status'],
                    'judul'             => $ta['judul'],
                    'tahun_akademik_id' => $ta['tahun_akademik_id'] ?? null,
                    'mahasiswa_id'      => $m['id'],
                    'nama'              => $m['nama_lengkap'],
                    'nim'               => $m['nim'],
                    'prodi'             => $p['nama_prodi'] ?? '-',
                    'dosen_nama'        => $d['nama_lengkap'] ?? '',
                    'gelar_depan'       => $d['gelar_depan'] ?? null,
                    'gelar_belakang'    => $d['gelar_belakang'] ?? null,
                ];
            }
            return $result;
        }

        // SuratKeputusanModel: context lookup for issueForTask() & closed session lookup for getSkDataForTask()
        // Placed before generic jadwal+tugas_akhir handlers below so p.kode_prodi queries are not intercepted.
        if (stripos($norm, 'SELECT j.id AS jadwal_id, j.tanggal AS jadwal_tanggal, j.final_decision, j.result_snapshot, ta.id AS tugas_akhir_id, m.prodi_id, p.kode_prodi') !== false) {
            $taId = (string) ($params[0] ?? '');
            $jId = (string) ($params[1] ?? '');
            $j = $this->tables['jadwal'][$jId] ?? null;
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$j || ($j['deleted_at'] ?? null) !== null || !$ta || ($ta['deleted_at'] ?? null) !== null) {
                return [];
            }
            $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) {
                return [];
            }
            $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
            $takId = $ta['tahun_akademik_id'] ?: ($j['tahun_akademik_id'] ?? '');
            $tak = $this->tables['tahun_akademik'][$takId] ?? null;
            return [[
                'jadwal_id'               => $j['id'],
                'jadwal_tanggal'          => $j['tanggal'] ?? '',
                'final_decision'          => $j['final_decision'] ?? null,
                'result_snapshot'         => $j['result_snapshot'] ?? null,
                'tugas_akhir_id'          => $ta['id'],
                'prodi_id'                => $m['prodi_id'] ?? '',
                'kode_prodi'              => $p['kode_prodi'] ?? 'TI',
                'tahun_akademik_tahun'    => $tak['tahun'] ?? date('Y'),
                'tahun_akademik_semester' => $tak['semester'] ?? 'ganjil',
            ]];
        }

        if (stripos($norm, 'SELECT j.id AS jadwal_id, j.tanggal AS jadwal_tanggal, j.waktu_mulai, j.waktu_selesai, j.final_decision, j.total_score, j.session_closed, j.result_snapshot, ta.id AS tugas_akhir_id') !== false) {
            $taId = (string) ($params[0] ?? '');
            $jFilterId = isset($params[2]) ? (string) $params[2] : null;
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) {
                return [];
            }
            $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) {
                return [];
            }
            $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
            $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id'] ?? ''] ?? null;
            $matches = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== 'skripsi' || empty($j['session_closed'])) {
                    continue;
                }
                if ($jFilterId !== null && $jFilterId !== '' && ($j['id'] ?? '') !== $jFilterId) {
                    continue;
                }
                $ownerTa = $this->tables['tugas_akhir'][$j['tugas_akhir_id'] ?? ''] ?? null;
                $ownerMhs = $ownerTa ? ($this->tables['mahasiswa'][$ownerTa['mahasiswa_id'] ?? ''] ?? null) : null;
                $sameTa = ($j['tugas_akhir_id'] ?? '') === $taId;
                $sameGroup = !empty($m['kelompok_id']) && $ownerMhs && ($ownerMhs['kelompok_id'] ?? null) === $m['kelompok_id'];
                if ($sameTa || $sameGroup) {
                    $matches[] = $j;
                }
            }
            if (empty($matches)) {
                return [];
            }
            usort($matches, static function (array $a, array $b): int {
                return strcmp((string) ($b['session_closed'] ?? ''), (string) ($a['session_closed'] ?? ''))
                    ?: strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
            });
            $j = $matches[0];
            return [[
                'jadwal_id'               => $j['id'],
                'jadwal_tanggal'          => $j['tanggal'] ?? '',
                'waktu_mulai'             => $j['waktu_mulai'] ?? '',
                'waktu_selesai'           => $j['waktu_selesai'] ?? '',
                'final_decision'          => $j['final_decision'] ?? null,
                'total_score'             => $j['total_score'] ?? 0,
                'session_closed'          => $j['session_closed'],
                'result_snapshot'         => $j['result_snapshot'] ?? null,
                'tugas_akhir_id'          => $ta['id'],
                'judul'                   => $ta['judul'] ?? '-',
                'status_ta'               => $ta['status'] ?? '',
                'mahasiswa_id'            => $m['id'],
                'mahasiswa_nama'          => $m['nama_lengkap'] ?? '-',
                'mahasiswa_nim'           => $m['nim'] ?? '-',
                'prodi_id'                => $m['prodi_id'] ?? '',
                'kode_prodi'              => $p['kode_prodi'] ?? 'TI',
                'nama_prodi'              => $p['nama_prodi'] ?? '-',
                'tahun_akademik_tahun'    => $tak['tahun'] ?? date('Y'),
                'tahun_akademik_semester' => $tak['semester'] ?? 'ganjil',
            ]];
        }

        // BeritaAcaraSemproModel & BeritaAcaraSkripsiModel ::getBeritaAcaraDataForTask()
        if (stripos($norm, 'SELECT j.id AS jadwal_id, j.tugas_akhir_id AS jadwal_tugas_akhir_id, j.tanggal AS jadwal_tanggal, j.waktu_mulai, j.waktu_selesai, j.session_closed, ta.id AS tugas_akhir_id') !== false) {
            $taId = (string) ($params[0] ?? '');
            $jFilterId = isset($params[2]) ? (string) $params[2] : null;
            $baType = stripos($norm, "j.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) {
                return [];
            }
            $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) {
                return [];
            }
            $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
            $dp = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
            $matches = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== $baType || empty($j['session_closed'])) {
                    continue;
                }
                if ($jFilterId !== null && $jFilterId !== '' && ($j['id'] ?? '') !== $jFilterId) {
                    continue;
                }
                $ownerTa = $this->tables['tugas_akhir'][$j['tugas_akhir_id'] ?? ''] ?? null;
                $ownerMhs = $ownerTa ? ($this->tables['mahasiswa'][$ownerTa['mahasiswa_id'] ?? ''] ?? null) : null;
                $sameTa = ($j['tugas_akhir_id'] ?? '') === $taId;
                $sameGroup = !empty($m['kelompok_id']) && $ownerMhs && ($ownerMhs['kelompok_id'] ?? null) === $m['kelompok_id'];
                if ($sameTa || $sameGroup) {
                    $matches[] = $j;
                }
            }
            if (empty($matches)) {
                return [];
            }
            usort($matches, static function (array $a, array $b): int {
                return strcmp((string) ($b['session_closed'] ?? ''), (string) ($a['session_closed'] ?? ''))
                    ?: strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
            });
            $j = $matches[0];
            $tak = $this->tables['tahun_akademik'][$j['tahun_akademik_id'] ?? ($ta['tahun_akademik_id'] ?? '')] ?? null;
            return [[
                'jadwal_id'                 => $j['id'],
                'jadwal_tugas_akhir_id'     => $j['tugas_akhir_id'],
                'jadwal_tanggal'            => $j['tanggal'] ?? '',
                'waktu_mulai'               => $j['waktu_mulai'] ?? '',
                'waktu_selesai'             => $j['waktu_selesai'] ?? '',
                'session_closed'            => $j['session_closed'],
                'tugas_akhir_id'            => $ta['id'],
                'judul'                     => $ta['judul'] ?? '-',
                'dosen_pembimbing_id'       => $ta['dosen_pembimbing_id'] ?? null,
                'mahasiswa_id'              => $m['id'],
                'mahasiswa_nama'            => $m['nama_lengkap'] ?? '-',
                'mahasiswa_nim'             => $m['nim'] ?? '-',
                'prodi_id'                  => $m['prodi_id'] ?? '',
                'kode_prodi'                => $p['kode_prodi'] ?? 'TI',
                'nama_prodi'                => $p['nama_prodi'] ?? '-',
                'tahun_akademik_tahun'      => $tak['tahun'] ?? date('Y'),
                'tahun_akademik_semester'   => $tak['semester'] ?? 'ganjil',
                'pembimbing_nama'           => $dp['nama_lengkap'] ?? null,
                'pembimbing_gelar_depan'    => $dp['gelar_depan'] ?? null,
                'pembimbing_gelar_belakang' => $dp['gelar_belakang'] ?? null,
            ]];
        }

        // BeritaAcaraSemproModel & BeritaAcaraSkripsiModel ::findLatestClosed*TaskForMahasiswa()
        if (stripos($norm, "SELECT ta.id FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id") !== false
            && (stripos($norm, "j.type = 'sempro'") !== false || stripos($norm, "j.type = 'skripsi'") !== false)
            && stripos($norm, "j.session_closed IS NOT NULL") !== false) {
            $mhsId = (string) ($params[0] ?? '');
            $baType = stripos($norm, "j.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $m = $this->tables['mahasiswa'][$mhsId] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) {
                return [];
            }
            $candidates = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null || ($ta['mahasiswa_id'] ?? '') !== $mhsId) {
                    continue;
                }
                foreach ($this->tables['jadwal'] as $j) {
                    if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== $baType || empty($j['session_closed'])) {
                        continue;
                    }
                    $ownerTa = $this->tables['tugas_akhir'][$j['tugas_akhir_id'] ?? ''] ?? null;
                    $ownerMhs = $ownerTa ? ($this->tables['mahasiswa'][$ownerTa['mahasiswa_id'] ?? ''] ?? null) : null;
                    $sameTa = ($j['tugas_akhir_id'] ?? '') === $ta['id'];
                    $sameGroup = !empty($m['kelompok_id']) && $ownerMhs && ($ownerMhs['kelompok_id'] ?? null) === $m['kelompok_id'];
                    if ($sameTa || $sameGroup) {
                        $candidates[] = [
                            'id'             => $ta['id'],
                            'session_closed' => (string) $j['session_closed'],
                            'created_at'     => (string) ($ta['created_at'] ?? ''),
                        ];
                    }
                }
            }
            if (empty($candidates)) {
                return [];
            }
            usort($candidates, static fn(array $a, array $b): int => strcmp($b['session_closed'], $a['session_closed']) ?: strcmp($b['created_at'], $a['created_at']));
            return [['id' => $candidates[0]['id']]];
        }

        // BeritaAcaraSemproModel & BeritaAcaraSkripsiModel ::canDosenAccessBeritaAcara()
        if (stripos($norm, "SELECT 1 FROM tugas_akhir ta WHERE ta.id = ? AND ta.deleted_at IS NULL AND ( ta.dosen_pembimbing_id = ?") !== false
            && (stripos($norm, "pg.kategori = 'sempro'") !== false || stripos($norm, "pgj.kategori = 'skripsi'") !== false)) {
            $taId = (string) ($params[0] ?? '');
            $dosenId = (string) ($params[1] ?? '');
            $jadwalId = isset($params[5]) ? (string) $params[5] : null;
            $baType = stripos($norm, "pg.kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) {
                return [];
            }
            if (($ta['dosen_pembimbing_id'] ?? '') === $dosenId) {
                return [[1]];
            }
            foreach ($this->tables['pembimbing'] as $pb) {
                if (($pb['deleted_at'] ?? null) === null && ($pb['mahasiswa_id'] ?? '') === ($ta['mahasiswa_id'] ?? '') && ($pb['dosen_id'] ?? '') === $dosenId) {
                    return [[1]];
                }
            }
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === $baType && ($pg['dosen_id'] ?? '') === $dosenId) {
                    return [[1]];
                }
            }
            if ($jadwalId !== null && $jadwalId !== '') {
                $j = $this->tables['jadwal'][$jadwalId] ?? null;
                if ($j && ($j['deleted_at'] ?? null) === null && ($j['type'] ?? '') === $baType) {
                    foreach ($this->tables['penguji'] as $pg) {
                        if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === ($j['tugas_akhir_id'] ?? '') && ($pg['kategori'] ?? '') === $baType && ($pg['dosen_id'] ?? '') === $dosenId) {
                            return [[1]];
                        }
                    }
                }
            }
            return [];
        }

        // BeritaAcaraSemproModel & BeritaAcaraSkripsiModel ::fetch*Examiners()
        if (stripos($norm, "SELECT pg.id, pg.dosen_id, pg.peran, d.nip, d.nama_lengkap, d.gelar_depan, d.gelar_belakang FROM penguji pg JOIN dosen d") !== false
            && (stripos($norm, "pg.kategori = 'sempro'") !== false || stripos($norm, "pg.kategori = 'skripsi'") !== false)) {
            $taId = (string) ($params[0] ?? '');
            $baType = stripos($norm, "pg.kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) !== null || ($pg['tugas_akhir_id'] ?? '') !== $taId || ($pg['kategori'] ?? '') !== $baType) {
                    continue;
                }
                $d = $this->tables['dosen'][$pg['dosen_id'] ?? ''] ?? null;
                if (!$d || ($d['deleted_at'] ?? null) !== null) {
                    continue;
                }
                $rows[] = [
                    'id'             => $pg['id'],
                    'dosen_id'       => $pg['dosen_id'],
                    'peran'          => $pg['peran'] ?? '',
                    'nip'            => $d['nip'] ?? '',
                    'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                    'gelar_depan'    => $d['gelar_depan'] ?? '',
                    'gelar_belakang' => $d['gelar_belakang'] ?? '',
                    '_created_at'    => (string) ($pg['created_at'] ?? ''),
                ];
            }
            $rank = static function (string $peran): int {
                $p = strtolower(trim($peran));
                if (str_contains($p, 'ketua')) return 0;
                if (str_contains($p, '1')) return 1;
                if (str_contains($p, '2')) return 2;
                if (str_contains($p, '3')) return 3;
                return 4;
            };
            usort($rows, static fn(array $a, array $b): int => ($rank($a['peran']) <=> $rank($b['peran'])) ?: strcmp($a['_created_at'], $b['_created_at']));
            return $rows;
        }

        // BeritaAcaraSemproModel::fetchFallbackPembimbing()
        if (stripos($norm, "SELECT d.nama_lengkap, d.gelar_depan, d.gelar_belakang FROM pembimbing pb JOIN dosen d") !== false) {
            $mhsId = (string) ($params[0] ?? '');
            foreach ($this->tables['pembimbing'] as $pb) {
                if (($pb['deleted_at'] ?? null) !== null || ($pb['mahasiswa_id'] ?? '') !== $mhsId) {
                    continue;
                }
                $d = $this->tables['dosen'][$pb['dosen_id'] ?? ''] ?? null;
                if (!$d || ($d['deleted_at'] ?? null) !== null) {
                    continue;
                }
                return [[
                    'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                    'gelar_depan'    => $d['gelar_depan'] ?? '',
                    'gelar_belakang' => $d['gelar_belakang'] ?? '',
                ]];
            }
            return [];
        }

        // DosenPenilaianSempro::getStudentSemproResult -> jadwal lookup by tugas_akhir_id or kelompok_id
        if (stripos($norm, 'FROM jadwal j JOIN tugas_akhir ta') !== false && stripos($norm, 'm_owner.kelompok_id') !== false) {
            $taId = (string)($params[0] ?? '');
            $kelId = isset($params[1]) && $params[1] !== null && $params[1] !== '' ? (string)$params[1] : null;
            $typeFilter = stripos($norm, "j.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== $typeFilter) continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || ($ta['deleted_at'] ?? null) !== null) continue;
                $mOwner = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $matches = ($j['tugas_akhir_id'] === $taId)
                    || ($kelId !== null && $mOwner && ($mOwner['deleted_at'] ?? null) === null && ($mOwner['kelompok_id'] ?? null) === $kelId);
                if (!$matches) continue;
                $tak = $this->tables['tahun_akademik'][$j['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil', 'min_sempro' => null];
                $loc = $this->tables['lokasi'][$j['lokasi_id']] ?? null;
                $rows[] = [
                    'jadwal_id'               => $j['id'],
                    'tugas_akhir_id'          => $j['tugas_akhir_id'],
                    'jadwal_aktif'            => $j['status'],
                    'tanggal'                 => $j['tanggal'],
                    'waktu_mulai'             => $j['waktu_mulai'],
                    'waktu_selesai'           => $j['waktu_selesai'],
                    'tahun_akademik_id'       => $j['tahun_akademik_id'],
                    'gedung'                  => $loc['gedung'] ?? '',
                    'ruangan'                 => $loc['ruangan'] ?? '',
                    'jenis_pelaksanaan'       => $loc['jenis_pelaksanaan'] ?? 'daring',
                    'lokasi_link'             => $loc['link'] ?? null,
                    'judul'                   => $ta['judul'],
                    'tahun_akademik_tahun'    => $tak['tahun'] ?? '2026',
                    'tahun_akademik_semester' => $tak['semester'] ?? 'ganjil',
                    'min_sempro'              => $tak['min_sempro'] ?? null,
                    'min_skripsi'             => $tak['min_skripsi'] ?? null,
                    'created_at'              => $j['created_at'] ?? $now,
                ];
            }
            usort($rows, fn($a, $b) => strcmp(($b['tanggal'] . ' ' . $b['waktu_mulai'] . ' ' . $b['created_at']), ($a['tanggal'] . ' ' . $a['waktu_mulai'] . ' ' . $a['created_at'])));
            return array_slice($rows, 0, 1);
        }

        // ResolveLinkedJadwalIdsMap (Sempro)
        if (stripos($norm, 'SELECT j.id AS jadwal_id, j.tugas_akhir_id, j.tanggal, j.waktu_mulai, j.waktu_selesai, j.created_at, m.kelompok_id FROM jadwal j') !== false) {
            $byKelompok = stripos($norm, 'WHERE m.kelompok_id IN (') !== false;
            $keySet = array_flip(array_map('strval', $params));
            $reqType = stripos($norm, "j.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== $reqType) continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || ($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $matchKey = $byKelompok ? (string)($m['kelompok_id'] ?? '') : (string)$j['id'];
                if (!isset($keySet[$matchKey])) continue;
                $rows[] = [
                    'jadwal_id'      => $j['id'],
                    'tugas_akhir_id' => $j['tugas_akhir_id'],
                    'tanggal'        => $j['tanggal'],
                    'waktu_mulai'    => $j['waktu_mulai'],
                    'waktu_selesai'  => $j['waktu_selesai'],
                    'created_at'     => $j['created_at'] ?? $now,
                    'kelompok_id'    => $m['kelompok_id'] ?? null,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT id AS jadwal_id, tugas_akhir_id, result_snapshot FROM jadwal') !== false) {
            $taSet = array_flip(array_map('strval', $params));
            $reqType = stripos($norm, "type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== $reqType) continue;
                if (empty($j['result_snapshot'])) continue;
                if (!isset($taSet[(string)$j['tugas_akhir_id']])) continue;
                $rows[] = [
                    'jadwal_id'       => $j['id'],
                    'tugas_akhir_id'  => $j['tugas_akhir_id'],
                    'result_snapshot' => $j['result_snapshot'],
                ];
            }
            return $rows;
        }

        if ((stripos($norm, 'SELECT MAX(session_started) AS started_at, MAX(session_closed) AS closed_at FROM jadwal WHERE id IN (') !== false
                || stripos($norm, 'SELECT MIN(session_started) AS started_at, MAX(session_closed) AS closed_at FROM jadwal WHERE id IN (') !== false)
        ) {
            $idSet = array_flip(array_map('strval', $params));
            $useMin = stripos($norm, 'MIN(session_started)') !== false;
            $startedAt = null;
            $maxClosed = null;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || !isset($idSet[(string)$j['id']])) continue;
                if (!empty($j['session_started'])) {
                    $s = (string)$j['session_started'];
                    if ($startedAt === null || ($useMin ? $s < $startedAt : $s > $startedAt)) {
                        $startedAt = $s;
                    }
                }
                if (!empty($j['session_closed']) && ($maxClosed === null || (string)$j['session_closed'] > $maxClosed)) {
                    $maxClosed = (string)$j['session_closed'];
                }
            }
            return [['started_at' => $startedAt, 'closed_at' => $maxClosed]];
        }

        if (stripos($norm, 'SELECT tugas_akhir_id, result_snapshot, session_closed') !== false
            && stripos($norm, 'FROM jadwal') !== false
            && (stripos($norm, "type = 'sempro'") !== false || stripos($norm, "type = 'skripsi'") !== false)
        ) {
            $reqType = stripos($norm, "type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $hasIdFilter = stripos($norm, 'AND id IN (') !== false;
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== $reqType) continue;
                if (empty($j['session_closed']) || empty($j['result_snapshot'])) continue;
                if (!in_array((string)$j['tugas_akhir_id'], $params, true)) continue;
                if ($hasIdFilter && !in_array((string)$j['id'], $params, true)) continue;
                $closedTs = strtotime((string)$j['session_closed']) ?: time();
                $rows[] = [
                    'tugas_akhir_id'  => $j['tugas_akhir_id'],
                    'result_snapshot' => $j['result_snapshot'],
                    'session_closed'  => $j['session_closed'],
                    'age_seconds'     => max(0, time() - $closedTs),
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['session_closed'], (string)$a['session_closed']));
            return $rows;
        }

        if (stripos($norm, 'SELECT tugas_akhir_id, result_snapshot, draft_sent_at') !== false
            && stripos($norm, 'FROM jadwal') !== false
        ) {
            $reqType = stripos($norm, "type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $hasIdFilter = stripos($norm, 'AND id IN (') !== false;
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== $reqType) continue;
                if (empty($j['draft_sent_at']) || empty($j['result_snapshot'])) continue;
                if (!in_array((string)$j['tugas_akhir_id'], $params, true)) continue;
                if ($hasIdFilter && !in_array((string)$j['id'], $params, true)) continue;
                $rows[] = [
                    'tugas_akhir_id'  => $j['tugas_akhir_id'],
                    'result_snapshot' => $j['result_snapshot'],
                    'draft_sent_at'   => $j['draft_sent_at'],
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['draft_sent_at'], (string)$a['draft_sent_at']));
            return $rows;
        }

        if ((stripos($norm, 'SELECT result_snapshot, updated_at FROM jadwal WHERE tugas_akhir_id = ?') !== false
                || stripos($norm, 'SELECT result_snapshot FROM jadwal WHERE tugas_akhir_id = ?') !== false)
        ) {
            $taId = (string)($params[0] ?? '');
            $jIds = array_slice($params, 1);
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && ($j['tugas_akhir_id'] ?? '') === $taId && in_array((string)$j['id'], $jIds, true) && !empty($j['result_snapshot'])) {
                    $rows[] = [
                        'result_snapshot' => $j['result_snapshot'],
                        'updated_at'      => $j['updated_at'] ?? $j['draft_sent_at'] ?? $j['created_at'] ?? $now,
                    ];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['updated_at'], (string)$a['updated_at']));
            return $rows;
        }

        // DosenPenilaianSemproModel::getSessionStatusesForSchedules
        if (stripos($norm, 'SELECT id, session_started, session_closed FROM jadwal WHERE id IN (') !== false) {
            $idSet = array_flip(array_map('strval', $params));
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && isset($idSet[(string)$j['id']])) {
                    $rows[] = [
                        'id'              => $j['id'],
                        'session_started' => $j['session_started'] ?? null,
                        'session_closed'  => $j['session_closed'] ?? null,
                    ];
                }
            }
            return $rows;
        }

        // AdminPenjadwalanModel: room & dup & dosen schedule conflict checks
        if ((stripos($norm, 'SELECT j.id, j.waktu_mulai, j.waktu_selesai FROM jadwal j JOIN tugas_akhir ta') !== false
                || stripos($norm, 'SELECT id, waktu_mulai, waktu_selesai FROM jadwal WHERE lokasi_id = ? AND tanggal = ?') !== false)
            && stripos($norm, 'lokasi_id = ?') !== false
        ) {
            $locId     = (int)($params[0] ?? 0);
            $tanggal   = (string)($params[1] ?? '');
            $waktuSel  = (string)($params[2] ?? '');
            $waktuMul  = (string)($params[3] ?? '');
            $excludeId = isset($params[4]) ? (string)$params[4] : null;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || empty($j['status'])) continue;
                if ($excludeId !== null && $j['id'] === $excludeId) continue;
                if ((int)$j['lokasi_id'] === $locId && $j['tanggal'] === $tanggal) {
                    $jMul = substr((string)$j['waktu_mulai'], 0, 5);
                    $jSel = substr((string)$j['waktu_selesai'], 0, 5);
                    if ($jMul < substr($waktuSel, 0, 5) && $jSel > substr($waktuMul, 0, 5)) {
                        return [['id' => $j['id'], 'waktu_mulai' => $j['waktu_mulai'], 'waktu_selesai' => $j['waktu_selesai']]];
                    }
                }
            }
            return [];
        }

        if (stripos($norm, 'j.type AS conflict_type') !== false && stripos($norm, 'FROM jadwal j JOIN tugas_akhir ta') !== false) {
            return [];
        }

        // AdminPenjadwalanModel & PenilaianSempro & PenilaianSkripsi: getAll, getAllByType, getById, fetchSchedule, lockSchedule
        if (stripos($norm, 'FROM jadwal j JOIN tugas_akhir ta') !== false && stripos($norm, 'pg.dosen_id') === false && stripos($norm, 'peng.dosen_id') === false) {
            $filterId   = (stripos($norm, 'WHERE j.id = ?') !== false) ? (string)($params[0] ?? '') : null;
            $hasType    = ($filterId === null && stripos($norm, 'AND j.type = ?') !== false);
            $typeFilter = null;
            if ($hasType) {
                $typeFilter = (string)($params[0] ?? '');
            } elseif (stripos($norm, "AND j.type = 'sempro'") !== false) {
                $typeFilter = 'sempro';
            } elseif (stripos($norm, "AND j.type = 'skripsi'") !== false) {
                $typeFilter = 'skripsi';
            }
            $searchIdx  = $hasType ? 1 : 0;
            $search     = ($filterId === null && !empty($params[$searchIdx])) ? trim((string)$params[$searchIdx], '%') : '';
            $result     = [];
            foreach ($this->tables['jadwal'] as $j) {
                if ($j['deleted_at'] !== null) continue;
                if ($filterId !== null && $j['id'] !== $filterId) continue;
                if ($typeFilter !== null && $j['type'] !== $typeFilter) continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || $ta['deleted_at'] !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $u = $m ? ($this->tables['users'][$m['user_id']] ?? null) : null;
                $p = $m ? ($this->tables['prodi'][$m['prodi_id']] ?? null) : null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $tak = $this->tables['tahun_akademik'][$j['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil', 'min_sempro' => null];
                $loc = $this->tables['lokasi'][$j['lokasi_id']] ?? null;

                if ($search !== '') {
                    $haystack = ($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($ta['judul'] ?? '') . ' ' . ($p['nama_prodi'] ?? '');
                    if (stripos($haystack, $search) === false) {
                        continue;
                    }
                }

                $result[] = [
                    'id'                        => $j['id'],
                    'jadwal_id'                 => $j['id'],
                    'tugas_akhir_id'            => $j['tugas_akhir_id'],
                    'lokasi_id'                 => $j['lokasi_id'],
                    'status'                    => $j['status'],
                    'jadwal_aktif'              => $j['status'],
                    'type'                      => $j['type'],
                    'tahun_akademik_id'         => $j['tahun_akademik_id'],
                    'tanggal'                   => $j['tanggal'],
                    'waktu_mulai'               => $j['waktu_mulai'],
                    'waktu_selesai'             => $j['waktu_selesai'],
                    'created_at'                => $j['created_at'],
                    'mahasiswa_id'              => $ta['mahasiswa_id'],
                    'nim'                       => $m['nim'] ?? '',
                    'nama'                      => $m['nama_lengkap'] ?? '',
                    'nama_lengkap'              => $m['nama_lengkap'] ?? '',
                    'kelas'                     => $m['kelas'] ?? '',
                    'angkatan'                  => $m['angkatan'] ?? '',
                    'kelompok_id'               => $m['kelompok_id'] ?? null,
                    'email'                     => $u['email'] ?? '',
                    'prodi'                     => $p['nama_prodi'] ?? '',
                    'nama_prodi'                => $p['nama_prodi'] ?? '',
                    'judul'                     => $ta['judul'],
                    'status_ta'                 => $ta['status'] ?? '',
                    'dosen_nama'                => $d['nama_lengkap'] ?? '',
                    'gelar_depan'               => $d['gelar_depan'] ?? null,
                    'gelar_belakang'            => $d['gelar_belakang'] ?? null,
                    'pembimbing_nama'           => $d['nama_lengkap'] ?? null,
                    'pembimbing_gelar_depan'    => $d['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $d['gelar_belakang'] ?? null,
                    'tahun_akademik_tahun'      => $tak['tahun'] ?? '2026',
                    'tahun_akademik_semester'   => $tak['semester'] ?? 'ganjil',
                    'min_sempro'                => $tak['min_sempro'] ?? null,
                    'min_skripsi'               => $tak['min_skripsi'] ?? null,
                    'gedung'                    => $loc['gedung'] ?? '',
                    'ruangan'                   => $loc['ruangan'] ?? '',
                    'jenis_pelaksanaan'         => $loc['jenis_pelaksanaan'] ?? 'luring',
                    'lokasi_link'               => $loc['link'] ?? null,
                ];
            }
            return $result;
        }

        // AdminPenjadwalanModel & MahasiswaPendaftaranSemproModel: examiners
        if ((stripos($norm, 'SELECT pg.dosen_id, pg.peran, pg.kategori') !== false || stripos($norm, 'SELECT pg.tugas_akhir_id, pg.kategori, pg.peran, d.id AS dosen_id') !== false) && stripos($norm, 'FROM penguji pg') !== false) {
            $taIds = array_map('strval', $params);
            $onlySempro = stripos($norm, "pg.kategori = 'sempro'") !== false;
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (in_array((string)($pg['tugas_akhir_id'] ?? ''), $taIds, true) && ($pg['deleted_at'] ?? null) === null) {
                    if ($onlySempro && ($pg['kategori'] ?? '') !== 'sempro') continue;
                    $d = $this->tables['dosen'][$pg['dosen_id']] ?? null;
                    if ($d && ($d['deleted_at'] ?? null) === null) {
                        $rows[] = [
                            'tugas_akhir_id' => $pg['tugas_akhir_id'],
                            'dosen_id'       => $pg['dosen_id'],
                            'peran'          => $pg['peran'] ?? 'anggota',
                            'kategori'       => $pg['kategori'] ?? null,
                            'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                            'gelar_depan'    => $d['gelar_depan'] ?? null,
                            'gelar_belakang' => $d['gelar_belakang'] ?? null,
                        ];
                    }
                }
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT m.nama_lengkap, m.nim FROM mahasiswa m WHERE m.kelompok_id = ?') !== false) {
            $kelId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if (($m['kelompok_id'] ?? null) === $kelId && ($m['deleted_at'] ?? null) === null) {
                    $rows[] = ['nama_lengkap' => $m['nama_lengkap'], 'nim' => $m['nim']];
                }
            }
            return $rows;
        }

        // AdminPenjadwalanModel: resolveLocationId (daring)
        if (stripos($norm, "SELECT id FROM lokasi WHERE jenis_pelaksanaan = 'daring' AND link = ?") !== false) {
            $link = (string)($params[0] ?? '');
            foreach ($this->tables['lokasi'] as $loc) {
                if (($loc['deleted_at'] ?? null) === null && ($loc['jenis_pelaksanaan'] ?? '') === 'daring' && ($loc['link'] ?? '') === $link) {
                    return [[$loc['id']]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT COALESCE(MAX(id), 0) + 1 FROM lokasi') !== false) {
            $maxId = 0;
            foreach ($this->tables['lokasi'] as $loc) {
                $maxId = max($maxId, (int)($loc['id'] ?? 0));
            }
            return [[$maxId + 1]];
        }

        if (stripos($norm, "INSERT INTO lokasi (id, gedung, ruangan, jenis_pelaksanaan, link, created_at) VALUES (?, 'Daring'") !== false) {
            $locId = (int)($params[0] ?? 1);
            $this->tables['lokasi'][$locId] = [
                'id'                => $locId,
                'gedung'            => 'Daring',
                'ruangan'           => 'Seminar Proposal',
                'jenis_pelaksanaan' => 'daring',
                'link'              => (string)($params[1] ?? ''),
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ];
            return [[1]];
        }

        // AdminPenjadwalanModel: validateEntitiesAndConflicts
        if (stripos($norm, 'SELECT id, tahun_akademik_id, status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL') !== false) {
            $taId = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            return ($ta && ($ta['deleted_at'] ?? null) === null) ? [$ta] : [];
        }

        if (stripos($norm, 'SELECT id, gedung, ruangan, jenis_pelaksanaan, link FROM lokasi WHERE id = ? AND deleted_at IS NULL') !== false) {
            $locId = (int)($params[0] ?? 0);
            $loc = $this->tables['lokasi'][$locId] ?? null;
            return ($loc && ($loc['deleted_at'] ?? null) === null) ? [$loc] : [];
        }

        if (stripos($norm, 'SELECT id, waktu_mulai, waktu_selesai FROM jadwal WHERE lokasi_id = ? AND tanggal = ?') !== false) {
            $locId       = (int)($params[0] ?? 0);
            $tanggal     = (string)($params[1] ?? '');
            $waktuSel    = (string)($params[2] ?? '');
            $waktuMul    = (string)($params[3] ?? '');
            $excludeId   = isset($params[4]) ? (string)$params[4] : null;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || empty($j['status'])) continue;
                if ($excludeId !== null && $j['id'] === $excludeId) continue;
                if ((int)$j['lokasi_id'] === $locId && $j['tanggal'] === $tanggal) {
                    $jMul = substr((string)$j['waktu_mulai'], 0, 5);
                    $jSel = substr((string)$j['waktu_selesai'], 0, 5);
                    if ($jMul < substr($waktuSel, 0, 5) && $jSel > substr($waktuMul, 0, 5)) {
                        return [['id' => $j['id'], 'waktu_mulai' => $j['waktu_mulai'], 'waktu_selesai' => $j['waktu_selesai']]];
                    }
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT id, tanggal FROM jadwal WHERE tugas_akhir_id = ? AND type = ? AND status = TRUE AND deleted_at IS NULL') !== false) {
            $taId      = (string)($params[0] ?? '');
            $type      = (string)($params[1] ?? '');
            $excludeId = isset($params[2]) ? (string)$params[2] : null;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || empty($j['status'])) continue;
                if ($excludeId !== null && $j['id'] === $excludeId) continue;
                if ($j['tugas_akhir_id'] === $taId && $j['type'] === $type) {
                    return [['id' => $j['id'], 'tanggal' => $j['tanggal']]];
                }
            }
            return [];
        }

        // AdminPenjadwalanModel: FOR UPDATE locks, create, update, delete
        if (stripos($norm, 'SELECT * FROM jadwal WHERE id = ? AND type = ? AND deleted_at IS NULL FOR UPDATE') !== false
            || stripos($norm, 'SELECT * FROM jadwal WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false
        ) {
            $id = (string)($params[0] ?? '');
            $reqType = stripos($norm, 'AND type = ?') !== false ? (string)($params[1] ?? '') : null;
            $j = $this->tables['jadwal'][$id] ?? null;
            if ($j && ($j['deleted_at'] ?? null) === null && ($reqType === null || ($j['type'] ?? '') === $reqType)) {
                return [$j];
            }
            return [];
        }

        if (stripos($norm, 'SELECT j.*, ta.status AS ta_status FROM jadwal j LEFT JOIN tugas_akhir ta ON ta.id = j.tugas_akhir_id WHERE j.id = ?') !== false
            && stripos($norm, 'j.deleted_at IS NULL') !== false
        ) {
            $id = (string)($params[0] ?? '');
            $reqType = stripos($norm, 'AND j.type = ?') !== false ? (string)($params[1] ?? '') : null;
            $j = $this->tables['jadwal'][$id] ?? null;
            if ($j && ($j['deleted_at'] ?? null) === null && ($reqType === null || ($j['type'] ?? '') === $reqType)) {
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                return [array_merge($j, ['ta_status' => $ta['status'] ?? null])];
            }
            return [];
        }

        if (stripos($norm, 'INSERT INTO jadwal') !== false) {
            $id = (string)$params[0];
            $this->tables['jadwal'][$id] = [
                'id'                => $id,
                'tugas_akhir_id'    => (string)$params[1],
                'lokasi_id'         => (int)$params[2],
                'status'            => true,
                'type'              => (string)$params[3],
                'tahun_akademik_id' => (string)$params[4],
                'tanggal'           => (string)$params[5],
                'waktu_mulai'       => (string)$params[6],
                'waktu_selesai'     => (string)$params[7],
                'created_at'        => $now,
                'updated_at'        => null,
                'deleted_at'        => null,
            ];
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET lokasi_id = ?, type = ?, tahun_akademik_id = ?') !== false) {
            $id = (string)($params[6] ?? '');
            if (isset($this->tables['jadwal'][$id]) && ($this->tables['jadwal'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['jadwal'][$id]['lokasi_id']         = (int)$params[0];
                $this->tables['jadwal'][$id]['type']              = (string)$params[1];
                $this->tables['jadwal'][$id]['tahun_akademik_id'] = (string)$params[2];
                $this->tables['jadwal'][$id]['tanggal']           = (string)$params[3];
                $this->tables['jadwal'][$id]['waktu_mulai']       = (string)$params[4];
                $this->tables['jadwal'][$id]['waktu_selesai']     = (string)$params[5];
                $this->tables['jadwal'][$id]['updated_at']        = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE jadwal SET tugas_akhir_id = ?, lokasi_id = ?, type = ?') !== false) {
            $id = (string)($params[7] ?? '');
            if (isset($this->tables['jadwal'][$id]) && ($this->tables['jadwal'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['jadwal'][$id]['tugas_akhir_id']    = (string)$params[0];
                $this->tables['jadwal'][$id]['lokasi_id']         = (int)$params[1];
                $this->tables['jadwal'][$id]['type']              = (string)$params[2];
                $this->tables['jadwal'][$id]['tahun_akademik_id'] = (string)$params[3];
                $this->tables['jadwal'][$id]['tanggal']           = (string)$params[4];
                $this->tables['jadwal'][$id]['waktu_mulai']       = (string)$params[5];
                $this->tables['jadwal'][$id]['waktu_selesai']     = (string)$params[6];
                $this->tables['jadwal'][$id]['updated_at']        = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE jadwal SET status = FALSE, deleted_at = CURRENT_TIMESTAMP') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['jadwal'][$id]) && ($this->tables['jadwal'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['jadwal'][$id]['status']     = false;
                $this->tables['jadwal'][$id]['deleted_at'] = $now;
                $this->tables['jadwal'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        // AdminPenjadwalanModel: penguji persistence
        if (stripos($norm, 'SELECT DISTINCT ON (pg.dosen_id) pg.dosen_id, pg.peran, pg.created_at FROM penguji pg') !== false) {
            $taId = (string)($params[0] ?? '');
            $seen = [];
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['tugas_akhir_id'] ?? null) === $taId && ($pg['deleted_at'] ?? null) === null) {
                    $dId = (string)$pg['dosen_id'];
                    if (!isset($seen[$dId])) {
                        $seen[$dId] = true;
                        $rows[] = [
                            'dosen_id'   => $dId,
                            'peran'      => $pg['peran'] ?? 'anggota',
                            'created_at' => $pg['created_at'] ?? $now,
                        ];
                    }
                }
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT COUNT(*) FROM dosen WHERE deleted_at IS NULL AND id IN (') !== false
            || (stripos($norm, 'SELECT COUNT(*) FROM dosen d JOIN users u ON u.id = d.user_id') !== false && stripos($norm, 'd.id IN (') !== false)
        ) {
            $requireActiveUser = stripos($norm, 'JOIN users') !== false;
            $count = 0;
            foreach (array_unique($params) as $dId) {
                $dosen = $this->tables['dosen'][$dId] ?? null;
                if (!$dosen || ($dosen['deleted_at'] ?? null) !== null) {
                    continue;
                }
                if ($requireActiveUser) {
                    $user = $this->tables['users'][$dosen['user_id'] ?? ''] ?? null;
                    if (!$user || ($user['deleted_at'] ?? null) !== null || empty($user['is_active'])) {
                        continue;
                    }
                }
                $count++;
            }
            return [[$count]];
        }

        if (stripos($norm, 'SELECT dosen_id FROM penguji WHERE tugas_akhir_id = ? AND') !== false && stripos($norm, 'deleted_at IS NULL') !== false) {
            $taId = (string)($params[0] ?? '');
            $kat  = (string)($params[1] ?? '');
            $allowNullKategori = stripos($norm, 'OR kategori IS NULL') !== false;
            $matched = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['tugas_akhir_id'] ?? null) !== $taId || ($pg['deleted_at'] ?? null) !== null) continue;
                $pgKat = $pg['kategori'] ?? null;
                if ($pgKat === $kat || ($allowNullKategori && $pgKat === null)) {
                    $matched[] = $pg;
                }
            }
            usort($matched, static function (array $a, array $b): int {
                $aChair = strtolower((string)($a['peran'] ?? '')) === 'ketua' ? 0 : 1;
                $bChair = strtolower((string)($b['peran'] ?? '')) === 'ketua' ? 0 : 1;
                return $aChair <=> $bChair ?: strcmp((string)($a['created_at'] ?? ''), (string)($b['created_at'] ?? ''));
            });
            return array_map(static fn (array $pg): array => [$pg['dosen_id']], $matched);
        }

        if (stripos($norm, 'UPDATE penguji SET deleted_at = CURRENT_TIMESTAMP') !== false && stripos($norm, 'AND dosen_id IN (') !== false) {
            $taId = (string)($params[0] ?? '');
            $kat  = (string)($params[1] ?? '');
            $removeIds = array_slice($params, 2);
            foreach ($this->tables['penguji'] as $pid => $pg) {
                if (($pg['tugas_akhir_id'] ?? null) === $taId && ($pg['kategori'] ?? '') === $kat && in_array($pg['dosen_id'], $removeIds, true) && ($pg['deleted_at'] ?? null) === null) {
                    $this->tables['penguji'][$pid]['deleted_at'] = $now;
                    $this->tables['penguji'][$pid]['updated_at'] = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE penguji SET peran = ?') !== false) {
            $peran = (string)($params[0] ?? 'anggota');
            $taId  = (string)($params[1] ?? '');
            $kat   = (string)($params[2] ?? '');
            $dId   = (string)($params[3] ?? '');
            foreach ($this->tables['penguji'] as $pid => $pg) {
                if (($pg['tugas_akhir_id'] ?? null) === $taId && ($pg['kategori'] ?? '') === $kat && ($pg['dosen_id'] ?? '') === $dId && ($pg['deleted_at'] ?? null) === null) {
                    $this->tables['penguji'][$pid]['peran']      = $peran;
                    $this->tables['penguji'][$pid]['updated_at'] = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'INSERT INTO penguji') !== false) {
            $id = (string)$params[0];
            $hasLiteralSempro = stripos($norm, "'sempro'") !== false && count($params) === 4;
            $hasLiteralSkripsi = stripos($norm, "'skripsi'") !== false && count($params) === 4;
            $this->tables['penguji'][$id] = [
                'id'             => $id,
                'dosen_id'       => (string)$params[1],
                'peran'          => (string)$params[2],
                'kategori'       => $hasLiteralSempro ? 'sempro' : ($hasLiteralSkripsi ? 'skripsi' : (string)$params[3]),
                'tugas_akhir_id' => ($hasLiteralSempro || $hasLiteralSkripsi) ? (string)$params[3] : (string)$params[4],
                'created_at'     => $now,
                'updated_at'     => null,
                'deleted_at'     => null,
            ];
            return [[1]];
        }

        // === ADMIN & DOSEN BIMBINGAN (SEMPRO & SKRIPSI) ===
        if (stripos($norm, 'SELECT ta.id, ta.mahasiswa_id, ta.dosen_pembimbing_id, ta.tahun_akademik_id, ta.judul, m.nama_lengkap AS mahasiswa_nama') !== false) {
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                if (!$m || ($m['deleted_at'] ?? null) !== null || !$d || ($d['deleted_at'] ?? null) !== null) continue;
                $res[] = [
                    'id'                  => $ta['id'],
                    'mahasiswa_id'        => $ta['mahasiswa_id'],
                    'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
                    'tahun_akademik_id'   => $ta['tahun_akademik_id'],
                    'judul'               => $ta['judul'],
                    'mahasiswa_nama'      => $m['nama_lengkap'],
                    'nim'                 => $m['nim'],
                    'dosen_nama'          => $d['nama_lengkap'],
                    'gelar_depan'         => $d['gelar_depan'] ?? null,
                    'gelar_belakang'      => $d['gelar_belakang'] ?? null,
                ];
            }
            return $res;
        }

        if (stripos($norm, 'SELECT id, tahun, semester FROM tahun_akademik WHERE deleted_at IS NULL') !== false) {
            $res = [];
            foreach ($this->tables['tahun_akademik'] as $ta) {
                if (($ta['deleted_at'] ?? null) === null) $res[] = $ta;
            }
            return $res;
        }

        if (stripos($norm, 'SELECT ta.id, ta.mahasiswa_id, ta.dosen_pembimbing_id, ta.tahun_akademik_id FROM tugas_akhir ta JOIN mahasiswa m') !== false) {
            $taskId = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$taskId] ?? null;
            if ($ta && ($ta['deleted_at'] ?? null) === null && !empty($ta['dosen_pembimbing_id'])) {
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $d = $this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null;
                if ($m && ($m['deleted_at'] ?? null) === null && $d && ($d['deleted_at'] ?? null) === null) {
                    return [[
                        'id'                  => $ta['id'],
                        'mahasiswa_id'        => $ta['mahasiswa_id'],
                        'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
                        'tahun_akademik_id'   => $ta['tahun_akademik_id'],
                    ]];
                }
            }
            return [];
        }

        if (stripos($norm, 'FROM bimbingan b JOIN pembimbing p ON p.id = b.pembimbing_id') !== false) {
            $isDosenDetail = stripos($norm, 'WHERE b.id = ? AND p.dosen_id = ?') !== false;
            $isAdminDetail = !$isDosenDetail && stripos($norm, 'WHERE b.id = ? AND b.tipe = ?') !== false;
            $isDosenList   = !$isDosenDetail && !$isAdminDetail && stripos($norm, 'WHERE p.dosen_id = ?') !== false;
            $isAdminList   = !$isDosenDetail && !$isAdminDetail && !$isDosenList && stripos($norm, 'WHERE b.tipe = ?') !== false;

            $reqTipe = null;
            if (stripos($norm, "b.tipe = 'sempro'") !== false) $reqTipe = 'sempro';
            elseif (stripos($norm, "b.tipe = 'skripsi'") !== false) $reqTipe = 'skripsi';

            $res = [];
            foreach ($this->tables['bimbingan'] as $b) {
                if (($b['deleted_at'] ?? null) !== null) continue;
                $p = $this->tables['pembimbing'][$b['pembimbing_id']] ?? null;
                if (!$p || ($p['deleted_at'] ?? null) !== null) continue;
                $ta = $this->tables['tugas_akhir'][$b['tugas_akhir_id']] ?? null;
                if (!$ta || ($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $d = $this->tables['dosen'][$p['dosen_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null || !$d || ($d['deleted_at'] ?? null) !== null) continue;

                if ($isDosenDetail) {
                    if ($b['id'] !== (string)($params[0] ?? '') || $p['dosen_id'] !== (string)($params[1] ?? '') || $b['tipe'] !== $reqTipe) continue;
                } elseif ($isAdminDetail) {
                    if ($b['id'] !== (string)($params[0] ?? '') || $b['tipe'] !== (string)($params[1] ?? '')) continue;
                } elseif ($isDosenList) {
                    if ($p['dosen_id'] !== (string)($params[0] ?? '') || $b['tipe'] !== $reqTipe) continue;
                } elseif ($isAdminList) {
                    if ($b['tipe'] !== (string)($params[0] ?? '')) continue;
                }

                $row = array_merge($b, [
                    'mahasiswa_nama'       => $m['nama_lengkap'] ?? '',
                    'nim'                  => $m['nim'] ?? '',
                    'kelas'                => $m['kelas'] ?? '',
                    'judul_penelitian'     => $ta['judul'] ?? '',
                    'mahasiswa_id'         => $ta['mahasiswa_id'] ?? '',
                    'dosen_pembimbing_id'  => $ta['dosen_pembimbing_id'] ?? '',
                    'dosen_nama'           => $d['nama_lengkap'] ?? '',
                    'gelar_depan'          => $d['gelar_depan'] ?? null,
                    'gelar_belakang'       => $d['gelar_belakang'] ?? null,
                ]);
                $res[] = $row;
            }
            return $res;
        }

        if (stripos($norm, 'UPDATE bimbingan SET') !== false && stripos($norm, "AND status = 'pending'") !== false && stripos($norm, 'EXISTS (') !== false) {
            $hasData = stripos($norm, 'tanggal_bimbingan = ?, lokasi = ?') !== false;
            $status  = (string)($hasData ? ($params[5] ?? '') : ($params[0] ?? ''));
            $id      = (string)($hasData ? ($params[6] ?? '') : ($params[1] ?? ''));
            $dosenId = (string)($hasData ? ($params[7] ?? '') : ($params[2] ?? ''));
            $reqTipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $reqTaStatus = $reqTipe === 'skripsi' ? 'bimbingan_skripsi' : 'bimbingan_proposal';
            $b = $this->tables['bimbingan'][$id] ?? null;
            if ($b && ($b['deleted_at'] ?? null) === null && $b['tipe'] === $reqTipe && $b['status'] === 'pending') {
                $p = $this->tables['pembimbing'][$b['pembimbing_id']] ?? null;
                $ta = $this->tables['tugas_akhir'][$b['tugas_akhir_id']] ?? null;
                if ($p && ($p['deleted_at'] ?? null) === null && $p['dosen_id'] === $dosenId && $ta && ($ta['deleted_at'] ?? null) === null && ($ta['status'] ?? '') === $reqTaStatus) {
                    if ($hasData) {
                        $this->tables['bimbingan'][$id]['tanggal_bimbingan'] = (string)$params[0];
                        $this->tables['bimbingan'][$id]['lokasi'] = (string)$params[1];
                        $this->tables['bimbingan'][$id]['tujuan'] = (string)$params[2];
                        $this->tables['bimbingan'][$id]['hasil'] = (string)$params[3];
                        $this->tables['bimbingan'][$id]['biaya'] = (string)$params[4];
                    }
                    $this->tables['bimbingan'][$id]['status']     = $status;
                    $this->tables['bimbingan'][$id]['updated_at'] = $now;
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, 'UPDATE bimbingan SET status = ?, catatan = ?') !== false) {
            $status  = (string)($params[0] ?? '');
            $catatan = $params[1] ?? null;
            $id      = (string)($params[2] ?? '');
            $dosenId = (string)($params[3] ?? '');
            $reqTipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $b = $this->tables['bimbingan'][$id] ?? null;
            if ($b && ($b['deleted_at'] ?? null) === null && $b['tipe'] === $reqTipe && $b['status'] === 'pending') {
                $p = $this->tables['pembimbing'][$b['pembimbing_id']] ?? null;
                if ($p && ($p['deleted_at'] ?? null) === null && $p['dosen_id'] === $dosenId) {
                    $this->tables['bimbingan'][$id]['status']     = $status;
                    $this->tables['bimbingan'][$id]['catatan']    = $catatan;
                    $this->tables['bimbingan'][$id]['updated_at'] = $now;
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, 'UPDATE bimbingan SET pembimbing_id = ?, tugas_akhir_id = ?') !== false) {
            $hasNewFields = stripos($norm, 'lokasi = ?, tujuan = ?') !== false;
            $isDitolak = stripos($norm, "'ditolak'::") !== false;
            $id        = (string)($hasNewFields ? ($params[9] ?? '') : ($isDitolak ? ($params[7] ?? '') : ($params[6] ?? '')));
            $tipe      = (string)($hasNewFields ? ($params[10] ?? '') : ($isDitolak ? ($params[8] ?? '') : ($params[7] ?? '')));
            if (isset($this->tables['bimbingan'][$id]) && ($this->tables['bimbingan'][$id]['deleted_at'] ?? null) === null && $this->tables['bimbingan'][$id]['tipe'] === $tipe) {
                $this->tables['bimbingan'][$id]['pembimbing_id']     = (string)$params[0];
                $this->tables['bimbingan'][$id]['tugas_akhir_id']    = (string)$params[1];
                $this->tables['bimbingan'][$id]['tahun_akademik_id'] = (string)$params[2];
                $this->tables['bimbingan'][$id]['tahapan']           = (int)$params[3];
                $this->tables['bimbingan'][$id]['tanggal_bimbingan'] = (string)$params[4];
                if ($hasNewFields) {
                    $this->tables['bimbingan'][$id]['lokasi']          = (string)$params[5];
                    $this->tables['bimbingan'][$id]['tujuan']          = (string)$params[6];
                    $this->tables['bimbingan'][$id]['hasil']           = (string)$params[7];
                    $this->tables['bimbingan'][$id]['biaya']           = (string)$params[8];
                    $this->tables['bimbingan'][$id]['topik_bimbingan'] = (string)$params[6];
                } else {
                    $this->tables['bimbingan'][$id]['topik_bimbingan'] = (string)$params[5];
                }
                if ($isDitolak) {
                    $this->tables['bimbingan'][$id]['status']  = 'ditolak';
                    $this->tables['bimbingan'][$id]['catatan'] = (string)$params[6];
                } elseif (stripos($norm, "'diterima'::") !== false) {
                    $this->tables['bimbingan'][$id]['status'] = 'diterima';
                } else {
                    $this->tables['bimbingan'][$id]['status'] = 'pending';
                }
                $this->tables['bimbingan'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE bimbingan SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND tipe = ?') !== false) {
            $id   = (string)($params[0] ?? '');
            $tipe = (string)($params[1] ?? '');
            if (isset($this->tables['bimbingan'][$id]) && ($this->tables['bimbingan'][$id]['deleted_at'] ?? null) === null && $this->tables['bimbingan'][$id]['tipe'] === $tipe) {
                $this->tables['bimbingan'][$id]['deleted_at'] = $now;
                $this->tables['bimbingan'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        // === PENDAFTARAN & PENGAJUAN SEMPRO (MAHASISWA, DOSEN, ADMIN) ===
        if (stripos($norm, 'SELECT m.id AS mahasiswa_id, m.user_id, m.nim, m.nama_lengkap FROM mahasiswa m') !== false) {
            $res = [];
            $byKelompok = stripos($norm, 'WHERE m.kelompok_id = ?') !== false;
            $key = (string)($params[0] ?? '');
            foreach ($this->tables['mahasiswa'] as $m) {
                if (($m['deleted_at'] ?? null) !== null) continue;
                if ($byKelompok ? (($m['kelompok_id'] ?? null) === $key) : ($m['id'] === $key)) {
                    $res[] = [
                        'mahasiswa_id' => $m['id'],
                        'user_id'      => $m['user_id'],
                        'nim'          => $m['nim'],
                        'nama_lengkap' => $m['nama_lengkap'],
                    ];
                }
            }
            return $res;
        }

        if ((stripos($norm, 'SELECT id, status, draft_proposal, draft_proposal_updated_at, tahun_akademik_id, updated_at') !== false
                || stripos($norm, 'SELECT id, status, draft_proposal, tahun_akademik_id, updated_at') !== false)
            && stripos($norm, 'FROM tugas_akhir WHERE mahasiswa_id = ?') !== false
        ) {
            $mhsId = (string)($params[0] ?? '');
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if ($ta['mahasiswa_id'] === $mhsId && ($ta['deleted_at'] ?? null) === null) {
                    return [$ta];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT tugas_akhir_id, tahun_akademik_id, COUNT(*) AS total FROM bimbingan WHERE tugas_akhir_id IN (') !== false
            && stripos($norm, "tipe = 'sempro'") !== false
            && stripos($norm, "status = 'diterima'") !== false
            && stripos($norm, 'GROUP BY tugas_akhir_id, tahun_akademik_id') !== false
        ) {
            $taSet = array_flip(array_map('strval', $params));
            $counts = [];
            foreach ($this->tables['bimbingan'] as $b) {
                $tid = (string)($b['tugas_akhir_id'] ?? '');
                $thn = (string)($b['tahun_akademik_id'] ?? '');
                if (($b['deleted_at'] ?? null) === null
                    && isset($taSet[$tid])
                    && ($b['tipe'] ?? '') === 'sempro'
                    && ($b['status'] ?? '') === 'diterima'
                ) {
                    $k = $tid . '|' . $thn;
                    if (!isset($counts[$k])) {
                        $counts[$k] = ['tugas_akhir_id' => $tid, 'tahun_akademik_id' => $thn, 'total' => 0];
                    }
                    $counts[$k]['total']++;
                }
            }
            return array_values($counts);
        }

        if (stripos($norm, "FROM bimbingan WHERE tugas_akhir_id = ? AND tahun_akademik_id = ? AND tipe = 'sempro' AND status = 'diterima'") !== false) {
            $taId    = (string)($params[0] ?? '');
            $tahunId = (string)($params[1] ?? '');
            $untilAt = (stripos($norm, 'COALESCE(updated_at, created_at) <= ?') !== false && isset($params[2])) ? (string)$params[2] : null;
            $count   = 0;
            foreach ($this->tables['bimbingan'] as $b) {
                if (($b['deleted_at'] ?? null) === null
                    && $b['tugas_akhir_id'] === $taId
                    && ($b['tahun_akademik_id'] ?? '') === $tahunId
                    && $b['tipe'] === 'sempro'
                    && $b['status'] === 'diterima'
                ) {
                    if ($untilAt !== null) {
                        $ts = (string)($b['updated_at'] ?? $b['created_at'] ?? '');
                        if ($ts > $untilAt) continue;
                    }
                    $count++;
                }
            }
            return [[$count]];
        }

        if (stripos($norm, "SELECT COUNT(*) FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND created_at > ? AND ( aktivitas ILIKE '%ditolak pembimbing%'") !== false) {
            $taId  = (string)($params[0] ?? '');
            $after = (string)($params[1] ?? '');
            $cnt   = 0;
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro' && (string)($l['created_at'] ?? '') > $after) {
                    if (stripos((string)($l['aktivitas'] ?? ''), 'ditolak pembimbing') !== false
                        || (($l['status_lama'] ?? '') === 'pengajuan_seminar' && ($l['status_baru'] ?? '') === 'bimbingan_proposal')
                    ) {
                        $cnt++;
                    }
                }
            }
            return [[$cnt]];
        }

        if (stripos($norm, "SELECT keterangan, created_at FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND ( (status_lama = 'seminar_proposal'") !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro') {
                    if ((($l['status_lama'] ?? '') === 'seminar_proposal' && in_array($l['status_baru'] ?? '', ['bimbingan_proposal', 'tidak_lulus'], true))
                        || stripos((string)($l['aktivitas'] ?? ''), 'ditolak penguji') !== false
                        || stripos((string)($l['aktivitas'] ?? ''), 'tidak diterima') !== false
                    ) {
                        $rows[] = ['keterangan' => $l['keterangan'] ?? '', 'created_at' => $l['created_at'] ?? $now];
                    }
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, "FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND ( aktivitas ILIKE '%ditolak pembimbing%'") !== false) {
            $taId = (string)($params[0] ?? '');
            $cnt = 0; $lastAt = null;
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro') {
                    if (stripos($l['aktivitas'], 'ditolak pembimbing') !== false
                        || ($l['status_lama'] === 'pengajuan_seminar' && $l['status_baru'] === 'bimbingan_proposal')
                    ) {
                        $cnt++;
                        if ($lastAt === null || $l['created_at'] > $lastAt) $lastAt = $l['created_at'];
                    }
                }
            }
            return [['cnt' => $cnt, 'last_at' => $lastAt]];
        }

        if (stripos($norm, "FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND ( (status_lama = 'seminar_proposal'") !== false) {
            $taId = (string)($params[0] ?? '');
            $cnt = 0; $lastAt = null;
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro') {
                    if (($l['status_lama'] === 'seminar_proposal' && in_array($l['status_baru'], ['bimbingan_proposal', 'tidak_lulus'], true))
                        || stripos($l['aktivitas'], 'ditolak penguji') !== false
                        || stripos($l['aktivitas'], 'tidak diterima') !== false
                    ) {
                        $cnt++;
                        if ($lastAt === null || $l['created_at'] > $lastAt) $lastAt = $l['created_at'];
                    }
                }
            }
            return [['cnt' => $cnt, 'last_at' => $lastAt]];
        }

        if (stripos($norm, 'SELECT sempro_rejection_count, sempro_last_rejected_at FROM tugas_akhir WHERE id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) return [];
            return [[
                'sempro_rejection_count'  => (int)($ta['sempro_rejection_count'] ?? 0),
                'sempro_last_rejected_at' => $ta['sempro_last_rejected_at'] ?? null,
            ]];
        }

        if (stripos($norm, 'SELECT id, tugas_akhir_id, tahun_akademik_id, status, final_decision, needs_reschedule, result_snapshot, session_closed, updated_at, created_at FROM jadwal WHERE tugas_akhir_id IN (') !== false
            && stripos($norm, "type = 'sempro'") !== false
        ) {
            $taSet = array_flip(array_map('strval', $params));
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                $tid = (string)($j['tugas_akhir_id'] ?? '');
                if (($j['deleted_at'] ?? null) !== null || !isset($taSet[$tid]) || ($j['type'] ?? '') !== 'sempro') {
                    continue;
                }
                $fd = $j['final_decision'] ?? null;
                $nr = !empty($j['needs_reschedule']);
                $st = !empty($j['status']);
                if ($fd === 'tidak_lulus' || $nr || (!$st && $fd === null)) {
                    $rows[] = [
                        'id'                => $j['id'],
                        'tugas_akhir_id'    => $tid,
                        'tahun_akademik_id' => $j['tahun_akademik_id'] ?? null,
                        'status'            => $j['status'] ?? false,
                        'final_decision'    => $fd,
                        'needs_reschedule'  => $j['needs_reschedule'] ?? false,
                        'result_snapshot'   => $j['result_snapshot'] ?? null,
                        'session_closed'    => $j['session_closed'] ?? null,
                        'updated_at'        => $j['updated_at'] ?? null,
                        'created_at'        => $j['created_at'] ?? $now,
                    ];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['session_closed'] ?? $b['updated_at'] ?? $b['created_at']), (string)($a['session_closed'] ?? $a['updated_at'] ?? $a['created_at'])));
            return $rows;
        }

        if (stripos($norm, 'SELECT id, result_snapshot, session_closed, updated_at, created_at FROM jadwal') !== false
            && stripos($norm, "type = 'sempro'") !== false
            && stripos($norm, "final_decision = 'tidak_lulus'") !== false
        ) {
            $taId    = (string)($params[0] ?? '');
            $tahunId = (string)($params[1] ?? '');
            $curSt   = (string)($params[2] ?? '');
            $rows    = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['tugas_akhir_id'] ?? '') !== $taId || ($j['tahun_akademik_id'] ?? '') !== $tahunId || ($j['type'] ?? '') !== 'sempro') {
                    continue;
                }
                $fd = $j['final_decision'] ?? null;
                $nr = !empty($j['needs_reschedule']);
                $st = !empty($j['status']);
                $isRejected = ($fd === 'tidak_lulus') || $nr || (!$st && $fd === null && in_array($curSt, ['bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal'], true));
                if ($isRejected) {
                    $rows[] = [
                        'id'              => $j['id'],
                        'result_snapshot' => $j['result_snapshot'] ?? null,
                        'session_closed'  => $j['session_closed'] ?? null,
                        'updated_at'      => $j['updated_at'] ?? null,
                        'created_at'      => $j['created_at'] ?? $now,
                    ];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['session_closed'] ?? $b['updated_at'] ?? $b['created_at']), (string)($a['session_closed'] ?? $a['updated_at'] ?? $a['created_at'])));
            return $rows;
        }

        if (stripos($norm, "SELECT COUNT(*) AS cnt, MAX(created_at) AS last_at FROM jadwal WHERE tugas_akhir_id = ? AND tahun_akademik_id = ? AND type = 'sempro'") !== false) {
            $taId      = (string)($params[0] ?? '');
            $tahunId   = (string)($params[1] ?? '');
            $onlyFalse = stripos($norm, 'AND status = FALSE') !== false;
            $cnt = 0; $lastAt = null;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && $j['tugas_akhir_id'] === $taId && $j['tahun_akademik_id'] === $tahunId && $j['type'] === 'sempro') {
                    if ($onlyFalse && !empty($j['status'])) continue;
                    $cnt++;
                    if ($lastAt === null || $j['created_at'] > $lastAt) $lastAt = $j['created_at'];
                }
            }
            return [['cnt' => $cnt, 'last_at' => $lastAt]];
        }

        if (stripos($norm, "SELECT MAX(created_at) FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND aktivitas = 'Unggah draft proposal'") !== false) {
            $taId = (string)($params[0] ?? '');
            $maxAt = null;
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro' && $l['aktivitas'] === 'Unggah draft proposal') {
                    if ($maxAt === null || $l['created_at'] > $maxAt) $maxAt = $l['created_at'];
                }
            }
            return [[$maxAt]];
        }

        if (stripos($norm, "SELECT 1 FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro' AND aktivitas = 'Pendaftaran Seminar Proposal'") !== false) {
            $taId  = (string)($params[0] ?? '');
            $after = isset($params[1]) ? (string)$params[1] : null;
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro' && $l['aktivitas'] === 'Pendaftaran Seminar Proposal') {
                    if ($after === null || $l['created_at'] > $after) return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, "SELECT 1 FROM jadwal WHERE tugas_akhir_id = ? AND tahun_akademik_id = ? AND type = 'sempro' AND status = TRUE") !== false) {
            $taId    = (string)($params[0] ?? '');
            $tahunId = (string)($params[1] ?? '');
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && !empty($j['status']) && $j['tugas_akhir_id'] === $taId && $j['tahun_akademik_id'] === $tahunId && $j['type'] === 'sempro') {
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, "SELECT 1 FROM jadwal WHERE tugas_akhir_id = ? AND type = 'sempro'") !== false) {
            $taId       = (string)($params[0] ?? '');
            $onlyActive = stripos($norm, 'status = TRUE') !== false;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && $j['tugas_akhir_id'] === $taId && $j['type'] === 'sempro') {
                    if ($onlyActive && empty($j['status'])) continue;
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT aktivitas, status_lama, status_baru') !== false && stripos($norm, "FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'sempro'") !== false) {
            $taId  = (string)($params[0] ?? '');
            $after = isset($params[1]) ? (string)$params[1] : null;
            $rows  = [];
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro') {
                    if ($after !== null && $l['created_at'] <= $after) continue;
                    $rows[] = $l;
                }
            }
            $rows = array_reverse($rows);
            usort($rows, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
            return $rows;
        }

        if (stripos($norm, 'SELECT ta.id, ta.status, ta.draft_proposal FROM tugas_akhir ta') !== false) {
            $key   = (string)($params[0] ?? '');
            $byKel = stripos($norm, 'WHERE m.kelompok_id = ?') !== false;
            $rows  = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                if (!in_array($ta['status'], ['bimbingan_proposal', 'pengajuan_seminar'], true)) continue;
                if ($byKel) {
                    $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                    if (!$m || ($m['deleted_at'] ?? null) !== null || ($m['kelompok_id'] ?? null) !== $key) continue;
                } else {
                    if ($ta['mahasiswa_id'] !== $key) continue;
                }
                $rows[] = ['id' => $ta['id'], 'status' => $ta['status'], 'draft_proposal' => $ta['draft_proposal'] ?? null];
            }
            return $rows;
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET draft_proposal = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['draft_proposal'] = (string)$params[0];
                $this->tables['tugas_akhir'][$id]['updated_at']     = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'SELECT COUNT(*) FROM tugas_akhir WHERE draft_proposal = ? AND deleted_at IS NULL') !== false) {
            $key = (string)($params[0] ?? '');
            $cnt = 0;
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) === null && ($ta['draft_proposal'] ?? null) === $key) $cnt++;
            }
            return [[$cnt]];
        }

        if ((stripos($norm, 'SELECT id, tahun_akademik_id, status, draft_proposal') !== false
                || stripos($norm, 'SELECT id, status FROM tugas_akhir') !== false)
            && stripos($norm, 'WHERE id = ? AND deleted_at IS NULL AND status IN') !== false
        ) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            if ($ta && ($ta['deleted_at'] ?? null) === null) {
                $allowed = stripos($norm, "'seminar_proposal'") !== false
                    ? ['bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal']
                    : ['bimbingan_proposal', 'pengajuan_seminar'];
                if (in_array($ta['status'], $allowed, true)) {
                    return [$ta];
                }
            }
            return [];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'pengajuan_seminar'") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']                 = 'pengajuan_seminar';
                $this->tables['tugas_akhir'][$id]['sempro_approval_status'] = 'menunggu';
                $this->tables['tugas_akhir'][$id]['sempro_approval_note']   = null;
                $this->tables['tugas_akhir'][$id]['updated_at']             = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'seminar_proposal'") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']               = 'seminar_proposal';
                $this->tables['tugas_akhir'][$id]['sempro_registered_at'] = $now;
                $this->tables['tugas_akhir'][$id]['updated_at']           = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET sempro_approval_status = 'disetujui'") !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['sempro_approval_status'] = 'disetujui';
                $this->tables['tugas_akhir'][$id]['sempro_approval_note']   = $params[0] ?? null;
                $this->tables['tugas_akhir'][$id]['updated_at']             = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'bimbingan_proposal', sempro_approval_status = 'ditolak'") !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']                  = 'bimbingan_proposal';
                $this->tables['tugas_akhir'][$id]['sempro_approval_status']  = 'ditolak';
                $this->tables['tugas_akhir'][$id]['sempro_approval_note']    = $params[0] ?? null;
                $this->tables['tugas_akhir'][$id]['sempro_rejection_count']  = ((int)($this->tables['tugas_akhir'][$id]['sempro_rejection_count'] ?? 0)) + 1;
                $this->tables['tugas_akhir'][$id]['sempro_last_rejected_at'] = $now;
                $this->tables['tugas_akhir'][$id]['updated_at']              = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'bimbingan_proposal', updated_at = CURRENT_TIMESTAMP WHERE id = ?") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']     = 'bimbingan_proposal';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'bimbingan_proposal', draft_proposal = NULL") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']                 = 'bimbingan_proposal';
                $this->tables['tugas_akhir'][$id]['draft_proposal']         = null;
                $this->tables['tugas_akhir'][$id]['sempro_approval_status'] = 'belum_diajukan';
                $this->tables['tugas_akhir'][$id]['sempro_approval_note']   = null;
                $this->tables['tugas_akhir'][$id]['sempro_registered_at']   = null;
                $this->tables['tugas_akhir'][$id]['updated_at']             = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET status = ?, dosen_pembimbing_id = ?, draft_proposal = ?') !== false) {
            $id = (string)end($params);
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']              = (string)$params[0];
                $this->tables['tugas_akhir'][$id]['dosen_pembimbing_id'] = $params[1] !== null ? (string)$params[1] : null;
                $this->tables['tugas_akhir'][$id]['draft_proposal']      = $params[2] !== null ? (string)$params[2] : null;
                if (count($params) >= 8) {
                    $this->tables['tugas_akhir'][$id]['sempro_approval_status'] = (string)$params[5];
                    $this->tables['tugas_akhir'][$id]['sempro_approval_note']   = $params[6] ?? null;
                    if (($params[7] ?? '') === 'siap_dijadwalkan') {
                        $this->tables['tugas_akhir'][$id]['sempro_registered_at'] = $this->tables['tugas_akhir'][$id]['sempro_registered_at'] ?? $now;
                    } else {
                        $this->tables['tugas_akhir'][$id]['sempro_registered_at'] = null;
                    }
                }
                $this->tables['tugas_akhir'][$id]['updated_at']          = $now;
            }
            return [[1]];
        }

        // DosenPengajuanSemproModel: lockMentoredTugasAkhir, getRequestDetail, getListByDosen
        if ((stripos($norm, 'SELECT ta.id, ta.mahasiswa_id, ta.tahun_akademik_id, ta.status, ta.draft_proposal, ta.draft_proposal_updated_at') !== false
                || stripos($norm, 'SELECT ta.id, ta.mahasiswa_id, ta.tahun_akademik_id, ta.status, ta.draft_proposal, ta.updated_at') !== false)
            && stripos($norm, 'FROM tugas_akhir ta WHERE ta.id = ?') !== false
        ) {
            $taId    = (string)($params[0] ?? '');
            $dosenId = (string)($params[1] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if ($ta && ($ta['deleted_at'] ?? null) === null) {
                $mentored = (($ta['dosen_pembimbing_id'] ?? null) === $dosenId);
                if (!$mentored) {
                    foreach ($this->tables['pembimbing'] as $p) {
                        if (($p['deleted_at'] ?? null) === null && $p['mahasiswa_id'] === $ta['mahasiswa_id'] && $p['dosen_id'] === $dosenId) {
                            $mentored = true;
                            break;
                        }
                    }
                }
                if ($mentored) return [$ta];
            }
            return [];
        }

        if (stripos($norm, 'FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id') !== false && stripos($norm, 'submitted_at') !== false && stripos($norm, 'mahasiswa_sertifikat_raw') === false) {
            $isDetail = stripos($norm, 'WHERE ta.id = ? AND ta.deleted_at IS NULL') !== false;
            $taFilter = $isDetail ? (string)($params[0] ?? '') : null;
            $dosenId  = (string)($isDetail ? ($params[1] ?? '') : ($params[0] ?? ''));
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                if ($taFilter !== null && $ta['id'] !== $taFilter) continue;
                $mentored = (($ta['dosen_pembimbing_id'] ?? null) === $dosenId);
                if (!$mentored) {
                    foreach ($this->tables['pembimbing'] as $p) {
                        if (($p['deleted_at'] ?? null) === null && $p['mahasiswa_id'] === $ta['mahasiswa_id'] && $p['dosen_id'] === $dosenId) {
                            $mentored = true;
                            break;
                        }
                    }
                }
                if (!$mentored) continue;
                $m   = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                $td  = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                $subAt = null;
                foreach ($this->tables['log_tugas_akhir'] as $l) {
                    if ($l['tugas_akhir_id'] === $ta['id'] && $l['tipe'] === 'sempro' && $l['aktivitas'] === 'Pengajuan Mau Seminar Proposal') {
                        if ($subAt === null || $l['created_at'] > $subAt) $subAt = $l['created_at'];
                    }
                }
                $res[] = array_merge($ta, [
                    'status_ta'               => $ta['status'],
                    'nim'                     => $m['nim'] ?? '',
                    'nama'                    => $m['nama_lengkap'] ?? '',
                    'kelas'                   => $m['kelas'] ?? '',
                    'kelompok_id'             => $m['kelompok_id'] ?? null,
                    'tahun_akademik_tahun'    => $tak['tahun'],
                    'tahun_akademik_semester' => $tak['semester'],
                    'topik_judul'             => $td['judul'] ?? null,
                    'submitted_at'            => $subAt,
                ]);
            }
            return $res;
        }

        if (stripos($norm, 'SELECT m.id AS mahasiswa_id, m.nama_lengkap AS nama, m.nim, m.kelas, ta.id AS tugas_akhir_id, ta.status AS status_ta FROM mahasiswa m') !== false) {
            $kelId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if (($m['deleted_at'] ?? null) !== null || ($m['kelompok_id'] ?? null) !== $kelId) continue;
                $taRow = null;
                foreach ($this->tables['tugas_akhir'] as $ta) {
                    if (($ta['deleted_at'] ?? null) === null && $ta['mahasiswa_id'] === $m['id']) {
                        $taRow = $ta;
                        break;
                    }
                }
                $rows[] = [
                    'mahasiswa_id'   => $m['id'],
                    'nama'           => $m['nama_lengkap'],
                    'nim'            => $m['nim'],
                    'kelas'          => $m['kelas'] ?? '',
                    'tugas_akhir_id' => $taRow['id'] ?? null,
                    'status_ta'      => $taRow['status'] ?? null,
                ];
            }
            return $rows;
        }

        // AdminPendaftaranSemproModel: getAll & getById, options, lock, delete
        if (stripos($norm, 'SELECT ta.id, ta.mahasiswa_id, ta.status, ta.dosen_pembimbing_id, ta.draft_proposal, m.kelompok_id FROM tugas_akhir ta JOIN mahasiswa m') !== false) {
            $isGroup = stripos($norm, 'WHERE m.kelompok_id = ?') !== false;
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                if ($isGroup) {
                    if (($m['kelompok_id'] ?? null) === (string)($params[0] ?? '') && $ta['id'] !== (string)($params[1] ?? '')) {
                        $rows[] = array_merge($ta, ['kelompok_id' => $m['kelompok_id'] ?? null]);
                    }
                } elseif ($ta['id'] === (string)($params[0] ?? '')) {
                    return [array_merge($ta, ['kelompok_id' => $m['kelompok_id'] ?? null])];
                }
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT id, status, draft_proposal FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            return ($ta && ($ta['deleted_at'] ?? null) === null) ? [$ta] : [];
        }

        if (stripos($norm, 'SELECT ta.id, ta.judul, ta.status, m.nama_lengkap AS mahasiswa_nama') !== false && stripos($norm, 'FROM tugas_akhir ta') !== false) {
            $incId = isset($params[0]) ? (string)$params[0] : null;
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                if (!in_array($ta['status'], ['pengajuan_judul', 'bimbingan_proposal', 'pengajuan_seminar', 'seminar_proposal'], true) && $ta['id'] !== $incId) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];
                $d   = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $rows[] = [
                    'id'                      => $ta['id'],
                    'judul'                   => $ta['judul'],
                    'status'                  => $ta['status'],
                    'mahasiswa_nama'          => $m['nama_lengkap'],
                    'nim'                     => $m['nim'],
                    'kelompok_id'             => $m['kelompok_id'] ?? null,
                    'tahun_akademik_tahun'    => $tak['tahun'] ?? null,
                    'tahun_akademik_semester' => $tak['semester'] ?? null,
                    'dosen_nama'              => $d['nama_lengkap'] ?? null,
                    'gelar_depan'             => $d['gelar_depan'] ?? null,
                    'gelar_belakang'          => $d['gelar_belakang'] ?? null,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT id, nama_lengkap, gelar_depan, gelar_belakang, nidn FROM dosen WHERE deleted_at IS NULL') !== false) {
            return array_values(array_filter($this->tables['dosen'], fn($d) => ($d['deleted_at'] ?? null) === null));
        }

        if (stripos($norm, 'SELECT ta.*, ta.status AS status_ta, m.nim') !== false && stripos($norm, 'jadwal_aktif_id') !== false) {
            $filterId = stripos($norm, 'WHERE ta.id = ?') !== false ? (string)($params[0] ?? '') : null;
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                if ($filterId !== null && $ta['id'] !== $filterId) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $p   = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];
                $td  = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                $d   = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $jadwalAktifId = null;
                foreach ($this->tables['jadwal'] as $j) {
                    if (($j['deleted_at'] ?? null) === null && !empty($j['status']) && $j['tugas_akhir_id'] === $ta['id'] && $j['type'] === 'sempro') {
                        $jadwalAktifId = $j['id'];
                        break;
                    }
                }
                if ($filterId === null) {
                    $eligible = in_array($ta['status'], ['pengajuan_seminar', 'seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)
                        || !empty($ta['draft_proposal'])
                        || $jadwalAktifId !== null;
                    if (!$eligible) {
                        foreach ($this->tables['log_tugas_akhir'] as $l) {
                            if ($l['tugas_akhir_id'] === $ta['id'] && $l['tipe'] === 'sempro') {
                                $eligible = true;
                                break;
                            }
                        }
                    }
                    if (!$eligible) continue;
                }
                $res[] = array_merge($ta, [
                    'status_ta'               => $ta['status'],
                    'nim'                     => $m['nim'],
                    'nama'                    => $m['nama_lengkap'],
                    'kelas'                   => $m['kelas'] ?? '',
                    'kelompok_id'             => $m['kelompok_id'] ?? null,
                    'nama_prodi'              => $p['nama_prodi'] ?? '-',
                    'tahun_akademik_tahun'    => $tak['tahun'] ?? '',
                    'tahun_akademik_semester' => $tak['semester'] ?? '',
                    'topik_judul'             => $td['judul'] ?? null,
                    'dosen_nama'              => $d['nama_lengkap'] ?? null,
                    'gelar_depan'             => $d['gelar_depan'] ?? null,
                    'gelar_belakang'          => $d['gelar_belakang'] ?? null,
                    'dosen_nidn'              => $d['nidn'] ?? null,
                    'jadwal_aktif_id'         => $jadwalAktifId,
                ]);
            }
            return $res;
        }

        if (stripos($norm, 'SELECT kelompok_id, COUNT(*) AS total FROM mahasiswa WHERE kelompok_id IN (') !== false
            && stripos($norm, 'GROUP BY kelompok_id') !== false
        ) {
            $kelSet = array_flip(array_map('strval', $params));
            $counts = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                $kid = (string)($m['kelompok_id'] ?? '');
                if (($m['deleted_at'] ?? null) === null && $kid !== '' && isset($kelSet[$kid])) {
                    $counts[$kid] = ($counts[$kid] ?? 0) + 1;
                }
            }
            $rows = [];
            foreach ($counts as $kid => $total) {
                $rows[] = ['kelompok_id' => $kid, 'total' => $total];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT COUNT(*) FROM mahasiswa WHERE kelompok_id = ? AND id <> ?') !== false) {
            $kelId = (string)($params[0] ?? '');
            $mhsId = (string)($params[1] ?? '');
            $cnt = 0;
            foreach ($this->tables['mahasiswa'] as $m) {
                if (($m['deleted_at'] ?? null) === null && ($m['kelompok_id'] ?? null) === $kelId && $m['id'] !== $mhsId) $cnt++;
            }
            return [[$cnt]];
        }

        if (stripos($norm, 'SELECT j.*, l.gedung, l.ruangan, l.jenis_pelaksanaan, l.link FROM jadwal j LEFT JOIN lokasi l') !== false) {
            $j = $this->tables['jadwal'][(string)($params[0] ?? '')] ?? null;
            if (!$j) return [];
            $l = $this->tables['lokasi'][$j['lokasi_id']] ?? [];
            return [array_merge($j, [
                'gedung' => $l['gedung'] ?? null,
                'ruangan' => $l['ruangan'] ?? null,
                'jenis_pelaksanaan' => $l['jenis_pelaksanaan'] ?? null,
                'link' => $l['link'] ?? null,
            ])];
        }

        if (stripos($norm, "SELECT l.*, u.email AS actor_email FROM log_tugas_akhir l") !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if ($l['tugas_akhir_id'] === $taId && $l['tipe'] === 'sempro') {
                    $u = $this->tables['users'][$l['user_id']] ?? null;
                    $rows[] = array_merge($l, ['actor_email' => $u['email'] ?? null]);
                }
            }
            return $rows;
        }

        // === PENILAIAN SEMPRO (ADMIN & DOSEN & HASIL SEMPRO) ===
        if (stripos($norm, 'SELECT pg.id AS penguji_id, pg.dosen_id, pg.peran, pg.kategori') !== false && stripos($norm, 'FROM penguji pg') !== false) {
            $taId = (string)($params[0] ?? '');
            $kat = stripos($norm, "pg.kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === $kat) {
                    $d = $this->tables['dosen'][$pg['dosen_id']] ?? null;
                    if ($d && ($d['deleted_at'] ?? null) === null) {
                        $rows[] = [
                            'penguji_id'     => $pg['id'],
                            'dosen_id'       => $pg['dosen_id'],
                            'peran'          => $pg['peran'] ?? 'anggota',
                            'kategori'       => $pg['kategori'] ?? $kat,
                            'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                            'gelar_depan'    => $d['gelar_depan'] ?? null,
                            'gelar_belakang' => $d['gelar_belakang'] ?? null,
                            'created_at'     => $pg['created_at'] ?? $now,
                        ];
                    }
                }
            }
            usort($rows, static function (array $a, array $b): int {
                $ac = str_contains(strtolower((string)$a['peran']), 'ketua') ? 0 : 1;
                $bc = str_contains(strtolower((string)$b['peran']), 'ketua') ? 0 : 1;
                return $ac <=> $bc ?: strcmp((string)$a['created_at'], (string)$b['created_at']);
            });
            return $rows;
        }

        if ((stripos($norm, 'SELECT id FROM penguji WHERE tugas_akhir_id = ? AND dosen_id = ?') !== false
                || stripos($norm, 'SELECT id, peran FROM penguji WHERE tugas_akhir_id = ? AND dosen_id = ?') !== false)
            && stripos($norm, 'deleted_at IS NULL') !== false
        ) {
            $taId = (string)($params[0] ?? '');
            $dosenId = (string)($params[1] ?? '');
            $kat = stripos($norm, "kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null
                    && ($pg['tugas_akhir_id'] ?? '') === $taId
                    && ($pg['dosen_id'] ?? '') === $dosenId
                    && ($pg['kategori'] ?? '') === $kat
                ) {
                    return [['id' => $pg['id'], 'peran' => $pg['peran'] ?? 'anggota', 0 => $pg['id']]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT id, nama, tipe, tahun_akademik_id FROM rubrik WHERE tipe =') !== false) {
            $tipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $tahunId = stripos($norm, 'AND tahun_akademik_id = ?') !== false ? (string)($params[0] ?? '') : null;
            $rows = [];
            foreach ($this->tables['rubrik'] as $r) {
                if (($r['deleted_at'] ?? null) !== null || ($r['tipe'] ?? '') !== $tipe) continue;
                if ($tahunId !== null && ($r['tahun_akademik_id'] ?? '') !== $tahunId) continue;
                $rows[] = $r;
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if ((stripos($norm, 'SELECT id, nama, bobot, max_nilai FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false
                || stripos($norm, 'SELECT id, rubrik_id, nama, max_nilai, bobot FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false
                || stripos($norm, 'SELECT id, rubrik_id, nama, parameter_uji, min_nilai, max_nilai, bobot FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL') !== false)
        ) {
            $rubrikId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['komponen_penilaian'] as $kp) {
                if (($kp['deleted_at'] ?? null) === null && ($kp['rubrik_id'] ?? '') === $rubrikId) {
                    $rows[] = [
                        'id'            => $kp['id'],
                        'rubrik_id'     => $kp['rubrik_id'],
                        'nama'          => $kp['nama'],
                        'parameter_uji' => $kp['parameter_uji'] ?? null,
                        'min_nilai'     => $kp['min_nilai'] ?? 0,
                        'bobot'         => $kp['bobot'],
                        'max_nilai'     => $kp['max_nilai'],
                    ];
                }
            }
            return $rows;
        }

        if ((stripos($norm, 'SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelas, p.nama_prodi, ta.id AS tugas_akhir_id') !== false
                || stripos($norm, 'SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, p.nama_prodi, ta.id AS tugas_akhir_id') !== false)
            && stripos($norm, 'FROM mahasiswa m') !== false
        ) {
            $byKelompok = stripos($norm, 'AND m.kelompok_id = ?') !== false;
            $key = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                if ($byKelompok ? (($m['kelompok_id'] ?? null) !== $key) : ($ta['id'] !== $key)) continue;
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $rows[] = [
                    'mahasiswa_id'      => $m['id'],
                    'nama_lengkap'      => $m['nama_lengkap'],
                    'nim'               => $m['nim'],
                    'kelas'             => $m['kelas'] ?? '-',
                    'nama_prodi'        => $p['nama_prodi'] ?? '-',
                    'tugas_akhir_id'    => $ta['id'],
                    'status_ta'         => $ta['status'],
                    'tahun_akademik_id' => $ta['tahun_akademik_id'],
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$a['nama_lengkap'], (string)$b['nama_lengkap']));
            return $rows;
        }

        if ((stripos($norm, 'SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelas, m.kelompok_id, ta.id AS tugas_akhir_id, ta.judul') !== false
                || stripos($norm, 'SELECT m.id AS mahasiswa_id, m.nama_lengkap, m.nim, m.kelompok_id, ta.id AS tugas_akhir_id, ta.judul') !== false)
            && stripos($norm, 'WHERE m.id = ?') !== false
        ) {
            $mhsId = (string)($params[0] ?? '');
            $m = $this->tables['mahasiswa'][$mhsId] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) return [];
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) === null && $ta['mahasiswa_id'] === $mhsId) {
                    $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];
                    $rows[] = [
                        'mahasiswa_id'            => $m['id'],
                        'nama_lengkap'            => $m['nama_lengkap'],
                        'nim'                     => $m['nim'],
                        'kelas'                   => $m['kelas'] ?? '-',
                        'kelompok_id'             => $m['kelompok_id'] ?? null,
                        'tugas_akhir_id'          => $ta['id'],
                        'judul'                   => $ta['judul'],
                        'tahun_akademik_id'       => $ta['tahun_akademik_id'],
                        'status_ta'               => $ta['status'],
                        'tahun_akademik_tahun'    => $tak['tahun'] ?? null,
                        'tahun_akademik_semester' => $tak['semester'] ?? null,
                        'min_sempro'              => $tak['min_sempro'] ?? null,
                        'min_skripsi'             => $tak['min_skripsi'] ?? null,
                        'created_at'              => $ta['created_at'] ?? $now,
                    ];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT tugas_akhir_id, aktivitas, keterangan, created_at') !== false && stripos($norm, 'FROM log_tugas_akhir WHERE tugas_akhir_id IN (') !== false) {
            $tipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $cntParams = count($params);
            $taskIds = array_map('strval', array_slice($params, 0, max(0, $cntParams - 2)));
            $allowedAkt = $cntParams >= 2 ? [(string)$params[$cntParams - 2], (string)$params[$cntParams - 1]] : [];
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $lt) {
                if (($lt['tipe'] ?? '') !== $tipe) continue;
                if (!in_array((string)($lt['tugas_akhir_id'] ?? ''), $taskIds, true)) continue;
                if (!in_array((string)($lt['aktivitas'] ?? ''), $allowedAkt, true)) continue;
                $createdTs = strtotime((string)($lt['created_at'] ?? $now)) ?: time();
                $rows[] = [
                    'tugas_akhir_id' => $lt['tugas_akhir_id'],
                    'aktivitas'      => $lt['aktivitas'],
                    'keterangan'     => $lt['keterangan'] ?? '',
                    'created_at'     => $lt['created_at'] ?? $now,
                    'age_seconds'    => max(0, time() - $createdTs),
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return $rows;
        }

        if (stripos($norm, 'SELECT id, keterangan FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe =') !== false && stripos($norm, 'AND aktivitas IN (?, ?)') !== false) {
            $taId = (string)($params[0] ?? '');
            $tipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $allowedAkt = [(string)($params[1] ?? ''), (string)($params[2] ?? '')];
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $lt) {
                if (($lt['tugas_akhir_id'] ?? '') === $taId && ($lt['tipe'] ?? '') === $tipe && in_array((string)($lt['aktivitas'] ?? ''), $allowedAkt, true)) {
                    $rows[] = ['id' => $lt['id'], 'keterangan' => $lt['keterangan'] ?? '', 'created_at' => $lt['created_at'] ?? $now];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return $rows;
        }

        if (stripos($norm, 'SELECT keterangan') !== false && stripos($norm, 'FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe =') !== false && stripos($norm, 'AND aktivitas = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $akt = (string)($params[1] ?? '');
            $tipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $lt) {
                if (($lt['tugas_akhir_id'] ?? '') === $taId && ($lt['tipe'] ?? '') === $tipe && ($lt['aktivitas'] ?? '') === $akt) {
                    $createdTs = strtotime((string)($lt['created_at'] ?? $now)) ?: time();
                    $rows[] = [
                        'keterangan'  => $lt['keterangan'] ?? '',
                        'created_at'  => $lt['created_at'] ?? $now,
                        'age_seconds' => max(0, time() - $createdTs),
                    ];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 5);
        }

        if (stripos($norm, 'UPDATE log_tugas_akhir SET aktivitas = ?, status_baru = ?, keterangan = ? WHERE id = ?') !== false) {
            $id = (string)($params[3] ?? '');
            if (isset($this->tables['log_tugas_akhir'][$id])) {
                $this->tables['log_tugas_akhir'][$id]['aktivitas']   = (string)$params[0];
                $this->tables['log_tugas_akhir'][$id]['status_baru'] = (string)$params[1];
                $this->tables['log_tugas_akhir'][$id]['keterangan']  = (string)$params[2];
            }
            return [[1]];
        }

        if (stripos($norm, 'DELETE FROM log_tugas_akhir WHERE tipe =') !== false && stripos($norm, 'AND keterangan LIKE ?') !== false) {
            $tipe = stripos($norm, "tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $like = trim((string)($params[count($params) - 1] ?? ''), '%');
            $allowedAkt = array_map('strval', array_slice($params, 0, count($params) - 1));
            foreach ($this->tables['log_tugas_akhir'] as $lid => $lt) {
                if (($lt['tipe'] ?? '') === $tipe
                    && in_array((string)($lt['aktivitas'] ?? ''), $allowedAkt, true)
                    && ($like === '' || str_contains((string)($lt['keterangan'] ?? ''), $like))
                ) {
                    unset($this->tables['log_tugas_akhir'][$lid]);
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'SELECT 1 FROM nilai_sempro ns JOIN penguji pg') !== false) {
            $taId = (string)($params[0] ?? '');
            $since = isset($params[1]) ? (string)$params[1] : null;
            foreach ($this->tables['nilai_sempro'] as $ns) {
                if (($ns['deleted_at'] ?? null) !== null) continue;
                $pg = $this->tables['penguji'][$ns['penguji_id']] ?? null;
                if (!$pg || ($pg['deleted_at'] ?? null) !== null || ($pg['tugas_akhir_id'] ?? '') !== $taId || ($pg['kategori'] ?? '') !== 'sempro') continue;
                if ($since !== null && (string)($ns['updated_at'] ?? $ns['created_at'] ?? '') < $since) continue;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'FROM nilai_sempro WHERE penguji_id = ? AND komponen_penilaian_id = ? AND deleted_at IS NULL') !== false) {
            $pgId = (string)($params[0] ?? '');
            $compId = (string)($params[1] ?? '');
            $rows = [];
            foreach ($this->tables['nilai_sempro'] as $ns) {
                if (($ns['deleted_at'] ?? null) === null && $ns['penguji_id'] === $pgId && $ns['komponen_penilaian_id'] === $compId) {
                    $rows[] = $ns;
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if ((stripos($norm, 'FROM nilai_sempro WHERE penguji_id = ? AND deleted_at IS NULL') !== false
                || stripos($norm, 'SELECT id, komponen_penilaian_id, komponen_nilai_sempro') !== false)
            && stripos($norm, 'FROM nilai_sempro') !== false
        ) {
            $pgId = (string)($params[0] ?? '');
            $since = isset($params[1]) ? (string)$params[1] : null;
            $rows = [];
            foreach ($this->tables['nilai_sempro'] as $ns) {
                if (($ns['deleted_at'] ?? null) !== null || $ns['penguji_id'] !== $pgId) continue;
                $tsStr = (string)($ns['updated_at'] ?? $ns['created_at'] ?? $now);
                if ($since !== null && $tsStr < $since) continue;
                $age = max(0, time() - (strtotime($tsStr) ?: time()));
                $rows[] = array_merge($ns, [
                    'komponen_nilai_sempro' => $ns['komponen_nilai_sempro'] ?? null,
                    'komponen_json'         => $ns['komponen_nilai_sempro'] ?? null,
                    'skor_rata'             => $ns['skor_rata'] ?? 0,
                    'age_seconds'           => $age,
                ]);
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['updated_at'] ?? $b['created_at']), (string)($a['updated_at'] ?? $a['created_at'])));
            return $rows;
        }

        if (stripos($norm, 'INSERT INTO nilai_sempro') !== false) {
            $id = (string)$params[0];
            if (stripos($norm, 'komponen_nilai_sempro') !== false && count($params) >= 7) {
                $this->tables['nilai_sempro'][$id] = [
                    'id'                    => $id,
                    'penguji_id'            => (string)$params[1],
                    'komponen_penilaian_id' => (string)$params[2],
                    'catatan'               => $params[3],
                    'komponen_nilai_sempro' => (string)$params[4],
                    'skor'                  => (float)$params[5],
                    'skor_rata'             => (float)$params[6],
                    'created_at'            => $now,
                    'updated_at'            => $now,
                    'deleted_at'            => null,
                ];
            } else {
                $this->tables['nilai_sempro'][$id] = [
                    'id'                    => $id,
                    'penguji_id'            => (string)$params[1],
                    'komponen_penilaian_id' => (string)$params[2],
                    'catatan'               => $params[3],
                    'komponen_nilai_sempro' => null,
                    'skor'                  => (float)$params[4],
                    'skor_rata'             => isset($params[5]) ? (float)$params[5] : (float)$params[4],
                    'created_at'            => $now,
                    'updated_at'            => $now,
                    'deleted_at'            => null,
                ];
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE nilai_sempro SET komponen_penilaian_id = ?, komponen_nilai_sempro = ?, skor = ?, skor_rata = ?, catatan = ?') !== false) {
            $id = (string)($params[5] ?? '');
            if (isset($this->tables['nilai_sempro'][$id])) {
                $this->tables['nilai_sempro'][$id]['komponen_penilaian_id'] = (string)$params[0];
                $this->tables['nilai_sempro'][$id]['komponen_nilai_sempro'] = (string)$params[1];
                $this->tables['nilai_sempro'][$id]['skor']                  = (float)$params[2];
                $this->tables['nilai_sempro'][$id]['skor_rata']             = (float)$params[3];
                $this->tables['nilai_sempro'][$id]['catatan']               = $params[4];
                $this->tables['nilai_sempro'][$id]['updated_at']            = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE nilai_sempro SET skor = ?, skor_rata = ?, catatan = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[3] ?? '');
            if (isset($this->tables['nilai_sempro'][$id])) {
                $this->tables['nilai_sempro'][$id]['skor']       = (float)$params[0];
                $this->tables['nilai_sempro'][$id]['skor_rata']  = (float)$params[1];
                $this->tables['nilai_sempro'][$id]['catatan']    = $params[2];
                $this->tables['nilai_sempro'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE nilai_sempro SET skor = ?, catatan = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[2] ?? '');
            if (isset($this->tables['nilai_sempro'][$id])) {
                $this->tables['nilai_sempro'][$id]['skor']       = (float)$params[0];
                $this->tables['nilai_sempro'][$id]['catatan']    = $params[1];
                $this->tables['nilai_sempro'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE nilai_sempro SET deleted_at = CURRENT_TIMESTAMP') !== false) {
            if (stripos($norm, 'WHERE id IN (') !== false) {
                $ids = array_map('strval', $params);
                foreach ($this->tables['nilai_sempro'] as $nid => $ns) {
                    if (($ns['deleted_at'] ?? null) === null && in_array((string)$nid, $ids, true)) {
                        $this->tables['nilai_sempro'][$nid]['deleted_at'] = $now;
                        $this->tables['nilai_sempro'][$nid]['updated_at'] = $now;
                    }
                }
                return [[1]];
            }
            if (stripos($norm, 'penguji_id IN ( SELECT id FROM penguji WHERE tugas_akhir_id = ?') !== false) {
                $taId = (string)($params[0] ?? '');
                $deleted = [];
                foreach ($this->tables['nilai_sempro'] as $nid => $ns) {
                    if (($ns['deleted_at'] ?? null) !== null) continue;
                    $pg = $this->tables['penguji'][$ns['penguji_id'] ?? ''] ?? null;
                    if ($pg && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === 'sempro') {
                        $this->tables['nilai_sempro'][$nid]['deleted_at'] = $now;
                        $this->tables['nilai_sempro'][$nid]['updated_at'] = $now;
                        $deleted[] = [1];
                    }
                }
                return $deleted;
            }
            $pgId = (string)($params[0] ?? '');
            $compId = (stripos($norm, 'AND komponen_penilaian_id = ?') !== false && isset($params[1])) ? (string)$params[1] : null;
            foreach ($this->tables['nilai_sempro'] as $nid => $ns) {
                if (($ns['deleted_at'] ?? null) === null && $ns['penguji_id'] === $pgId) {
                    if ($compId !== null && $ns['komponen_penilaian_id'] !== $compId) continue;
                    $this->tables['nilai_sempro'][$nid]['deleted_at'] = $now;
                    $this->tables['nilai_sempro'][$nid]['updated_at'] = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'SELECT id, status, tahun_akademik_id, COALESCE(sempro_rejection_count, 0)') !== false
            || stripos($norm, 'SELECT id, status, tahun_akademik_id FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE') !== false
        ) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            if ($ta && ($ta['deleted_at'] ?? null) === null) {
                return [array_merge($ta, ['sempro_rejection_count' => (int)($ta['sempro_rejection_count'] ?? 0)])];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET status = ?, sempro_approval_status = CASE') !== false) {
            $newSt = (string)($params[0] ?? '');
            $id = (string)end($params);
            if (isset($this->tables['tugas_akhir'][$id]) && ($this->tables['tugas_akhir'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['tugas_akhir'][$id]['status'] = $newSt;
                $this->tables['tugas_akhir'][$id]['sempro_approval_status'] = $newSt === 'bimbingan_proposal' ? 'belum_diajukan' : 'disetujui';
                if ($newSt === 'bimbingan_proposal') {
                    $this->tables['tugas_akhir'][$id]['sempro_approval_note']    = null;
                    $this->tables['tugas_akhir'][$id]['sempro_registered_at']    = null;
                    $this->tables['tugas_akhir'][$id]['sempro_last_rejected_at'] = $now;
                }
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'seminar_proposal', updated_at = CURRENT_TIMESTAMP WHERE id = ?") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id]) && ($this->tables['tugas_akhir'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['tugas_akhir'][$id]['status']     = 'seminar_proposal';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$id]) && ($this->tables['tugas_akhir'][$id]['deleted_at'] ?? null) === null) {
                $this->tables['tugas_akhir'][$id]['status']     = (string)$params[0];
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET session_started = COALESCE(session_started, CURRENT_TIMESTAMP)') !== false
            && stripos($norm, 'session_closed') === false
        ) {
            foreach (array_map('strval', $params) as $jId) {
                if (isset($this->tables['jadwal'][$jId])) {
                    $this->tables['jadwal'][$jId]['session_started'] = $this->tables['jadwal'][$jId]['session_started'] ?? $now;
                    $this->tables['jadwal'][$jId]['updated_at']      = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET status = FALSE, session_started = COALESCE(session_started, CURRENT_TIMESTAMP), session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP), final_decision = ?') !== false) {
            $finalDecision = (string)($params[0] ?? '');
            $totalScore    = (float)($params[1] ?? 0);
            $snapshot      = (string)($params[2] ?? '');
            $needsResched  = in_array($params[3] ?? false, [true, 1, '1', 'true', 'TRUE'], true);
            $taId          = (string)($params[4] ?? '');
            $jIds          = array_map('strval', array_slice($params, 5));
            foreach ($jIds as $jId) {
                if (isset($this->tables['jadwal'][$jId]) && ($this->tables['jadwal'][$jId]['tugas_akhir_id'] ?? '') === $taId) {
                    $this->tables['jadwal'][$jId]['status']           = false;
                    $this->tables['jadwal'][$jId]['session_started']  = $this->tables['jadwal'][$jId]['session_started'] ?? $now;
                    $this->tables['jadwal'][$jId]['session_closed']   = $this->tables['jadwal'][$jId]['session_closed'] ?? $now;
                    $this->tables['jadwal'][$jId]['final_decision']   = $finalDecision;
                    $this->tables['jadwal'][$jId]['total_score']      = $totalScore;
                    $this->tables['jadwal'][$jId]['result_snapshot']  = $snapshot;
                    $this->tables['jadwal'][$jId]['needs_reschedule'] = $needsResched;
                    $this->tables['jadwal'][$jId]['updated_at']       = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET status = FALSE, session_started = COALESCE(session_started, CURRENT_TIMESTAMP), session_closed = COALESCE(session_closed, CURRENT_TIMESTAMP)') !== false) {
            foreach (array_map('strval', $params) as $jId) {
                if (isset($this->tables['jadwal'][$jId])) {
                    $this->tables['jadwal'][$jId]['status']          = false;
                    $this->tables['jadwal'][$jId]['session_started'] = $this->tables['jadwal'][$jId]['session_started'] ?? $now;
                    $this->tables['jadwal'][$jId]['session_closed']  = $this->tables['jadwal'][$jId]['session_closed'] ?? $now;
                    $this->tables['jadwal'][$jId]['updated_at']      = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET draft_sent_at = CURRENT_TIMESTAMP, draft_decision = ?') !== false) {
            $draftDecision = (string)($params[0] ?? '');
            $totalScore    = (float)($params[1] ?? 0);
            $snapshot      = (string)($params[2] ?? '');
            $taId          = (string)($params[3] ?? '');
            $jIds          = array_map('strval', array_slice($params, 4));
            $clearConfirm  = stripos($norm, 'student_confirmation_action = NULL') !== false;
            foreach ($jIds as $jId) {
                if (isset($this->tables['jadwal'][$jId]) && ($this->tables['jadwal'][$jId]['tugas_akhir_id'] ?? '') === $taId) {
                    $this->tables['jadwal'][$jId]['draft_sent_at']   = $now;
                    $this->tables['jadwal'][$jId]['draft_decision']  = $draftDecision;
                    $this->tables['jadwal'][$jId]['total_score']     = $totalScore;
                    $this->tables['jadwal'][$jId]['result_snapshot'] = $snapshot;
                    if ($clearConfirm) {
                        $this->tables['jadwal'][$jId]['student_confirmation_action'] = null;
                        $this->tables['jadwal'][$jId]['student_confirmed_at']        = null;
                    }
                    $this->tables['jadwal'][$jId]['updated_at'] = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET student_confirmation_action =') !== false) {
            if (stripos($norm, 'student_confirmation_action = ?') !== false) {
                $action = (string)($params[0] ?? '');
                $jId    = (string)($params[1] ?? '');
                if (isset($this->tables['jadwal'][$jId])) {
                    $this->tables['jadwal'][$jId]['student_confirmation_action'] = $action;
                    $this->tables['jadwal'][$jId]['student_confirmed_at']        = $now;
                    $this->tables['jadwal'][$jId]['updated_at']                  = $now;
                }
            } else {
                $jId = (string)($params[0] ?? '');
                if (isset($this->tables['jadwal'][$jId])) {
                    $this->tables['jadwal'][$jId]['student_confirmation_action'] = 'terima';
                    $this->tables['jadwal'][$jId]['student_confirmed_at']        = $now;
                    $this->tables['jadwal'][$jId]['updated_at']                  = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET status = FALSE, student_confirmation_action =') !== false) {
            $jId = (string)($params[0] ?? '');
            if (isset($this->tables['jadwal'][$jId])) {
                $this->tables['jadwal'][$jId]['status']                      = false;
                $this->tables['jadwal'][$jId]['student_confirmation_action'] = 'tolak';
                $this->tables['jadwal'][$jId]['student_confirmed_at']        = $now;
                $this->tables['jadwal'][$jId]['final_decision']              = 'tidak_lulus';
                $this->tables['jadwal'][$jId]['needs_reschedule']            = true;
                $this->tables['jadwal'][$jId]['updated_at']                  = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET status = TRUE') !== false && stripos($norm, 'session_closed = NULL') !== false) {
            $clearStart = stripos($norm, 'session_started = NULL') !== false;
            foreach (array_map('strval', $params) as $jId) {
                if (isset($this->tables['jadwal'][$jId])) {
                    $this->tables['jadwal'][$jId]['status']                      = true;
                    if ($clearStart) {
                        $this->tables['jadwal'][$jId]['session_started'] = null;
                    }
                    $this->tables['jadwal'][$jId]['session_closed']              = null;
                    $this->tables['jadwal'][$jId]['final_decision']              = null;
                    $this->tables['jadwal'][$jId]['total_score']                 = null;
                    $this->tables['jadwal'][$jId]['result_snapshot']             = null;
                    $this->tables['jadwal'][$jId]['needs_reschedule']            = false;
                    $this->tables['jadwal'][$jId]['draft_sent_at']               = null;
                    $this->tables['jadwal'][$jId]['draft_decision']              = null;
                    $this->tables['jadwal'][$jId]['student_confirmation_action'] = null;
                    $this->tables['jadwal'][$jId]['student_confirmed_at']        = null;
                    $this->tables['jadwal'][$jId]['updated_at']                  = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['jadwal'][$id])) {
                $this->tables['jadwal'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET status = FALSE, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['jadwal'][$id])) {
                $this->tables['jadwal'][$id]['status']     = false;
                $this->tables['jadwal'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET result_snapshot = CASE WHEN result_snapshot IS NOT NULL') !== false) {
            $payload = (string)($params[1] ?? $params[0] ?? '');
            $taId    = (string)($params[2] ?? '');
            $jIds    = array_map('strval', array_slice($params, 3));
            foreach ($jIds as $jId) {
                if (isset($this->tables['jadwal'][$jId]) && ($this->tables['jadwal'][$jId]['tugas_akhir_id'] ?? '') === $taId) {
                    $existing = !empty($this->tables['jadwal'][$jId]['result_snapshot'])
                        ? json_decode((string)$this->tables['jadwal'][$jId]['result_snapshot'], true)
                        : null;
                    if (is_array($existing) && !empty($this->tables['jadwal'][$jId]['session_closed'])) {
                        $existing['draft_note'] = json_decode((string)($params[0] ?? '{}'), true);
                        $this->tables['jadwal'][$jId]['result_snapshot'] = json_encode($existing, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    } else {
                        $this->tables['jadwal'][$jId]['result_snapshot'] = $payload;
                    }
                    $this->tables['jadwal'][$jId]['updated_at'] = $now;
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE jadwal SET status = TRUE, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false
            || stripos($norm, 'UPDATE jadwal SET status = TRUE, updated_at = CURRENT_TIMESTAMP WHERE id IN (') !== false
        ) {
            foreach (array_map('strval', $params) as $id) {
                if (isset($this->tables['jadwal'][$id])) {
                    $this->tables['jadwal'][$id]['status']     = true;
                    $this->tables['jadwal'][$id]['updated_at'] = $now;
                }
            }
            return [[1]];
        }

        // === REVISI SEMPRO (MAHASISWA, DOSEN, ADMIN) ===
        if (stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.status AS status_ta, ta.judul, ta.draft_proposal, ta.dosen_pembimbing_id') !== false && stripos($norm, 'WHERE ta.mahasiswa_id = ?') !== false) {
            $mhsId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null || $ta['mahasiswa_id'] !== $mhsId) continue;
                $m = $this->tables['mahasiswa'][$mhsId] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];
                $rows[] = [
                    'tugas_akhir_id'            => $ta['id'],
                    'status_ta'                 => $ta['status'],
                    'judul'                     => $ta['judul'],
                    'draft_proposal'            => $ta['draft_proposal'] ?? null,
                    'dosen_pembimbing_id'       => $ta['dosen_pembimbing_id'] ?? null,
                    'tahun_akademik_id'         => $ta['tahun_akademik_id'],
                    'mahasiswa_id'              => $m['id'],
                    'nim'                       => $m['nim'],
                    'nama_mahasiswa'            => $m['nama_lengkap'],
                    'kelas'                     => $m['kelas'] ?? '-',
                    'nama_prodi'                => $p['nama_prodi'] ?? '-',
                    'pembimbing_id'             => $d['id'] ?? null,
                    'pembimbing_nama'           => $d['nama_lengkap'] ?? null,
                    'pembimbing_gelar_depan'    => $d['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $d['gelar_belakang'] ?? null,
                    'tahun_akademik_tahun'      => $tak['tahun'] ?? null,
                    'tahun_akademik_semester'   => $tak['semester'] ?? null,
                    'created_at'                => $ta['created_at'] ?? $now,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'FROM log_tugas_akhir l WHERE l.tugas_akhir_id = ?') !== false && stripos($norm, 'catatan_revisi') !== false) {
            $taId = (string)($params[0] ?? '');
            $tipe = stripos($norm, "l.tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $lt) {
                if (($lt['tugas_akhir_id'] ?? '') !== $taId || ($lt['tipe'] ?? '') !== $tipe) continue;
                $akt = (string)($lt['aktivitas'] ?? '');
                $ket = (string)($lt['keterangan'] ?? '');
                if (stripos($akt, 'Hasil Seminar Proposal') !== false || stripos($akt, 'Hasil Sidang Skripsi') !== false || stripos($ket, 'catatan_revisi') !== false) {
                    $rows[] = ['keterangan' => $ket, 'created_at' => $lt['created_at'] ?? $now, 'aktivitas' => $akt];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT d.nama_lengkap, d.gelar_depan, d.gelar_belakang, pg.peran FROM penguji pg') !== false) {
            $taId = (string)($params[0] ?? '');
            $kat = stripos($norm, "pg.kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === $kat) {
                    $d = $this->tables['dosen'][$pg['dosen_id']] ?? null;
                    if ($d && ($d['deleted_at'] ?? null) === null) {
                        $rows[] = [
                            'nama_lengkap'   => $d['nama_lengkap'],
                            'gelar_depan'    => $d['gelar_depan'] ?? null,
                            'gelar_belakang' => $d['gelar_belakang'] ?? null,
                            'peran'          => $pg['peran'] ?? 'anggota',
                            'created_at'     => $pg['created_at'] ?? $now,
                        ];
                    }
                }
            }
            usort($rows, static function (array $a, array $b): int {
                $ac = str_contains(strtolower((string)$a['peran']), 'ketua') ? 0 : 1;
                $bc = str_contains(strtolower((string)$b['peran']), 'ketua') ? 0 : 1;
                return $ac <=> $bc ?: strcmp((string)$a['created_at'], (string)$b['created_at']);
            });
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT id, judul, status FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL') !== false) {
            $mhsId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) === null && ($ta['mahasiswa_id'] ?? '') === $mhsId) {
                    $rows[] = $ta;
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            return ($ta && ($ta['deleted_at'] ?? null) === null) ? [['status' => $ta['status'], 0 => $ta['status']]] : [];
        }

        if (stripos($norm, 'SELECT j.result_snapshot AS keterangan') !== false && stripos($norm, 'FROM jadwal j') !== false) {
            $taId = (string)($params[0] ?? '');
            $reqType = stripos($norm, "j.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['tugas_akhir_id'] ?? '') !== $taId || ($j['type'] ?? '') !== $reqType) continue;
                if (empty($j['result_snapshot'])) continue;
                $rows[] = [
                    'keterangan' => $j['result_snapshot'],
                    'created_at' => $j['session_closed'] ?? $j['draft_sent_at'] ?? $j['updated_at'] ?? $j['created_at'] ?? $now,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT r.*, d.nama_lengkap AS pembimbing_nama') !== false && stripos($norm, 'FROM revisi_sempro r') !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['revisi_sempro'] as $r) {
                if ($r['tugas_akhir_id'] !== $taId) continue;
                $d = $this->tables['dosen'][$r['dosen_id']] ?? null;
                if (!$d || ($d['deleted_at'] ?? null) !== null) continue;
                $rows[] = array_merge($r, [
                    'pembimbing_nama'           => $d['nama_lengkap'],
                    'pembimbing_gelar_depan'    => $d['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $d['gelar_belakang'] ?? null,
                ]);
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT id, file_path, status, catatan_dosen FROM revisi_sempro WHERE tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['revisi_sempro'] as $r) {
                if ($r['tugas_akhir_id'] === $taId) $rows[] = $r;
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT r.id, r.tugas_akhir_id, r.status, ta.status AS status_ta FROM revisi_sempro r') !== false) {
            $revId = (string)($params[0] ?? '');
            $dosenId = (string)($params[1] ?? '');
            $r = $this->tables['revisi_sempro'][$revId] ?? null;
            if ($r && $r['dosen_id'] === $dosenId) {
                $ta = $this->tables['tugas_akhir'][$r['tugas_akhir_id']] ?? null;
                if ($ta) {
                    return [[
                        'id'             => $r['id'],
                        'tugas_akhir_id' => $r['tugas_akhir_id'],
                        'status'         => $r['status'],
                        'status_ta'      => $ta['status'],
                    ]];
                }
            }
            return [];
        }

        if (stripos($norm, 'FROM revisi_sempro r JOIN tugas_akhir ta') !== false) {
            $isAdminGetById = stripos($norm, 'WHERE r.id = ?') !== false && stripos($norm, 'AND r.dosen_id = ?') === false;
            $isDosenDetail  = stripos($norm, 'WHERE r.id = ? AND r.dosen_id = ?') !== false;
            $isDosenList    = stripos($norm, 'WHERE r.dosen_id = ?') !== false;
            $rows = [];
            foreach ($this->tables['revisi_sempro'] as $r) {
                if ($isAdminGetById && $r['id'] !== (string)($params[0] ?? '')) continue;
                if ($isDosenDetail && ($r['id'] !== (string)($params[0] ?? '') || $r['dosen_id'] !== (string)($params[1] ?? ''))) continue;
                if ($isDosenList && $r['dosen_id'] !== (string)($params[0] ?? '')) continue;

                $ta = $this->tables['tugas_akhir'][$r['tugas_akhir_id']] ?? null;
                if (!$ta || ($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $d = $this->tables['dosen'][$r['dosen_id']] ?? null;
                if (!$isDosenList && !$isDosenDetail && (!$d || ($d['deleted_at'] ?? null) !== null)) continue;
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];

                if (stripos($norm, 'AND r.status = TRUE') !== false && empty($r['status'])) continue;
                if (stripos($norm, 'AND r.status = FALSE AND r.catatan_dosen IS NOT NULL') !== false && (!empty($r['status']) || empty($r['catatan_dosen']))) continue;
                if (stripos($norm, 'AND r.status = FALSE AND r.catatan_dosen IS NULL') !== false && (!empty($r['status']) || !empty($r['catatan_dosen']))) continue;
                if (stripos($norm, 'AND r.status = FALSE') !== false && stripos($norm, 'catatan_dosen') === false && !empty($r['status'])) continue;

                $pIdx = $isDosenList ? 1 : 0;
                if (stripos($norm, 'm.nama_lengkap ILIKE ?') !== false) {
                    $kw = trim((string)($params[$pIdx] ?? ''), '%');
                    $pIdx += (stripos($norm, 'd.nama_lengkap ILIKE ?') !== false) ? 4 : 3;
                    $hay = ($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($ta['judul'] ?? '') . ' ' . ($d['nama_lengkap'] ?? '');
                    if ($kw !== '' && stripos($hay, $kw) === false) continue;
                }
                if (stripos($norm, 'AND m.prodi_id = ?') !== false) {
                    $prodiFilter = (string)($params[$pIdx] ?? '');
                    if (($m['prodi_id'] ?? '') !== $prodiFilter) continue;
                }

                $rows[] = array_merge($r, [
                    'revisi_id'               => $r['id'],
                    'revisi_status'           => $r['status'],
                    'catatan_mahasiswa'       => $r['catatan'],
                    'tanggal_pengajuan'       => $r['created_at'],
                    'judul_proposal'          => $ta['judul'],
                    'status_ta'               => $ta['status'],
                    'mahasiswa_id'            => $m['id'],
                    'nama_mahasiswa'          => $m['nama_lengkap'],
                    'nim'                     => $m['nim'],
                    'kelas'                   => $m['kelas'] ?? '-',
                    'nama_prodi'              => $p['nama_prodi'] ?? '-',
                    'nama_dosen'              => $d['nama_lengkap'] ?? '-',
                    'gelar_depan'             => $d['gelar_depan'] ?? null,
                    'gelar_belakang'          => $d['gelar_belakang'] ?? null,
                    'tahun_akademik_tahun'    => $tak['tahun'] ?? null,
                    'tahun_akademik_semester' => $tak['semester'] ?? null,
                ]);
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return ($isAdminGetById || $isDosenDetail) ? array_slice($rows, 0, 1) : $rows;
        }

        if (stripos($norm, "AND ta.status IN ('revisi_proposal', 'bimbingan_skripsi')") !== false) {
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                if (!in_array($ta['status'], ['revisi_proposal', 'bimbingan_skripsi'], true)) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $rows[] = [
                    'id'                  => $ta['id'],
                    'judul'               => $ta['judul'],
                    'status'              => $ta['status'],
                    'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
                    'nama_mahasiswa'      => $m['nama_lengkap'],
                    'nim'                 => $m['nim'],
                    'nama_dosen'          => $d['nama_lengkap'] ?? null,
                    'gelar_depan'         => $d['gelar_depan'] ?? null,
                    'gelar_belakang'      => $d['gelar_belakang'] ?? null,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'INSERT INTO revisi_sempro') !== false) {
            $id = (string)$params[0];
            if (count($params) === 5) {
                // MahasiswaRevisiSemproModel::ajukanRevisi (5 placeholders)
                $this->tables['revisi_sempro'][$id] = [
                    'id'             => $id,
                    'dosen_id'       => (string)$params[1],
                    'tugas_akhir_id' => (string)$params[2],
                    'status'         => false,
                    'catatan'        => $params[3],
                    'catatan_dosen'  => null,
                    'deadline'       => date('Y-m-d H:i:s', strtotime('+14 days')),
                    'file_path'      => (string)$params[4],
                    'created_at'     => $now,
                ];
            } elseif (count($params) === 7) {
                // AdminRevisiSemproModel::create (7 placeholders, no deadline)
                $st = in_array($params[3], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_sempro'][$id] = [
                    'id'             => $id,
                    'dosen_id'       => (string)$params[1],
                    'tugas_akhir_id' => (string)$params[2],
                    'status'         => $st,
                    'catatan'        => $params[4],
                    'catatan_dosen'  => $params[5],
                    'deadline'       => date('Y-m-d H:i:s', strtotime('+14 days')),
                    'file_path'      => (string)$params[6],
                    'created_at'     => $now,
                ];
            } else {
                // AdminRevisiSemproModel::create (8 placeholders)
                $st = in_array($params[3], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_sempro'][$id] = [
                    'id'             => $id,
                    'dosen_id'       => (string)$params[1],
                    'tugas_akhir_id' => (string)$params[2],
                    'status'         => $st,
                    'catatan'        => $params[4],
                    'catatan_dosen'  => $params[5],
                    'deadline'       => (string)$params[6],
                    'file_path'      => (string)$params[7],
                    'created_at'     => $now,
                ];
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_sempro SET file_path = ?, catatan = ?, catatan_dosen = NULL, status = FALSE') !== false) {
            $id = (string)($params[2] ?? '');
            if (isset($this->tables['revisi_sempro'][$id])) {
                $this->tables['revisi_sempro'][$id]['file_path']     = (string)$params[0];
                $this->tables['revisi_sempro'][$id]['catatan']       = (string)$params[1];
                $this->tables['revisi_sempro'][$id]['catatan_dosen'] = null;
                $this->tables['revisi_sempro'][$id]['status']        = false;
                $this->tables['revisi_sempro'][$id]['created_at']    = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_sempro SET status = TRUE, catatan_dosen = ? WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['revisi_sempro'][$id])) {
                $this->tables['revisi_sempro'][$id]['status']        = true;
                $this->tables['revisi_sempro'][$id]['catatan_dosen'] = (string)$params[0];
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_sempro SET status = FALSE, catatan_dosen = ? WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['revisi_sempro'][$id])) {
                $this->tables['revisi_sempro'][$id]['status']        = false;
                $this->tables['revisi_sempro'][$id]['catatan_dosen'] = (string)$params[0];
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_sempro SET status = ?, catatan = ?, catatan_dosen = ?, file_path = ? WHERE id = ?') !== false) {
            $id = (string)($params[4] ?? '');
            if (isset($this->tables['revisi_sempro'][$id])) {
                $this->tables['revisi_sempro'][$id]['status']        = in_array($params[0], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_sempro'][$id]['catatan']       = $params[1];
                $this->tables['revisi_sempro'][$id]['catatan_dosen'] = $params[2];
                $this->tables['revisi_sempro'][$id]['file_path']     = (string)$params[3];
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_sempro SET status = ?, catatan = ?, catatan_dosen = ?, deadline = ?, file_path = ? WHERE id = ?') !== false) {
            $id = (string)($params[5] ?? '');
            if (isset($this->tables['revisi_sempro'][$id])) {
                $this->tables['revisi_sempro'][$id]['status']        = in_array($params[0], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_sempro'][$id]['catatan']       = $params[1];
                $this->tables['revisi_sempro'][$id]['catatan_dosen'] = $params[2];
                $this->tables['revisi_sempro'][$id]['deadline']      = (string)$params[3];
                $this->tables['revisi_sempro'][$id]['file_path']     = (string)$params[4];
            }
            return [[1]];
        }

        if (stripos($norm, 'DELETE FROM revisi_sempro WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            unset($this->tables['revisi_sempro'][$id]);
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'bimbingan_skripsi', updated_at = CURRENT_TIMESTAMP WHERE id = ?") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']     = 'bimbingan_skripsi';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'revisi_proposal', updated_at = CURRENT_TIMESTAMP WHERE id = ?") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']     = 'revisi_proposal';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        // === PENGAJUAN & PENDAFTARAN SIDANG SKRIPSI (MAHASISWA, DOSEN, ADMIN) ===
        if (stripos($norm, 'FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id') !== false && stripos($norm, 'mahasiswa_sertifikat_raw') !== false && (stripos($norm, 'submitted_at') !== false || (stripos($norm, 'skripsi_approval_status') !== false && stripos($norm, 'jadwal_aktif_id') === false && stripos($norm, 'WHERE ta.id = ?') === false))) {
            $dosenId = (string)($params[0] ?? '');
            $kw = (stripos($norm, 'm.nama_lengkap ILIKE ?') !== false && isset($params[2])) ? trim((string)$params[2], '%') : '';
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $mentored = (($ta['dosen_pembimbing_id'] ?? null) === $dosenId);
                if (!$mentored) {
                    foreach ($this->tables['pembimbing'] as $p) {
                        if (($p['deleted_at'] ?? null) === null && $p['mahasiswa_id'] === $ta['mahasiswa_id'] && $p['dosen_id'] === $dosenId) {
                            $mentored = true;
                            break;
                        }
                    }
                }
                if (!$mentored) continue;
                $eligible = in_array($ta['status'], ['bimbingan_skripsi', 'sidang_skripsi'], true) || (($ta['skripsi_approval_status'] ?? 'belum_diajukan') !== 'belum_diajukan');
                $subAt = null;
                foreach ($this->tables['log_tugas_akhir'] as $l) {
                    if ($l['tugas_akhir_id'] === $ta['id'] && $l['tipe'] === 'skripsi') {
                        $eligible = true;
                        if ($l['aktivitas'] === 'Pengajuan Mau Sidang Skripsi' && ($subAt === null || $l['created_at'] > $subAt)) {
                            $subAt = $l['created_at'];
                        }
                    }
                }
                if (!$eligible) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                if ($kw !== '') {
                    $hay = ($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($ta['judul'] ?? '');
                    if (stripos($hay, $kw) === false) continue;
                }
                $p   = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? ['tahun' => '2026', 'semester' => 'ganjil'];
                $td  = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                $res[] = array_merge($ta, [
                    'status_ta'                => $ta['status'],
                    'skripsi_approval_status'  => $ta['skripsi_approval_status'] ?? 'belum_diajukan',
                    'skripsi_approval_note'    => $ta['skripsi_approval_note'] ?? null,
                    'skripsi_registered_at'    => $ta['skripsi_registered_at'] ?? null,
                    'skripsi_rejection_count'  => (int)($ta['skripsi_rejection_count'] ?? 0),
                    'nim'                      => $m['nim'] ?? '',
                    'nama'                     => $m['nama_lengkap'] ?? '',
                    'kelas'                    => $m['kelas'] ?? '',
                    'kelompok_id'              => $m['kelompok_id'] ?? null,
                    'mahasiswa_sertifikat_raw' => $m['sertifikat'] ?? null,
                    'nama_prodi'               => $p['nama_prodi'] ?? '-',
                    'tahun_akademik_tahun'     => $tak['tahun'] ?? '',
                    'tahun_akademik_semester'  => $tak['semester'] ?? '',
                    'topik_judul'              => $td['judul'] ?? null,
                    'submitted_at'             => $subAt,
                ]);
            }
            usort($res, fn($a, $b) => strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? '')));
            return $res;
        }

        if (stripos($norm, 'FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id') !== false && stripos($norm, 'mahasiswa_sertifikat_raw') !== false && stripos($norm, 'WHERE ta.id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $needsMentor = stripos($norm, 'ta.dosen_pembimbing_id = ?') !== false;
            $dosenId = $needsMentor ? (string)($params[1] ?? '') : null;
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) return [];
            if ($needsMentor) {
                $mentored = (($ta['dosen_pembimbing_id'] ?? null) === $dosenId);
                if (!$mentored) {
                    foreach ($this->tables['pembimbing'] as $p) {
                        if (($p['deleted_at'] ?? null) === null && $p['mahasiswa_id'] === $ta['mahasiswa_id'] && $p['dosen_id'] === $dosenId) {
                            $mentored = true;
                            break;
                        }
                    }
                }
                if (!$mentored) return [];
            }
            $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) return [];
            $p   = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
            $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];
            $td  = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
            $d   = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
            return [array_merge($ta, [
                'mahasiswa_id'             => $m['id'],
                'nim'                      => $m['nim'] ?? '',
                'nama'                     => $m['nama_lengkap'] ?? '',
                'kelas'                    => $m['kelas'] ?? '',
                'angkatan'                 => $m['angkatan'] ?? null,
                'no_telp'                  => $m['no_telp'] ?? null,
                'alamat'                   => $m['alamat'] ?? null,
                'nama_ortu'                => $m['nama_ortu'] ?? null,
                'no_telp_ortu'             => $m['no_telp_ortu'] ?? null,
                'kelompok_id'              => $m['kelompok_id'] ?? null,
                'mahasiswa_sertifikat_raw' => $m['sertifikat'] ?? null,
                'nama_prodi'               => $p['nama_prodi'] ?? '-',
                'kode_prodi'               => $p['kode_prodi'] ?? null,
                'jenjang'                  => $p['jenjang'] ?? null,
                'tahun_akademik_tahun'     => $tak['tahun'] ?? null,
                'tahun_akademik_semester'  => $tak['semester'] ?? null,
                'topik_judul'              => $td['judul'] ?? null,
                'dosen_id'                 => $d['id'] ?? null,
                'dosen_nama'               => $d['nama_lengkap'] ?? null,
                'gelar_depan'              => $d['gelar_depan'] ?? null,
                'gelar_belakang'           => $d['gelar_belakang'] ?? null,
                'dosen_nip'                => $d['nip'] ?? null,
            ])];
        }

        if (stripos($norm, 'FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id') !== false && stripos($norm, 'jadwal_aktif_id') !== false) {
            $kw = (stripos($norm, 'm.nama_lengkap ILIKE ?') !== false && isset($params[0])) ? trim((string)$params[0], '%') : '';
            $res = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $jadwalAktifId = null;
                foreach ($this->tables['jadwal'] as $j) {
                    if (($j['deleted_at'] ?? null) === null && !empty($j['status']) && $j['tugas_akhir_id'] === $ta['id'] && $j['type'] === 'skripsi') {
                        $jadwalAktifId = $j['id'];
                        break;
                    }
                }
                $skripsiLogs = [];
                foreach ($this->tables['log_tugas_akhir'] as $l) {
                    if ($l['tugas_akhir_id'] === $ta['id'] && $l['tipe'] === 'skripsi') {
                        $skripsiLogs[] = $l;
                    }
                }
                $eligible = in_array($ta['status'], ['bimbingan_skripsi', 'sidang_skripsi'], true)
                    || $jadwalAktifId !== null
                    || (($ta['skripsi_approval_status'] ?? 'belum_diajukan') !== 'belum_diajukan')
                    || !empty($ta['skripsi_registered_at']);
                if (!$eligible) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                if ($kw !== '') {
                    $hay = ($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($ta['judul'] ?? '') . ' ' . ($d['nama_lengkap'] ?? '');
                    if (stripos($hay, $kw) === false) continue;
                }
                $p   = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];
                $td  = !empty($ta['topik_dosen_id']) ? ($this->tables['topik_dosen'][$ta['topik_dosen_id']] ?? null) : null;
                $skripsiLogs = array_reverse($skripsiLogs);
                usort($skripsiLogs, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
                $res[] = array_merge($ta, [
                    'status_ta'                => $ta['status'],
                    'skripsi_approval_status'  => $ta['skripsi_approval_status'] ?? 'belum_diajukan',
                    'skripsi_approval_note'    => $ta['skripsi_approval_note'] ?? null,
                    'skripsi_registered_at'    => $ta['skripsi_registered_at'] ?? null,
                    'skripsi_rejection_count'  => (int)($ta['skripsi_rejection_count'] ?? 0),
                    'nim'                      => $m['nim'] ?? '',
                    'nama'                     => $m['nama_lengkap'] ?? '',
                    'kelas'                    => $m['kelas'] ?? '',
                    'kelompok_id'              => $m['kelompok_id'] ?? null,
                    'mahasiswa_sertifikat_raw' => $m['sertifikat'] ?? null,
                    'nama_prodi'               => $p['nama_prodi'] ?? '-',
                    'tahun_akademik_tahun'     => $tak['tahun'] ?? '',
                    'tahun_akademik_semester'  => $tak['semester'] ?? '',
                    'topik_judul'              => $td['judul'] ?? null,
                    'dosen_nama'               => $d['nama_lengkap'] ?? null,
                    'gelar_depan'              => $d['gelar_depan'] ?? null,
                    'gelar_belakang'           => $d['gelar_belakang'] ?? null,
                    'jadwal_aktif_id'          => $jadwalAktifId,
                    'latest_skripsi_log'       => $skripsiLogs[0]['aktivitas'] ?? null,
                ]);
            }
            usort($res, fn($a, $b) => strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? '')));
            return $res;
        }

        if ((stripos($norm, 'ta.skripsi_approval_status') !== false || stripos($norm, 'SELECT ta.id, ta.status, ta.mahasiswa_id') !== false)
            && stripos($norm, 'FOR UPDATE OF ta') !== false
        ) {
            $taId    = (string)($params[0] ?? '');
            $needsMentor = count($params) >= 2 && (stripos($norm, 'ta.dosen_pembimbing_id = ?') !== false || stripos($norm, 'p.dosen_id = ?') !== false);
            $dosenId = $needsMentor ? (string)($params[1] ?? '') : null;
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) return [];
            if (stripos($norm, "ta.status = 'bimbingan_skripsi'") !== false && ($ta['status'] ?? '') !== 'bimbingan_skripsi') return [];
            if ($needsMentor) {
                $mentored = (($ta['dosen_pembimbing_id'] ?? null) === $dosenId);
                if (!$mentored) {
                    foreach ($this->tables['pembimbing'] as $p) {
                        if (($p['deleted_at'] ?? null) === null && $p['mahasiswa_id'] === $ta['mahasiswa_id'] && $p['dosen_id'] === $dosenId) {
                            $mentored = true;
                            break;
                        }
                    }
                }
                if (!$mentored) return [];
            }
            $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) return [];
            return [array_merge($ta, [
                'mahasiswa_sertifikat_raw' => $m['sertifikat'] ?? null,
                'skripsi_approval_status'  => $ta['skripsi_approval_status'] ?? 'belum_diajukan',
                'skripsi_registered_at'    => $ta['skripsi_registered_at'] ?? null,
                'skripsi_rejection_count'  => (int)($ta['skripsi_rejection_count'] ?? 0),
            ])];
        }

        if (stripos($norm, 'SELECT COALESCE(skripsi_rejection_count, 0) FROM tugas_akhir WHERE id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) return [];
            return [[max(0, (int)($ta['skripsi_rejection_count'] ?? 0))]];
        }

        if (stripos($norm, 'SELECT skripsi_approval_status, skripsi_registered_at FROM tugas_akhir WHERE id = ?') !== false
            || stripos($norm, 'SELECT skripsi_approval_status FROM tugas_akhir WHERE id = ?') !== false
        ) {
            $taId = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) return [];
            return [[
                'skripsi_approval_status' => $ta['skripsi_approval_status'] ?? 'belum_diajukan',
                'skripsi_registered_at'   => $ta['skripsi_registered_at'] ?? null,
            ]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET skripsi_approval_status = 'disetujui'") !== false) {
            $taId = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$taId])) {
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'disetujui';
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_note']   = $params[0] ?? null;
                $this->tables['tugas_akhir'][$taId]['updated_at']            = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = ?, skripsi_approval_status = 'ditolak'") !== false
            || stripos($norm, "UPDATE tugas_akhir SET status = 'bimbingan_skripsi', skripsi_approval_status = 'ditolak'") !== false
        ) {
            $taId = (string)($params[2] ?? $params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$taId])) {
                $this->tables['tugas_akhir'][$taId]['status']                  = count($params) >= 3 ? (string)$params[0] : 'bimbingan_skripsi';
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'ditolak';
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_note']   = count($params) >= 3 ? ($params[1] ?? null) : ($params[0] ?? null);
                $this->tables['tugas_akhir'][$taId]['skripsi_registered_at']   = null;
                $this->tables['tugas_akhir'][$taId]['skripsi_rejection_count'] = ((int)($this->tables['tugas_akhir'][$taId]['skripsi_rejection_count'] ?? 0)) + 1;
                $this->tables['tugas_akhir'][$taId]['updated_at']              = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET skripsi_approval_status = 'menunggu'") !== false) {
            $taId = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$taId])) {
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'menunggu';
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_note']   = null;
                $this->tables['tugas_akhir'][$taId]['updated_at']              = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET skripsi_approval_status = 'belum_diajukan'") !== false) {
            $taId = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$taId])) {
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'belum_diajukan';
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_note']   = null;
                $this->tables['tugas_akhir'][$taId]['skripsi_registered_at']   = null;
                $this->tables['tugas_akhir'][$taId]['updated_at']              = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = ?, skripsi_registered_at = CURRENT_TIMESTAMP") !== false) {
            $taId = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$taId])) {
                $this->tables['tugas_akhir'][$taId]['status']                = (string)($params[0] ?? 'sidang_skripsi');
                $this->tables['tugas_akhir'][$taId]['skripsi_registered_at'] = $now;
                $this->tables['tugas_akhir'][$taId]['updated_at']            = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "skripsi_approval_status = 'disetujui'") !== false && stripos($norm, 'UPDATE tugas_akhir') !== false) {
            $taId = (string)($params[3] ?? '');
            if (isset($this->tables['tugas_akhir'][$taId])) {
                $this->tables['tugas_akhir'][$taId]['status']                  = (string)($params[0] ?? 'sidang_skripsi');
                if (!empty($params[1])) {
                    $this->tables['tugas_akhir'][$taId]['dosen_pembimbing_id'] = (string)$params[1];
                }
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'disetujui';
                $this->tables['tugas_akhir'][$taId]['skripsi_registered_at']   = $this->tables['tugas_akhir'][$taId]['skripsi_registered_at'] ?? $now;
                $this->tables['tugas_akhir'][$taId]['updated_at']              = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "skripsi_approval_status = 'belum_diajukan'") !== false && stripos($norm, 'UPDATE tugas_akhir') !== false && stripos($norm, "status = 'sidang_skripsi'") !== false) {
            $taId = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$taId]) && ($this->tables['tugas_akhir'][$taId]['status'] ?? '') === 'sidang_skripsi') {
                $this->tables['tugas_akhir'][$taId]['status']                  = (string)($params[0] ?? 'bimbingan_skripsi');
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'belum_diajukan';
                $this->tables['tugas_akhir'][$taId]['skripsi_approval_note']   = null;
                $this->tables['tugas_akhir'][$taId]['skripsi_registered_at']   = null;
                $this->tables['tugas_akhir'][$taId]['updated_at']              = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'SELECT tugas_akhir_id, COUNT(*) AS total FROM bimbingan WHERE tugas_akhir_id IN (') !== false
            && stripos($norm, "tipe = 'skripsi'") !== false
            && stripos($norm, 'GROUP BY tugas_akhir_id') !== false
        ) {
            $taSet = array_flip(array_map('strval', $params));
            $counts = [];
            foreach ($this->tables['bimbingan'] as $b) {
                $tid = (string)($b['tugas_akhir_id'] ?? '');
                if (($b['deleted_at'] ?? null) === null
                    && isset($taSet[$tid])
                    && ($b['tipe'] ?? '') === 'skripsi'
                    && ($b['status'] ?? '') === 'diterima'
                ) {
                    $counts[$tid] = ($counts[$tid] ?? 0) + 1;
                }
            }
            $rows = [];
            foreach ($counts as $tid => $total) {
                $rows[] = ['tugas_akhir_id' => $tid, 'total' => $total];
            }
            return $rows;
        }

        if (stripos($norm, "FROM bimbingan WHERE tugas_akhir_id = ?") !== false && stripos($norm, "tipe = 'skripsi'") !== false && stripos($norm, "status = 'diterima'") !== false) {
            $taId = (string)($params[0] ?? '');
            $withTahun = stripos($norm, 'AND tahun_akademik_id = ?') !== false;
            $tahunId = $withTahun ? (string)($params[1] ?? '') : null;
            $cnt = 0;
            foreach ($this->tables['bimbingan'] as $b) {
                if (($b['deleted_at'] ?? null) === null
                    && $b['tugas_akhir_id'] === $taId
                    && ($b['tipe'] ?? '') === 'skripsi'
                    && ($b['status'] ?? '') === 'diterima'
                    && (!$withTahun || ($b['tahun_akademik_id'] ?? '') === $tahunId)
                ) {
                    $cnt++;
                }
            }
            return [[$cnt]];
        }

        if ((stripos($norm, 'SELECT b.*, b.tanggal_bimbingan AS tanggal, b.tujuan AS bab') !== false
                || stripos($norm, 'SELECT b.*, b.tanggal_bimbingan AS tanggal, b.topik_bimbingan AS bab') !== false)
            && stripos($norm, 'FROM bimbingan b') !== false
            && stripos($norm, "b.tipe = 'skripsi'") !== false
        ) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['bimbingan'] as $b) {
                if (($b['deleted_at'] ?? null) === null && $b['tugas_akhir_id'] === $taId && ($b['tipe'] ?? '') === 'skripsi') {
                    $pb = $this->tables['pembimbing'][$b['pembimbing_id'] ?? ''] ?? null;
                    $d  = $pb ? ($this->tables['dosen'][$pb['dosen_id'] ?? ''] ?? null) : null;
                    $rows[] = array_merge($b, [
                        'tanggal'        => $b['tanggal_bimbingan'],
                        'bab'            => $b['tujuan'] ?? $b['topik_bimbingan'] ?? '',
                        'dosen_nama'     => $d['nama_lengkap'] ?? null,
                        'gelar_depan'    => $d['gelar_depan'] ?? null,
                        'gelar_belakang' => $d['gelar_belakang'] ?? null,
                    ]);
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['tanggal_bimbingan'] ?? ''), (string)($a['tanggal_bimbingan'] ?? '')));
            return $rows;
        }

        if (stripos($norm, 'FROM log_tugas_akhir l') !== false && stripos($norm, "l.tipe = 'skripsi'") !== false && stripos($norm, 'WHERE l.tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $l) {
                if (($l['tugas_akhir_id'] ?? '') !== $taId || ($l['tipe'] ?? '') !== 'skripsi') continue;
                $userName = null;
                $uid = (string)($l['user_id'] ?? '');
                foreach ($this->tables['mahasiswa'] as $m) {
                    if ($m['user_id'] === $uid) { $userName = $m['nama_lengkap']; break; }
                }
                if ($userName === null) {
                    foreach ($this->tables['dosen'] as $d) {
                        if ($d['user_id'] === $uid) { $userName = $d['nama_lengkap']; break; }
                    }
                }
                if ($userName === null && isset($this->tables['users'][$uid])) {
                    $userName = $this->tables['users'][$uid]['email'];
                }
                $rows[] = array_merge($l, ['user_name' => $userName]);
            }
            $rows = array_reverse($rows);
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return $rows;
        }

        if (stripos($norm, "SELECT 1 FROM jadwal WHERE tugas_akhir_id = ? AND type = 'skripsi'") !== false) {
            $taId = (string)($params[0] ?? '');
            $onlyActive = stripos($norm, 'status = TRUE') !== false;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && $j['tugas_akhir_id'] === $taId && ($j['type'] ?? '') === 'skripsi') {
                    if ($onlyActive && empty($j['status'])) continue;
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, 'FROM mahasiswa m LEFT JOIN LATERAL') !== false && stripos($norm, 'mahasiswa_sertifikat_raw') !== false) {
            $byKel = stripos($norm, 'WHERE m.kelompok_id = ?') !== false;
            $key   = (string)($params[0] ?? '');
            $rows  = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if (($m['deleted_at'] ?? null) !== null) continue;
                if ($byKel ? (($m['kelompok_id'] ?? null) !== $key) : ($m['id'] !== $key)) continue;
                $taMatch = null;
                foreach (array_reverse($this->tables['tugas_akhir']) as $ta) {
                    if (($ta['deleted_at'] ?? null) === null && $ta['mahasiswa_id'] === $m['id']) {
                        $taMatch = $ta;
                        break;
                    }
                }
                $rows[] = [
                    'mahasiswa_id'             => $m['id'],
                    'nim'                      => $m['nim'] ?? '',
                    'nama'                     => $m['nama_lengkap'] ?? '',
                    'kelas'                    => $m['kelas'] ?? '',
                    'kelompok_id'              => $m['kelompok_id'] ?? null,
                    'mahasiswa_sertifikat_raw' => $m['sertifikat'] ?? null,
                    'tugas_akhir_id'           => $taMatch['id'] ?? null,
                    'judul'                    => $taMatch['judul'] ?? null,
                    'status_ta'                => $taMatch['status'] ?? null,
                    'tahun_akademik_id'        => $taMatch['tahun_akademik_id'] ?? null,
                    'dosen_pembimbing_id'      => $taMatch['dosen_pembimbing_id'] ?? null,
                    'created_at'               => $taMatch['created_at'] ?? null,
                    'updated_at'               => $taMatch['updated_at'] ?? null,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$a['nama'], (string)$b['nama']));
            return $byKel ? $rows : array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT p.peran, d.nama_lengkap, d.gelar_depan, d.gelar_belakang FROM penguji p JOIN dosen d') !== false) {
            if (stripos($norm, 'WHERE p.jadwal_id = ?') !== false) {
                return [];
            }
            $taId = (string)($params[0] ?? '');
            $kat  = stripos($norm, "p.kategori = 'skripsi'") !== false ? 'skripsi' : (stripos($norm, "p.kategori = 'sempro'") !== false ? 'sempro' : null);
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) !== null || ($pg['tugas_akhir_id'] ?? '') !== $taId) continue;
                if ($kat !== null && ($pg['kategori'] ?? '') !== $kat) continue;
                $d = $this->tables['dosen'][$pg['dosen_id'] ?? ''] ?? null;
                if (!$d || ($d['deleted_at'] ?? null) !== null) continue;
                $rows[] = [
                    'peran'          => $pg['peran'] ?? 'anggota',
                    'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                    'gelar_depan'    => $d['gelar_depan'] ?? null,
                    'gelar_belakang' => $d['gelar_belakang'] ?? null,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT j.*, l.gedung, l.ruangan, l.jenis_pelaksanaan, l.link AS lokasi_link FROM jadwal j LEFT JOIN lokasi l') !== false && stripos($norm, 'WHERE j.tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $type = stripos($norm, "j.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && $j['tugas_akhir_id'] === $taId && ($j['type'] ?? '') === $type) {
                    $l = $this->tables['lokasi'][$j['lokasi_id'] ?? ''] ?? [];
                    $rows[] = array_merge($j, [
                        'gedung'            => $l['gedung'] ?? null,
                        'ruangan'           => $l['ruangan'] ?? null,
                        'jenis_pelaksanaan' => $l['jenis_pelaksanaan'] ?? null,
                        'lokasi_link'       => $l['link'] ?? null,
                    ]);
                }
            }
            usort($rows, fn($a, $b) => ((int)!empty($b['status']) <=> (int)!empty($a['status'])) ?: strcmp((string)($b['tanggal'] ?? ''), (string)($a['tanggal'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT id, sertifikat FROM mahasiswa WHERE id = ? AND deleted_at IS NULL') !== false) {
            $id = (string)($params[0] ?? '');
            $m = $this->tables['mahasiswa'][$id] ?? null;
            if ($m && ($m['deleted_at'] ?? null) === null) {
                return [['id' => $m['id'], 'sertifikat' => $m['sertifikat'] ?? null]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE mahasiswa SET sertifikat = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['mahasiswa'][$id])) {
                $this->tables['mahasiswa'][$id]['sertifikat'] = $params[0];
                $this->tables['mahasiswa'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'SELECT id, status FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL') !== false) {
            $mhsId = (string)($params[0] ?? '');
            $rows = [];
            foreach (array_reverse($this->tables['tugas_akhir']) as $ta) {
                if (($ta['deleted_at'] ?? null) === null && $ta['mahasiswa_id'] === $mhsId) {
                    $rows[] = ['id' => $ta['id'], 'status' => $ta['status'], 'created_at' => $ta['created_at'] ?? $now];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.judul, ta.status, ta.dosen_pembimbing_id') !== false && stripos($norm, "ta.status IN ('bimbingan_skripsi', 'sidang_skripsi')") !== false) {
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null || !in_array($ta['status'], ['bimbingan_skripsi', 'sidang_skripsi'], true)) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $rows[] = [
                    'tugas_akhir_id'      => $ta['id'],
                    'judul'               => $ta['judul'],
                    'status'              => $ta['status'],
                    'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
                    'mahasiswa_id'        => $m['id'],
                    'nim'                 => $m['nim'] ?? '',
                    'nama'                => $m['nama_lengkap'] ?? '',
                    'kelas'               => $m['kelas'] ?? '',
                    'nama_prodi'          => $p['nama_prodi'] ?? '-',
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$a['nama'], (string)$b['nama']));
            return $rows;
        }

        if (stripos($norm, 'SELECT id, nama_lengkap, gelar_depan, gelar_belakang, nip FROM dosen WHERE deleted_at IS NULL') !== false) {
            return array_values(array_filter($this->tables['dosen'], fn($d) => ($d['deleted_at'] ?? null) === null));
        }

        if (stripos($norm, 'SELECT id, status, dosen_pembimbing_id FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL') !== false
            || stripos($norm, 'SELECT id, status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL') !== false
        ) {
            $id = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$id] ?? null;
            return ($ta && ($ta['deleted_at'] ?? null) === null) ? [$ta] : [];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'sidang_skripsi', updated_at = CURRENT_TIMESTAMP WHERE id = ?") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']     = 'sidang_skripsi';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET status = ?, dosen_pembimbing_id = COALESCE(?, dosen_pembimbing_id), updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[2] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status'] = (string)$params[0];
                if (!empty($params[1])) {
                    $this->tables['tugas_akhir'][$id]['dosen_pembimbing_id'] = (string)$params[1];
                }
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE tugas_akhir SET dosen_pembimbing_id = COALESCE(?, dosen_pembimbing_id), updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                if (!empty($params[0])) {
                    $this->tables['tugas_akhir'][$id]['dosen_pembimbing_id'] = (string)$params[0];
                }
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        // === PENILAIAN & HASIL SKRIPSI (ADMIN, DOSEN, MAHASISWA) ===
        if (stripos($norm, 'SELECT peng.id AS penguji_id, peng.dosen_id, peng.peran, peng.kategori') !== false && stripos($norm, 'FROM penguji peng') !== false) {
            $taId = (string)($params[0] ?? '');
            $kat  = stripos($norm, "peng.kategori = 'sempro'") !== false ? 'sempro' : 'skripsi';
            $excludePemb = stripos($norm, "LOWER(peng.peran) <> 'pembimbing'") !== false;
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === $kat) {
                    if ($excludePemb && strtolower((string)($pg['peran'] ?? '')) === 'pembimbing') {
                        continue;
                    }
                    $d = $this->tables['dosen'][$pg['dosen_id'] ?? ''] ?? null;
                    if ($d && ($d['deleted_at'] ?? null) === null) {
                        $rows[] = [
                            'penguji_id'     => $pg['id'],
                            'dosen_id'       => $pg['dosen_id'],
                            'peran'          => $pg['peran'] ?? 'Penguji',
                            'kategori'       => $pg['kategori'] ?? $kat,
                            'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                            'gelar_depan'    => $d['gelar_depan'] ?? null,
                            'gelar_belakang' => $d['gelar_belakang'] ?? null,
                            'created_at'     => $pg['created_at'] ?? $now,
                        ];
                    }
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$a['created_at'], (string)$b['created_at']));
            return $rows;
        }

        if (stripos($norm, 'FROM rubrik') !== false && stripos($norm, "LOWER(tipe::text) = 'skripsi'") !== false) {
            $tahunId = stripos($norm, 'tahun_akademik_id = ?') !== false ? (string)($params[0] ?? '') : null;
            $rows = [];
            foreach ($this->tables['rubrik'] as $r) {
                if (($r['deleted_at'] ?? null) !== null || strtolower((string)($r['tipe'] ?? '')) !== 'skripsi') continue;
                if ($tahunId !== null && ($r['tahun_akademik_id'] ?? '') !== $tahunId) continue;
                $rows[] = [
                    'id'                => $r['id'],
                    'nama'              => $r['nama'],
                    'tahun_akademik_id' => $r['tahun_akademik_id'],
                    'created_at'        => $r['created_at'] ?? $now,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = ?, skripsi_approval_status = CASE") !== false) {
            $newStatus = (string)($params[0] ?? '');
            $taId      = (string)end($params);
            if (isset($this->tables['tugas_akhir'][$taId])) {
                $oldStatus = (string)($this->tables['tugas_akhir'][$taId]['status'] ?? '');
                $this->tables['tugas_akhir'][$taId]['status'] = $newStatus;
                if ($newStatus === 'bimbingan_skripsi') {
                    $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'belum_diajukan';
                    $this->tables['tugas_akhir'][$taId]['skripsi_approval_note']   = null;
                    $this->tables['tugas_akhir'][$taId]['skripsi_registered_at']   = null;
                    if ($oldStatus === 'sidang_skripsi') {
                        $this->tables['tugas_akhir'][$taId]['skripsi_rejection_count'] = (int)($this->tables['tugas_akhir'][$taId]['skripsi_rejection_count'] ?? 0) + 1;
                    }
                } elseif (stripos($norm, "'disetujui'") !== false) {
                    $this->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'disetujui';
                    $this->tables['tugas_akhir'][$taId]['skripsi_registered_at']   = $this->tables['tugas_akhir'][$taId]['skripsi_registered_at'] ?? $now;
                }
                $this->tables['tugas_akhir'][$taId]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.mahasiswa_id, ta.tahun_akademik_id') !== false
            && (stripos($norm, 'm.nama_lengkap, m.nim, p.nama_prodi') !== false || stripos($norm, 'm.nama_lengkap, m.nim, m.kelas, p.nama_prodi') !== false)
            && stripos($norm, 'FROM mahasiswa m JOIN tugas_akhir ta') !== false
        ) {
            $byKel = stripos($norm, 'm.kelompok_id = ?') !== false;
            $key   = (string)($params[0] ?? '');
            $rows  = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                if ($byKel ? (($m['kelompok_id'] ?? null) !== $key) : ($ta['id'] !== $key)) continue;
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $dp = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $rows[] = [
                    'tugas_akhir_id'            => $ta['id'],
                    'mahasiswa_id'              => $m['id'],
                    'tahun_akademik_id'         => $ta['tahun_akademik_id'],
                    'dosen_pembimbing_id'       => $ta['dosen_pembimbing_id'] ?? null,
                    'status_ta'                 => $ta['status'],
                    'nama_lengkap'              => $m['nama_lengkap'] ?? '',
                    'nim'                       => $m['nim'] ?? '',
                    'kelas'                     => $m['kelas'] ?? '-',
                    'nama_prodi'                => $p['nama_prodi'] ?? '-',
                    'pembimbing_nama'           => $dp['nama_lengkap'] ?? null,
                    'pembimbing_gelar_depan'    => $dp['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $dp['gelar_belakang'] ?? null,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$a['nim'], (string)$b['nim']));
            return $byKel ? $rows : array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'FROM jadwal j JOIN tugas_akhir ta') !== false && stripos($norm, 'peng.dosen_id = ?') !== false) {
            $dosenId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['type'] ?? '') !== 'skripsi') continue;
                $ta = $this->tables['tugas_akhir'][$j['tugas_akhir_id']] ?? null;
                if (!$ta || ($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $matchedPg = null;
                foreach ($this->tables['penguji'] as $pg) {
                    if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $ta['id'] && ($pg['kategori'] ?? '') === 'skripsi' && ($pg['dosen_id'] ?? '') === $dosenId) {
                        $matchedPg = $pg;
                        break;
                    }
                }
                if (!$matchedPg) continue;
                $p   = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $tak = $this->tables['tahun_akademik'][$j['tahun_akademik_id']] ?? [];
                $rows[] = [
                    'jadwal_id'               => $j['id'],
                    'tanggal'                 => $j['tanggal'],
                    'waktu_mulai'             => $j['waktu_mulai'],
                    'waktu_selesai'           => $j['waktu_selesai'],
                    'tugas_akhir_id'          => $ta['id'],
                    'judul'                   => $ta['judul'],
                    'status_ta'               => $ta['status'],
                    'mahasiswa_id'            => $m['id'],
                    'nama_lengkap'            => $m['nama_lengkap'],
                    'nim'                     => $m['nim'],
                    'kelas'                   => $m['kelas'] ?? '-',
                    'nama_prodi'              => $p['nama_prodi'] ?? '-',
                    'tahun_akademik_tahun'    => $tak['tahun'] ?? null,
                    'tahun_akademik_semester' => $tak['semester'] ?? null,
                    'min_skripsi'             => $tak['min_skripsi'] ?? null,
                    'examiner_role'           => $matchedPg['peran'] ?? 'Penguji',
                ];
            }
            usort($rows, fn($a, $b) => strcmp(($b['tanggal'] . ' ' . $b['waktu_mulai']), ($a['tanggal'] . ' ' . $a['waktu_mulai'])));
            return $rows;
        }

        if (stripos($norm, "FROM log_tugas_akhir WHERE tipe = 'skripsi' AND aktivitas IN (?, ?) AND tugas_akhir_id IN (") !== false) {
            $allowedAkt = [(string)($params[0] ?? ''), (string)($params[1] ?? '')];
            $taskIds    = array_map('strval', array_slice($params, 2));
            $rows = [];
            foreach (array_reverse($this->tables['log_tugas_akhir']) as $lt) {
                if (($lt['tipe'] ?? '') !== 'skripsi') continue;
                if (!in_array((string)($lt['aktivitas'] ?? ''), $allowedAkt, true)) continue;
                if (!in_array((string)($lt['tugas_akhir_id'] ?? ''), $taskIds, true)) continue;
                $rows[] = [
                    'tugas_akhir_id' => $lt['tugas_akhir_id'],
                    'aktivitas'      => $lt['aktivitas'],
                    'keterangan'     => $lt['keterangan'] ?? '',
                    'created_at'     => $lt['created_at'] ?? $now,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return $rows;
        }

        if (stripos($norm, "FROM log_tugas_akhir WHERE tipe = 'skripsi' AND aktivitas = ? AND tugas_akhir_id = ?") !== false) {
            $akt  = (string)($params[0] ?? '');
            $taId = (string)($params[1] ?? '');
            $rows = [];
            foreach (array_reverse($this->tables['log_tugas_akhir']) as $lt) {
                if (($lt['tipe'] ?? '') === 'skripsi' && ($lt['aktivitas'] ?? '') === $akt && ($lt['tugas_akhir_id'] ?? '') === $taId) {
                    $ts = strtotime((string)($lt['created_at'] ?? $now)) ?: time();
                    $rows[] = [
                        'keterangan'  => $lt['keterangan'] ?? '',
                        'created_at'  => $lt['created_at'] ?? $now,
                        'age_seconds' => max(0, time() - $ts),
                    ];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 5);
        }

        if (stripos($norm, "DELETE FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'skripsi' AND aktivitas IN (") !== false) {
            $taId       = (string)($params[0] ?? '');
            $allowedAkt = array_map('strval', array_slice($params, 1));
            foreach ($this->tables['log_tugas_akhir'] as $lid => $lt) {
                if (($lt['tugas_akhir_id'] ?? '') === $taId && ($lt['tipe'] ?? '') === 'skripsi' && in_array((string)($lt['aktivitas'] ?? ''), $allowedAkt, true)) {
                    unset($this->tables['log_tugas_akhir'][$lid]);
                }
            }
            return [[1]];
        }

        if (stripos($norm, 'SELECT MAX(session_started) AS s FROM jadwal WHERE tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $reqType = stripos($norm, "type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $maxS = null;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && ($j['tugas_akhir_id'] ?? '') === $taId && ($j['type'] ?? '') === $reqType && !empty($j['session_started'])) {
                    $s = (string)$j['session_started'];
                    if ($maxS === null || $s > $maxS) $maxS = $s;
                }
            }
            return [['s' => $maxS]];
        }

        if (stripos($norm, 'SELECT session_started FROM jadwal WHERE tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $reqType = stripos($norm, "type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && ($j['tugas_akhir_id'] ?? '') === $taId && ($j['type'] ?? '') === $reqType) {
                    $rows[] = $j;
                }
            }
            usort($rows, static function (array $a, array $b): int {
                $sa = !empty($a['status']) ? 1 : 0;
                $sb = !empty($b['status']) ? 1 : 0;
                if ($sa !== $sb) {
                    return $sb <=> $sa;
                }
                return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
            });
            return empty($rows) ? [] : [['session_started' => $rows[0]['session_started'] ?? null]];
        }

        if (stripos($norm, 'SELECT student_confirmation_action, student_confirmed_at, draft_decision, final_decision FROM jadwal WHERE tugas_akhir_id = ?') !== false) {
            $taId  = (string)($params[0] ?? '');
            $since = isset($params[1]) ? (string)$params[1] : null;
            $rows  = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['tugas_akhir_id'] ?? '') !== $taId || ($j['type'] ?? '') !== 'skripsi') continue;
                if (empty($j['student_confirmed_at'])) continue;
                if ($since !== null && (string)$j['student_confirmed_at'] < $since) continue;
                $rows[] = [
                    'student_confirmation_action' => $j['student_confirmation_action'] ?? null,
                    'student_confirmed_at'        => $j['student_confirmed_at'],
                    'draft_decision'              => $j['draft_decision'] ?? null,
                    'final_decision'              => $j['final_decision'] ?? null,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['student_confirmed_at'], (string)$a['student_confirmed_at']));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT id, peran, deleted_at FROM penguji WHERE tugas_akhir_id = ?') !== false && stripos($norm, 'AND dosen_id = ?') !== false) {
            $taId    = (string)($params[0] ?? '');
            $dosenId = (string)($params[1] ?? '');
            $kat     = stripos($norm, "kategori = 'sempro'") !== false ? 'sempro' : 'skripsi';
            $rows    = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['dosen_id'] ?? '') === $dosenId && ($pg['kategori'] ?? '') === $kat) {
                    $rows[] = [
                        'id'         => $pg['id'],
                        'peran'      => $pg['peran'] ?? 'pembimbing',
                        'deleted_at' => $pg['deleted_at'] ?? null,
                    ];
                }
            }
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'UPDATE penguji SET deleted_at = NULL, peran = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['penguji'][$id])) {
                $this->tables['penguji'][$id]['deleted_at'] = null;
                $this->tables['penguji'][$id]['peran']      = (string)($params[0] ?? 'pembimbing');
                $this->tables['penguji'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'SELECT 1 FROM nilai_skripsi ns JOIN penguji peng') !== false) {
            $taId  = (string)($params[0] ?? '');
            $since = isset($params[1]) ? (string)$params[1] : null;
            foreach ($this->tables['nilai_skripsi'] as $ns) {
                if (($ns['deleted_at'] ?? null) !== null) continue;
                $pg = $this->tables['penguji'][$ns['penguji_id'] ?? ''] ?? null;
                if (!$pg || ($pg['deleted_at'] ?? null) !== null || ($pg['tugas_akhir_id'] ?? '') !== $taId || ($pg['kategori'] ?? '') !== 'skripsi') continue;
                if ($since !== null && (string)($ns['updated_at'] ?? $ns['created_at'] ?? '') < $since) continue;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'SELECT ') === 0
            && stripos($norm, 'FROM nilai_skripsi WHERE penguji_id = ?') !== false
            && stripos($norm, 'komponen_penilaian_id = ?') === false
        ) {
            $pgId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['nilai_skripsi'] as $ns) {
                if (($ns['deleted_at'] ?? null) !== null || ($ns['penguji_id'] ?? '') !== $pgId) continue;
                $rows[] = [
                    'id'                    => $ns['id'],
                    'komponen_penilaian_id' => $ns['komponen_penilaian_id'],
                    'komponen_json'         => $ns['komponen_nilai_skripsi'] ?? null,
                    'skor'                  => $ns['skor'],
                    'skor_rata'             => $ns['skor_rata'] ?? 0,
                    'catatan'               => $ns['catatan'] ?? '',
                    'updated_at'            => $ns['updated_at'] ?? $ns['created_at'] ?? $now,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['updated_at'], (string)$a['updated_at']));
            return $rows;
        }

        if (stripos($norm, 'FROM nilai_skripsi ns JOIN penguji peng') !== false && stripos($norm, 'ns.komponen_penilaian_id') !== false) {
            $taId      = (string)($params[0] ?? '');
            $hasDosen  = stripos($norm, 'AND peng.dosen_id = ?') !== false;
            $hasSince  = stripos($norm, 'AND ns.updated_at >= ?') !== false;
            $dosenId   = $hasDosen ? (string)($params[1] ?? '') : null;
            $since     = $hasSince ? (string)($params[$hasDosen ? 2 : 1] ?? '') : null;
            $rows      = [];
            foreach ($this->tables['nilai_skripsi'] as $ns) {
                if (($ns['deleted_at'] ?? null) !== null) continue;
                $pg = $this->tables['penguji'][$ns['penguji_id'] ?? ''] ?? null;
                if (!$pg || ($pg['deleted_at'] ?? null) !== null || ($pg['tugas_akhir_id'] ?? '') !== $taId || ($pg['kategori'] ?? '') !== 'skripsi') continue;
                if ($dosenId !== null && ($pg['dosen_id'] ?? '') !== $dosenId) continue;
                $ts = (string)($ns['updated_at'] ?? $ns['created_at'] ?? $now);
                if ($since !== null && $ts < $since) continue;
                $rows[] = [
                    'komponen_penilaian_id'  => $ns['komponen_penilaian_id'],
                    'komponen_nilai_skripsi' => $ns['komponen_nilai_skripsi'] ?? null,
                    'skor'                   => $ns['skor'],
                    'skor_rata'              => $ns['skor_rata'] ?? 0,
                    'catatan'                => $ns['catatan'] ?? '',
                    'updated_at'             => $ts,
                    'dosen_id'               => $pg['dosen_id'],
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['updated_at'], (string)$a['updated_at']));
            return $rows;
        }

        if (stripos($norm, 'SELECT id FROM nilai_skripsi WHERE penguji_id = ? AND komponen_penilaian_id = ?') !== false) {
            $pgId   = (string)($params[0] ?? '');
            $compId = (string)($params[1] ?? '');
            foreach ($this->tables['nilai_skripsi'] as $ns) {
                if ($ns['penguji_id'] === $pgId && $ns['komponen_penilaian_id'] === $compId) {
                    return [['id' => $ns['id'], 0 => $ns['id']]];
                }
            }
            return [];
        }

        if (stripos($norm, 'UPDATE nilai_skripsi SET komponen_penilaian_id = ?, komponen_nilai_skripsi = ?, skor = ?, skor_rata = ?, catatan = ?') !== false) {
            $id = (string)($params[5] ?? '');
            if (isset($this->tables['nilai_skripsi'][$id])) {
                $this->tables['nilai_skripsi'][$id]['komponen_penilaian_id']  = (string)$params[0];
                $this->tables['nilai_skripsi'][$id]['komponen_nilai_skripsi'] = (string)$params[1];
                $this->tables['nilai_skripsi'][$id]['skor']                   = (float)$params[2];
                $this->tables['nilai_skripsi'][$id]['skor_rata']              = (float)$params[3];
                $this->tables['nilai_skripsi'][$id]['catatan']                = $params[4];
                $this->tables['nilai_skripsi'][$id]['updated_at']             = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE nilai_skripsi SET skor = ?, skor_rata = ?, catatan = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[3] ?? '');
            if (isset($this->tables['nilai_skripsi'][$id])) {
                $this->tables['nilai_skripsi'][$id]['skor']       = (float)$params[0];
                $this->tables['nilai_skripsi'][$id]['skor_rata']  = (float)$params[1];
                $this->tables['nilai_skripsi'][$id]['catatan']    = $params[2];
                $this->tables['nilai_skripsi'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE nilai_skripsi SET skor = ?, catatan = ?, deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[2] ?? '');
            if (isset($this->tables['nilai_skripsi'][$id])) {
                $this->tables['nilai_skripsi'][$id]['skor']       = (float)$params[0];
                $this->tables['nilai_skripsi'][$id]['catatan']    = $params[1];
                $this->tables['nilai_skripsi'][$id]['deleted_at'] = null;
                $this->tables['nilai_skripsi'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'INSERT INTO nilai_skripsi') !== false) {
            $id = (string)$params[0];
            if (stripos($norm, 'komponen_nilai_skripsi') !== false && count($params) >= 7) {
                $this->tables['nilai_skripsi'][$id] = [
                    'id'                     => $id,
                    'penguji_id'             => (string)$params[1],
                    'komponen_penilaian_id'  => (string)$params[2],
                    'catatan'                => $params[3],
                    'komponen_nilai_skripsi' => (string)$params[4],
                    'skor'                   => (float)$params[5],
                    'skor_rata'              => (float)$params[6],
                    'created_at'             => $now,
                    'updated_at'             => $now,
                    'deleted_at'             => null,
                ];
            } elseif (stripos($norm, 'skor_rata') !== false && count($params) >= 6) {
                $this->tables['nilai_skripsi'][$id] = [
                    'id'                     => $id,
                    'penguji_id'             => (string)$params[1],
                    'komponen_penilaian_id'  => (string)$params[2],
                    'catatan'                => $params[3],
                    'komponen_nilai_skripsi' => null,
                    'skor'                   => (float)$params[4],
                    'skor_rata'              => (float)$params[5],
                    'created_at'             => $now,
                    'updated_at'             => $now,
                    'deleted_at'             => null,
                ];
            } else {
                $this->tables['nilai_skripsi'][$id] = [
                    'id'                    => $id,
                    'penguji_id'            => (string)$params[1],
                    'komponen_penilaian_id' => (string)$params[2],
                    'skor'                  => (float)$params[3],
                    'catatan'               => $params[4],
                    'created_at'            => $now,
                    'updated_at'            => $now,
                    'deleted_at'            => null,
                ];
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE nilai_skripsi SET deleted_at = CURRENT_TIMESTAMP') !== false) {
            if (stripos($norm, 'WHERE id IN (') !== false) {
                $ids = array_map('strval', $params);
                foreach ($this->tables['nilai_skripsi'] as $nid => $ns) {
                    if (($ns['deleted_at'] ?? null) === null && in_array((string)$nid, $ids, true)) {
                        $this->tables['nilai_skripsi'][$nid]['deleted_at'] = $now;
                        $this->tables['nilai_skripsi'][$nid]['updated_at'] = $now;
                    }
                }
                return [[1]];
            }
            if (stripos($norm, 'WHERE penguji_id = ? AND id <> ?') !== false) {
                $pgId   = (string)($params[0] ?? '');
                $keepId = (string)($params[1] ?? '');
                foreach ($this->tables['nilai_skripsi'] as $nid => $ns) {
                    if (($ns['deleted_at'] ?? null) === null && $ns['penguji_id'] === $pgId && $nid !== $keepId) {
                        $this->tables['nilai_skripsi'][$nid]['deleted_at'] = $now;
                        $this->tables['nilai_skripsi'][$nid]['updated_at'] = $now;
                    }
                }
                return [[1]];
            }
            if (stripos($norm, 'penguji_id IN ( SELECT id FROM penguji WHERE tugas_akhir_id = ?') !== false) {
                $taId = (string)($params[0] ?? '');
                $deleted = [];
                foreach ($this->tables['nilai_skripsi'] as $nid => $ns) {
                    if (($ns['deleted_at'] ?? null) !== null) continue;
                    $pg = $this->tables['penguji'][$ns['penguji_id'] ?? ''] ?? null;
                    if ($pg && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === 'skripsi') {
                        $this->tables['nilai_skripsi'][$nid]['deleted_at'] = $now;
                        $this->tables['nilai_skripsi'][$nid]['updated_at'] = $now;
                        $deleted[] = [1];
                    }
                }
                return $deleted;
            }
            $pgId   = (string)($params[0] ?? '');
            $compId = isset($params[1]) ? (string)$params[1] : null;
            foreach ($this->tables['nilai_skripsi'] as $nid => $ns) {
                if (($ns['deleted_at'] ?? null) === null && $ns['penguji_id'] === $pgId && ($compId === null || $ns['komponen_penilaian_id'] === $compId)) {
                    $this->tables['nilai_skripsi'][$nid]['deleted_at'] = $now;
                    $this->tables['nilai_skripsi'][$nid]['updated_at'] = $now;
                }
            }
            return [[1]];
        }

        // === KONFIRMASI HASIL SKRIPSI MAHASISWA ===
        if (stripos($norm, 'SELECT id FROM mahasiswa WHERE id = ? AND deleted_at IS NULL') !== false
            || stripos($norm, 'SELECT id, kelompok_id FROM mahasiswa WHERE id = ? AND deleted_at IS NULL') !== false
        ) {
            $m = $this->tables['mahasiswa'][(string)($params[0] ?? '')] ?? null;
            if ($m && ($m['deleted_at'] ?? null) === null) {
                return [[
                    'id'          => $m['id'],
                    'kelompok_id' => $m['kelompok_id'] ?? null,
                ]];
            }
            return [];
        }

        if (stripos($norm, 'SELECT ta.id, ta.status, ta.judul, ta.mahasiswa_id, ta.tahun_akademik_id FROM tugas_akhir ta') !== false
            && stripos($norm, 'ta.mahasiswa_id = ?') !== false
        ) {
            $taId  = (string)($params[0] ?? '');
            $mhsId = (string)($params[1] ?? '');
            $ta    = $this->tables['tugas_akhir'][$taId] ?? null;
            if ($ta && ($ta['deleted_at'] ?? null) === null && ($ta['mahasiswa_id'] ?? '') === $mhsId) {
                return [[
                    'id'                => $ta['id'],
                    'status'            => $ta['status'],
                    'judul'             => $ta['judul'],
                    'mahasiswa_id'      => $ta['mahasiswa_id'],
                    'tahun_akademik_id' => $ta['tahun_akademik_id'],
                ]];
            }
            return [];
        }

        if (stripos($norm, 'SELECT id, status, session_closed, draft_sent_at, draft_decision, final_decision, student_confirmed_at, result_snapshot FROM jadwal WHERE tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) !== null || ($j['tugas_akhir_id'] ?? '') !== $taId || ($j['type'] ?? '') !== 'skripsi') continue;
                if (empty($j['draft_sent_at']) && empty($j['session_closed'])) continue;
                $rows[] = [
                    'id'                   => $j['id'],
                    'status'               => $j['status'] ?? false,
                    'session_closed'       => $j['session_closed'] ?? null,
                    'draft_sent_at'        => $j['draft_sent_at'] ?? null,
                    'draft_decision'       => $j['draft_decision'] ?? null,
                    'final_decision'       => $j['final_decision'] ?? null,
                    'student_confirmed_at' => $j['student_confirmed_at'] ?? null,
                    'result_snapshot'      => $j['result_snapshot'] ?? null,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['session_closed'] ?? $b['draft_sent_at'] ?? ''), (string)($a['session_closed'] ?? $a['draft_sent_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if (
            stripos($norm, 'SELECT ta.id, ta.status, ta.judul, ta.mahasiswa_id, ta.tahun_akademik_id FROM tugas_akhir ta') !== false
            && stripos($norm, 'LEFT JOIN mahasiswa m_owner') !== false
        ) {
            $taId       = (string)($params[0] ?? '');
            $mhsId      = (string)($params[1] ?? '');
            $kelompokId = $params[2] ?? null;
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if ($ta && ($ta['deleted_at'] ?? null) === null) {
                $owner = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $ownerKelompok = ($owner && ($owner['deleted_at'] ?? null) === null) ? ($owner['kelompok_id'] ?? null) : null;
                $owned = ($ta['mahasiswa_id'] === $mhsId)
                    || ($kelompokId !== null && $kelompokId !== '' && $ownerKelompok === $kelompokId);
                if ($owned) {
                    return [[
                        'id'                => $ta['id'],
                        'status'            => $ta['status'],
                        'judul'             => $ta['judul'],
                        'mahasiswa_id'      => $ta['mahasiswa_id'],
                        'tahun_akademik_id' => $ta['tahun_akademik_id'],
                    ]];
                }
            }
            return [];
        }

        if (
            stripos($norm, "SELECT aktivitas, created_at, keterangan FROM log_tugas_akhir WHERE tugas_akhir_id = ? AND tipe = 'skripsi' AND aktivitas IN (?, ?)") !== false
        ) {
            $taId = (string)($params[0] ?? '');
            $a1   = (string)($params[1] ?? '');
            $a2   = (string)($params[2] ?? '');
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $log) {
                if (
                    ($log['tugas_akhir_id'] ?? '') === $taId
                    && ($log['tipe'] ?? '') === 'skripsi'
                    && in_array((string)($log['aktivitas'] ?? ''), [$a1, $a2], true)
                ) {
                    $rows[] = [
                        'aktivitas'  => $log['aktivitas'],
                        'created_at' => $log['created_at'] ?? $now,
                        'keterangan' => $log['keterangan'] ?? null,
                    ];
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            return array_slice($rows, 0, 1);
        }

        // === REVISI SKRIPSI (MAHASISWA, DOSEN, ADMIN) ===
        if ((stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.dosen_pembimbing_id, d.nama_lengkap AS pembimbing_nama') !== false
                || (stripos($norm, 'ta.dosen_pembimbing_id') !== false && stripos($norm, 'd.nama_lengkap AS pembimbing_nama') !== false))
            && stripos($norm, 'FROM tugas_akhir ta') !== false
            && stripos($norm, 'ta.sub_judul') === false
            && stripos($norm, 'LEFT JOIN LATERAL') === false
        ) {
            $byIn = stripos($norm, 'WHERE ta.id IN (') !== false;
            $taSet = $byIn ? array_flip(array_map('strval', $params)) : [(string)($params[0] ?? '') => true];
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null || !isset($taSet[(string)$ta['id']])) continue;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                $rows[] = [
                    'id'                        => $ta['id'],
                    'tugas_akhir_id'            => $ta['id'],
                    'dosen_pembimbing_id'       => $ta['dosen_pembimbing_id'],
                    'kelompok_id'               => $m['kelompok_id'] ?? null,
                    'pembimbing_nama'           => $d['nama_lengkap'] ?? null,
                    'pembimbing_gelar_depan'    => $d['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $d['gelar_belakang'] ?? null,
                ];
            }
            return $rows;
        }

        if ((stripos($norm, 'SELECT DISTINCT ON (pg.tugas_akhir_id, pg.dosen_id)') !== false
                || stripos($norm, 'SELECT DISTINCT ON (pg.dosen_id) pg.dosen_id, pg.peran, pg.created_at, d.nama_lengkap') !== false)
            && stripos($norm, 'FROM penguji pg') !== false
        ) {
            $byIn = stripos($norm, 'pg.tugas_akhir_id IN (') !== false;
            $taSet = $byIn ? array_flip(array_map('strval', $params)) : [(string)($params[0] ?? '') => true];
            $seen = [];
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) !== null || ($pg['kategori'] ?? '') !== 'skripsi') continue;
                $tid = (string)($pg['tugas_akhir_id'] ?? '');
                if (!isset($taSet[$tid])) continue;
                if (str_contains(strtolower((string)($pg['peran'] ?? '')), 'pembimbing')) continue;
                $k = $tid . ':' . (string)$pg['dosen_id'];
                if (isset($seen[$k])) continue;
                $seen[$k] = true;
                $d = $this->tables['dosen'][$pg['dosen_id'] ?? ''] ?? null;
                if (!$d || ($d['deleted_at'] ?? null) !== null) continue;
                $rows[] = [
                    'tugas_akhir_id' => $tid,
                    'dosen_id'       => $pg['dosen_id'],
                    'peran'          => $pg['peran'] ?? 'Penguji',
                    'created_at'     => $pg['created_at'] ?? $now,
                    'nama_lengkap'   => $d['nama_lengkap'] ?? '',
                    'gelar_depan'    => $d['gelar_depan'] ?? null,
                    'gelar_belakang' => $d['gelar_belakang'] ?? null,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT tugas_akhir_id, dosen_id, status, approval_status, catatan_penolakan, created_at, updated_at FROM revisi_skripsi WHERE tugas_akhir_id IN (') !== false) {
            $taSet = array_flip(array_map('strval', $params));
            $rows = [];
            foreach ($this->tables['revisi_skripsi'] as $r) {
                if (isset($taSet[(string)($r['tugas_akhir_id'] ?? '')])) {
                    $rows[] = array_merge($r, [
                        'approval_status'   => $r['approval_status'] ?? (!empty($r['status']) ? 'disetujui' : 'menunggu'),
                        'catatan_penolakan' => $r['catatan_penolakan'] ?? null,
                        'updated_at'        => $r['updated_at'] ?? $r['created_at'] ?? $now,
                    ]);
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return $rows;
        }

        if (stripos($norm, 'SELECT id, status, approval_status FROM revisi_skripsi WHERE tugas_akhir_id = ? AND dosen_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $dId  = (string)($params[1] ?? '');
            $rows = [];
            foreach ($this->tables['revisi_skripsi'] as $r) {
                if (($r['tugas_akhir_id'] ?? '') === $taId && ($r['dosen_id'] ?? '') === $dId) {
                    $rows[] = array_merge($r, ['approval_status' => $r['approval_status'] ?? (!empty($r['status']) ? 'disetujui' : 'menunggu')]);
                }
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if (stripos($norm, 'SELECT r.*, d.nama_lengkap AS pembimbing_nama') !== false && stripos($norm, 'FROM revisi_skripsi r') !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['revisi_skripsi'] as $r) {
                if ($r['tugas_akhir_id'] !== $taId) continue;
                $d = $this->tables['dosen'][$r['dosen_id']] ?? null;
                if (!$d || ($d['deleted_at'] ?? null) !== null) continue;
                $rows[] = array_merge($r, [
                    'approval_status'           => $r['approval_status'] ?? (!empty($r['status']) ? 'disetujui' : 'menunggu'),
                    'catatan_penolakan'         => $r['catatan_penolakan'] ?? null,
                    'pembimbing_nama'           => $d['nama_lengkap'],
                    'pembimbing_gelar_depan'    => $d['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $d['gelar_belakang'] ?? null,
                ]);
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return $rows;
        }

        if (stripos($norm, 'SELECT id, status FROM revisi_skripsi WHERE tugas_akhir_id = ?') !== false) {
            $taId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['revisi_skripsi'] as $r) {
                if ($r['tugas_akhir_id'] === $taId) $rows[] = $r;
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return array_slice($rows, 0, 1);
        }

        if ((stripos($norm, 'SELECT r.id, r.tugas_akhir_id, r.status, r.approval_status, ta.status AS status_ta FROM revisi_skripsi r') !== false
                || stripos($norm, 'SELECT r.id, r.tugas_akhir_id, r.status, ta.status AS status_ta FROM revisi_skripsi r') !== false)
        ) {
            $revId   = (string)($params[0] ?? '');
            $dosenId = (string)($params[1] ?? '');
            $r = $this->tables['revisi_skripsi'][$revId] ?? null;
            if ($r && $r['dosen_id'] === $dosenId) {
                $ta = $this->tables['tugas_akhir'][$r['tugas_akhir_id']] ?? null;
                if ($ta) {
                    return [[
                        'id'              => $r['id'],
                        'tugas_akhir_id'  => $r['tugas_akhir_id'],
                        'status'          => $r['status'],
                        'approval_status' => $r['approval_status'] ?? (!empty($r['status']) ? 'disetujui' : 'menunggu'),
                        'status_ta'       => $ta['status'],
                    ]];
                }
            }
            return [];
        }

        if (stripos($norm, 'FROM revisi_skripsi r JOIN tugas_akhir ta') !== false) {
            $isAdminGetById = stripos($norm, 'WHERE r.id = ?') !== false && stripos($norm, 'AND r.dosen_id = ?') === false;
            $isDosenDetail  = stripos($norm, 'WHERE r.id = ? AND r.dosen_id = ?') !== false;
            $isDosenList    = stripos($norm, 'WHERE r.dosen_id = ?') !== false;
            $rows = [];
            foreach ($this->tables['revisi_skripsi'] as $r) {
                if ($isAdminGetById && $r['id'] !== (string)($params[0] ?? '')) continue;
                if ($isDosenDetail && ($r['id'] !== (string)($params[0] ?? '') || $r['dosen_id'] !== (string)($params[1] ?? ''))) continue;
                if ($isDosenList && $r['dosen_id'] !== (string)($params[0] ?? '')) continue;

                $ta = $this->tables['tugas_akhir'][$r['tugas_akhir_id']] ?? null;
                if (!$ta || ($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $d = $this->tables['dosen'][$r['dosen_id']] ?? null;
                if (!$isDosenList && !$isDosenDetail && (!$d || ($d['deleted_at'] ?? null) !== null)) continue;
                $p   = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id']] ?? [];

                $appStatus = $r['approval_status'] ?? (!empty($r['status']) ? 'disetujui' : 'menunggu');
                if ((stripos($norm, "r.approval_status = 'disetujui'") !== false || stripos($norm, 'AND r.status = TRUE') !== false)
                    && $appStatus !== 'disetujui' && empty($r['status'])
                ) continue;
                if (stripos($norm, "r.approval_status = 'ditolak'") !== false && $appStatus !== 'ditolak') continue;
                if (stripos($norm, 'AND r.status = FALSE') !== false && stripos($norm, 'disetujui') === false && stripos($norm, 'ditolak') === false && !empty($r['status'])) continue;

                $pIdx = $isDosenList ? 1 : 0;
                if (stripos($norm, 'm.nama_lengkap ILIKE ?') !== false) {
                    $kw = trim((string)($params[$pIdx] ?? ''), '%');
                    $pIdx += (stripos($norm, 'd.nama_lengkap ILIKE ?') !== false) ? 4 : 3;
                    $hay = ($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($ta['judul'] ?? '') . ' ' . ($d['nama_lengkap'] ?? '');
                    if ($kw !== '' && stripos($hay, $kw) === false) continue;
                }
                if (stripos($norm, 'AND m.prodi_id = ?') !== false) {
                    $prodiFilter = (string)($params[$pIdx] ?? '');
                    if (($m['prodi_id'] ?? '') !== $prodiFilter) continue;
                }

                $rows[] = array_merge($r, [
                    'revisi_id'               => $r['id'],
                    'revisi_status'           => $r['status'],
                    'approval_status'         => $appStatus,
                    'catatan_penolakan'       => $r['catatan_penolakan'] ?? null,
                    'catatan_mahasiswa'       => $r['catatan'],
                    'tanggal_pengajuan'       => $r['created_at'],
                    'tanggal_update'          => $r['updated_at'] ?? $r['created_at'],
                    'judul_skripsi'           => $ta['judul'],
                    'status_ta'               => $ta['status'],
                    'dosen_pembimbing_id'     => $ta['dosen_pembimbing_id'] ?? null,
                    'mahasiswa_id'            => $m['id'],
                    'nama_mahasiswa'          => $m['nama_lengkap'],
                    'nim'                     => $m['nim'],
                    'kelas'                   => $m['kelas'] ?? '-',
                    'nama_prodi'              => $p['nama_prodi'] ?? '-',
                    'nama_dosen'              => $d['nama_lengkap'] ?? '-',
                    'gelar_depan'             => $d['gelar_depan'] ?? null,
                    'gelar_belakang'          => $d['gelar_belakang'] ?? null,
                    'tahun_akademik_tahun'    => $tak['tahun'] ?? null,
                    'tahun_akademik_semester' => $tak['semester'] ?? null,
                ]);
            }
            usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            return ($isAdminGetById || $isDosenDetail) ? array_slice($rows, 0, 1) : $rows;
        }

        if (stripos($norm, "AND ta.status IN ('revisi_skripsi', 'lulus')") !== false) {
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null || !in_array($ta['status'], ['revisi_skripsi', 'lulus'], true)) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id']] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $rows[] = [
                    'id'                  => $ta['id'],
                    'judul'               => $ta['judul'],
                    'status'              => $ta['status'],
                    'dosen_pembimbing_id' => $ta['dosen_pembimbing_id'],
                    'nama_mahasiswa'      => $m['nama_lengkap'],
                    'nim'                 => $m['nim'],
                    'nama_dosen'          => $d['nama_lengkap'] ?? null,
                    'gelar_depan'         => $d['gelar_depan'] ?? null,
                    'gelar_belakang'      => $d['gelar_belakang'] ?? null,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT id, nama_lengkap, gelar_depan, gelar_belakang FROM dosen WHERE deleted_at IS NULL') !== false) {
            return array_values(array_filter($this->tables['dosen'], fn($d) => ($d['deleted_at'] ?? null) === null));
        }

        if (stripos($norm, 'INSERT INTO revisi_skripsi') !== false) {
            $id = (string)$params[0];
            if (count($params) === 4) {
                $this->tables['revisi_skripsi'][$id] = [
                    'id'                => $id,
                    'dosen_id'          => (string)$params[1],
                    'tugas_akhir_id'    => (string)$params[2],
                    'status'            => false,
                    'approval_status'   => 'menunggu',
                    'catatan_penolakan' => null,
                    'catatan'           => $params[3],
                    'deadline'          => date('Y-m-d H:i:s', strtotime('+14 days')),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            } elseif (count($params) === 5) {
                $st = in_array($params[3], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_skripsi'][$id] = [
                    'id'                => $id,
                    'dosen_id'          => (string)$params[1],
                    'tugas_akhir_id'    => (string)$params[2],
                    'status'            => $st,
                    'approval_status'   => $st ? 'disetujui' : 'menunggu',
                    'catatan_penolakan' => null,
                    'catatan'           => $params[4],
                    'deadline'          => date('Y-m-d H:i:s', strtotime('+14 days')),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            } else {
                $st = in_array($params[3], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_skripsi'][$id] = [
                    'id'                => $id,
                    'dosen_id'          => (string)$params[1],
                    'tugas_akhir_id'    => (string)$params[2],
                    'status'            => $st,
                    'approval_status'   => $st ? 'disetujui' : 'menunggu',
                    'catatan_penolakan' => null,
                    'catatan'           => $params[4],
                    'deadline'          => (string)$params[5],
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE revisi_skripsi SET catatan = ?, approval_status = 'menunggu', catatan_penolakan = NULL") !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['revisi_skripsi'][$id])) {
                $this->tables['revisi_skripsi'][$id]['catatan']           = (string)$params[0];
                $this->tables['revisi_skripsi'][$id]['status']            = false;
                $this->tables['revisi_skripsi'][$id]['approval_status']   = 'menunggu';
                $this->tables['revisi_skripsi'][$id]['catatan_penolakan'] = null;
                $this->tables['revisi_skripsi'][$id]['created_at']        = $now;
                $this->tables['revisi_skripsi'][$id]['updated_at']        = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE revisi_skripsi SET status = TRUE, approval_status = 'disetujui'") !== false) {
            $id = (string)($params[0] ?? '');
            $dId = isset($params[1]) ? (string)$params[1] : null;
            if (isset($this->tables['revisi_skripsi'][$id]) && ($dId === null || $this->tables['revisi_skripsi'][$id]['dosen_id'] === $dId)) {
                $this->tables['revisi_skripsi'][$id]['status']            = true;
                $this->tables['revisi_skripsi'][$id]['approval_status']   = 'disetujui';
                $this->tables['revisi_skripsi'][$id]['catatan_penolakan'] = null;
                $this->tables['revisi_skripsi'][$id]['updated_at']        = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, "UPDATE revisi_skripsi SET status = FALSE, approval_status = 'ditolak', catatan_penolakan = ?") !== false) {
            $note = (string)($params[0] ?? '');
            $id   = (string)($params[1] ?? '');
            $dId  = isset($params[2]) ? (string)$params[2] : null;
            if (isset($this->tables['revisi_skripsi'][$id]) && ($dId === null || $this->tables['revisi_skripsi'][$id]['dosen_id'] === $dId)) {
                $this->tables['revisi_skripsi'][$id]['status']            = false;
                $this->tables['revisi_skripsi'][$id]['approval_status']   = 'ditolak';
                $this->tables['revisi_skripsi'][$id]['catatan_penolakan'] = $note;
                $this->tables['revisi_skripsi'][$id]['updated_at']        = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, 'UPDATE revisi_skripsi SET catatan = ?, status = FALSE, created_at = CURRENT_TIMESTAMP WHERE id = ?') !== false) {
            $id = (string)($params[1] ?? '');
            if (isset($this->tables['revisi_skripsi'][$id])) {
                $this->tables['revisi_skripsi'][$id]['catatan']    = (string)$params[0];
                $this->tables['revisi_skripsi'][$id]['status']     = false;
                $this->tables['revisi_skripsi'][$id]['created_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_skripsi SET status = TRUE WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['revisi_skripsi'][$id])) {
                $this->tables['revisi_skripsi'][$id]['status'] = true;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_skripsi SET status = FALSE WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['revisi_skripsi'][$id])) {
                $this->tables['revisi_skripsi'][$id]['status'] = false;
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_skripsi SET status = ?, catatan = ? WHERE id = ?') !== false) {
            $id = (string)($params[2] ?? '');
            if (isset($this->tables['revisi_skripsi'][$id])) {
                $st = in_array($params[0], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_skripsi'][$id]['status']          = $st;
                $this->tables['revisi_skripsi'][$id]['approval_status'] = $st ? 'disetujui' : 'menunggu';
                $this->tables['revisi_skripsi'][$id]['catatan']         = $params[1];
            }
            return [[1]];
        }

        if (stripos($norm, 'UPDATE revisi_skripsi SET status = ?, catatan = ?, deadline = ? WHERE id = ?') !== false) {
            $id = (string)($params[3] ?? '');
            if (isset($this->tables['revisi_skripsi'][$id])) {
                $this->tables['revisi_skripsi'][$id]['status']   = in_array($params[0], [true, 1, '1', 'true', 'TRUE'], true);
                $this->tables['revisi_skripsi'][$id]['catatan']  = $params[1];
                $this->tables['revisi_skripsi'][$id]['deadline'] = (string)$params[2];
            }
            return [[1]];
        }

        if (stripos($norm, 'DELETE FROM revisi_skripsi WHERE id = ?') !== false) {
            $id = (string)($params[0] ?? '');
            unset($this->tables['revisi_skripsi'][$id]);
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL AND status = 'revisi_skripsi'") !== false) {
            $newSt = (string)($params[0] ?? 'lulus');
            $id    = (string)($params[1] ?? '');
            if (isset($this->tables['tugas_akhir'][$id]) && ($this->tables['tugas_akhir'][$id]['status'] ?? '') === 'revisi_skripsi') {
                $this->tables['tugas_akhir'][$id]['status']     = $newSt;
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
                return [[1]];
            }
            return [];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'lulus', updated_at = CURRENT_TIMESTAMP WHERE id = ?") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']     = 'lulus';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        if (stripos($norm, "UPDATE tugas_akhir SET status = 'revisi_skripsi', updated_at = CURRENT_TIMESTAMP WHERE id = ?") !== false) {
            $id = (string)($params[0] ?? '');
            if (isset($this->tables['tugas_akhir'][$id])) {
                $this->tables['tugas_akhir'][$id]['status']     = 'revisi_skripsi';
                $this->tables['tugas_akhir'][$id]['updated_at'] = $now;
            }
            return [[1]];
        }

        // === PHASE 3 MODULES: LOGIN RATE LIMIT, LOG TUGAS AKHIR, VERIFIKASI BERKAS, MAHASISWA BIMBINGAN, HASIL PENILAIAN ===
        if (stripos($norm, "SELECT MAX(created_at) FROM audit_trail WHERE table_name = 'users' AND action = 'LOGIN'") !== false) {
            $winSec = max(1, (int)($params[0] ?? 300));
            $ip = (string)($params[1] ?? '');
            $hasPair = stripos($norm, "new_data->>'email'") !== false;
            $email = $hasPair ? strtolower((string)($params[2] ?? '')) : null;
            $cutoffTs = time() - $winSec;
            $maxTs = null;
            foreach ($this->tables['audit_trail'] as $a) {
                if (($a['table_name'] ?? '') !== 'users' || ($a['action'] ?? '') !== 'LOGIN' || ($a['status'] ?? '') !== 'success') continue;
                if ((string)($a['ip_address'] ?? '') !== $ip) continue;
                if ($email !== null) {
                    $nd = is_string($a['new_data'] ?? null) ? (json_decode($a['new_data'], true) ?: []) : (array)($a['new_data'] ?? []);
                    if (strtolower((string)($nd['email'] ?? '')) !== $email) continue;
                }
                $ts = strtotime((string)($a['created_at'] ?? '')) ?: 0;
                if ($ts < $cutoffTs) continue;
                if ($maxTs === null || (string)$a['created_at'] > $maxTs) {
                    $maxTs = (string)$a['created_at'];
                }
            }
            return $maxTs !== null ? [[$maxTs]] : [];
        }

        if (stripos($norm, 'SELECT COUNT(*) AS fail_count, EXTRACT(EPOCH FROM') !== false && stripos($norm, 'FROM audit_trail') !== false) {
            $winSec = max(1, (int)($params[0] ?? 300));
            $ip = (string)($params[1] ?? '');
            $hasPair = stripos($norm, "new_data->>'email'") !== false;
            $email = $hasPair ? strtolower((string)($params[2] ?? '')) : null;
            $hasSince = stripos($norm, 'AND created_at > ?') !== false;
            $sinceStr = $hasSince ? (string)end($params) : null;
            $cutoffTs = time() - $winSec;
            $count = 0;
            $latestTs = 0;
            foreach ($this->tables['audit_trail'] as $a) {
                if (($a['table_name'] ?? '') !== 'users' || ($a['action'] ?? '') !== 'LOGIN_FAILED' || ($a['status'] ?? '') !== 'failed') continue;
                if ((string)($a['ip_address'] ?? '') !== $ip) continue;
                $nd = is_string($a['new_data'] ?? null) ? (json_decode($a['new_data'], true) ?: []) : (array)($a['new_data'] ?? []);
                if (strtolower((string)($nd['reason'] ?? '')) === 'rate_limited') continue;
                if ($email !== null && strtolower((string)($nd['email'] ?? '')) !== $email) continue;
                $cStr = (string)($a['created_at'] ?? '');
                $ts = strtotime($cStr) ?: 0;
                if ($ts < $cutoffTs) continue;
                if ($sinceStr !== null && $cStr <= $sinceStr) continue;
                $count++;
                if ($ts > $latestTs) $latestTs = $ts;
            }
            $elapsed = $count > 0 ? max(0, time() - $latestTs) : 0;
            return [['fail_count' => $count, 'elapsed_sec' => $elapsed]];
        }

        if (stripos($norm, 'SELECT u.id, u.email, COALESCE(m.nama_lengkap, d.nama_lengkap, a.nama_lengkap, u.email) AS nama_lengkap FROM users u') !== false) {
            $idSet = array_flip(array_map('strval', $params));
            $rows = [];
            foreach ($this->tables['users'] as $u) {
                if (($u['deleted_at'] ?? null) !== null || empty($u['is_active']) || !isset($idSet[(string)$u['id']])) continue;
                $nama = $u['email'];
                foreach ($this->tables['mahasiswa'] as $m) {
                    if (($m['deleted_at'] ?? null) === null && ($m['user_id'] ?? '') === $u['id']) { $nama = $m['nama_lengkap']; break; }
                }
                foreach ($this->tables['dosen'] as $d) {
                    if (($d['deleted_at'] ?? null) === null && ($d['user_id'] ?? '') === $u['id']) { $nama = $d['nama_lengkap']; break; }
                }
                foreach ($this->tables['admin'] as $a) {
                    if (($a['deleted_at'] ?? null) === null && ($a['user_id'] ?? '') === $u['id']) { $nama = $a['nama_lengkap']; break; }
                }
                $rows[] = ['id' => $u['id'], 'email' => $u['email'], 'nama_lengkap' => $nama];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT judul FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL') !== false) {
            $ta = $this->tables['tugas_akhir'][(string)($params[0] ?? '')] ?? null;
            return ($ta && ($ta['deleted_at'] ?? null) === null) ? [[$ta['judul'] ?? '']] : [];
        }

        if (stripos($norm, 'SELECT id FROM log_tugas_akhir WHERE id IN (') !== false) {
            $idSet = array_flip(array_map('strval', $params));
            $rows = [];
            foreach ($this->tables['log_tugas_akhir'] as $lt) {
                if (isset($idSet[(string)($lt['id'] ?? '')])) {
                    $rows[] = [$lt['id']];
                }
            }
            return $rows;
        }

        if (stripos($norm, 'm.sertifikat IS NOT NULL') !== false && stripos($norm, 'FROM mahasiswa m JOIN users u') !== false) {
            $isSummaryAgg = stripos($norm, 'COUNT(*) FILTER') !== false;
            $isSummary = $isSummaryAgg || stripos($norm, 'SELECT m.sertifikat AS sertifikat_raw FROM mahasiswa m') !== false;
            $isCount   = stripos($norm, 'SELECT COUNT(*) FROM mahasiswa m') !== false;
            $search = null;
            $prodiFilter = null;
            $limit = 10;
            $offset = 0;
            if (!$isSummary) {
                $hasSearch = stripos($norm, 'm.nama_lengkap ILIKE ?') !== false;
                $hasProdi = stripos($norm, 'm.prodi_id = ?') !== false;
                $idx = 0;
                if ($hasSearch) {
                    $search = strtolower(trim((string)($params[0] ?? ''), '%'));
                    $idx = 4;
                }
                if ($hasProdi && isset($params[$idx])) {
                    $prodiFilter = (string)$params[$idx];
                    $idx++;
                }
                if (!$isCount && isset($params[$idx])) {
                    $limit = max(1, (int)$params[$idx]);
                    $offset = max(0, (int)($params[$idx + 1] ?? 0));
                }
            }
            $akunFilter = stripos($norm, 'u.is_active = TRUE') !== false
                ? true
                : (stripos($norm, 'u.is_active = FALSE') !== false ? false : null);
            $stFilter = '';
            if (stripos($norm, "LOWER(elem->>'status'), 'menunggu') = 'valid'") !== false && stripos($norm, 'NOT EXISTS') === false) {
                $stFilter = 'valid';
            } elseif (stripos($norm, "LOWER(elem->>'status'), 'menunggu') = 'menunggu'") !== false) {
                $stFilter = 'menunggu';
            } elseif (stripos($norm, "IN ('valid', 'menunggu')") !== false) {
                $stFilter = 'tidak_valid';
            }

            $rows = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if (($m['deleted_at'] ?? null) !== null) continue;
                $u = $this->tables['users'][$m['user_id'] ?? ''] ?? null;
                if (!$u || ($u['deleted_at'] ?? null) !== null) continue;
                if ($akunFilter !== null && ((bool)($u['is_active'] ?? false)) !== $akunFilter) continue;
                if ($prodiFilter !== null && (string)($m['prodi_id'] ?? '') !== $prodiFilter) continue;
                $certs = is_string($m['sertifikat'] ?? null) ? json_decode($m['sertifikat'], true) : (is_array($m['sertifikat'] ?? null) ? $m['sertifikat'] : []);
                if (!is_array($certs) || empty($certs)) continue;

                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                if ($search !== null && $search !== '') {
                    $hay = strtolower(($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($p['nama_prodi'] ?? ''));
                    if (!str_contains($hay, $search)) continue;
                }

                if ($stFilter !== '') {
                    $statuses = array_map(static fn($c) => strtolower((string)($c['status'] ?? 'menunggu')), array_filter($certs, 'is_array'));
                    $hasValid = in_array('valid', $statuses, true);
                    $hasPending = in_array('menunggu', $statuses, true);
                    if ($stFilter === 'valid' && !$hasValid) continue;
                    if ($stFilter === 'menunggu' && ($hasValid || !$hasPending)) continue;
                    if ($stFilter === 'tidak_valid' && ($hasValid || $hasPending)) continue;
                }

                if ($isSummaryAgg) {
                    $validCerts = array_values(array_filter($certs, static fn($c) => is_array($c) && trim((string)($c['key'] ?? '')) !== ''));
                    if (empty($validCerts)) continue;
                    $statuses = array_map(static fn($c) => strtolower(trim((string)($c['status'] ?? 'menunggu'))), $validCerts);
                    $hasValid = in_array('valid', $statuses, true);
                    $hasPending = false;
                    foreach ($statuses as $st) {
                        if ($st !== 'valid' && $st !== 'tidak_valid') {
                            $hasPending = true;
                            break;
                        }
                    }
                    $rows[] = ['has_valid' => $hasValid, 'has_pending' => $hasPending];
                } elseif ($isSummary) {
                    $rows[] = ['sertifikat_raw' => is_string($m['sertifikat']) ? $m['sertifikat'] : json_encode($certs)];
                } else {
                    $rows[] = [
                        'id'             => $m['id'],
                        'nim'            => $m['nim'] ?? '',
                        'nama_lengkap'   => $m['nama_lengkap'] ?? '',
                        'sertifikat_raw' => is_string($m['sertifikat']) ? $m['sertifikat'] : json_encode($certs),
                        'updated_at'     => $m['updated_at'] ?? $m['created_at'] ?? $now,
                        'email'          => $u['email'] ?? '',
                        'is_active'      => $u['is_active'] ?? true,
                        'nama_prodi'     => $p['nama_prodi'] ?? null,
                    ];
                }
            }
            if ($isCount) return [[count($rows)]];
            if ($isSummaryAgg) {
                $agg = ['total' => 0, 'valid' => 0, 'menunggu' => 0, 'tidak_valid' => 0];
                foreach ($rows as $r) {
                    $agg['total']++;
                    if (!empty($r['has_valid'])) {
                        $agg['valid']++;
                    } elseif (!empty($r['has_pending'])) {
                        $agg['menunggu']++;
                    } else {
                        $agg['tidak_valid']++;
                    }
                }
                return [$agg];
            }
            if ($isSummary) return $rows;
            usort($rows, fn($a, $b) => strcmp((string)$b['updated_at'], (string)$a['updated_at']) ?: strcmp((string)$a['nama_lengkap'], (string)$b['nama_lengkap']));
            return array_slice($rows, $offset, $limit);
        }

        if (stripos($norm, 'SELECT m.id, m.user_id, m.nim, m.nama_lengkap, m.sertifikat AS sertifikat_raw') !== false && stripos($norm, 'WHERE m.id = ?') !== false) {
            $m = $this->tables['mahasiswa'][(string)($params[0] ?? '')] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) return [];
            $u = $this->tables['users'][$m['user_id'] ?? ''] ?? null;
            if (!$u || ($u['deleted_at'] ?? null) !== null) return [];
            $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
            return [[
                'id'             => $m['id'],
                'user_id'        => $m['user_id'],
                'nim'            => $m['nim'] ?? '',
                'nama_lengkap'   => $m['nama_lengkap'] ?? '',
                'sertifikat_raw' => is_string($m['sertifikat'] ?? null) ? $m['sertifikat'] : (is_array($m['sertifikat'] ?? null) ? json_encode($m['sertifikat']) : null),
                'updated_at'     => $m['updated_at'] ?? $m['created_at'] ?? $now,
                'email'          => $u['email'] ?? '',
                'is_active'      => $u['is_active'] ?? true,
                'nama_prodi'     => $p['nama_prodi'] ?? null,
                'kode_prodi'     => $p['kode_prodi'] ?? null,
                'jenjang'        => $p['jenjang'] ?? null,
            ]];
        }

        if (stripos($norm, 'AS cert_count FROM mahasiswa m JOIN users u') !== false) {
            $rows = [];
            foreach ($this->tables['mahasiswa'] as $m) {
                if (($m['deleted_at'] ?? null) !== null) continue;
                $u = $this->tables['users'][$m['user_id'] ?? ''] ?? null;
                if (!$u || ($u['deleted_at'] ?? null) !== null || empty($u['is_active'])) continue;
                $certs = is_string($m['sertifikat'] ?? null) ? json_decode($m['sertifikat'], true) : (is_array($m['sertifikat'] ?? null) ? $m['sertifikat'] : []);
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $rows[] = [
                    'id'           => $m['id'],
                    'nim'          => $m['nim'] ?? '',
                    'nama_lengkap' => $m['nama_lengkap'] ?? '',
                    'nama_prodi'   => $p['nama_prodi'] ?? null,
                    'cert_count'   => is_array($certs) ? count($certs) : 0,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.judul, ta.sub_judul, ta.type AS topik_type, ta.status AS status_ta') !== false) {
            $dosenId = (string)($params[0] ?? '');
            $idx = 1;
            $search = null;
            if (stripos($norm, 'm.nama_lengkap ILIKE ?') !== false) {
                $search = strtolower(trim((string)($params[$idx] ?? ''), '%'));
                $idx += 3;
            }
            $statusFilter = stripos($norm, 'AND ta.status::text = ?') !== false ? (string)($params[$idx] ?? '') : '';

            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null || ($ta['dosen_pembimbing_id'] ?? '') !== $dosenId) continue;
                if ($statusFilter !== '' && ($ta['status'] ?? '') !== $statusFilter) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $u = $this->tables['users'][$m['user_id'] ?? ''] ?? null;
                if ($u && ($u['deleted_at'] ?? null) !== null) $u = null;
                if ($search !== null && $search !== '') {
                    $hay = strtolower(($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($ta['judul'] ?? ''));
                    if (!str_contains($hay, $search)) continue;
                }
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id'] ?? ''] ?? [];
                $semCount = 0;
                $skrCount = 0;
                foreach ($this->tables['bimbingan'] as $b) {
                    if (($b['deleted_at'] ?? null) === null && ($b['tugas_akhir_id'] ?? '') === $ta['id'] && ($b['status'] ?? '') === 'diterima') {
                        if (($b['tipe'] ?? '') === 'sempro') $semCount++;
                        if (($b['tipe'] ?? '') === 'skripsi') $skrCount++;
                    }
                }
                $rows[] = [
                    'tugas_akhir_id'          => $ta['id'],
                    'judul'                   => $ta['judul'],
                    'sub_judul'               => $ta['sub_judul'] ?? '',
                    'topik_type'              => $ta['type'] ?? 'mandiri',
                    'status_ta'               => $ta['status'],
                    'kelompok_id'             => $m['kelompok_id'] ?? null,
                    'created_at'              => $ta['created_at'] ?? $now,
                    'mahasiswa_id'            => $m['id'],
                    'nama_lengkap'            => $m['nama_lengkap'],
                    'nim'                     => $m['nim'],
                    'email'                   => $u['email'] ?? null,
                    'nama_prodi'              => $p['nama_prodi'] ?? null,
                    'tahun_akademik'          => $tak['tahun'] ?? null,
                    'tahun_semester'          => $tak['semester'] ?? null,
                    'min_sempro_bimbingan'    => 3,
                    'sempro_bimbingan_count'  => $semCount,
                    'skripsi_bimbingan_count' => $skrCount,
                ];
            }
            usort($rows, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']) ?: strcmp((string)$a['nama_lengkap'], (string)$b['nama_lengkap']));
            return $rows;
        }

        // HasilPenilaianSempro / HasilPenilaianSkripsi (Admin & Dosen)
        if (stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.judul, ta.status AS status_ta, ta.tahun_akademik_id, m.nama_lengkap AS mahasiswa_nama') !== false) {
            $isDosen  = stripos($norm, 'AS is_pembimbing') !== false;
            $kat      = stripos($norm, "j1.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $nsTable  = $kat === 'skripsi' ? 'nilai_skripsi' : 'nilai_sempro';
            $dosenId  = $isDosen ? (string)($params[0] ?? '') : null;
            $hasSearch = stripos($norm, 'm.nama_lengkap ILIKE ?') !== false;
            $search   = $hasSearch ? strtolower(trim((string)($params[$isDosen ? 5 : 0] ?? ''), '%')) : '';

            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
                $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
                $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id'] ?? ''] ?? [];

                $jRow = null;
                foreach ($this->tables['jadwal'] as $j) {
                    if (($j['deleted_at'] ?? null) === null && ($j['tugas_akhir_id'] ?? '') === $ta['id'] && ($j['type'] ?? '') === $kat) {
                        $jRow = $j;
                        break;
                    }
                }

                $pgIds = [];
                $peranMe = null;
                foreach ($this->tables['penguji'] as $pg) {
                    if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $ta['id'] && ($pg['kategori'] ?? '') === $kat) {
                        $pgIds[$pg['id']] = true;
                        if ($isDosen && ($pg['dosen_id'] ?? '') === $dosenId) {
                            $peranMe = $pg['peran'];
                        }
                    }
                }

                $totalNilai = 0.0;
                $jumlahNilai = 0;
                $catatanLast = null;
                foreach ($this->tables[$nsTable] as $ns) {
                    if (($ns['deleted_at'] ?? null) === null && isset($pgIds[$ns['penguji_id'] ?? ''])) {
                        $totalNilai += $nsTable === 'nilai_sempro'
                            ? (float)($ns['skor_rata'] ?? $ns['skor'] ?? 0)
                            : (float)($ns['skor'] ?? 0);
                        $jumlahNilai++;
                        if (!empty(trim((string)($ns['catatan'] ?? '')))) {
                            $catatanLast = (string)$ns['catatan'];
                        }
                    }
                }

                if ($isDosen) {
                    $isPemb = ($ta['dosen_pembimbing_id'] ?? '') === $dosenId;
                    if (!$isPemb && $peranMe === null) continue;
                }

                $activeStatuses = ['seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus'];
                if ($jumlahNilai === 0 && $jRow === null && !in_array((string)$ta['status'], $activeStatuses, true)) {
                    continue;
                }

                if ($search !== '' && !str_contains(strtolower(($m['nama_lengkap'] ?? '') . ' ' . ($m['nim'] ?? '') . ' ' . ($ta['judul'] ?? '')), $search)) {
                    continue;
                }

                $rows[] = [
                    'tugas_akhir_id'            => $ta['id'],
                    'judul'                     => $ta['judul'],
                    'status_ta'                 => $ta['status'],
                    'tahun_akademik_id'         => $ta['tahun_akademik_id'],
                    'mahasiswa_nama'            => $m['nama_lengkap'],
                    'nim'                       => $m['nim'],
                    'nama_prodi'                => $p['nama_prodi'] ?? null,
                    'pembimbing_nama'           => $d['nama_lengkap'] ?? null,
                    'pembimbing_gelar_depan'    => $d['gelar_depan'] ?? null,
                    'pembimbing_gelar_belakang' => $d['gelar_belakang'] ?? null,
                    'tahun_akademik_tahun'      => $tak['tahun'] ?? null,
                    'tahun_akademik_semester'   => $tak['semester'] ?? null,
                    'min_sempro'                => $tak['min_sempro'] ?? null,
                    'min_skripsi'               => $tak['min_skripsi'] ?? null,
                    'tanggal_sidang'            => $jRow['tanggal'] ?? null,
                    'waktu_mulai'               => $jRow['waktu_mulai'] ?? null,
                    'waktu_selesai'             => $jRow['waktu_selesai'] ?? null,
                    'total_nilai'               => $totalNilai,
                    'jumlah_nilai'              => $jumlahNilai,
                    'catatan_terakhir'          => $catatanLast,
                    'is_pembimbing'             => $isDosen ? (($ta['dosen_pembimbing_id'] ?? '') === $dosenId) : false,
                    'peran_penguji'             => $peranMe,
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.judul, m.nama_lengkap AS mahasiswa_nama, m.nim FROM tugas_akhir ta') !== false) {
            $kat = stripos($norm, "pg.kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $nsTable = $kat === 'skripsi' ? 'nilai_skripsi' : 'nilai_sempro';
            $rows = [];
            foreach ($this->tables['tugas_akhir'] as $ta) {
                if (($ta['deleted_at'] ?? null) !== null) continue;
                $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
                if (!$m || ($m['deleted_at'] ?? null) !== null) continue;
                $pgIds = [];
                foreach ($this->tables['penguji'] as $pg) {
                    if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $ta['id'] && ($pg['kategori'] ?? '') === $kat) {
                        $pgIds[$pg['id']] = true;
                    }
                }
                if (empty($pgIds)) continue;
                $hasScore = false;
                foreach ($this->tables[$nsTable] as $ns) {
                    if (($ns['deleted_at'] ?? null) === null && isset($pgIds[$ns['penguji_id'] ?? ''])) { $hasScore = true; break; }
                }
                if ($hasScore) continue;
                $rows[] = [
                    'tugas_akhir_id' => $ta['id'],
                    'judul'          => $ta['judul'],
                    'mahasiswa_nama' => $m['nama_lengkap'],
                    'nim'            => $m['nim'],
                ];
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT ta.id AS tugas_akhir_id, ta.judul, ta.sub_judul, ta.status AS status_ta') !== false) {
            $taId = (string)($params[0] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) return [];
            $m = $this->tables['mahasiswa'][$ta['mahasiswa_id'] ?? ''] ?? null;
            if (!$m || ($m['deleted_at'] ?? null) !== null) return [];
            $kat = stripos($norm, "j1.type = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $p = $this->tables['prodi'][$m['prodi_id'] ?? ''] ?? null;
            $d = !empty($ta['dosen_pembimbing_id']) ? ($this->tables['dosen'][$ta['dosen_pembimbing_id']] ?? null) : null;
            $tak = $this->tables['tahun_akademik'][$ta['tahun_akademik_id'] ?? ''] ?? [];
            $jRow = null;
            foreach ($this->tables['jadwal'] as $j) {
                if (($j['deleted_at'] ?? null) === null && ($j['tugas_akhir_id'] ?? '') === $ta['id'] && ($j['type'] ?? '') === $kat) {
                    $jRow = $j;
                    break;
                }
            }
            $loc = ($jRow && !empty($jRow['lokasi_id'])) ? ($this->tables['lokasi'][$jRow['lokasi_id']] ?? null) : null;
            return [[
                'tugas_akhir_id'            => $ta['id'],
                'judul'                     => $ta['judul'],
                'sub_judul'                 => $ta['sub_judul'] ?? '',
                'status_ta'                 => $ta['status'],
                'tahun_akademik_id'         => $ta['tahun_akademik_id'],
                'mahasiswa_nama'            => $m['nama_lengkap'],
                'nim'                       => $m['nim'],
                'nama_prodi'                => $p['nama_prodi'] ?? null,
                'pembimbing_nama'           => $d['nama_lengkap'] ?? null,
                'pembimbing_gelar_depan'    => $d['gelar_depan'] ?? null,
                'pembimbing_gelar_belakang' => $d['gelar_belakang'] ?? null,
                'tahun_akademik_tahun'      => $tak['tahun'] ?? null,
                'tahun_akademik_semester'   => $tak['semester'] ?? null,
                'min_sempro'                => $tak['min_sempro'] ?? null,
                'min_skripsi'               => $tak['min_skripsi'] ?? null,
                'tanggal_sidang'            => $jRow['tanggal'] ?? null,
                'waktu_mulai'               => $jRow['waktu_mulai'] ?? null,
                'waktu_selesai'             => $jRow['waktu_selesai'] ?? null,
                'gedung'                    => $loc['gedung'] ?? null,
                'ruangan'                   => $loc['ruangan'] ?? null,
            ]];
        }

        if (stripos($norm, 'FROM rubrik r JOIN komponen_penilaian kp') !== false
            && stripos($norm, 'kp.id, kp.nama, kp.parameter_uji, kp.bobot') !== false
            && stripos($norm, 'kp.max_nilai, r.nama AS rubrik_nama') !== false
        ) {
            $tahunId = (string)($params[0] ?? '');
            $tipe = stripos($norm, "r.tipe = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['rubrik'] as $r) {
                if (($r['deleted_at'] ?? null) !== null || ($r['tahun_akademik_id'] ?? '') !== $tahunId || ($r['tipe'] ?? '') !== $tipe) continue;
                foreach ($this->tables['komponen_penilaian'] as $kp) {
                    if (($kp['deleted_at'] ?? null) === null && ($kp['rubrik_id'] ?? '') === $r['id']) {
                        $rows[] = [
                            'id'            => $kp['id'],
                            'nama'          => $kp['nama'],
                            'parameter_uji' => $kp['parameter_uji'] ?? null,
                            'bobot'         => $kp['bobot'],
                            'min_nilai'     => $kp['min_nilai'] ?? 0,
                            'max_nilai'     => $kp['max_nilai'],
                            'rubrik_nama'   => $r['nama'],
                        ];
                    }
                }
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT pg.id AS penguji_id, pg.peran, d.nama_lengkap, d.gelar_depan, d.gelar_belakang FROM penguji pg JOIN dosen d') !== false) {
            $taId = (string)($params[0] ?? '');
            $kat = stripos($norm, "pg.kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $rows = [];
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === $kat) {
                    $d = $this->tables['dosen'][$pg['dosen_id'] ?? ''] ?? null;
                    if ($d && ($d['deleted_at'] ?? null) === null) {
                        $rows[] = [
                            'penguji_id'     => $pg['id'],
                            'peran'          => $pg['peran'] ?? 'anggota',
                            'nama_lengkap'   => $d['nama_lengkap'],
                            'gelar_depan'    => $d['gelar_depan'] ?? null,
                            'gelar_belakang' => $d['gelar_belakang'] ?? null,
                        ];
                    }
                }
            }
            return $rows;
        }

        if (stripos($norm, 'SELECT komponen_penilaian_id, komponen_nilai_skripsi, skor, catatan FROM nilai_skripsi WHERE penguji_id = ?') !== false) {
            $pgId = (string)($params[0] ?? '');
            $rows = [];
            foreach ($this->tables['nilai_skripsi'] as $ns) {
                if (($ns['deleted_at'] ?? null) === null && ($ns['penguji_id'] ?? '') === $pgId) {
                    $rows[] = [
                        'komponen_penilaian_id'  => $ns['komponen_penilaian_id'],
                        'komponen_nilai_skripsi' => $ns['komponen_nilai_skripsi'] ?? null,
                        'skor'                   => $ns['skor'],
                        'catatan'                => $ns['catatan'] ?? '',
                    ];
                }
            }
            return $rows;
        }

        if (stripos($norm, 'AS is_pembimbing') !== false && stripos($norm, 'AS peran_penguji') !== false && stripos($norm, 'FROM tugas_akhir ta WHERE ta.id = ?') !== false) {
            $dosenId = (string)($params[0] ?? '');
            $taId = (string)($params[3] ?? '');
            $kat = stripos($norm, "pg.kategori = 'skripsi'") !== false ? 'skripsi' : 'sempro';
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) return [];
            $isPembimbing = (($ta['dosen_pembimbing_id'] ?? '') === $dosenId);
            if (!$isPembimbing) {
                foreach ($this->tables['pembimbing'] as $pb) {
                    if (($pb['deleted_at'] ?? null) === null && ($pb['mahasiswa_id'] ?? '') === ($ta['mahasiswa_id'] ?? '') && ($pb['dosen_id'] ?? '') === $dosenId) {
                        $isPembimbing = true;
                        break;
                    }
                }
            }
            $peranPenguji = null;
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === $kat && ($pg['dosen_id'] ?? '') === $dosenId) {
                    $peranPenguji = $pg['peran'] ?? null;
                    break;
                }
            }
            if (!$isPembimbing && $peranPenguji === null) return [];
            return [[
                'is_pembimbing' => $isPembimbing,
                'peran_penguji' => $peranPenguji,
            ]];
        }

        // === SURAT KEPUTUSAN (SK) SIDANG SKRIPSI ===
        if (stripos($norm, 'SELECT pg_advisory_xact_lock(') !== false) {
            return [[1]];
        }

        if (stripos($norm, 'FROM surat_keputusan WHERE jadwal_id = ? AND tugas_akhir_id = ?') !== false) {
            $jId = (string) ($params[0] ?? '');
            $taId = (string) ($params[1] ?? '');
            foreach ($this->tables['surat_keputusan'] as $sk) {
                if (($sk['jadwal_id'] ?? '') === $jId && ($sk['tugas_akhir_id'] ?? '') === $taId) {
                    return [$sk];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT COALESCE(MAX(nomor_urut), 0) + 1 FROM surat_keputusan WHERE prodi_id = ? AND tahun = ?') !== false) {
            $prodiId = (string) ($params[0] ?? '');
            $tahun = (int) ($params[1] ?? 0);
            $maxUrut = 0;
            foreach ($this->tables['surat_keputusan'] as $sk) {
                if (($sk['prodi_id'] ?? '') === $prodiId && (int) ($sk['tahun'] ?? 0) === $tahun) {
                    $maxUrut = max($maxUrut, (int) ($sk['nomor_urut'] ?? 0));
                }
            }
            return [[$maxUrut + 1]];
        }

        if (stripos($norm, 'INSERT INTO surat_keputusan') !== false) {
            $id = (string) ($params[0] ?? '');
            $this->tables['surat_keputusan'][$id] = [
                'id'             => $id,
                'jadwal_id'      => (string) ($params[1] ?? ''),
                'tugas_akhir_id' => (string) ($params[2] ?? ''),
                'prodi_id'       => (string) ($params[3] ?? ''),
                'tahun'          => (int) ($params[4] ?? 0),
                'nomor_urut'     => (int) ($params[5] ?? 1),
                'nomor_surat'    => (string) ($params[6] ?? ''),
                'batas_revisi'   => $params[7] !== null ? (string) $params[7] : null,
                'issued_by'      => $params[8] !== null ? (string) $params[8] : null,
                'issued_at'      => $now,
                'created_at'     => $now,
            ];
            return [];
        }

        if (stripos($norm, "SELECT d.id, d.nip, d.nama_lengkap, d.gelar_depan, d.gelar_belakang FROM penguji pg JOIN dosen d ON d.id = pg.dosen_id") !== false) {
            $taId = (string) ($params[0] ?? '');
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null
                    && ($pg['tugas_akhir_id'] ?? '') === $taId
                    && ($pg['kategori'] ?? '') === 'skripsi'
                    && strtolower(trim((string) ($pg['peran'] ?? ''))) === 'ketua'
                ) {
                    $d = $this->tables['dosen'][$pg['dosen_id'] ?? ''] ?? null;
                    if ($d && ($d['deleted_at'] ?? null) === null) {
                        return [[
                            'id'             => $d['id'],
                            'nip'            => $d['nip'] ?? '-',
                            'nama_lengkap'   => $d['nama_lengkap'] ?? '-',
                            'gelar_depan'    => $d['gelar_depan'] ?? null,
                            'gelar_belakang' => $d['gelar_belakang'] ?? null,
                        ]];
                    }
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT id, nip, nama_lengkap, gelar_depan, gelar_belakang FROM dosen WHERE id = ? AND deleted_at IS NULL') !== false) {
            $dId = (string) ($params[0] ?? '');
            $d = $this->tables['dosen'][$dId] ?? null;
            return ($d && ($d['deleted_at'] ?? null) === null) ? [$d] : [];
        }

        if (stripos($norm, 'SELECT 1 FROM tugas_akhir ta WHERE ta.id = ? AND ta.deleted_at IS NULL AND ( ta.dosen_pembimbing_id = ?') !== false) {
            $taId = (string) ($params[0] ?? '');
            $dosenId = (string) ($params[1] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            if (!$ta || ($ta['deleted_at'] ?? null) !== null) {
                return [];
            }
            if (($ta['dosen_pembimbing_id'] ?? '') === $dosenId) {
                return [[1]];
            }
            foreach ($this->tables['pembimbing'] as $pb) {
                if (($pb['deleted_at'] ?? null) === null && ($pb['mahasiswa_id'] ?? '') === ($ta['mahasiswa_id'] ?? '') && ($pb['dosen_id'] ?? '') === $dosenId) {
                    return [[1]];
                }
            }
            foreach ($this->tables['penguji'] as $pg) {
                if (($pg['deleted_at'] ?? null) === null && ($pg['tugas_akhir_id'] ?? '') === $taId && ($pg['kategori'] ?? '') === 'skripsi' && ($pg['dosen_id'] ?? '') === $dosenId) {
                    return [[1]];
                }
            }
            return [];
        }

        if (stripos($norm, 'SELECT 1 FROM tugas_akhir WHERE id = ? AND mahasiswa_id = ? AND deleted_at IS NULL') !== false) {
            $taId = (string) ($params[0] ?? '');
            $mhsId = (string) ($params[1] ?? '');
            $ta = $this->tables['tugas_akhir'][$taId] ?? null;
            return ($ta && ($ta['deleted_at'] ?? null) === null && ($ta['mahasiswa_id'] ?? '') === $mhsId) ? [[1]] : [];
        }

        return [];
    }
}

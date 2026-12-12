<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';

use Ramsey\Uuid\Uuid;

class AuditTrailModel
{
    /**
     * Daftar tabel yang memiliki trigger PL/pgSQL `trg_audit_*`.
     * Seluruh pencatatan INSERT/UPDATE/DELETE ditangani otomatis di level database.
     */
    public const TRIGGERED_TABLES = [
        'users',
        'admin',
        'dosen',
        'mahasiswa',
        'prodi',
        'tahun_akademik',
        'lokasi',
        'topik_dosen',
        'rubrik',
        'komponen_penilaian',
        'tugas_akhir',
        'kelompok',
        'pembimbing',
        'pembimbing_diajukan',
        'kuota_topik',
        'bimbingan',
        'jadwal',
        'penguji',
        'nilai_sempro',
        'nilai_skripsi',
        'revisi_sempro',
        'revisi_skripsi',
    ];

    private PDO $db;

    /**
     * Inisialisasi koneksi database pada model audit trail.
     *
     * @param PDO|null $db Koneksi PDO opsional; jika null akan menggunakan koneksi global.
     */
    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } else {
            global $conn;
            $this->db = $conn;
        }
    }

    /**
     * Menyetel variabel konteks sesi PostgreSQL (`app.*`) agar trigger PL/pgSQL
     * dapat mengisi user_id, ip_address, user_agent, request_method, dan request_url.
     */
    public static function syncDbSessionContext(?PDO $db = null, ?string $userId = null): void
    {
        try {
            global $conn;
            $pdo = $db ?? $conn;
            if (!$pdo instanceof PDO) {
                return;
            }
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
                return;
            }

            if ($userId === null || !Uuid::isValid($userId)) {
                $sessionUser = Auth::user();
                if (!empty($sessionUser['id']) && Uuid::isValid((string) $sessionUser['id'])) {
                    $userId = (string) $sessionUser['id'];
                } else {
                    $userId = '';
                }
            }

            $ipAddress = self::extractClientIp();
            $userAgent = substr(trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 1000);
            $method    = substr(strtoupper(trim((string) ($_SERVER['REQUEST_METHOD'] ?? (PHP_SAPI === 'cli' ? 'CLI' : '')))), 0, 10);
            $url       = substr(trim((string) ($_SERVER['REQUEST_URI'] ?? '')), 0, 2000);

            $stmt = $pdo->prepare("
                SELECT set_config('app.current_user_id', ?, false),
                       set_config('app.ip_address', ?, false),
                       set_config('app.user_agent', ?, false),
                       set_config('app.request_method', ?, false),
                       set_config('app.request_url', ?, false),
                       set_config('app.audit_disabled', 'false', false),
                       set_config('app.audit_description', '', false)
            ");
            $stmt->execute([$userId, $ipAddress, $userAgent, $method, $url]);
        } catch (Throwable $e) {
            error_log('AuditTrailModel::syncDbSessionContext Error: ' . $e->getMessage());
        }
    }

    /**
     * Mengekstrak alamat IP klien dari request saat ini dengan mempertimbangkan daftar trusted proxy.
     *
     * @return string Alamat IP klien yang valid (maksimal 45 karakter), atau string kosong jika tidak tersedia.
     */
    public static function extractClientIp(): string
    {
        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $validRemote = ($remoteAddr !== '' && filter_var($remoteAddr, FILTER_VALIDATE_IP)) ? $remoteAddr : '';

        if ($validRemote !== '' && self::isTrustedProxy($validRemote)) {
            $forwarded = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
            if ($forwarded !== '') {
                $parts = array_reverse(array_map('trim', explode(',', $forwarded)));
                foreach ($parts as $candidate) {
                    if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP) && !self::isTrustedProxy($candidate)) {
                        return substr($candidate, 0, 45);
                    }
                }
            }
        }

        return $validRemote !== '' ? substr($validRemote, 0, 45) : '';
    }

    private static function isTrustedProxy(string $ip): bool
    {
        $raw = function_exists('env')
            ? (string) (env('TRUSTED_PROXIES', '') ?? '')
            : (string) (getenv('TRUSTED_PROXIES') ?: '');
        $raw = trim($raw);
        if ($raw === '') {
            return false;
        }

        foreach (explode(',', $raw) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            if ($entry === $ip) {
                return true;
            }
            if (str_contains($entry, '/') && self::ipInCidr($ip, $entry)) {
                return true;
            }
        }

        return false;
    }

    private static function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $maskBits] = array_pad(explode('/', $cidr, 2), 2, null);
        if ($subnet === null || $maskBits === null || !ctype_digit($maskBits)) {
            return false;
        }

        $ipBin = @inet_pton($ip);
        $subBin = @inet_pton($subnet);
        if ($ipBin === false || $subBin === false || strlen($ipBin) !== strlen($subBin)) {
            return false;
        }

        $bits = (int) $maskBits;
        $maxBits = strlen($ipBin) * 8;
        if ($bits < 0 || $bits > $maxBits) {
            return false;
        }

        $fullBytes = intdiv($bits, 8);
        $remBits = $bits % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subBin, 0, $fullBytes)) {
            return false;
        }
        if ($remBits > 0) {
            $mask = (0xFF << (8 - $remBits)) & 0xFF;
            if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subBin[$fullBytes]) & $mask)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Mencatat event autentikasi (LOGIN, LOGOUT, LOGIN_FAILED) ke tabel audit_trail.
     */
    public static function logAuthEvent(
        string $action,
        ?string $userId = null,
        array $newData = [],
        ?string $description = null,
        string $status = 'success',
        ?PDO $customDb = null
    ): ?string {
        try {
            global $conn;
            $db = $customDb ?? $conn;
            if (!$db instanceof PDO) {
                return null;
            }

            $action = substr(strtoupper(trim($action)), 0, 50);
            if ($action === '') {
                return null;
            }

            $status = strtolower(trim($status));
            if (!in_array($status, ['success', 'failed', 'pending'], true)) {
                $status = 'success';
            }

            $validUserId = ($userId !== null && Uuid::isValid($userId)) ? $userId : null;
            $recordId = $validUserId;

            $sanitized = [];
            foreach ($newData as $k => $v) {
                $kLower = strtolower((string) $k);
                if (in_array($kLower, ['password', 'password_hash', 'token', 'remember_token', 'secret', 'api_key'], true) || str_contains($kLower, 'password')) {
                    $sanitized[$k] = '********';
                } else {
                    $sanitized[$k] = $v;
                }
            }
            $newJson = empty($sanitized) ? null : json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($newJson === false) {
                $newJson = null;
            }

            $ipAddress = self::extractClientIp();
            $userAgent = substr(trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 1000);
            $method    = substr(strtoupper(trim((string) ($_SERVER['REQUEST_METHOD'] ?? (PHP_SAPI === 'cli' ? 'CLI' : '')))), 0, 10);
            $url       = substr(trim((string) ($_SERVER['REQUEST_URI'] ?? '')), 0, 2000);

            $id = Uuid::uuid4()->toString();

            $stmt = $db->prepare("
                INSERT INTO audit_trail (
                    id,
                    user_id,
                    action,
                    table_name,
                    record_id,
                    old_data,
                    new_data,
                    description,
                    ip_address,
                    user_agent,
                    request_method,
                    request_url,
                    status,
                    created_at
                ) VALUES (
                    ?, ?, ?, 'users', ?,
                    NULL,
                    CAST(? AS JSONB),
                    ?, ?, ?, ?, ?,
                    CAST(? AS enum_audit_trail_status),
                    CURRENT_TIMESTAMP
                )
            ");

            $stmt->execute([
                $id,
                $validUserId,
                $action,
                $recordId,
                $newJson,
                $description !== null && trim($description) !== '' ? trim($description) : null,
                $ipAddress !== '' ? $ipAddress : null,
                $userAgent !== '' ? $userAgent : null,
                $method !== '' ? $method : null,
                $url !== '' ? $url : null,
                $status,
            ]);

            return $id;
        } catch (Throwable $e) {
            error_log('AuditTrailModel::logAuthEvent Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Membangun klausa WHERE dan parameter untuk filter jejak audit.
     */
    private function buildWhere(array $filters = []): array
    {
        $sql = ' WHERE 1=1';
        $params = [];

        // Pencarian teks bebas (search query)
        if (!empty($filters['q'])) {
            $keyword = '%' . trim((string)$filters['q']) . '%';
            $sql .= ' AND (
                a.table_name ILIKE ? OR
                a.action ILIKE ? OR
                a.record_id ILIKE ? OR
                a.description ILIKE ? OR
                a.new_data::TEXT ILIKE ? OR
                a.old_data::TEXT ILIKE ? OR
                u.email ILIKE ? OR
                adm.nama_lengkap ILIKE ? OR
                dsn.nama_lengkap ILIKE ? OR
                mhs.nama_lengkap ILIKE ?
            )';
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }

        // Filter berdasarkan aksi (INSERT, UPDATE, DELETE)
        if (!empty($filters['action'])) {
            $sql .= ' AND a.action = ?';
            $params[] = strtoupper(trim((string)$filters['action']));
        }

        // Filter berdasarkan tabel target
        if (!empty($filters['table'])) {
            $sql .= ' AND a.table_name = ?';
            $params[] = strtolower(trim((string)$filters['table']));
        }

        // Filter berdasarkan status
        if (!empty($filters['status']) && in_array(strtolower(trim((string)$filters['status'])), ['success', 'failed', 'pending'], true)) {
            $sql .= ' AND a.status = CAST(? AS enum_audit_trail_status)';
            $params[] = strtolower(trim((string)$filters['status']));
        }

        // Filter berdasarkan tanggal awal
        if (!empty($filters['start_date'])) {
            $sql .= ' AND a.created_at >= ?';
            $params[] = trim((string)$filters['start_date']) . ' 00:00:00';
        }

        // Filter berdasarkan tanggal akhir
        if (!empty($filters['end_date'])) {
            $sql .= ' AND a.created_at <= ?';
            $params[] = trim((string)$filters['end_date']) . ' 23:59:59';
        }

        return [$sql, $params];
    }

    /**
     * Mengambil data audit trail dengan pagination, terurut dari yang TERBARU.
     */
    public function getPaginated(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        [$whereSql, $params] = $this->buildWhere($filters);

        $sql = '
            SELECT 
                a.id,
                a.user_id,
                a.action,
                a.table_name,
                a.record_id,
                a.new_data,
                a.old_data,
                a.description,
                a.ip_address,
                a.user_agent,
                a.request_method,
                a.request_url,
                a.status,
                a.created_at,
                u.email AS user_email,
                u.role AS user_role,
                COALESCE(adm.nama_lengkap, dsn.nama_lengkap, mhs.nama_lengkap, u.email, \'Sistem\') AS actor_name
            FROM audit_trail a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN admin adm ON adm.user_id = u.id AND adm.deleted_at IS NULL
            LEFT JOIN dosen dsn ON dsn.user_id = u.id AND dsn.deleted_at IS NULL
            LEFT JOIN mahasiswa mhs ON mhs.user_id = u.id AND mhs.deleted_at IS NULL
            ' . $whereSql . '
            ORDER BY a.created_at DESC
            LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset . '
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung total data audit trail yang sesuai filter.
     */
    public function countAll(array $filters = []): int
    {
        [$whereSql, $params] = $this->buildWhere($filters);

        $sql = '
            SELECT COUNT(*)
            FROM audit_trail a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN admin adm ON adm.user_id = u.id AND adm.deleted_at IS NULL
            LEFT JOIN dosen dsn ON dsn.user_id = u.id AND dsn.deleted_at IS NULL
            LEFT JOIN mahasiswa mhs ON mhs.user_id = u.id AND mhs.deleted_at IS NULL
            ' . $whereSql . '
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Mengambil detail satu data audit trail berdasarkan ID.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT 
                a.id,
                a.user_id,
                a.action,
                a.table_name,
                a.record_id,
                a.new_data,
                a.old_data,
                a.description,
                a.ip_address,
                a.user_agent,
                a.request_method,
                a.request_url,
                a.status,
                a.created_at,
                u.email AS user_email,
                u.role AS user_role,
                COALESCE(adm.nama_lengkap, dsn.nama_lengkap, mhs.nama_lengkap, u.email, \'Sistem\') AS actor_name
            FROM audit_trail a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN admin adm ON adm.user_id = u.id AND adm.deleted_at IS NULL
            LEFT JOIN dosen dsn ON dsn.user_id = u.id AND dsn.deleted_at IS NULL
            LEFT JOIN mahasiswa mhs ON mhs.user_id = u.id AND mhs.deleted_at IS NULL
            WHERE a.id = ?
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Mendapatkan daftar nama tabel unik yang ada di log audit trail.
     */
    public function getDistinctTables(): array
    {
        $defaultTables = self::TRIGGERED_TABLES;

        try {
            $stmt = $this->db->query("SELECT DISTINCT table_name FROM audit_trail WHERE table_name IS NOT NULL AND table_name <> '' ORDER BY table_name ASC");
            $tablesInDb = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
            $allTables = array_unique(array_merge($defaultTables, $tablesInDb));
            sort($allTables);
            return $allTables;
        } catch (Throwable $e) {
            sort($defaultTables);
            return $defaultTables;
        }
    }

    /**
     * Mendapatkan statistik singkat jejak audit untuk kartu ringkasan.
     */
    public function getStats(): array
    {
        try {
            $totalStmt = $this->db->query('SELECT COUNT(*) FROM audit_trail');
            $total = (int)$totalStmt->fetchColumn();

            $insertStmt = $this->db->query("SELECT COUNT(*) FROM audit_trail WHERE action = 'INSERT'");
            $totalInsert = (int)$insertStmt->fetchColumn();

            $updateStmt = $this->db->query("SELECT COUNT(*) FROM audit_trail WHERE action = 'UPDATE'");
            $totalUpdate = (int)$updateStmt->fetchColumn();

            $deleteStmt = $this->db->query("SELECT COUNT(*) FROM audit_trail WHERE action = 'DELETE'");
            $totalDelete = (int)$deleteStmt->fetchColumn();

            $todayStmt = $this->db->query("SELECT COUNT(*) FROM audit_trail WHERE created_at >= CURRENT_DATE");
            $totalToday = (int)$todayStmt->fetchColumn();

            return [
                'total'        => $total,
                'total_insert' => $totalInsert,
                'total_update' => $totalUpdate,
                'total_delete' => $totalDelete,
                'total_today'  => $totalToday,
            ];
        } catch (Throwable $e) {
            return [
                'total'        => 0,
                'total_insert' => 0,
                'total_update' => 0,
                'total_delete' => 0,
                'total_today'  => 0,
            ];
        }
    }
}

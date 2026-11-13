<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';

use Ramsey\Uuid\Uuid;

class AuditTrailModel
{
    private PDO $db;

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
     * Catat aktivitas audit trail ke dalam database secara otomatis.
     *
     * @param string      $action    Jenis aksi: INSERT, UPDATE, DELETE
     * @param string      $tableName Nama tabel target
     * @param array       $newData   Data baru setelah operasi (array asosiatif)
     * @param array       $oldData   Data lama sebelum operasi (array asosiatif)
     * @param string|null $userId    ID user pelaksana (opsional, default dari session Auth)
     * @param PDO|null    $customDb  Instance PDO khusus jika berada di dalam transaksi
     * @return string|null ID UUID dari log yang dibuat, atau null jika gagal
     */
    public static function log(
        string $action,
        string $tableName,
        array $newData = [],
        array $oldData = [],
        ?string $userId = null,
        ?PDO $customDb = null
    ): ?string {
        try {
            global $conn;
            $db = $customDb ?? $conn;

            if (!$db) {
                return null;
            }

            // Normalisasi aksi
            $action = strtoupper(trim($action));
            if (!in_array($action, ['INSERT', 'UPDATE', 'DELETE'], true)) {
                $action = 'UPDATE';
            }

            // Normalisasi nama tabel
            $tableName = strtolower(trim($tableName));

            // Tentukan ID User yang melakukan aksi
            if ($userId === null || !Uuid::isValid($userId)) {
                $sessionUser = Auth::user();
                if (!empty($sessionUser['id']) && Uuid::isValid($sessionUser['id'])) {
                    $userId = $sessionUser['id'];
                } else {
                    // Fallback ke user admin pertama jika dijalankan dari seeder atau CLI
                    $fallbackStmt = $db->query("SELECT id FROM users WHERE role = 'admin' AND deleted_at IS NULL ORDER BY created_at ASC LIMIT 1");
                    $fallbackId = $fallbackStmt ? $fallbackStmt->fetchColumn() : false;
                    if ($fallbackId && Uuid::isValid((string)$fallbackId)) {
                        $userId = (string)$fallbackId;
                    } else {
                        // Jika tidak ada admin, ambil sembarang user aktif
                        $anyStmt = $db->query("SELECT id FROM users WHERE deleted_at IS NULL ORDER BY created_at ASC LIMIT 1");
                        $anyId = $anyStmt ? $anyStmt->fetchColumn() : false;
                        if ($anyId && Uuid::isValid((string)$anyId)) {
                            $userId = (string)$anyId;
                        } else {
                            // Tidak ada user di database, batalkan agar tidak melanggar foreign key
                            return null;
                        }
                    }
                }
            }

            // Sensor data sensitif (password, password_hash, token)
            $sanitizedNew = self::sanitizeData($newData);
            $sanitizedOld = self::sanitizeData($oldData);

            $newJson = json_encode(empty($sanitizedNew) ? (object)[] : $sanitizedNew, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $oldJson = json_encode(empty($sanitizedOld) ? (object)[] : $sanitizedOld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($newJson === false) {
                $newJson = '{}';
            }
            if ($oldJson === false) {
                $oldJson = '{}';
            }

            $id = Uuid::uuid4()->toString();

            $stmt = $db->prepare('
                INSERT INTO audit_trail (
                    id,
                    user_id,
                    action,
                    table_name,
                    new_data,
                    old_data,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');

            $stmt->execute([
                $id,
                $userId,
                $action,
                $tableName,
                $newJson,
                $oldJson,
            ]);

            return $id;
        } catch (Throwable $e) {
            // Jangan sampai kegagalan audit merusak alur transaksi utama aplikasi
            error_log('AuditTrailModel::log Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Sensor data sensitif seperti password sebelum disimpan ke audit trail.
     */
    private static function sanitizeData(array $data): array
    {
        $sensitiveKeys = [
            'password',
            'password_hash',
            'token',
            'remember_token',
            'secret',
            'api_key',
        ];

        $sanitized = [];
        foreach ($data as $key => $value) {
            $keyLower = strtolower((string)$key);
            if (in_array($keyLower, $sensitiveKeys, true) || str_contains($keyLower, 'password')) {
                $sanitized[$key] = '********';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::sanitizeData($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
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
                a.new_data ILIKE ? OR
                a.old_data ILIKE ? OR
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
                a.new_data,
                a.old_data,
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
                a.new_data,
                a.old_data,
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
        $defaultTables = ['prodi', 'tahun_akademik', 'topik_dosen', 'dosen', 'mahasiswa', 'users', 'admin'];

        try {
            $stmt = $this->db->query('SELECT DISTINCT table_name FROM audit_trail ORDER BY table_name ASC');
            $tablesInDb = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
            $allTables = array_unique(array_merge($defaultTables, $tablesInDb));
            sort($allTables);
            return $allTables;
        } catch (Throwable $e) {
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

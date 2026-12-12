<?php

require_once __DIR__ . '/../config/database.php';

class LoginModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database untuk model autentikasi login.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mencari akun pengguna aktif berdasarkan alamat email (case-insensitive).
     *
     * @param string $email Alamat email pengguna yang akan dicari.
     * @return array|null Data pengguna (id, email, password_hash, role) atau null jika tidak ditemukan.
     */
    public function findActiveUserByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('
            SELECT id, email, password_hash, role
            FROM users
            WHERE LOWER(email) = LOWER(?)
              AND is_active = TRUE
              AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /**
     * Hitung sisa waktu blokir (detik) berbasis tabel audit_trail untuk kombinasi IP + email.
     * Menggunakan server-side DB sehingga tidak dapat dilewati dengan rotasi cookie sesi.
     */
    public function getLoginRateLimitRemainingSeconds(
        string $ipAddress,
        string $email = '',
        int $windowSeconds = 300,
        int $maxAttemptsPerPair = 5,
        int $maxAttemptsPerIp = 15
    ): int {
        $ipAddress = trim($ipAddress);
        $email = strtolower(trim($email));

        if ($ipAddress === '' && $email === '') {
            return 0;
        }

        // 1. Cek batas percobaan gagal untuk kombinasi IP + email (jika email diberikan)
        if ($ipAddress !== '' && $email !== '') {
            $pairRemaining = $this->checkWindowLimit(
                "ip_address = ? AND LOWER(COALESCE(new_data->>'email', '')) = ?",
                [$ipAddress, $email],
                $windowSeconds,
                $maxAttemptsPerPair
            );
            if ($pairRemaining > 0) {
                return $pairRemaining;
            }
        }

        // 2. Cek batas percobaan gagal total per IP (mencegah rotasi banyak email dari 1 IP)
        if ($ipAddress !== '') {
            $ipRemaining = $this->checkWindowLimit(
                'ip_address = ?',
                [$ipAddress],
                $windowSeconds,
                $maxAttemptsPerIp
            );
            if ($ipRemaining > 0) {
                return $ipRemaining;
            }
        }

        return 0;
    }

    private function checkWindowLimit(string $scopeWhere, array $scopeParams, int $windowSeconds, int $maxAttempts): int
    {
        $cutoffExpr = "CURRENT_TIMESTAMP - (? * INTERVAL '1 second')";

        // Reset hitungan sejak login sukses terakhir pada scope yang sama
        $lastSuccessStmt = $this->db->prepare("
            SELECT MAX(created_at)
            FROM audit_trail
            WHERE table_name = 'users'
              AND action = 'LOGIN'
              AND status = 'success'
              AND created_at >= {$cutoffExpr}
              AND {$scopeWhere}
        ");
        $lastSuccessStmt->execute(array_merge([$windowSeconds], $scopeParams));
        $lastSuccessAt = $lastSuccessStmt->fetchColumn();

        $sinceSql = $lastSuccessAt ? 'AND created_at > ?' : '';
        $countParams = array_merge([$windowSeconds], $scopeParams);
        if ($lastSuccessAt) {
            $countParams[] = (string) $lastSuccessAt;
        }

        $failStmt = $this->db->prepare("
            SELECT COUNT(*) AS fail_count,
                   EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - MAX(created_at)))::INTEGER AS elapsed_sec
            FROM audit_trail
            WHERE table_name = 'users'
              AND action = 'LOGIN_FAILED'
              AND status = 'failed'
              AND COALESCE(new_data->>'reason', '') <> 'rate_limited'
              AND created_at >= {$cutoffExpr}
              AND {$scopeWhere}
              {$sinceSql}
        ");
        $failStmt->execute($countParams);
        $row = $failStmt->fetch(PDO::FETCH_ASSOC);

        $failCount = (int) ($row['fail_count'] ?? 0);
        if ($failCount < $maxAttempts) {
            return 0;
        }

        $elapsed = max(0, (int) ($row['elapsed_sec'] ?? 0));
        return max(1, $windowSeconds - $elapsed);
    }
}

<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Mailer.php';

use Ramsey\Uuid\Uuid;

class LogTugasAkhirModel
{
    private PDO $db;

    /** @var array<int, array{db: PDO, items: array<int, array{log_id: string, email: string, nama: string, payload: array}>}> */
    private static array $pendingEmails = [];
    private static bool $shutdownRegistered = false;

    /**
     * Inisialisasi koneksi database untuk model log dan notifikasi tugas akhir.
     *
     * @param PDO|null $db Instance koneksi PDO opsional; menggunakan koneksi global jika null.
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
     * Mencatat log tugas akhir sekaligus notifikasi untuk 1 atau lebih penerima pada tabel `log_tugas_akhir`.
     *
     * @param PDO   $db
     * @param array $recipients Array of ['user_id' => string, 'role' => 'mahasiswa'|'dosen'|'admin', 'url' => ?string]
     */
    public static function notify(
        PDO $db,
        string $tugasAkhirId,
        string $actorUserId,
        string $tipe,
        string $message,
        string $statusLama,
        string $statusBaru,
        array $recipients = [],
        ?string $keterangan = null
    ): void {
        if (!Uuid::isValid($tugasAkhirId) || !Uuid::isValid($actorUserId)) {
            return;
        }

        $tipe = in_array($tipe, ['sempro', 'skripsi', 'lainnya'], true) ? $tipe : 'lainnya';
        $message = mb_substr(trim($message), 0, 255);
        if ($message === '') {
            return;
        }
        $ket = $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : $message;
        $statusLama = mb_substr(trim($statusLama) !== '' ? trim($statusLama) : 'belum_ada', 0, 50);
        $statusBaru = mb_substr(trim($statusBaru) !== '' ? trim($statusBaru) : 'belum_ada', 0, 50);

        $stmt = $db->prepare('
            INSERT INTO log_tugas_akhir (
                id,
                tugas_akhir_id,
                user_id,
                recipient_user_id,
                recipient_role,
                tipe,
                aktivitas,
                status_lama,
                status_baru,
                keterangan,
                target_url,
                is_read,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, FALSE, CURRENT_TIMESTAMP)
        ');

        // Deduplikasi penerima berdasarkan user_id
        $uniqueRecipients = [];
        foreach ($recipients as $rcp) {
            $rUid = trim((string) ($rcp['user_id'] ?? ''));
            if (!Uuid::isValid($rUid)) {
                continue;
            }
            if (!isset($uniqueRecipients[$rUid])) {
                $uniqueRecipients[$rUid] = [
                    'user_id' => $rUid,
                    'role'    => trim((string) ($rcp['role'] ?? '')) ?: null,
                    'url'     => isset($rcp['url']) && trim((string) $rcp['url']) !== '' ? mb_substr(trim((string) $rcp['url']), 0, 255) : null,
                ];
            }
        }

        if (empty($uniqueRecipients)) {
            // Tetap simpan 1 baris log umum bila belum ada penerima spesifik
            $stmt->execute([
                Uuid::uuid4()->toString(),
                $tugasAkhirId,
                $actorUserId,
                null,
                null,
                $tipe,
                $message,
                $statusLama,
                $statusBaru,
                $ket,
                null,
            ]);
            return;
        }

        $insertedLogIds = [];
        foreach ($uniqueRecipients as $uid => $rcp) {
            $logId = Uuid::uuid4()->toString();
            $stmt->execute([
                $logId,
                $tugasAkhirId,
                $actorUserId,
                $rcp['user_id'],
                $rcp['role'],
                $tipe,
                $message,
                $statusLama,
                $statusBaru,
                $ket,
                $rcp['url'],
            ]);
            $insertedLogIds[$uid] = $logId;
        }

        // Kirim notifikasi email HTML+CSS hanya setelah transaksi commit (mencegah lock contention & phantom email)
        self::dispatchEmailNotifications($db, $tugasAkhirId, $tipe, $message, $ket, $uniqueRecipients, $insertedLogIds);
    }

    /**
     * Menyiapkan payload email dan mengirimkannya langsung jika di luar transaksi,
     * atau menundanya hingga transaksi benar-benar ter-commit.
     *
     * @param array<string, array{user_id: string, role: ?string, url: ?string}> $uniqueRecipients
     * @param array<string, string> $insertedLogIds Map user_id => log_tugas_akhir.id
     */
    private static function dispatchEmailNotifications(
        PDO $db,
        string $tugasAkhirId,
        string $tipe,
        string $message,
        string $keterangan,
        array $uniqueRecipients,
        array $insertedLogIds = []
    ): void {
        try {
            if (empty($uniqueRecipients) || !Mailer::isEnabled()) {
                return;
            }

            $userIds = array_keys($uniqueRecipients);
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));
            $userStmt = $db->prepare("
                SELECT u.id,
                       u.email,
                       COALESCE(m.nama_lengkap, d.nama_lengkap, a.nama_lengkap, u.email) AS nama_lengkap
                FROM users u
                LEFT JOIN mahasiswa m ON m.user_id = u.id AND m.deleted_at IS NULL
                LEFT JOIN dosen d ON d.user_id = u.id AND d.deleted_at IS NULL
                LEFT JOIN admin a ON a.user_id = u.id AND a.deleted_at IS NULL
                WHERE u.id IN ($placeholders)
                  AND u.is_active = TRUE
                  AND u.deleted_at IS NULL
            ");
            $userStmt->execute($userIds);
            $users = $userStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (empty($users)) {
                return;
            }

            $taStmt = $db->prepare('SELECT judul FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL LIMIT 1');
            $taStmt->execute([$tugasAkhirId]);
            $judul = (string) ($taStmt->fetchColumn() ?: '');

            $subjectPrefix = match ($tipe) {
                'sempro'  => '[Sempro]',
                'skripsi' => '[Skripsi]',
                default   => '[SPIRIT]',
            };
            $subject = $subjectPrefix . ' ' . mb_substr($message, 0, 120);

            $emailItems = [];
            foreach ($users as $u) {
                $uid = (string) ($u['id'] ?? '');
                $email = trim((string) ($u['email'] ?? ''));
                $nama = trim((string) ($u['nama_lengkap'] ?? ''));
                if ($email === '' || !isset($uniqueRecipients[$uid])) {
                    continue;
                }

                $emailItems[] = [
                    'log_id'  => $insertedLogIds[$uid] ?? '',
                    'email'   => $email,
                    'nama'    => $nama,
                    'payload' => [
                        'subject'    => $subject,
                        'message'    => $message,
                        'keterangan' => $keterangan,
                        'judul'      => $judul,
                        'tipe'       => $tipe,
                        'target_url' => $uniqueRecipients[$uid]['url'] ?? null,
                    ],
                ];
            }

            if (empty($emailItems)) {
                return;
            }

            // Jika sedang dalam transaksi DB, tunda SMTP I/O agar tidak menahan lock & mencegah phantom email saat rollback.
            if ($db->inTransaction()) {
                $dbKey = spl_object_id($db);
                if (!isset(self::$pendingEmails[$dbKey])) {
                    self::$pendingEmails[$dbKey] = ['db' => $db, 'items' => []];
                }
                foreach ($emailItems as $item) {
                    self::$pendingEmails[$dbKey]['items'][] = $item;
                }

                if (!self::$shutdownRegistered) {
                    self::$shutdownRegistered = true;
                    register_shutdown_function(static function (): void {
                        if (function_exists('fastcgi_finish_request')) {
                            @fastcgi_finish_request();
                        }
                        self::flushPendingEmails();
                    });
                }
                return;
            }

            foreach ($emailItems as $item) {
                Mailer::sendNotification($item['email'], $item['nama'], $item['payload']);
            }
        } catch (Throwable $e) {
            error_log('LogTugasAkhirModel::dispatchEmailNotifications Error: ' . $e->getMessage());
        }
    }

    /**
     * Kirim email yang tertunda hanya jika transaksi sudah commit (terverifikasi ada di `log_tugas_akhir`).
     */
    public static function flushPendingEmails(?PDO $targetDb = null): int
    {
        $sentCount = 0;
        $targetKey = $targetDb !== null ? spl_object_id($targetDb) : null;

        foreach (self::$pendingEmails as $dbKey => $bucket) {
            if ($targetKey !== null && $dbKey !== $targetKey) {
                continue;
            }

            $db = $bucket['db'];
            $items = $bucket['items'];

            // Jangan kirim jika transaksi masih aktif/belum di-commit
            if ($db->inTransaction()) {
                continue;
            }

            unset(self::$pendingEmails[$dbKey]);
            if (empty($items) || !Mailer::isEnabled()) {
                continue;
            }

            try {
                $logIds = array_values(array_filter(array_column($items, 'log_id'), static fn ($id): bool => $id !== ''));
                $committedMap = [];
                if (!empty($logIds)) {
                    $ph = implode(',', array_fill(0, count($logIds), '?'));
                    $chk = $db->prepare("SELECT id FROM log_tugas_akhir WHERE id IN ($ph)");
                    $chk->execute($logIds);
                    foreach ($chk->fetchAll(PDO::FETCH_COLUMN) ?: [] as $cid) {
                        $committedMap[(string) $cid] = true;
                    }
                }

                foreach ($items as $item) {
                    $logId = (string) ($item['log_id'] ?? '');
                    if ($logId !== '' && !isset($committedMap[$logId])) {
                        // Transaksi di-rollback: batalkan pengiriman email (anti phantom email)
                        continue;
                    }
                    if (Mailer::sendNotification($item['email'], $item['nama'], $item['payload'])) {
                        $sentCount++;
                    }
                }
            } catch (Throwable $e) {
                error_log('LogTugasAkhirModel::flushPendingEmails Error: ' . $e->getMessage());
            }
        }

        return $sentCount;
    }

    /**
     * Ambil seluruh user_id admin aktif.
     *
     * @return array<int, array{user_id: string, role: string, url: ?string}>
     */
    public static function getAdminRecipients(PDO $db, ?string $url = null): array
    {
        $stmt = $db->query("
            SELECT id
            FROM users
            WHERE role = 'admin'
              AND is_active = TRUE
              AND deleted_at IS NULL
        ");
        $ids = $stmt ? ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
        $list = [];
        foreach ($ids as $id) {
            if (Uuid::isValid((string) $id)) {
                $list[] = ['user_id' => (string) $id, 'role' => 'admin', 'url' => $url];
            }
        }
        return $list;
    }

    /**
     * Ambil info ringkas tugas akhir + mahasiswa + dosen pembimbing.
     */
    public static function getTugasAkhirContext(PDO $db, string $tugasAkhirId): ?array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return null;
        }

        $stmt = $db->prepare('
            SELECT ta.id AS tugas_akhir_id,
                   ta.judul,
                   ta.status,
                   ta.dosen_pembimbing_id,
                   m.id AS mahasiswa_id,
                   m.user_id AS mahasiswa_user_id,
                   m.nama_lengkap AS mahasiswa_nama,
                   d.user_id AS pembimbing_user_id,
                   d.nama_lengkap AS pembimbing_nama
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.id = ?
              AND ta.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$tugasAkhirId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Ambil user_id & nama dosen berdasarkan dosen.id.
     */
    public static function getDosenById(PDO $db, string $dosenId): ?array
    {
        if (!Uuid::isValid($dosenId)) {
            return null;
        }

        $stmt = $db->prepare('
            SELECT id, user_id, nama_lengkap
            FROM dosen
            WHERE id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$dosenId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Ambil daftar penerima dosen penguji berdasarkan tugas_akhir_id dan kategori ('sempro' | 'skripsi').
     *
     * @return array<int, array{user_id: string, role: string, url: ?string, dosen_id: string, nama_lengkap: string, peran: string}>
     */
    public static function getExaminerRecipients(PDO $db, string $tugasAkhirId, string $kategori, ?string $url = null): array
    {
        if (!Uuid::isValid($tugasAkhirId)) {
            return [];
        }

        $stmt = $db->prepare("
            SELECT DISTINCT ON (d.user_id)
                   d.id AS dosen_id,
                   d.user_id,
                   d.nama_lengkap,
                   pg.peran
            FROM penguji pg
            JOIN dosen d ON d.id = pg.dosen_id AND d.deleted_at IS NULL
            WHERE pg.tugas_akhir_id = ?
              AND pg.kategori = ?
              AND pg.deleted_at IS NULL
              AND LOWER(COALESCE(pg.peran, '')) <> 'pembimbing'
            ORDER BY d.user_id, pg.created_at ASC
        ");
        $stmt->execute([$tugasAkhirId, $kategori]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $list = [];
        foreach ($rows as $row) {
            if (!empty($row['user_id']) && Uuid::isValid((string) $row['user_id'])) {
                $list[] = [
                    'user_id'      => (string) $row['user_id'],
                    'role'         => 'dosen',
                    'url'          => $url,
                    'dosen_id'     => (string) $row['dosen_id'],
                    'nama_lengkap' => (string) ($row['nama_lengkap'] ?? 'Dosen'),
                    'peran'        => (string) ($row['peran'] ?? 'Penguji'),
                ];
            }
        }
        return $list;
    }

    /**
     * Ambil daftar notifikasi terbaru untuk user yang sedang login dari `log_tugas_akhir`.
     */
    public static function getNotificationsForUser(PDO $db, string $userId, int $limit = 15): array
    {
        if (!Uuid::isValid($userId)) {
            return [];
        }

        $stmt = $db->prepare('
            SELECT l.id,
                   l.tugas_akhir_id,
                   l.tipe,
                   l.aktivitas,
                   l.keterangan,
                   l.target_url,
                   l.is_read,
                   l.created_at,
                   m.nama_lengkap AS mhs_nama
            FROM log_tugas_akhir l
            LEFT JOIN tugas_akhir ta ON ta.id = l.tugas_akhir_id AND ta.deleted_at IS NULL
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            WHERE l.recipient_user_id = ?
            ORDER BY l.created_at DESC
            LIMIT ' . max(1, min(50, $limit)) . '
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

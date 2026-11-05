<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenPengajuanBimbinganModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) return null;
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    public function getAvailableForDosen(string $dosenId): array
    {
        $sql = $this->availableBaseSql() . '
            ORDER BY CASE WHEN ta.type = \'topik_dosen\' AND td.dosen_id = ? THEN 0 ELSE 1 END,
                     ta.created_at DESC, ta.judul ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$dosenId, $dosenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailForDosen(string $taskId, string $dosenId): ?array
    {
        if (!Uuid::isValid($taskId)) return null;
        $sql = $this->availableBaseSql() . ' AND ta.id = ? LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$dosenId, $taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($task === false) return null;

        $advisorStmt = $this->db->prepare('
            SELECT pd.urutan, pd.status, d.nama_lengkap
            FROM pembimbing_diajukan pd JOIN dosen d ON d.id = pd.dosen_id
            WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL ORDER BY pd.urutan
        ');
        $advisorStmt->execute([$taskId]);
        $task['pembimbing_diajukan'] = $advisorStmt->fetchAll(PDO::FETCH_ASSOC);
        return $task;
    }

    private function availableBaseSql(): string
    {
        return '
            SELECT ta.id, ta.judul, ta.sub_judul, ta.abstrak, ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.type, ta.status, ta.created_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelas,
                   u.email, p.nama_prodi,
                   td.judul AS topik_dosen_judul, td.dosen_id AS topik_owner_id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            JOIN pembimbing_diajukan current_pd ON current_pd.tugas_akhir_id = ta.id
                AND current_pd.dosen_id = ? AND current_pd.status = \'pending\' AND current_pd.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL AND ta.dosen_pembimbing_id IS NULL
              AND current_pd.urutan = (
                    SELECT MIN(candidate.urutan)
                    FROM pembimbing_diajukan candidate
                    WHERE candidate.tugas_akhir_id = ta.id AND candidate.status = \'pending\'
                      AND candidate.deleted_at IS NULL
              )';
    }

    public function accept(string $taskId, string $dosenId, string $userId): bool
    {
        return $this->decide($taskId, $dosenId, $userId, true);
    }

    public function reject(string $taskId, string $dosenId, string $userId): bool
    {
        return $this->decide($taskId, $dosenId, $userId, false);
    }

    private function decide(string $taskId, string $dosenId, string $userId, bool $accept): bool
    {
        if (!Uuid::isValid($taskId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) return false;
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id, mahasiswa_id, status FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL AND dosen_pembimbing_id IS NULL FOR UPDATE');
            $lock->execute([$taskId]);
            $task = $lock->fetch(PDO::FETCH_ASSOC);
            if ($task === false || $this->getDetailForDosen($taskId, $dosenId) === null) {
                $this->db->rollBack();
                return false;
            }

            if ($accept) {
                $update = $this->db->prepare('UPDATE tugas_akhir SET dosen_pembimbing_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND dosen_pembimbing_id IS NULL');
                $update->execute([$dosenId, $taskId]);
                if ($update->rowCount() !== 1) {
                    $this->db->rollBack();
                    return false;
                }

                $insertAdvisor = $this->db->prepare('
                    INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)
                    SELECT ?, ?, ?, CURRENT_TIMESTAMP
                    WHERE NOT EXISTS (
                        SELECT 1 FROM pembimbing
                        WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL
                    )
                ');
                $insertAdvisor->execute([
                    Uuid::uuid4()->toString(), $dosenId, $task['mahasiswa_id'],
                    $dosenId, $task['mahasiswa_id'],
                ]);
            }

            $decisionStatus = $accept ? 'diterima' : 'ditolak';
            $decision = $this->db->prepare("UPDATE pembimbing_diajukan SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND dosen_id = ? AND status = 'pending' AND deleted_at IS NULL");
            $decision->execute([$decisionStatus, $taskId, $dosenId]);
            if ($decision->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $activity = $accept ? 'Pengajuan pembimbing diterima' : 'Pengajuan pembimbing ditolak';
            $note = $accept
                ? 'Dosen menerima diri sebagai pembimbing tugas akhir.'
                : 'Dosen menolak permohonan pembimbing; pengajuan diteruskan ke prioritas berikutnya.';
            $log = $this->db->prepare('
                INSERT INTO log_tugas_akhir (id, tugas_akhir_id, user_id, tipe, aktivitas, status_lama, status_baru, keterangan, created_at)
                VALUES (?, ?, ?, \'lainnya\', ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $log->execute([
                Uuid::uuid4()->toString(), $taskId, $userId, $activity,
                (string) $task['status'], (string) $task['status'], $note,
            ]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}

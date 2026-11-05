<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class MahasiswaPengajuanJudulModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function mahasiswaIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) return null;
        $stmt = $this->db->prepare('SELECT id FROM mahasiswa WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    public function getCurrentAcademicYear(): ?array
    {
        $stmt = $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
        $year = $stmt->fetch(PDO::FETCH_ASSOC);
        return $year === false ? null : $year;
    }

    public function getTopics(string $academicYearId): array
    {
        $stmt = $this->db->prepare('
            SELECT td.id, td.judul, td.dosen_id, d.nama_lengkap AS dosen_nama
            FROM topik_dosen td
            JOIN dosen d ON d.id = td.dosen_id AND d.deleted_at IS NULL
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            WHERE td.tahun_akademik_id = ? AND td.deleted_at IS NULL
            ORDER BY td.judul
        ');
        $stmt->execute([$academicYearId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDosen(): array
    {
        return $this->db->query('
            SELECT d.id, d.nama_lengkap, d.nip, d.nidn
            FROM dosen d
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            WHERE d.deleted_at IS NULL
            ORDER BY d.nama_lengkap
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopicOwner(string $topicId, string $academicYearId): ?string
    {
        if (!Uuid::isValid($topicId)) return null;
        $stmt = $this->db->prepare('SELECT dosen_id FROM topik_dosen WHERE id = ? AND tahun_akademik_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$topicId, $academicYearId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    public function dosenExists(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $stmt = $this->db->prepare('
            SELECT 1 FROM dosen d JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            WHERE d.id = ? AND d.deleted_at IS NULL LIMIT 1
        ');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function hasSubmitted(string $mahasiswaId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM tugas_akhir WHERE mahasiswa_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$mahasiswaId]);
        return (bool) $stmt->fetchColumn();
    }

    public function getSubmissionForMahasiswa(string $mahasiswaId): ?array
    {
        $stmt = $this->db->prepare('
            SELECT ta.id, ta.judul, ta.sub_judul, ta.abstrak, ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.type, ta.status, ta.created_at, ta.deleted_at,
                   td.judul AS topik_dosen_judul, th.tahun, th.semester
            FROM tugas_akhir ta
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id
            WHERE ta.mahasiswa_id = ? AND ta.deleted_at IS NULL
            ORDER BY ta.created_at ASC
            LIMIT 1
        ');
        $stmt->execute([$mahasiswaId]);
        $submission = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($submission === false) return null;

        $advisorStmt = $this->db->prepare('
            SELECT d.nama_lengkap
            FROM pembimbing_diajukan pd
            JOIN dosen d ON d.id = pd.dosen_id
            WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL
            ORDER BY pd.urutan ASC
        ');
        $advisorStmt->execute([$submission['id']]);
        $submission['pembimbing'] = $advisorStmt->fetchAll(PDO::FETCH_COLUMN);
        return $submission;
    }

    public function create(array $data): ?string
    {
        $id = Uuid::uuid4()->toString();
        $this->db->beginTransaction();
        try {
            $lockStudent = $this->db->prepare('SELECT id FROM mahasiswa WHERE id = ? FOR UPDATE');
            $lockStudent->execute([$data['mahasiswa_id']]);
            if (!$lockStudent->fetchColumn() || $this->hasSubmitted($data['mahasiswa_id'])) {
                $this->db->rollBack();
                return null;
            }

            $stmt = $this->db->prepare('
                INSERT INTO tugas_akhir (
                    id, mahasiswa_id, topik_dosen_id, judul, type, dosen_pembimbing_id,
                    tahun_akademik_id, status, sub_judul, abstrak, studi_kasus,
                    sumber_referensi, created_at
                ) VALUES (?, ?, ?, ?, ?, NULL, ?, \'pengajuan_judul\', ?, ?, \'\', CAST(? AS JSONB), CURRENT_TIMESTAMP)
            ');
            $stmt->execute([
                $id,
                $data['mahasiswa_id'],
                $data['topik_dosen_id'] ?: null,
                $data['judul'],
                $data['type'],
                $data['tahun_akademik_id'],
                $data['sub_judul'],
                $data['abstrak'],
                $data['sumber_referensi'],
            ]);

            $advisorStmt = $this->db->prepare('
                INSERT INTO pembimbing_diajukan (id, dosen_id, mahasiswa_id, tugas_akhir_id, urutan, created_at)
                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            foreach ($data['pembimbing_ids'] as $index => $advisorId) {
                $advisorStmt->execute([Uuid::uuid4()->toString(), $advisorId, $data['mahasiswa_id'], $id, $index + 1]);
            }

            $logStmt = $this->db->prepare('
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $id,
                $data['user_id'],
                'pengajuan',
                'Pengajuan judul dibuat',
                'belum_ada',
                'pengajuan_judul',
                'Mahasiswa mengirim pengajuan judul tugas akhir.',
            ]);

            AuditTrailModel::log('INSERT', 'tugas_akhir', ['id' => $id] + $data, [], null, $this->db);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}

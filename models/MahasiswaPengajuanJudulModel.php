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

    public function getMahasiswaOptions(string $currentId): array
    {
        $stmt = $this->db->prepare("SELECT m.id, m.nim, m.nama_lengkap FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL WHERE m.id <> ? AND m.deleted_at IS NULL AND m.kelompok_id IS NULL AND NOT EXISTS (SELECT 1 FROM tugas_akhir ta WHERE ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL) ORDER BY m.nama_lengkap");
        $stmt->execute([$currentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGroupMembers(string $mahasiswaId): array
    {
        $stmt = $this->db->prepare('SELECT m.nama_lengkap, m.nim FROM mahasiswa m WHERE m.kelompok_id = (SELECT kelompok_id FROM mahasiswa WHERE id = ?) AND m.kelompok_id IS NOT NULL AND m.deleted_at IS NULL ORDER BY m.nama_lengkap');
        $stmt->execute([$mahasiswaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGroupContext(string $mahasiswaId): ?array
    {
        $stmt = $this->db->prepare('SELECT k.id AS kelompok_id, ta.id AS tugas_akhir_id, ta.judul, ta.topik_dosen_id, ta.type, ta.tahun_akademik_id, td.judul AS topik_dosen_judul, th.tahun, th.semester FROM mahasiswa m JOIN kelompok k ON k.id = m.kelompok_id AND k.deleted_at IS NULL JOIN tugas_akhir ta ON ta.id = k.tugas_akhir_id AND ta.deleted_at IS NULL LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id WHERE m.id = ? AND m.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$mahasiswaId]);
        $context = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($context === false) return null;
        $advisorStmt = $this->db->prepare('SELECT pd.dosen_id, d.nama_lengkap, d.nidn, d.nip FROM pembimbing_diajukan pd JOIN dosen d ON d.id = pd.dosen_id WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL ORDER BY pd.urutan');
        $advisorStmt->execute([$context['tugas_akhir_id']]);
        $context['advisors'] = $advisorStmt->fetchAll(PDO::FETCH_ASSOC);
        $context['members'] = $this->getGroupMembers($mahasiswaId);
        return $context;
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
            $members = array_values(array_unique(array_merge([$data['mahasiswa_id']], $data['member_ids'] ?? [])));
            $lockStudent = $this->db->prepare($data['group_id'] ? 'SELECT id FROM mahasiswa WHERE id = ? AND kelompok_id = ? AND deleted_at IS NULL FOR UPDATE' : 'SELECT id FROM mahasiswa WHERE id = ? AND kelompok_id IS NULL AND deleted_at IS NULL FOR UPDATE');
            $lockStudent->execute($data['group_id'] ? [$data['mahasiswa_id'], $data['group_id']] : [$data['mahasiswa_id']]);
            if (!$lockStudent->fetchColumn() || $this->hasSubmitted($data['mahasiswa_id'])) { $this->db->rollBack(); return null; }
            if (!$data['group_id']) foreach ($members as $memberId) {
                if ($memberId === $data['mahasiswa_id']) continue;
                $lockStudent->execute([$memberId]);
                if (!$lockStudent->fetchColumn() || $this->hasSubmitted($memberId)) { $this->db->rollBack(); return null; }
            }
            $inheritedAdvisorStatuses = [];
            $assignedAdvisorId = null;
            if ($data['group_id']) {
                $anchor = $this->db->prepare('SELECT ta.id, ta.dosen_pembimbing_id FROM kelompok k JOIN tugas_akhir ta ON ta.id = k.tugas_akhir_id WHERE k.id = ? AND k.deleted_at IS NULL FOR UPDATE OF ta');
                $anchor->execute([$data['group_id']]);
                $anchorTask = $anchor->fetch(PDO::FETCH_ASSOC);
                if ($anchorTask === false) { $this->db->rollBack(); return null; }
                $assignedAdvisorId = $anchorTask['dosen_pembimbing_id'];
                $inheritedStmt = $this->db->prepare('SELECT dosen_id, status FROM pembimbing_diajukan WHERE tugas_akhir_id = ? AND deleted_at IS NULL');
                $inheritedStmt->execute([$anchorTask['id']]);
                foreach ($inheritedStmt->fetchAll(PDO::FETCH_ASSOC) as $choice) $inheritedAdvisorStatuses[$choice['dosen_id']] = $choice['status'];
            }
            $stmt = $this->db->prepare('
                INSERT INTO tugas_akhir (
                    id, mahasiswa_id, topik_dosen_id, judul, type, dosen_pembimbing_id,
                    tahun_akademik_id, status, sub_judul, abstrak,
                    sumber_referensi, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, \'pengajuan_judul\', ?, ?, CAST(? AS JSONB), CURRENT_TIMESTAMP)
            ');
            $advisorStmt = $this->db->prepare('
                INSERT INTO pembimbing_diajukan (id, dosen_id, mahasiswa_id, tugas_akhir_id, urutan, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $logStmt = $this->db->prepare('
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $memberId = $data['mahasiswa_id'];
            $stmt->execute([$id, $memberId, $data['topik_dosen_id'] ?: null, $data['judul'], $data['type'], $assignedAdvisorId, $data['tahun_akademik_id'], $data['sub_judul'], $data['abstrak'], $data['sumber_referensi']]);
            foreach ($data['pembimbing_ids'] as $advisorIndex => $advisorId) {
                $advisorStatus = $inheritedAdvisorStatuses[$advisorId] ?? 'pending';
                $advisorStmt->execute([Uuid::uuid4()->toString(), $advisorId, $memberId, $id, $advisorIndex + 1, $advisorStatus]);
            }
            if ($assignedAdvisorId !== null) {
                $insertAssignedAdvisor = $this->db->prepare('INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at) SELECT ?, ?, ?, CURRENT_TIMESTAMP WHERE NOT EXISTS (SELECT 1 FROM pembimbing WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL)');
                $insertAssignedAdvisor->execute([Uuid::uuid4()->toString(), $assignedAdvisorId, $memberId, $assignedAdvisorId, $memberId]);
            }
            $logStmt->execute([Uuid::uuid4()->toString(), $id, $data['user_id'], 'lainnya', 'Pengajuan judul dibuat', 'belum_ada', 'pengajuan_judul', 'Mahasiswa mengirim pengajuan judul tugas akhir.']);
            AuditTrailModel::log('INSERT', 'tugas_akhir', ['id' => $id, 'mahasiswa_id' => $memberId] + $data, [], null, $this->db);
            if (!$data['group_id'] && count($members) > 1) {
                $groupId = Uuid::uuid4()->toString();
                $groupStmt = $this->db->prepare('INSERT INTO kelompok (id, tugas_akhir_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)');
                $groupStmt->execute([$groupId, $id]);
                $attach = $this->db->prepare('UPDATE mahasiswa SET kelompok_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
                foreach ($members as $memberId) $attach->execute([$groupId, $memberId]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    private function userIdForMahasiswa(string $mahasiswaId): string
    {
        $stmt = $this->db->prepare('SELECT user_id FROM mahasiswa WHERE id = ?');
        $stmt->execute([$mahasiswaId]);
        return (string) $stmt->fetchColumn();
    }
}

<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class PengajuanJudulModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function countAll(?string $search = null): int
    {
        [$where, $params] = $this->buildWhere($search);
        $stmt = $this->db->prepare('
            SELECT COUNT(*)
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            WHERE ta.deleted_at IS NULL ' . $where
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getPaginated(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        [$where, $params] = $this->buildWhere($search);

        $stmt = $this->db->prepare('
            SELECT ta.id, ta.judul, ta.type, ta.status, ta.created_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim,
                   td.judul AS topik_dosen_judul,
                   th.tahun, th.semester
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id
            WHERE ta.deleted_at IS NULL ' . $where . '
            ORDER BY ta.created_at DESC, ta.judul ASC
            LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildWhere(?string $search): array
    {
        if ($search === null || trim($search) === '') {
            return ['', []];
        }
        $keyword = '%' . trim($search) . '%';
        return [
            'AND (ta.judul ILIKE ? OR m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR td.judul ILIKE ?)',
            [$keyword, $keyword, $keyword, $keyword],
        ];
    }

    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) return null;
        $stmt = $this->db->prepare('
            SELECT ta.id, ta.mahasiswa_id, ta.topik_dosen_id, ta.judul, ta.type,
                   ta.dosen_pembimbing_id, ta.tahun_akademik_id, ta.status,
                   ta.sub_judul, ta.abstrak,
                   ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.created_at, ta.updated_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim,
                   td.judul AS topik_dosen_judul,
                   d.nama_lengkap AS pembimbing_nama,
                   th.tahun, th.semester
            FROM tugas_akhir ta
            LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
            LEFT JOIN dosen d ON d.id = ta.dosen_pembimbing_id
            LEFT JOIN tahun_akademik th ON th.id = ta.tahun_akademik_id
            WHERE ta.id = ? AND ta.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $choices = $this->db->prepare('
            SELECT pd.urutan, pd.status, d.nama_lengkap AS dosen_nama
            FROM pembimbing_diajukan pd
            JOIN dosen d ON d.id = pd.dosen_id
            WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL
            ORDER BY pd.urutan ASC
        ');
        $choices->execute([$id]);
        $row['dosen_pilihan'] = $choices->fetchAll(PDO::FETCH_ASSOC);
        $members = $this->db->prepare('
            SELECT anggota.id, anggota.nama_lengkap, anggota.nim
            FROM mahasiswa pemilik
            JOIN mahasiswa anggota ON anggota.kelompok_id = pemilik.kelompok_id
            WHERE pemilik.id = ? AND pemilik.kelompok_id IS NOT NULL
              AND pemilik.deleted_at IS NULL AND anggota.deleted_at IS NULL
            ORDER BY anggota.nama_lengkap ASC
        ');
        $members->execute([$row['mahasiswa_id']]);
        $row['anggota_kelompok'] = $members->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }

    public function getMahasiswaOptions(): array
    {
        return $this->db->query('
            SELECT m.id, m.nim, m.nama_lengkap
            FROM mahasiswa m
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
            ORDER BY m.nama_lengkap
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopikOptions(): array
    {
        return $this->db->query('
            SELECT td.id, td.judul, d.nama_lengkap AS dosen_nama, ta.tahun, ta.semester
            FROM topik_dosen td
            JOIN dosen d ON d.id = td.dosen_id
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            JOIN tahun_akademik ta ON ta.id = td.tahun_akademik_id
            WHERE td.deleted_at IS NULL AND d.deleted_at IS NULL AND ta.deleted_at IS NULL
            ORDER BY td.judul
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDosenOptions(): array
    {
        return $this->db->query('
            SELECT d.id, d.nama_lengkap, d.nip, d.nidn
            FROM dosen d
            JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL
            WHERE d.deleted_at IS NULL
            ORDER BY d.nama_lengkap
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTahunAkademikOptions(): array
    {
        return $this->db->query('
            SELECT id, tahun, semester
            FROM tahun_akademik
            WHERE deleted_at IS NULL
            ORDER BY tahun DESC, semester
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function mahasiswaExists(string $id): bool
    {
        return $this->activeRecordExists('mahasiswa', $id);
    }

    public function topikExists(string $id): bool
    {
        return $this->activeRecordExists('topik_dosen', $id);
    }

    public function dosenExists(string $id): bool
    {
        return $this->activeRecordExists('dosen', $id);
    }

    public function tahunAkademikExists(string $id): bool
    {
        return $this->activeRecordExists('tahun_akademik', $id);
    }

    public function topicMatchesAcademicYear(string $topicId, string $academicYearId): bool
    {
        if (!Uuid::isValid($topicId) || !Uuid::isValid($academicYearId)) return false;
        $stmt = $this->db->prepare('
            SELECT 1 FROM topik_dosen
            WHERE id = ? AND tahun_akademik_id = ? AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$topicId, $academicYearId]);
        return (bool) $stmt->fetchColumn();
    }

    private function activeRecordExists(string $table, string $id): bool
    {
        $allowedTables = ['mahasiswa', 'topik_dosen', 'dosen', 'tahun_akademik'];
        if (!in_array($table, $allowedTables, true) || !Uuid::isValid($id)) return false;
        if ($table === 'mahasiswa') {
            $stmt = $this->db->prepare('SELECT 1 FROM mahasiswa m JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL WHERE m.id = ? AND m.deleted_at IS NULL LIMIT 1');
        } elseif ($table === 'dosen') {
            $stmt = $this->db->prepare('SELECT 1 FROM dosen d JOIN users u ON u.id = d.user_id AND u.deleted_at IS NULL WHERE d.id = ? AND d.deleted_at IS NULL LIMIT 1');
        } else {
            $stmt = $this->db->prepare("SELECT 1 FROM {$table} WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        }
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $stmt = $this->db->prepare('
            INSERT INTO tugas_akhir (
                id, mahasiswa_id, topik_dosen_id, judul, type, dosen_pembimbing_id,
                tahun_akademik_id, status, sub_judul, abstrak,
                sumber_referensi, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CAST(? AS JSONB), CURRENT_TIMESTAMP)
        ');
        $stmt->execute([
            $id, $data['mahasiswa_id'], $data['topik_dosen_id'] ?: null, $data['judul'], $data['type'],
            $data['dosen_pembimbing_id'] ?: null, $data['tahun_akademik_id'], $data['status'],
            $data['sub_judul'], $data['abstrak'], $data['sumber_referensi'],
        ]);
        AuditTrailModel::log('INSERT', 'tugas_akhir', ['id' => $id] + $data, [], null, $this->db);
        return $id;
    }

    public function update(string $id, array $data): bool
    {
        $old = $this->getById($id);
        if ($old === null) return false;
        $stmt = $this->db->prepare('
            UPDATE tugas_akhir SET
                mahasiswa_id = ?, topik_dosen_id = ?, judul = ?, type = ?,
                dosen_pembimbing_id = ?, tahun_akademik_id = ?, status = ?,
                sub_judul = ?, abstrak = ?,
                sumber_referensi = CAST(? AS JSONB), updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND deleted_at IS NULL
        ');
        $ok = $stmt->execute([
            $data['mahasiswa_id'], $data['topik_dosen_id'] ?: null, $data['judul'], $data['type'],
            $data['dosen_pembimbing_id'] ?: null, $data['tahun_akademik_id'], $data['status'],
            $data['sub_judul'], $data['abstrak'], $data['sumber_referensi'], $id,
        ]);
        if ($ok) AuditTrailModel::log('UPDATE', 'tugas_akhir', ['id' => $id] + $data, $old, null, $this->db);
        return $ok;
    }

    public function delete(string $id): bool
    {
        $old = $this->getById($id);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE tugas_akhir SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$id]);
        if ($ok) {
            AuditTrailModel::log('DELETE', 'tugas_akhir', ['deleted_at' => date('Y-m-d H:i:s')], $old, null, $this->db);
        }
        return $ok;
    }
}

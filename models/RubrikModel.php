<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class RubrikModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getAll(?string $search = null): array
    {
        $sql = 'SELECT r.id, r.nama, r.tipe, r.tahun_akademik_id, ta.tahun, ta.semester,
                       COUNT(kp.id) AS total_komponen
                FROM rubrik r
                JOIN tahun_akademik ta ON ta.id = r.tahun_akademik_id
                LEFT JOIN komponen_penilaian kp ON kp.rubrik_id = r.id AND kp.deleted_at IS NULL
                WHERE r.deleted_at IS NULL';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (r.nama ILIKE ? OR r.tipe::TEXT ILIKE ? OR CAST(ta.tahun AS TEXT) ILIKE ?)';
            $keyword = '%' . trim($search) . '%';
            $params = [$keyword, $keyword, $keyword];
        }
        $sql .= ' GROUP BY r.id, ta.tahun, ta.semester ORDER BY ta.tahun DESC, r.tipe, r.nama';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) return null;
        $stmt = $this->db->prepare('SELECT r.id, r.nama, r.tipe, r.tahun_akademik_id, r.created_at, r.updated_at,
                                           ta.tahun, ta.semester
                                    FROM rubrik r JOIN tahun_akademik ta ON ta.id = r.tahun_akademik_id
                                    WHERE r.id = ? AND r.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function getComponents(string $rubrikId): array
    {
        if (!Uuid::isValid($rubrikId)) return [];
        $stmt = $this->db->prepare('SELECT id, nama, bobot, max_nilai, created_at, updated_at
                                    FROM komponen_penilaian
                                    WHERE rubrik_id = ? AND deleted_at IS NULL ORDER BY nama');
        $stmt->execute([$rubrikId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveAcademicYears(): array
    {
        return $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE deleted_at IS NULL ORDER BY tahun DESC, semester')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function academicYearExists(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $stmt = $this->db->prepare('SELECT 1 FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $stmt = $this->db->prepare('INSERT INTO rubrik (id, tahun_akademik_id, nama, tipe, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$id, $data['tahun_akademik_id'], trim($data['nama']), $data['tipe']]);
        AuditTrailModel::log('INSERT', 'rubrik', ['id' => $id] + $data, [], null, $this->db);
        return $id;
    }

    public function update(string $id, array $data): bool
    {
        if (!Uuid::isValid($id)) return false;
        $old = $this->getById($id);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE rubrik SET tahun_akademik_id = ?, nama = ?, tipe = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$data['tahun_akademik_id'], trim($data['nama']), $data['tipe'], $id]);
        if ($ok) AuditTrailModel::log('UPDATE', 'rubrik', ['id' => $id] + $data, $old, null, $this->db);
        return $ok;
    }

    public function delete(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $old = $this->getById($id);
        if ($old === null) return false;
        $this->db->beginTransaction();
        try {
            $component = $this->db->prepare('UPDATE komponen_penilaian SET deleted_at = CURRENT_TIMESTAMP WHERE rubrik_id = ? AND deleted_at IS NULL');
            $component->execute([$id]);
            $stmt = $this->db->prepare('UPDATE rubrik SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
            $ok = $stmt->execute([$id]);
            if ($ok) {
                AuditTrailModel::log('DELETE', 'rubrik', ['deleted_at' => date('Y-m-d H:i:s')], $old, null, $this->db);
            }
            $this->db->commit();
            return $ok;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getComponent(string $id, string $rubrikId): ?array
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($rubrikId)) return null;
        $stmt = $this->db->prepare('SELECT id, rubrik_id, nama, bobot, max_nilai FROM komponen_penilaian WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id, $rubrikId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function createComponent(string $rubrikId, array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $stmt = $this->db->prepare('INSERT INTO komponen_penilaian (id, rubrik_id, nama, bobot, max_nilai, created_at) VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$id, $rubrikId, trim($data['nama']), $data['bobot'], $data['max_nilai']]);
        AuditTrailModel::log('INSERT', 'komponen_penilaian', ['id' => $id, 'rubrik_id' => $rubrikId] + $data, [], null, $this->db);
        return $id;
    }

    public function updateComponent(string $id, string $rubrikId, array $data): bool
    {
        $old = $this->getComponent($id, $rubrikId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE komponen_penilaian SET nama = ?, bobot = ?, max_nilai = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([trim($data['nama']), $data['bobot'], $data['max_nilai'], $id, $rubrikId]);
        if ($ok) AuditTrailModel::log('UPDATE', 'komponen_penilaian', ['id' => $id, 'rubrik_id' => $rubrikId] + $data, $old, null, $this->db);
        return $ok;
    }

    public function deleteComponent(string $id, string $rubrikId): bool
    {
        $old = $this->getComponent($id, $rubrikId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE komponen_penilaian SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$id, $rubrikId]);
        if ($ok) AuditTrailModel::log('DELETE', 'komponen_penilaian', ['deleted_at' => date('Y-m-d H:i:s')], $old, null, $this->db);
        return $ok;
    }
}

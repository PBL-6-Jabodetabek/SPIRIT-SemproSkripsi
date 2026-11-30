<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuditTrailModel.php';

use Ramsey\Uuid\Uuid;

class AdminRubrikModel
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
                       ta.is_active AS tahun_akademik_aktif,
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
        $sql .= ' GROUP BY r.id, ta.tahun, ta.semester, ta.is_active ORDER BY ta.is_active DESC, ta.tahun DESC, r.tipe, r.nama';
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
        $stmt = $this->db->prepare('SELECT id, nama, parameter_uji, bobot, max_nilai, created_at, updated_at
                                    FROM komponen_penilaian
                                    WHERE rubrik_id = ? AND deleted_at IS NULL ORDER BY parameter_uji ASC NULLS LAST, nama ASC');
        $stmt->execute([$rubrikId]);
        $components = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Kompatibilitas pembacaan: konversi in-memory jika data legacy disimpan dalam persen tanpa memutasi DB
        $legacyTotal = array_sum(array_map(static fn($item) => (float) $item['bobot'], $components));
        if ($legacyTotal > 1.000001) {
            foreach ($components as &$item) {
                $item['bobot'] = (float) $item['bobot'] / 100;
            }
            unset($item);
        }

        return $components;
    }

    /**
     * Mengelompokkan daftar komponen penilaian berdasarkan parameter_uji.
     */
    public function groupComponentsByParameterUji(array $components): array
    {
        $groups = [];
        foreach ($components as $component) {
            $rawParam = trim((string) ($component['parameter_uji'] ?? ''));
            $key = $rawParam !== '' ? mb_strtolower($rawParam) : '__tanpa_kategori__';

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'parameter_uji' => $rawParam !== '' ? $rawParam : null,
                    'label'         => $rawParam !== '' ? $rawParam : 'Tanpa Parameter Uji',
                    'total_bobot'   => 0.0,
                    'components'    => [],
                ];
            }

            $groups[$key]['total_bobot'] += (float) ($component['bobot'] ?? 0) * 100;
            $groups[$key]['components'][] = $component;
        }

        return array_values($groups);
    }

    public function getAcademicYears(): array
    {
        return $this->db->query('SELECT id, tahun, semester, is_active FROM tahun_akademik WHERE deleted_at IS NULL ORDER BY tahun DESC, semester')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCurrentAcademicYear(): ?array
    {
        $stmt = $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
        $year = $stmt->fetch(PDO::FETCH_ASSOC);
        return $year === false ? null : $year;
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

    public function beginTransaction(): bool
    {
        if ($this->db->inTransaction()) {
            return false;
        }
        return $this->db->beginTransaction();
    }

    public function commit(): bool
    {
        if ($this->db->inTransaction()) {
            return $this->db->commit();
        }
        return false;
    }

    public function rollBack(): bool
    {
        if ($this->db->inTransaction()) {
            return $this->db->rollBack();
        }
        return false;
    }

    public function update(string $id, array $data): bool
    {
        if (!Uuid::isValid($id)) return false;
        $old = $this->getById($id);
        if ($old === null) return false;
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare('UPDATE rubrik SET tahun_akademik_id = ?, nama = ?, tipe = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
            $ok = $stmt->execute([$data['tahun_akademik_id'], trim($data['nama']), $data['tipe'], $id]);
            if ($ok && ($data['tipe'] ?? '') === 'sempro') {
                $this->rebalanceSemproComponents($id);
            }
            if ($ok) {
                AuditTrailModel::log('UPDATE', 'rubrik', ['id' => $id] + $data, $old, null, $this->db);
            }
            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return $ok;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function delete(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $old = $this->getById($id);
        if ($old === null) return false;
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $component = $this->db->prepare('UPDATE komponen_penilaian SET deleted_at = CURRENT_TIMESTAMP WHERE rubrik_id = ? AND deleted_at IS NULL');
            $component->execute([$id]);
            $stmt = $this->db->prepare('UPDATE rubrik SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
            $ok = $stmt->execute([$id]);
            if ($ok) {
                AuditTrailModel::log('DELETE', 'rubrik', ['deleted_at' => date('Y-m-d H:i:s')], $old, null, $this->db);
            }
            if (!$hasOuterTx) {
                $this->db->commit();
            }
            return $ok;
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getComponent(string $id, string $rubrikId): ?array
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($rubrikId)) return null;
        $stmt = $this->db->prepare('SELECT id, rubrik_id, nama, parameter_uji, bobot, max_nilai FROM komponen_penilaian WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id, $rubrikId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row !== false && (float) $row['bobot'] > 1.000001) {
            $row['bobot'] = (float) $row['bobot'] / 100;
        }
        return $row === false ? null : $row;
    }

    public function createComponent(string $rubrikId, array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $parameterUji = isset($data['parameter_uji']) && trim((string) $data['parameter_uji']) !== ''
            ? trim((string) $data['parameter_uji'])
            : null;
        $stmt = $this->db->prepare('INSERT INTO komponen_penilaian (id, rubrik_id, nama, parameter_uji, bobot, max_nilai, created_at) VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$id, $rubrikId, trim($data['nama']), $parameterUji, $data['bobot'], $data['max_nilai']]);
        AuditTrailModel::log('INSERT', 'komponen_penilaian', ['id' => $id, 'rubrik_id' => $rubrikId] + $data + ['parameter_uji' => $parameterUji], [], null, $this->db);
        return $id;
    }

    public function updateComponent(string $id, string $rubrikId, array $data): bool
    {
        $old = $this->getComponent($id, $rubrikId);
        if ($old === null) return false;
        $parameterUji = isset($data['parameter_uji']) && trim((string) $data['parameter_uji']) !== ''
            ? trim((string) $data['parameter_uji'])
            : null;
        $stmt = $this->db->prepare('UPDATE komponen_penilaian SET nama = ?, parameter_uji = ?, bobot = ?, max_nilai = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([trim($data['nama']), $parameterUji, $data['bobot'], $data['max_nilai'], $id, $rubrikId]);
        if ($ok) AuditTrailModel::log('UPDATE', 'komponen_penilaian', ['id' => $id, 'rubrik_id' => $rubrikId] + $data + ['parameter_uji' => $parameterUji], $old, null, $this->db);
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

    /**
     * Sinkronisasi seluruh komponen penilaian milik satu rubrik saat simpan/perbarui form rubrik.
     */
    public function syncComponents(string $rubrikId, array $components, string $tipe): void
    {
        if (!Uuid::isValid($rubrikId)) {
            return;
        }

        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare('SELECT id FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL');
            $stmt->execute([$rubrikId]);
            $existingIds = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            $retainedIds = [];
            foreach ($components as $comp) {
                $compId = trim((string) ($comp['id'] ?? ''));
                $parameterUji = ($tipe === 'skripsi' && trim((string) ($comp['parameter_uji'] ?? '')) !== '')
                    ? trim((string) $comp['parameter_uji'])
                    : null;
                $bobot = $tipe === 'sempro' ? 1.0 : ((float) $comp['bobot'] / 100);
                $compData = [
                    'nama'          => trim((string) $comp['nama']),
                    'parameter_uji' => $parameterUji,
                    'bobot'         => $bobot,
                    'max_nilai'     => 100,
                ];

                if ($compId !== '' && Uuid::isValid($compId) && in_array($compId, $existingIds, true)) {
                    $this->updateComponent($compId, $rubrikId, $compData);
                    $retainedIds[] = $compId;
                } else {
                    $retainedIds[] = $this->createComponent($rubrikId, $compData);
                }
            }

            foreach ($existingIds as $existingId) {
                if (!in_array((string) $existingId, $retainedIds, true)) {
                    $this->deleteComponent((string) $existingId, $rubrikId);
                }
            }

            if ($tipe === 'sempro') {
                $this->rebalanceSemproComponents($rubrikId);
            }

            if (!$hasOuterTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function rebalanceSemproComponents(string $rubrikId): void
    {
        $hasOuterTx = $this->db->inTransaction();
        if (!$hasOuterTx) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare('SELECT id FROM komponen_penilaian WHERE rubrik_id = ? AND deleted_at IS NULL ORDER BY created_at, id');
            $stmt->execute([$rubrikId]);
            $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $count = count($ids);
            if ($count === 0) {
                if (!$hasOuterTx) {
                    $this->db->commit();
                }
                return;
            }

            $update = $this->db->prepare('UPDATE komponen_penilaian SET bobot = ?, max_nilai = 100, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $baseWeight = floor((1 / $count) * 10000) / 10000;
            $assigned = 0.0;
            foreach ($ids as $index => $id) {
                $weight = $index === $count - 1 ? 1 - $assigned : $baseWeight;
                $update->execute([$weight, $id]);
                $assigned += $weight;
            }
            if (!$hasOuterTx) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if (!$hasOuterTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}

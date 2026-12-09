<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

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
        $stmt = $this->db->prepare('SELECT id, nama, parameter_uji, bobot, min_nilai, max_nilai, created_at, updated_at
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
     * Groups assessment components by `parameter_uji` with weight and max-score subtotals.
     *
     * Technical Sketch:
     * - Grouping Key: Case-insensitive trimmed `parameter_uji` (`__tanpa_kategori__` when null/empty).
     * - Aggregation: Computes `total_bobot` (percent scale), `total_min_nilai`, and `total_max_nilai` per group.
     *
     * @param array<int, array<string, mixed>> $components Component rows fetched from `komponen_penilaian`
     * @return array<int, array{parameter_uji: ?string, label: string, total_bobot: float, total_min_nilai: float, total_max_nilai: float, components: array}>
     */
    public function groupComponentsByParameterUji(array $components): array
    {
        $groups = [];
        foreach ($components as $component) {
            $rawParam = trim((string) ($component['parameter_uji'] ?? ''));
            $key = $rawParam !== '' ? mb_strtolower($rawParam) : '__tanpa_kategori__';

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'parameter_uji'   => $rawParam !== '' ? $rawParam : null,
                    'label'           => $rawParam !== '' ? $rawParam : 'Tanpa Parameter Uji',
                    'total_bobot'     => 0.0,
                    'total_min_nilai' => 0.0,
                    'total_max_nilai' => 0.0,
                    'components'      => [],
                ];
            }

            $rawBobot = (float) ($component['bobot'] ?? 0);
            $groups[$key]['total_bobot'] += $rawBobot > 1.000001 ? $rawBobot : $rawBobot * 100;
            $groups[$key]['total_min_nilai'] += (float) ($component['min_nilai'] ?? 0);
            $groups[$key]['total_max_nilai'] += (float) ($component['max_nilai'] ?? 0);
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
        $stmt = $this->db->prepare('SELECT id, rubrik_id, nama, parameter_uji, bobot, min_nilai, max_nilai FROM komponen_penilaian WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL LIMIT 1');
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
        $stmt = $this->db->prepare('INSERT INTO komponen_penilaian (id, rubrik_id, nama, parameter_uji, bobot, min_nilai, max_nilai, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$id, $rubrikId, trim($data['nama']), $parameterUji, (float) $data['bobot'], (float) ($data['min_nilai'] ?? 0), (float) $data['max_nilai']]);
        return $id;
    }

    public function updateComponent(string $id, string $rubrikId, array $data): bool
    {
        $old = $this->getComponent($id, $rubrikId);
        if ($old === null) return false;
        $parameterUji = isset($data['parameter_uji']) && trim((string) $data['parameter_uji']) !== ''
            ? trim((string) $data['parameter_uji'])
            : null;
        $stmt = $this->db->prepare('UPDATE komponen_penilaian SET nama = ?, parameter_uji = ?, bobot = ?, min_nilai = ?, max_nilai = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([trim($data['nama']), $parameterUji, (float) $data['bobot'], (float) ($data['min_nilai'] ?? 0), (float) $data['max_nilai'], $id, $rubrikId]);
        return $ok;
    }

    public function deleteComponent(string $id, string $rubrikId): bool
    {
        $old = $this->getComponent($id, $rubrikId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE komponen_penilaian SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$id, $rubrikId]);
        return $ok;
    }

    /**
     * Synchronizes all active assessment components of a rubric inside a single PDO transaction.
     *
     * Technical Sketch:
     * - Table: `komponen_penilaian` (id, rubrik_id, nama, parameter_uji, bobot, min_nilai, max_nilai, updated_at, deleted_at)
     * - Transaction Strategy: Starts `$this->db->beginTransaction()` if no outer transaction is active;
     *   updates retained components matched by valid UUID, inserts new components, and soft-deletes omitted rows.
     * - Mode Normalization:
     *   - `sempro`: stores explicit `bobot`, sets `min_nilai = bobot` and `max_nilai = bobot * 5`, forces `parameter_uji = null`.
     *   - `skripsi`: stores `min_nilai` and `max_nilai` (`> 0`, fallback `100.0`), auto-fills `bobot = max_nilai`.
     *
     * @param string $rubrikId Target rubric UUID v4
     * @param array<int, array{id?: string, nama: string, parameter_uji?: string, bobot?: string|float, min_nilai?: string|float, max_nilai?: string|float}> $components Normalized component payloads
     * @param string $tipe Rubric type (`sempro` or `skripsi`)
     * @return void
     * @throws Throwable Re-throws PDO/database exceptions after transaction rollback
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
                if ($tipe === 'sempro') {
                    $bobot = round((float) ($comp['bobot'] ?? 0), 2);
                    $minNilai = $bobot;
                    $maxNilai = round($bobot * 5.0, 2);
                } else {
                    $minNilai = max(0.0, round((float) ($comp['min_nilai'] ?? 0), 2));
                    $maxNilai = round((float) ($comp['max_nilai'] ?? 0), 2);
                    if ($maxNilai <= 0) {
                        $maxNilai = 100.0;
                    }
                    $bobot = $maxNilai;
                }
                $compData = [
                    'nama'          => trim((string) $comp['nama']),
                    'parameter_uji' => $parameterUji,
                    'bobot'         => $bobot,
                    'min_nilai'     => $minNilai,
                    'max_nilai'     => $maxNilai,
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

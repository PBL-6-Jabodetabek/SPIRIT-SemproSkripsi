<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminRubrikModel
{
    private PDO $db;

    /**
     * Inisialisasi koneksi database pada model rubrik penilaian admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil semua data rubrik penilaian aktif beserta jumlah komponennya.
     *
     * @param string|null $search Kata kunci pencarian berdasarkan nama rubrik, tipe, atau tahun akademik.
     * @return array<int, array<string, mixed>> Daftar data rubrik penilaian.
     */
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

    /**
     * Mengambil satu data rubrik penilaian berdasarkan ID.
     *
     * @param string $id UUID rubrik penilaian.
     * @return array<string, mixed>|null Data rubrik jika ditemukan, atau null jika tidak ditemukan/tidak valid.
     */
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

    /**
     * Mengambil daftar komponen penilaian aktif untuk suatu rubrik.
     *
     * @param string $rubrikId UUID rubrik penilaian.
     * @return array<int, array<string, mixed>> Daftar komponen penilaian dengan bobot ternormalisasi.
     */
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

    /** Kelompokkan komponen berdasarkan parameter_uji beserta subtotal bobot dan nilai min/maks. */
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

    /**
     * Mengambil daftar seluruh tahun akademik aktif yang belum dihapus.
     *
     * @return array<int, array<string, mixed>> Daftar tahun akademik.
     */
    public function getAcademicYears(): array
    {
        return $this->db->query('SELECT id, tahun, semester, is_active FROM tahun_akademik WHERE deleted_at IS NULL ORDER BY tahun DESC, semester')->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil data tahun akademik yang sedang aktif saat ini.
     *
     * @return array<string, mixed>|null Data tahun akademik aktif, atau null jika tidak ada.
     */
    public function getCurrentAcademicYear(): ?array
    {
        $stmt = $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
        $year = $stmt->fetch(PDO::FETCH_ASSOC);
        return $year === false ? null : $year;
    }

    /**
     * Mengecek apakah tahun akademik dengan ID tertentu tersedia dan belum dihapus.
     *
     * @param string $id UUID tahun akademik.
     * @return bool True jika tahun akademik ada, false jika tidak ditemukan atau ID tidak valid.
     */
    public function academicYearExists(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $stmt = $this->db->prepare('SELECT 1 FROM tahun_akademik WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Membuat data rubrik penilaian baru.
     *
     * @param array<string, mixed> $data Data rubrik yang mencakup tahun_akademik_id, nama, dan tipe.
     * @return string UUID rubrik baru yang berhasil dibuat.
     */
    public function create(array $data): string
    {
        $id = Uuid::uuid4()->toString();
        $stmt = $this->db->prepare('INSERT INTO rubrik (id, tahun_akademik_id, nama, tipe, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$id, $data['tahun_akademik_id'], trim($data['nama']), $data['tipe']]);
        return $id;
    }

    /**
     * Memulai transaksi database baru jika belum ada transaksi yang aktif.
     *
     * @return bool True jika transaksi baru dimulai, false jika sudah berada di dalam transaksi.
     */
    public function beginTransaction(): bool
    {
        if ($this->db->inTransaction()) {
            return false;
        }
        return $this->db->beginTransaction();
    }

    /**
     * Melakukan commit pada transaksi database yang sedang aktif.
     *
     * @return bool True jika commit berhasil, false jika tidak ada transaksi aktif.
     */
    public function commit(): bool
    {
        if ($this->db->inTransaction()) {
            return $this->db->commit();
        }
        return false;
    }

    /**
     * Melakukan rollback pada transaksi database yang sedang aktif.
     *
     * @return bool True jika rollback berhasil, false jika tidak ada transaksi aktif.
     */
    public function rollBack(): bool
    {
        if ($this->db->inTransaction()) {
            return $this->db->rollBack();
        }
        return false;
    }

    /**
     * Memperbarui data rubrik penilaian berdasarkan ID.
     *
     * @param string $id UUID rubrik yang akan diperbarui.
     * @param array<string, mixed> $data Data rubrik baru yang mencakup tahun_akademik_id, nama, dan tipe.
     * @return bool True jika pembaruan berhasil, false jika ID tidak valid atau rubrik tidak ditemukan.
     */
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

    /**
     * Menghapus (soft delete) rubrik penilaian beserta seluruh komponen penilaiannya.
     *
     * @param string $id UUID rubrik yang akan dihapus.
     * @return bool True jika penghapusan berhasil, false jika ID tidak valid atau rubrik tidak ditemukan.
     */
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

    /**
     * Mengambil satu data komponen penilaian berdasarkan ID komponen dan ID rubrik.
     *
     * @param string $id UUID komponen penilaian.
     * @param string $rubrikId UUID rubrik induk.
     * @return array<string, mixed>|null Data komponen penilaian jika ditemukan, atau null jika tidak ditemukan/tidak valid.
     */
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

    /**
     * Menambahkan komponen penilaian baru ke dalam rubrik tertentu.
     *
     * @param string $rubrikId UUID rubrik induk.
     * @param array<string, mixed> $data Data komponen meliputi nama, parameter_uji, bobot, min_nilai, dan max_nilai.
     * @return string UUID komponen penilaian baru yang berhasil dibuat.
     */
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

    /**
     * Memperbarui data komponen penilaian pada rubrik tertentu.
     *
     * @param string $id UUID komponen penilaian.
     * @param string $rubrikId UUID rubrik induk.
     * @param array<string, mixed> $data Data komponen yang diperbarui.
     * @return bool True jika pembaruan berhasil, false jika komponen tidak ditemukan.
     */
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

    /**
     * Menghapus (soft delete) satu komponen penilaian dari rubrik tertentu.
     *
     * @param string $id UUID komponen penilaian.
     * @param string $rubrikId UUID rubrik induk.
     * @return bool True jika penghapusan berhasil, false jika komponen tidak ditemukan.
     */
    public function deleteComponent(string $id, string $rubrikId): bool
    {
        $old = $this->getComponent($id, $rubrikId);
        if ($old === null) return false;
        $stmt = $this->db->prepare('UPDATE komponen_penilaian SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND rubrik_id = ? AND deleted_at IS NULL');
        $ok = $stmt->execute([$id, $rubrikId]);
        return $ok;
    }

    /** Sinkronisasi seluruh komponen rubrik (sempro: min=bobot, max=bobot*5; skripsi: bobot=max_nilai). */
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

    /**
     * Menyeimbangkan ulang bobot seluruh komponen rubrik seminar proposal secara merata dengan total 1.
     *
     * @param string $rubrikId UUID rubrik seminar proposal.
     * @return void
     */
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

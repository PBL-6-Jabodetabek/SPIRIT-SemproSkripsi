<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/LogTugasAkhirModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenPengajuanJudulModel
{
    private PDO $db;

    /**
     * Menginisialisasi koneksi database untuk model pengajuan judul dosen.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    /**
     * Mengambil ID dosen berdasarkan ID akun pengguna yang valid dan aktif.
     *
     * @param string $userId UUID akun pengguna.
     * @return string|null UUID dosen jika ditemukan, atau null jika tidak valid atau tidak ada.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) return null;
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (string) $id;
    }

    /**
     * Mengambil daftar pengajuan judul yang sudah diterima oleh dosen atau sedang berada pada giliran tinjauan dosen.
     *
     * @param string $dosenId UUID dosen.
     * @return array Daftar pengajuan judul unik per kelompok atau individu beserta anggota kelompoknya.
     */
    public function getAvailableForDosen(string $dosenId): array
    {
        $sql = '
            SELECT ta.id, ta.judul, ta.sub_judul, ta.abstrak, ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.type,
                   CASE WHEN ta.dosen_pembimbing_id = ? THEN \'diterima\' ELSE \'pending\' END AS status,
                   ta.created_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelompok_id,
                   u.email, p.nama_prodi,
                   td.judul AS topik_dosen_judul, td.dosen_id AS topik_owner_id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            LEFT JOIN pembimbing_diajukan current_pd ON current_pd.tugas_akhir_id = ta.id
                AND current_pd.dosen_id = ? AND current_pd.status = \'pending\' AND current_pd.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR (
                      ta.dosen_pembimbing_id IS NULL
                      AND current_pd.id IS NOT NULL
                      AND (
                          m.kelompok_id IS NULL
                          OR NOT EXISTS (
                              SELECT 1
                              FROM mahasiswa member_m
                              WHERE member_m.kelompok_id = m.kelompok_id
                                AND member_m.deleted_at IS NULL
                                AND NOT EXISTS (
                                    SELECT 1
                                    FROM tugas_akhir member_ta
                                    WHERE member_ta.mahasiswa_id = member_m.id
                                      AND member_ta.deleted_at IS NULL
                                )
                          )
                      )
                      AND current_pd.urutan = (
                            SELECT MIN(candidate.urutan)
                            FROM pembimbing_diajukan candidate
                            WHERE candidate.tugas_akhir_id = ta.id AND candidate.status = \'pending\'
                              AND candidate.deleted_at IS NULL
                      )
                  )
              )
            ORDER BY CASE WHEN ta.dosen_pembimbing_id IS NULL THEN 0 ELSE 1 END,
                     CASE WHEN ta.type = \'topik_dosen\' AND td.dosen_id = ? THEN 0 ELSE 1 END,
                     ta.created_at DESC, ta.judul ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$dosenId, $dosenId, $dosenId, $dosenId]);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $shownGroups = [];
        $members = $this->db->prepare('SELECT m.nama_lengkap AS mahasiswa_nama, m.nim, p.nama_prodi FROM mahasiswa m LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL WHERE m.kelompok_id = ? AND m.deleted_at IS NULL ORDER BY m.nama_lengkap');
        $uniqueRequests = [];
        foreach ($requests as &$request) {
            if (!empty($request['kelompok_id'])) {
                if (isset($shownGroups[$request['kelompok_id']])) continue;
                $shownGroups[$request['kelompok_id']] = true;
                $members->execute([$request['kelompok_id']]);
                $request['anggota_kelompok'] = $members->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $request['anggota_kelompok'] = [[
                    'mahasiswa_nama' => $request['mahasiswa_nama'],
                    'nim' => $request['nim'],
                    'nama_prodi' => $request['nama_prodi'],
                ]];
            }
            $uniqueRequests[] = $request;
        }
        unset($request);
        return $uniqueRequests;
    }

    /**
     * Mengambil detail satu pengajuan judul beserta daftar calon pembimbing dan anggota kelompoknya untuk dosen.
     *
     * @param string $taskId UUID tugas akhir.
     * @param string $dosenId UUID dosen.
     * @param bool $onlyPending Jika true hanya mengambil pengajuan yang masih berstatus pending pada giliran dosen.
     * @return array|null Data detail pengajuan judul jika ditemukan dan dapat diakses, atau null jika tidak.
     */
    public function getDetailForDosen(string $taskId, string $dosenId, bool $onlyPending = true): ?array
    {
        if (!Uuid::isValid($taskId)) return null;
        if ($onlyPending) {
            $sql = $this->availableBaseSql() . ' AND ta.id = ? LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$dosenId, $taskId]);
        } else {
            $sql = '
                SELECT ta.id, ta.judul, ta.sub_judul, ta.abstrak, ta.sumber_referensi::TEXT AS sumber_referensi_json,
                       ta.type, ta.status, ta.dosen_pembimbing_id, ta.created_at,
                       m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelompok_id,
                       u.email, p.nama_prodi,
                       td.judul AS topik_dosen_judul, td.dosen_id AS topik_owner_id
                FROM tugas_akhir ta
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id
                JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
                LEFT JOIN prodi p ON p.id = m.prodi_id
                LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id
                LEFT JOIN pembimbing_diajukan current_pd ON current_pd.tugas_akhir_id = ta.id
                    AND current_pd.dosen_id = ? AND current_pd.status = \'pending\' AND current_pd.deleted_at IS NULL
                WHERE ta.id = ? AND ta.deleted_at IS NULL
                  AND (
                      ta.dosen_pembimbing_id = ?
                      OR (
                          ta.dosen_pembimbing_id IS NULL
                          AND current_pd.id IS NOT NULL
                          AND current_pd.urutan = (
                                SELECT MIN(candidate.urutan)
                                FROM pembimbing_diajukan candidate
                                WHERE candidate.tugas_akhir_id = ta.id AND candidate.status = \'pending\'
                                  AND candidate.deleted_at IS NULL
                          )
                      )
                  )
                LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$dosenId, $taskId, $dosenId]);
        }
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($task === false) return null;

        $advisorStmt = $this->db->prepare('
            SELECT pd.urutan, pd.status, d.nama_lengkap
            FROM pembimbing_diajukan pd JOIN dosen d ON d.id = pd.dosen_id
            WHERE pd.tugas_akhir_id = ? AND pd.deleted_at IS NULL ORDER BY pd.urutan
        ');
        $advisorStmt->execute([$taskId]);
        $task['pembimbing_diajukan'] = $advisorStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($task['kelompok_id'])) {
            $memberStmt = $this->db->prepare('
                SELECT m.nama_lengkap AS mahasiswa_nama, m.nim, p.nama_prodi, u.email,
                       ta.id AS pengajuan_id, ta.sub_judul, ta.abstrak,
                       ta.sumber_referensi::TEXT AS sumber_referensi_json, ta.created_at,
                       ta.status AS status_tugas_akhir
                FROM mahasiswa m
                LEFT JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
                LEFT JOIN prodi p ON p.id = m.prodi_id
                LEFT JOIN tugas_akhir ta ON ta.mahasiswa_id = m.id AND ta.deleted_at IS NULL
                WHERE m.kelompok_id = ? AND m.deleted_at IS NULL
                ORDER BY m.nama_lengkap
            ');
            $memberStmt->execute([$task['kelompok_id']]);
            $task['anggota_pengajuan'] = $memberStmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $task['anggota_pengajuan'] = [[
                'mahasiswa_nama' => $task['mahasiswa_nama'], 'nim' => $task['nim'],
                'nama_prodi' => $task['nama_prodi'], 'email' => $task['email'],
                'pengajuan_id' => $task['id'], 'sub_judul' => $task['sub_judul'],
                'abstrak' => $task['abstrak'], 'sumber_referensi_json' => $task['sumber_referensi_json'],
                'created_at' => $task['created_at'], 'status_tugas_akhir' => $task['status'],
            ]];
        }
        return $task;
    }

    private function availableBaseSql(): string
    {
        return '
            SELECT ta.id, ta.judul, ta.sub_judul, ta.abstrak, ta.sumber_referensi::TEXT AS sumber_referensi_json,
                   ta.type, ta.status, ta.created_at,
                   m.nama_lengkap AS mahasiswa_nama, m.nim, m.kelompok_id,
                   u.email, p.nama_prodi,
                   td.judul AS topik_dosen_judul, td.dosen_id AS topik_owner_id
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN users u ON u.id = m.user_id AND u.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN topik_dosen td ON td.id = ta.topik_dosen_id AND td.deleted_at IS NULL
            JOIN pembimbing_diajukan current_pd ON current_pd.tugas_akhir_id = ta.id
                AND current_pd.dosen_id = ? AND current_pd.status = \'pending\' AND current_pd.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL AND ta.dosen_pembimbing_id IS NULL
              AND (
                  m.kelompok_id IS NULL
                  OR NOT EXISTS (
                      SELECT 1
                      FROM mahasiswa member_m
                      WHERE member_m.kelompok_id = m.kelompok_id
                        AND member_m.deleted_at IS NULL
                        AND NOT EXISTS (
                            SELECT 1
                            FROM tugas_akhir member_ta
                            WHERE member_ta.mahasiswa_id = member_m.id
                              AND member_ta.deleted_at IS NULL
                        )
                  )
              )
              AND current_pd.urutan = (
                    SELECT MIN(candidate.urutan)
                    FROM pembimbing_diajukan candidate
                    WHERE candidate.tugas_akhir_id = ta.id AND candidate.status = \'pending\'
                      AND candidate.deleted_at IS NULL
              )';
    }

    /**
     * Menerima pengajuan judul mahasiswa (beserta seluruh anggota kelompoknya jika berkelompok) sebagai dosen pembimbing.
     *
     * @param string $taskId UUID tugas akhir.
     * @param string $dosenId UUID dosen pembimbing.
     * @param string $userId UUID akun pengguna dosen yang melakukan tindakan.
     * @return bool True jika pengajuan berhasil diterima, false jika gagal atau tidak memenuhi syarat.
     */
    public function accept(string $taskId, string $dosenId, string $userId): bool
    {
        return $this->decide($taskId, $dosenId, $userId, true);
    }

    /**
     * Menolak pengajuan judul mahasiswa (beserta seluruh anggota kelompoknya jika berkelompok) sebagai calon dosen pembimbing.
     *
     * @param string $taskId UUID tugas akhir.
     * @param string $dosenId UUID dosen pembimbing.
     * @param string $userId UUID akun pengguna dosen yang melakukan tindakan.
     * @return bool True jika pengajuan berhasil ditolak, false jika gagal atau tidak memenuhi syarat.
     */
    public function reject(string $taskId, string $dosenId, string $userId): bool
    {
        return $this->decide($taskId, $dosenId, $userId, false);
    }

    private function decide(string $taskId, string $dosenId, string $userId, bool $accept): bool
    {
        if (!Uuid::isValid($taskId) || !Uuid::isValid($dosenId) || !Uuid::isValid($userId)) return false;
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT ta.id, ta.mahasiswa_id, ta.status, m.kelompok_id FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id WHERE ta.id = ? AND ta.deleted_at IS NULL AND ta.dosen_pembimbing_id IS NULL FOR UPDATE OF ta');
            $lock->execute([$taskId]);
            $selectedTask = $lock->fetch(PDO::FETCH_ASSOC);
            if ($selectedTask === false) {
                $this->db->rollBack();
                return false;
            }
            if ($selectedTask['kelompok_id'] !== null) {
                $lockGroup = $this->db->prepare('SELECT ta.id, ta.mahasiswa_id, ta.status FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id WHERE m.kelompok_id = ? AND ta.deleted_at IS NULL AND ta.dosen_pembimbing_id IS NULL ORDER BY ta.id FOR UPDATE OF ta');
                $lockGroup->execute([$selectedTask['kelompok_id']]);
                $tasks = $lockGroup->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $tasks = [$selectedTask];
            }
            if (!$tasks) {
                $this->db->rollBack();
                return false;
            }
            foreach ($tasks as $task) {
                if ($this->getDetailForDosen($task['id'], $dosenId) === null) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $updateTask = $this->db->prepare("UPDATE tugas_akhir SET dosen_pembimbing_id = ?, status = 'bimbingan_proposal', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND dosen_pembimbing_id IS NULL");
            $insertAdvisor = $this->db->prepare('
                    INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at)
                    SELECT ?, ?, ?, CURRENT_TIMESTAMP
                    WHERE NOT EXISTS (
                        SELECT 1 FROM pembimbing
                        WHERE dosen_id = ? AND mahasiswa_id = ? AND deleted_at IS NULL
                    )
                ');
            $decision = $accept
                ? $this->db->prepare("UPDATE pembimbing_diajukan SET status = CASE WHEN dosen_id = ? THEN 'diterima'::status_pembimbing_diajukan ELSE 'ditolak'::status_pembimbing_diajukan END, updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND status = 'pending' AND deleted_at IS NULL")
                : $this->db->prepare("UPDATE pembimbing_diajukan SET status = 'ditolak', updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND dosen_id = ? AND status = 'pending' AND deleted_at IS NULL");

            $dosenInfo = LogTugasAkhirModel::getDosenById($this->db, $dosenId);
            $dosenNama = (string) ($dosenInfo['nama_lengkap'] ?? 'Dosen Pembimbing');
            $pendingLeftStmt = $this->db->prepare("SELECT COUNT(*) FROM pembimbing_diajukan WHERE tugas_akhir_id = ? AND status = 'pending' AND deleted_at IS NULL");

            foreach ($tasks as $task) {
                if ($accept) {
                    $updateTask->execute([$dosenId, $task['id']]);
                    if ($updateTask->rowCount() !== 1) { $this->db->rollBack(); return false; }
                    $insertAdvisor->execute([Uuid::uuid4()->toString(), $dosenId, $task['mahasiswa_id'], $dosenId, $task['mahasiswa_id']]);
                }
                $decision->execute($accept ? [$dosenId, $task['id']] : [$task['id'], $dosenId]);
                if ($decision->rowCount() < 1) { $this->db->rollBack(); return false; }

                $taCtx = LogTugasAkhirModel::getTugasAkhirContext($this->db, (string) $task['id']);
                $mhsNama = (string) ($taCtx['mahasiswa_nama'] ?? 'Mahasiswa');
                $mhsUserId = (string) ($taCtx['mahasiswa_user_id'] ?? '');
                $newStatus = $accept ? 'bimbingan_proposal' : (string) $task['status'];

                $msgMhs = $accept
                    ? "{$dosenNama} menerima pengajuan judul {$mhsNama}"
                    : "{$dosenNama} menolak pengajuan judul {$mhsNama}";

                $mhsRecipients = $mhsUserId !== ''
                    ? [['user_id' => $mhsUserId, 'role' => 'mahasiswa', 'url' => '/mahasiswa/pengajuan-judul']]
                    : [];

                LogTugasAkhirModel::notify(
                    $this->db,
                    (string) $task['id'],
                    $userId,
                    'lainnya',
                    $msgMhs,
                    (string) $task['status'],
                    $newStatus,
                    $mhsRecipients
                );

                // #3: Jika ditolak oleh semua calon dosen pembimbing -> kirim notifikasi ke Admin
                if (!$accept) {
                    $pendingLeftStmt->execute([(string) $task['id']]);
                    if ((int) $pendingLeftStmt->fetchColumn() === 0) {
                        $adminRecipients = LogTugasAkhirModel::getAdminRecipients($this->db, '/admin/pengajuan-judul');
                        LogTugasAkhirModel::notify(
                            $this->db,
                            (string) $task['id'],
                            $userId,
                            'lainnya',
                            "Pengajuan judul {$mhsNama} ditolak oleh semua calon dosen pembimbing",
                            (string) $task['status'],
                            $newStatus,
                            $adminRecipients
                        );
                    }
                }
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}


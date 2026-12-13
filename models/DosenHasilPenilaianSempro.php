<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AdminHasilPenilaianSempro.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DosenHasilPenilaianSempro
{
    private PDO $db;
    private AdminHasilPenilaianSempro $adminModel;

    /**
     * Menginisialisasi koneksi database dan model penilaian sempro admin.
     */
    public function __construct()
    {
        global $conn;
        $this->db = $conn;
        $this->adminModel = new AdminHasilPenilaianSempro();
    }

    /**
     * Mengambil ID dosen berdasarkan ID akun pengguna yang valid dan aktif.
     *
     * @param string $userId UUID akun pengguna.
     * @return string|null UUID dosen jika ditemukan, atau null jika tidak valid atau tidak ada.
     */
    public function dosenIdForUser(string $userId): ?string
    {
        if (!Uuid::isValid($userId)) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id FROM dosen WHERE user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        return $id ? (string) $id : null;
    }

    /**
     * Mengambil daftar hasil penilaian seminar proposal untuk mahasiswa yang dibimbing maupun diuji oleh dosen.
     *
     * @param string $dosenId UUID dosen.
     * @param array $filters Filter opsional (q untuk pencarian, status hasil, dan kategori peran).
     * @return array Daftar ringkasan hasil penilaian seminar proposal.
     */
    public function getList(string $dosenId, array $filters = []): array
    {
        if (!Uuid::isValid($dosenId)) {
            return [];
        }

        $search = trim((string) ($filters['q'] ?? ''));
        $statusFilter = trim((string) ($filters['status'] ?? ''));
        $kategoriFilter = strtolower(trim((string) ($filters['kategori'] ?? '')));
        $params = [$dosenId, $dosenId, $dosenId, $dosenId, $dosenId];
        $searchSql = '';
        if ($search !== '') {
            $kw = '%' . $search . '%';
            $searchSql = ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR ta.judul ILIKE ?)';
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }
        $statusSql = '';
        if ($statusFilter !== '') {
            $statusSql = " AND (
                CASE
                    WHEN ta.status IN ('revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus') THEN 'Lulus'
                    WHEN ta.status = 'tidak_lulus' OR (COALESCE(ns_agg.jumlah_nilai, 0) > 0 AND ta.status = 'bimbingan_proposal') THEN 'Tidak Lulus'
                    WHEN COALESCE(ns_agg.jumlah_nilai, 0) > 0 THEN
                        CASE WHEN COALESCE(tak.min_sempro, 0) > 0 AND COALESCE(ns_agg.total_nilai, 0) < COALESCE(tak.min_sempro, 0)
                            THEN 'Tidak Lulus'
                            ELSE 'Lulus'
                        END
                    ELSE 'Belum Dinilai'
                END
            ) = ?";
            $params[] = $statusFilter;
        }
        $kategoriSql = '';
        if ($kategoriFilter === 'bimbingan') {
            $kategoriSql = ' AND (
                ta.dosen_pembimbing_id = ?
                OR EXISTS (
                    SELECT 1 FROM pembimbing pb
                    WHERE pb.mahasiswa_id = ta.mahasiswa_id AND pb.dosen_id = ? AND pb.deleted_at IS NULL
                )
            )';
            $params[] = $dosenId;
            $params[] = $dosenId;
        } elseif ($kategoriFilter === 'menguji') {
            $kategoriSql = " AND TRIM(COALESCE(pg_me.peran, '')) <> '' AND LOWER(TRIM(COALESCE(pg_me.peran, ''))) <> 'pembimbing'";
        }

        $sql = "
            SELECT
                ta.id AS tugas_akhir_id,
                ta.judul,
                ta.status AS status_ta,
                ta.tahun_akademik_id,
                m.nama_lengkap AS mahasiswa_nama,
                m.nim,
                p.nama_prodi,
                tak.tahun AS tahun_akademik_tahun,
                tak.semester AS tahun_akademik_semester,
                tak.min_sempro,
                j.tanggal AS tanggal_sidang,
                j.waktu_mulai,
                j.waktu_selesai,
                COALESCE(ns_agg.total_nilai, 0) AS total_nilai,
                COALESCE(ns_agg.jumlah_nilai, 0) AS jumlah_nilai,
                (
                    ta.dosen_pembimbing_id = ?
                    OR EXISTS (
                        SELECT 1 FROM pembimbing pb
                        WHERE pb.mahasiswa_id = ta.mahasiswa_id AND pb.dosen_id = ? AND pb.deleted_at IS NULL
                    )
                ) AS is_pembimbing,
                pg_me.peran AS peran_penguji
            FROM tugas_akhir ta
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            LEFT JOIN prodi p ON p.id = m.prodi_id AND p.deleted_at IS NULL
            LEFT JOIN tahun_akademik tak ON tak.id = ta.tahun_akademik_id AND tak.deleted_at IS NULL
            LEFT JOIN LATERAL (
                SELECT j1.tanggal, j1.waktu_mulai, j1.waktu_selesai
                FROM jadwal j1
                WHERE j1.tugas_akhir_id = ta.id AND j1.type = 'sempro' AND j1.deleted_at IS NULL
                ORDER BY j1.status DESC, j1.created_at DESC
                LIMIT 1
            ) j ON TRUE
            LEFT JOIN LATERAL (
                SELECT SUM(ns.skor_rata) AS total_nilai, COUNT(ns.id) AS jumlah_nilai
                FROM penguji pg
                JOIN nilai_sempro ns ON ns.penguji_id = pg.id AND ns.deleted_at IS NULL
                WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'sempro' AND pg.deleted_at IS NULL
            ) ns_agg ON TRUE
            LEFT JOIN LATERAL (
                SELECT pg2.peran
                FROM penguji pg2
                WHERE pg2.tugas_akhir_id = ta.id
                  AND pg2.kategori = 'sempro'
                  AND pg2.dosen_id = ?
                  AND pg2.deleted_at IS NULL
                LIMIT 1
            ) pg_me ON TRUE
            WHERE ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR EXISTS (
                      SELECT 1 FROM pembimbing pb
                      WHERE pb.mahasiswa_id = ta.mahasiswa_id AND pb.dosen_id = ? AND pb.deleted_at IS NULL
                  )
                  OR pg_me.peran IS NOT NULL
              )
              AND (
                  COALESCE(ns_agg.jumlah_nilai, 0) > 0
                  OR j.tanggal IS NOT NULL
                  OR ta.status IN ('seminar_proposal', 'revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus')
              )
              {$searchSql}
              {$statusSql}
              {$kategoriSql}
            ORDER BY j.tanggal DESC NULLS LAST, m.nama_lengkap ASC
            LIMIT 500
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $search = '';

        $items = [];
        foreach ($rows as $row) {
            $isPembimbing = filter_var($row['is_pembimbing'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $peranPengujiRaw = trim((string) ($row['peran_penguji'] ?? ''));
            $isPenguji = $peranPengujiRaw !== '' && strtolower($peranPengujiRaw) !== 'pembimbing';

            if ($isPembimbing && $isPenguji) {
                $kategori = 'Bimbingan & Menguji';
                $kategoriKey = 'bimbingan_menguji';
            } elseif ($isPembimbing) {
                $kategori = 'Bimbingan';
                $kategoriKey = 'bimbingan';
            } else {
                $kategori = 'Menguji';
                $kategoriKey = 'menguji';
            }

            if ($kategoriFilter === 'bimbingan' && !$isPembimbing) {
                continue;
            }
            if ($kategoriFilter === 'menguji' && !$isPenguji) {
                continue;
            }

            $roles = [];
            if ($isPembimbing) {
                $roles[] = 'Pembimbing';
            }
            if ($isPenguji) {
                $roles[] = $this->formatPeranLabel($peranPengujiRaw);
            }
            $peranLabel = !empty($roles) ? implode(' & ', array_unique($roles)) : ($peranPengujiRaw !== '' ? $this->formatPeranLabel($peranPengujiRaw) : '-');

            $statusTa = (string) ($row['status_ta'] ?? '');
            $jumlahNilai = (int) ($row['jumlah_nilai'] ?? 0);
            $totalNilai = (float) ($row['total_nilai'] ?? 0);
            $minSempro = (float) ($row['min_sempro'] ?? 0);

            if (in_array($statusTa, ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
                $statusHasil = 'Lulus';
            } elseif ($statusTa === 'tidak_lulus' || ($jumlahNilai > 0 && $statusTa === 'bimbingan_proposal')) {
                $statusHasil = 'Tidak Lulus';
            } elseif ($jumlahNilai > 0) {
                $statusHasil = ($minSempro > 0 && $totalNilai < $minSempro) ? 'Tidak Lulus' : 'Lulus';
            } else {
                $statusHasil = 'Belum Dinilai';
            }

            $sem = !empty($row['tahun_akademik_semester']) ? ' ' . ucfirst((string) $row['tahun_akademik_semester']) : '';
            $item = [
                'tugas_akhir_id' => (string) $row['tugas_akhir_id'],
                'mahasiswa_nama' => (string) ($row['mahasiswa_nama'] ?? '-'),
                'nim'            => (string) ($row['nim'] ?? '-'),
                'nama_prodi'     => (string) ($row['nama_prodi'] ?? '-'),
                'judul'          => (string) ($row['judul'] ?? '-'),
                'tahun_akademik' => !empty($row['tahun_akademik_tahun']) ? trim((string) $row['tahun_akademik_tahun'] . $sem) : '-',
                'min_sempro'     => $minSempro,
                'tanggal_sidang' => !empty($row['tanggal_sidang']) ? date('d M Y', strtotime((string) $row['tanggal_sidang'])) : '-',
                'waktu_sidang'   => (!empty($row['waktu_mulai']) && !empty($row['waktu_selesai'])) ? ($row['waktu_mulai'] . ' - ' . $row['waktu_selesai']) : '-',
                'total_nilai'    => $totalNilai,
                'jumlah_nilai'   => $jumlahNilai,
                'status_hasil'   => $statusHasil,
                'kategori'       => $kategori,
                'kategori_key'   => $kategoriKey,
                'peran_label'    => $peranLabel,
            ];

            if ($search !== '') {
                $haystack = strtolower($item['mahasiswa_nama'] . ' ' . $item['nim'] . ' ' . $item['judul'] . ' ' . $item['peran_label']);
                if (!str_contains($haystack, $search)) {
                    continue;
                }
            }
            if ($statusFilter !== '' && $item['status_hasil'] !== $statusFilter) {
                continue;
            }
            $items[] = $item;
        }

        return $items;
    }

    /**
     * Mengambil detail hasil penilaian seminar proposal suatu tugas akhir apabila dosen terkait sebagai pembimbing atau penguji.
     *
     * @param string $taId UUID tugas akhir.
     * @param string $dosenId UUID dosen.
     * @return array|null Data detail hasil penilaian beserta kategori dan label peran dosen, atau null jika tidak berhak/tidak ditemukan.
     */
    public function getDetail(string $taId, string $dosenId): ?array
    {
        if (!Uuid::isValid($taId) || !Uuid::isValid($dosenId)) {
            return null;
        }
        $check = $this->db->prepare("
            SELECT
                (
                    ta.dosen_pembimbing_id = ?
                    OR EXISTS (
                        SELECT 1 FROM pembimbing pb
                        WHERE pb.mahasiswa_id = ta.mahasiswa_id AND pb.dosen_id = ? AND pb.deleted_at IS NULL
                    )
                ) AS is_pembimbing,
                (
                    SELECT pg.peran
                    FROM penguji pg
                    WHERE pg.tugas_akhir_id = ta.id AND pg.kategori = 'sempro' AND pg.dosen_id = ? AND pg.deleted_at IS NULL
                    LIMIT 1
                ) AS peran_penguji
            FROM tugas_akhir ta
            WHERE ta.id = ? AND ta.deleted_at IS NULL
              AND (
                  ta.dosen_pembimbing_id = ?
                  OR EXISTS (
                      SELECT 1 FROM pembimbing pb
                      WHERE pb.mahasiswa_id = ta.mahasiswa_id AND pb.dosen_id = ? AND pb.deleted_at IS NULL
                  )
                  OR EXISTS (
                      SELECT 1 FROM penguji pg2
                      WHERE pg2.tugas_akhir_id = ta.id AND pg2.kategori = 'sempro' AND pg2.dosen_id = ? AND pg2.deleted_at IS NULL
                  )
              )
            LIMIT 1
        ");
        $check->execute([$dosenId, $dosenId, $dosenId, $taId, $dosenId, $dosenId, $dosenId]);
        $rel = $check->fetch(PDO::FETCH_ASSOC);
        $isPembimbing = $rel ? filter_var($rel['is_pembimbing'] ?? false, FILTER_VALIDATE_BOOLEAN) : false;
        $peranRaw = $rel ? trim((string) ($rel['peran_penguji'] ?? '')) : '';
        if (!$rel || (!$isPembimbing && $peranRaw === '')) {
            return null;
        }

        $detail = $this->adminModel->getById($taId);
        if (!$detail) {
            return null;
        }

        $isPenguji = $peranRaw !== '' && strtolower($peranRaw) !== 'pembimbing';

        $roles = [];
        if ($isPembimbing) {
            $roles[] = 'Pembimbing';
        }
        if ($isPenguji) {
            $roles[] = $this->formatPeranLabel($peranRaw);
        }

        $detail['kategori'] = ($isPembimbing && $isPenguji)
            ? 'Bimbingan & Menguji'
            : ($isPembimbing ? 'Bimbingan' : 'Menguji');
        $detail['peran_label'] = !empty($roles) ? implode(' & ', array_unique($roles)) : ($peranRaw !== '' ? $this->formatPeranLabel($peranRaw) : '-');

        return $detail;
    }

    private function formatPeranLabel(string $peran): string
    {
        return match (strtolower(trim($peran))) {
            'ketua', 'ketua penguji' => 'Ketua Penguji',
            'penguji_2', 'penguji 2' => 'Penguji 2',
            'penguji_3', 'penguji 3' => 'Penguji 3',
            'pembimbing'             => 'Pembimbing',
            default                  => ucwords(str_replace('_', ' ', $peran)),
        };
    }
}

<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminBimbinganModel
{
    protected PDO $db;
    protected string $type;

    /**
     * Menginisialisasi koneksi database PDO dan tipe bimbingan (`sempro` atau `skripsi`) untuk model bimbingan admin.
     *
     * @param string $type Tipe bimbingan yang dikelola (`sempro` atau `skripsi`).
     */
    public function __construct(string $type = 'sempro')
    {
        global $conn;
        $this->db = $conn;
        if (!in_array($type, ['sempro', 'skripsi'], true)) {
            throw new InvalidArgumentException('Tipe bimbingan harus sempro atau skripsi.');
        }
        $this->type = $type;
    }

    protected function type(): string { return $this->type; }

    /**
     * Mengambil daftar data bimbingan sesuai tipe model dengan dukungan filter pencarian.
     *
     * @param array $filters Filter opsional berisi kunci `nama`, `tanggal`, dan `tahapan`.
     * @return array Daftar baris data bimbingan beserta informasi mahasiswa, tugas akhir, dan dosen pembimbing.
     */
    public function getList(array $filters = []): array
    {
        $sql = "SELECT b.id, b.tahapan, b.status, b.tanggal_bimbingan, b.lokasi, b.tujuan, b.hasil, b.biaya,
                       m.nama_lengkap AS mahasiswa_nama, m.nim, ta.judul AS judul_penelitian,
                       d.nama_lengkap AS dosen_nama, d.gelar_depan, d.gelar_belakang
                FROM bimbingan b
                JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
                JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id AND ta.deleted_at IS NULL
                JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                JOIN dosen d ON d.id = p.dosen_id AND d.deleted_at IS NULL
                WHERE b.tipe = ? AND b.deleted_at IS NULL";
        $params = [$this->type()];
        if (($filters['nama'] ?? '') !== '') {
            $sql .= ' AND (m.nama_lengkap ILIKE ? OR m.nim ILIKE ? OR d.nama_lengkap ILIKE ?)';
            $params[] = '%' . $filters['nama'] . '%';
            $params[] = '%' . $filters['nama'] . '%';
            $params[] = '%' . $filters['nama'] . '%';
        }
        if (($filters['tanggal'] ?? '') !== '') {
            $sql .= ' AND b.tanggal_bimbingan::date = ?';
            $params[] = $filters['tanggal'];
        }
        if (($filters['tahapan'] ?? '') !== '') {
            $sql .= ' AND b.tahapan = ?';
            $params[] = (int) $filters['tahapan'];
        }
        $sql .= ' ORDER BY b.tanggal_bimbingan DESC, b.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil detail satu data bimbingan berdasarkan ID UUID.
     *
     * @param string $id ID UUID bimbingan.
     * @return array|null Data detail bimbingan atau null jika ID tidak valid atau tidak ditemukan.
     */
    public function getById(string $id): ?array
    {
        if (!Uuid::isValid($id)) return null;
        $stmt = $this->db->prepare("SELECT b.*, m.nama_lengkap AS mahasiswa_nama, m.nim,
                    ta.judul AS judul_penelitian, ta.mahasiswa_id, ta.dosen_pembimbing_id,
                    d.nama_lengkap AS dosen_nama, d.gelar_depan, d.gelar_belakang
            FROM bimbingan b
            JOIN pembimbing p ON p.id = b.pembimbing_id AND p.deleted_at IS NULL
            JOIN tugas_akhir ta ON ta.id = b.tugas_akhir_id AND ta.deleted_at IS NULL
            JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN dosen d ON d.id = p.dosen_id AND d.deleted_at IS NULL
            WHERE b.id = ? AND b.tipe = ? AND b.deleted_at IS NULL LIMIT 1");
        $stmt->execute([$id, $this->type()]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Mengambil daftar opsi tugas akhir dan tahun akademik untuk keperluan formulir bimbingan.
     *
     * @return array Array asosiatif berisi daftar `tasks` dan `years`.
     */
    public function getOptions(): array
    {
        $tasks = $this->db->query("SELECT ta.id, ta.mahasiswa_id, ta.dosen_pembimbing_id, ta.tahun_akademik_id,
                    ta.judul, m.nama_lengkap AS mahasiswa_nama, m.nim,
                    d.nama_lengkap AS dosen_nama, d.gelar_depan, d.gelar_belakang
            FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.deleted_at IS NULL ORDER BY m.nama_lengkap, ta.created_at DESC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $years = $this->db->query('SELECT id, tahun, semester FROM tahun_akademik WHERE deleted_at IS NULL ORDER BY tahun DESC, semester')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return ['tasks' => $tasks, 'years' => $years];
    }

    private function resolveTask(string $taskId): ?array
    {
        if (!Uuid::isValid($taskId)) return null;
        $stmt = $this->db->prepare("SELECT ta.id, ta.mahasiswa_id, ta.dosen_pembimbing_id, ta.tahun_akademik_id
            FROM tugas_akhir ta JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
            JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
            WHERE ta.id = ? AND ta.deleted_at IS NULL LIMIT 1");
        $stmt->execute([$taskId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function ensurePembimbing(array $task): string
    {
        $stmt = $this->db->prepare('SELECT id FROM pembimbing WHERE mahasiswa_id = ? AND dosen_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 1');
        $stmt->execute([$task['mahasiswa_id'], $task['dosen_pembimbing_id']]);
        $id = $stmt->fetchColumn();
        if ($id !== false) return (string) $id;
        $id = Uuid::uuid4()->toString();
        $insert = $this->db->prepare('INSERT INTO pembimbing (id, dosen_id, mahasiswa_id, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)');
        $insert->execute([$id, $task['dosen_pembimbing_id'], $task['mahasiswa_id']]);
        return $id;
    }

    /**
     * Menghitung nomor tahapan bimbingan berikutnya untuk suatu tugas akhir.
     *
     * @param string $taId ID UUID tugas akhir.
     * @return int Nomor tahapan berikutnya (minimal 1).
     */
    public function getNextTahapan(string $taId): int
    {
        if (!Uuid::isValid($taId)) return 1;
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(tahapan), 0) + 1 FROM bimbingan WHERE tugas_akhir_id = ? AND tipe = ? AND deleted_at IS NULL');
        $stmt->execute([$taId, $this->type()]);
        return max(1, (int) $stmt->fetchColumn());
    }

    /**
     * Membuat data bimbingan baru dengan status awal pending dan tahapan otomatis.
     *
     * @param array $data Data bimbingan meliputi `tugas_akhir_id`, `tanggal_bimbingan`, `lokasi`, `tujuan`, `hasil`, dan `biaya`.
     * @return string ID UUID bimbingan yang baru dibuat.
     */
    public function create(array $data): string
    {
        $task = $this->resolveTask($data['tugas_akhir_id']);
        if (!$task) throw new InvalidArgumentException('Tugas akhir tidak memiliki dosen pembimbing aktif.');
        $id = Uuid::uuid4()->toString();
        $nextTahapan = $this->getNextTahapan((string) $task['id']);
        $stmt = $this->db->prepare("INSERT INTO bimbingan
            (id, pembimbing_id, tugas_akhir_id, tahun_akademik_id, tahapan, status, tipe, tanggal_bimbingan, lokasi, tujuan, hasil, biaya, created_at)
            VALUES (?, ?, ?, ?, ?, 'pending', ?::enum_type_bimbingan, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
        $stmt->execute([
            $id,
            $this->ensurePembimbing($task),
            $task['id'],
            $task['tahun_akademik_id'],
            $nextTahapan,
            $this->type(),
            $data['tanggal_bimbingan'],
            $data['lokasi'],
            $data['tujuan'],
            $data['hasil'],
            $data['biaya'],
        ]);
        return $id;
    }

    /**
     * Memperbarui data bimbingan yang sudah ada berdasarkan ID.
     *
     * @param string $id ID UUID bimbingan yang akan diperbarui.
     * @param array $data Data pembaruan bimbingan meliputi `tugas_akhir_id`, `tahapan`, `tanggal_bimbingan`, `lokasi`, `tujuan`, `hasil`, `biaya`, dan opsional `status`.
     * @return bool True jika pembaruan berhasil, false jika data tidak valid atau tidak ditemukan.
     */
    public function update(string $id, array $data): bool
    {
        if (!Uuid::isValid($id)) return false;
        $current = $this->getById($id);
        $task = $this->resolveTask($data['tugas_akhir_id']);
        if (!$current || !$task) return false;
        $status = $data['status'] ?? (string) $current['status'];
        if (!in_array($status, ['pending', 'diterima'], true)) return false;
        $statusLiteral = $status === 'diterima' ? 'diterima' : 'pending';
        $stmt = $this->db->prepare("UPDATE bimbingan SET pembimbing_id = ?, tugas_akhir_id = ?, tahun_akademik_id = ?, tahapan = ?, tanggal_bimbingan = ?, lokasi = ?, tujuan = ?, hasil = ?, biaya = ?, status = '{$statusLiteral}'::enum_status_bimbingan, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND tipe = ? AND deleted_at IS NULL");
        return $stmt->execute([
            $this->ensurePembimbing($task),
            $task['id'],
            $task['tahun_akademik_id'],
            (int) $data['tahapan'],
            $data['tanggal_bimbingan'],
            $data['lokasi'],
            $data['tujuan'],
            $data['hasil'],
            $data['biaya'],
            $id,
            $this->type(),
        ]);
    }

    /**
     * Menghapus data bimbingan secara lunak (soft delete) berdasarkan ID.
     *
     * @param string $id ID UUID bimbingan.
     * @return bool True jika ada baris yang dihapus, false jika tidak ditemukan atau ID tidak valid.
     */
    public function delete(string $id): bool
    {
        if (!Uuid::isValid($id)) return false;
        $stmt = $this->db->prepare('UPDATE bimbingan SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND tipe = ? AND deleted_at IS NULL');
        $stmt->execute([$id, $this->type()]);
        return $stmt->rowCount() > 0;
    }
}

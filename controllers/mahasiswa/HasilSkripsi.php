<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenPenilaianSkripsiModel.php';

class HasilSkripsi
{
    private DosenPenilaianSkripsiModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('mahasiswa')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new DosenPenilaianSkripsiModel();
        $this->load = new Loader();
    }

    /**
     * Halaman hasil Sidang Skripsi mahasiswa.
     * Hasil baru tampil setelah Ketua Penguji menutup sesi sidang.
     */
    public function index(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        $selectedMemberId = trim((string) ($_GET['mahasiswa'] ?? ''));

        $data = $mahasiswaId !== null
            ? $this->model->getStudentSkripsiResult($mahasiswaId, $selectedMemberId !== '' ? $selectedMemberId : null)
            : null;

        if ($data === null) {
            $data = [
                'result' => [
                    'id'              => $mahasiswaId ?? '',
                    'storage_index'   => '0',
                    'student'         => (string) ($user['nama_lengkap'] ?? 'Mahasiswa'),
                    'nim'             => '-',
                    'class'           => '-',
                    'guidance_before' => 0,
                    'scores'          => [],
                    'total'           => 0,
                    'minimum_score'   => 0,
                    'max_score'       => 0,
                    'status'          => 'Menunggu',
                    'revision'        => '',
                    'reviewer'        => '-',
                    'reviewer_role'   => 'Ketua Penguji',
                    'academic_year'   => '-',
                    'topic'           => 'Belum ada jadwal Sidang Skripsi',
                    'date'            => '-',
                    'time'            => '-',
                    'location'        => '-',
                ],
                'members'          => [],
                'selectedMemberId' => $mahasiswaId ?? '',
                'sessionId'        => '',
                'sessionClosed'    => false,
            ];
        }

        $this->load->view('views/mahasiswa/hasil-skripsi/index.php', [
            'result'           => $data['result'],
            'members'          => $data['members'],
            'selectedMemberId' => $data['selectedMemberId'],
            'sessionId'        => $data['sessionId'],
            'sessionClosed'    => $data['sessionClosed'],
            'currentUser'      => $user,
        ]);
    }

    /**
     * Konfirmasi penerimaan / penolakan hasil Sidang Skripsi oleh mahasiswa.
     * POST /mahasiswa/skripsi/hasil/konfirmasi
     */
    public function konfirmasi(): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->model->mahasiswaIdForUser($userId);

        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $actionType = strtolower(trim((string) ($_POST['action_type'] ?? '')));
        $taIdInput = trim((string) ($_POST['ta_id'] ?? ''));

        // Jika ta_id tidak dikirim dari form, cari tugas akhir aktif milik mahasiswa
        $studentData = $this->model->getStudentSkripsiResult($mahasiswaId);
        $taId = ($taIdInput !== '' && Uuid::isValid($taIdInput))
            ? $taIdInput
            : (string) ($studentData['result']['id'] ?? ($studentData['result']['tugas_akhir_id'] ?? ''));

        if ($taId === '' || !Uuid::isValid($taId)) {
            Auth::flash('error', 'Data tugas akhir tidak valid atau tidak ditemukan.');
            header('Location: ' . BASE_URL . '/mahasiswa/skripsi/hasil');
            exit;
        }

        $db = Database::getConnection();

        try {
            // Ambil status terkini tugas akhir
            $stmt = $db->prepare('SELECT id, status, judul FROM tugas_akhir WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute([$taId]);
            $tugasAkhir = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tugasAkhir) {
                Auth::flash('error', 'Tugas akhir tidak ditemukan.');
                header('Location: ' . BASE_URL . '/mahasiswa/skripsi/hasil');
                exit;
            }

            $statusLama = (string) $tugasAkhir['status'];

            if ($actionType === 'terima') {
                // Jika mahasiswa menerima hasil sidang skripsi
                // Apabila status sebelumnya adalah revisi_skripsi maka mahasiswa melanjutkan revisi / lulus
                // Sesuai alur, update status menjadi 'lulus'
                $statusBaru = 'lulus';
                $aktivitas = 'Mahasiswa menerima hasil sidang skripsi. Status dinyatakan Lulus.';
                $flashMsg = 'Hasil sidang skripsi berhasil diterima. Selamat, Anda dinyatakan Lulus Sidang Skripsi!';
            } elseif ($actionType === 'tolak') {
                // Jika mahasiswa menolak hasil sidang skripsi
                // Status kembali ke bimbingan_skripsi untuk mengulang proses bimbingan
                $statusBaru = 'bimbingan_skripsi';
                $aktivitas = 'Mahasiswa menolak hasil sidang skripsi. Status dikembalikan ke Bimbingan Skripsi.';
                $flashMsg = 'Anda telah menolak hasil sidang. Status Anda dikembalikan ke tahap Bimbingan Skripsi.';
            } else {
                Auth::flash('error', 'Pilihan konfirmasi tidak valid.');
                header('Location: ' . BASE_URL . '/mahasiswa/skripsi/hasil');
                exit;
            }

            // Update status tugas akhir
            $updStmt = $db->prepare('UPDATE tugas_akhir SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $updStmt->execute([$statusBaru, $taId]);

            // Catat ke log_tugas_akhir
            $logStmt = $db->prepare("
                INSERT INTO log_tugas_akhir (
                    id, tugas_akhir_id, user_id, tipe, aktivitas,
                    status_lama, status_baru, keterangan, created_at
                ) VALUES (?, ?, ?, 'skripsi', ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $logStmt->execute([
                Uuid::uuid4()->toString(),
                $taId,
                $userId,
                $aktivitas,
                $statusLama,
                $statusBaru,
                $aktivitas
            ]);

            Auth::flash('success', $flashMsg);
        } catch (Throwable $e) {
            error_log('HasilSkripsi::konfirmasi error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat memproses konfirmasi hasil sidang.');
        }

        header('Location: ' . BASE_URL . '/mahasiswa/skripsi/hasil');
        exit;
    }
}

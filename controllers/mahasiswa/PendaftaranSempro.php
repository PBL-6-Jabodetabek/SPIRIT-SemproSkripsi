<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/MahasiswaPendaftaranSemproModel.php';

class PendaftaranSempro
{
    private MahasiswaPendaftaranSemproModel $model;
    private Loader $load;
    private string $baseRoute = '/mahasiswa/sempro/pendaftaran';
    private const MAX_DRAFT_BYTES = 10 * 1024 * 1024; // 10 MB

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

        $this->model = new MahasiswaPendaftaranSemproModel();
        $this->load  = new Loader();
    }

    /**
     * Ambil ID mahasiswa milik user yang sedang login.
     */
    private function getMahasiswaId(): string
    {
        $user        = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));

        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        return $mahasiswaId;
    }

    /**
     * Periksa apakah periode pendaftaran seminar proposal sedang dibuka.
     *
     * @return array{is_open: bool, message: ?string}
     */
    private function checkRegistrationWindow(?array $tugasAkhir): array
    {
        if ($tugasAkhir === null) {
            return [
                'is_open' => false,
                'message' => 'Data tugas akhir aktif belum tersedia.',
            ];
        }

        $now = time();
        $openSempro  = $tugasAkhir['open_sempro'] ?? null;
        $closeSempro = $tugasAkhir['close_sempro'] ?? null;

        if (!empty($openSempro)) {
            $openTs = strtotime((string) $openSempro);
            if ($openTs !== false && $now < $openTs) {
                return [
                    'is_open' => false,
                    'message' => 'Periode pendaftaran seminar proposal baru dibuka pada ' . date('d M Y H:i', $openTs) . '.',
                ];
            }
        }

        if (!empty($closeSempro)) {
            $closeTs = strtotime((string) $closeSempro);
            if ($closeTs !== false && $now > $closeTs) {
                return [
                    'is_open' => false,
                    'message' => 'Periode pendaftaran seminar proposal telah ditutup pada ' . date('d M Y H:i', $closeTs) . '.',
                ];
            }
        }

        return [
            'is_open' => true,
            'message' => null,
        ];
    }

    /**
     * Menampilkan halaman pendaftaran seminar proposal mahasiswa.
     */
    public function index(): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        $members       = [];
        $currentMember = null;
        $jadwalSempro  = null;

        if ($tugasAkhir !== null) {
            $kelompokId = !empty($tugasAkhir['kelompok_id']) ? (string) $tugasAkhir['kelompok_id'] : null;
            $members    = $this->model->getGroupMembersWithVerification(
                $mahasiswaId,
                $kelompokId,
                (string) $tugasAkhir['tahun_akademik_id']
            );

            foreach ($members as $member) {
                if ((string) $member['mahasiswa_id'] === $mahasiswaId) {
                    $currentMember = $member;
                    break;
                }
            }

            $jadwalSempro = $this->model->getJadwalSemproByMahasiswa($mahasiswaId);
        }

        $windowStatus = $this->checkRegistrationWindow($tugasAkhir);

        $this->load->view('views/mahasiswa/pendaftaran-sempro/index.php', [
            'currentUser'   => Auth::user(),
            'mahasiswaId'   => $mahasiswaId,
            'tugasAkhir'    => $tugasAkhir,
            'members'       => $members,
            'currentMember' => $currentMember,
            'jadwalSempro'  => $jadwalSempro,
            'windowStatus'  => $windowStatus,
            'baseRoute'     => $this->baseRoute,
            'success'       => Auth::pullFlash('success'),
            'error'         => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Mengunggah draft proposal PDF ke S3 dan memperbarui tugas_akhir.draft_proposal.
     */
    public function uploadDraft(): void
    {
        $user        = Auth::user();
        $userId      = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        if ($tugasAkhir === null) {
            Auth::flash('error', 'Data tugas akhir aktif belum ditemukan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $windowStatus = $this->checkRegistrationWindow($tugasAkhir);
        if (!$windowStatus['is_open']) {
            Auth::flash('error', (string) ($windowStatus['message'] ?? 'Periode pendaftaran seminar proposal belum aktif.'));
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        if (!isset($_FILES['draft_proposal']) || $_FILES['draft_proposal']['error'] === UPLOAD_ERR_NO_FILE) {
            Auth::flash('error', 'Silakan pilih file draft proposal (PDF) terlebih dahulu.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $file = $_FILES['draft_proposal'];
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            Auth::flash('error', 'Gagal mengunggah draft proposal (kode error: ' . (int) $file['error'] . ').');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $ext  = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $mime = $this->detectMimeType((string) $file['tmp_name']);

        if ($ext !== 'pdf' || $mime !== 'application/pdf') {
            Auth::flash('error', 'Format draft proposal tidak valid. Hanya file PDF yang diperbolehkan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        if ((int) $file['size'] > self::MAX_DRAFT_BYTES) {
            Auth::flash('error', 'Ukuran file draft proposal maksimal 10MB.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $members = $this->model->getGroupMembersWithVerification(
            $mahasiswaId,
            null,
            (string) $tugasAkhir['tahun_akademik_id']
        );
        $currentMember = $members[0] ?? null;

        if ($currentMember === null || empty($currentMember['tugas_akhir_id'])) {
            Auth::flash('error', 'Data tugas akhir Anda tidak ditemukan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        if (!empty($currentMember['sudah_daftar'])) {
            Auth::flash('error', 'Draft proposal tidak dapat diperbarui karena Anda sudah terdaftar seminar proposal.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $approvalStatus = (string) ($currentMember['status_persetujuan_dosen'] ?? 'belum_diajukan');
        if ($approvalStatus === 'menunggu') {
            Auth::flash('error', 'Draft proposal tidak dapat diganti karena pengajuan Anda sedang menunggu persetujuan dosen pembimbing.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $s3Key = 'mahasiswa/draft-proposal/' . (string) $tugasAkhir['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';

        try {
            S3::uploadFile($s3Key, (string) $file['tmp_name'], $mime);
        } catch (Throwable $e) {
            error_log('PendaftaranSempro::uploadDraft S3 upload error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal mengunggah draft proposal ke penyimpanan cloud. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            $oldKeys = $this->model->uploadDraftProposal($mahasiswaId, $userId, $s3Key);
        } catch (DomainException $e) {
            if (is_string($s3Key) && trim($s3Key) !== '' && preg_match('#^https?://#i', trim($s3Key)) !== 1) {
                try {
                    S3::delete(trim($s3Key));
                } catch (Throwable $cleanupErr) {
                    error_log('PendaftaranSempro::uploadDraft rollback S3 error: ' . $cleanupErr->getMessage());
                }
            }

            Auth::flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        } catch (Throwable $e) {
            error_log('PendaftaranSempro::uploadDraft DB error: ' . $e->getMessage());
            if (is_string($s3Key) && trim($s3Key) !== '' && preg_match('#^https?://#i', trim($s3Key)) !== 1) {
                try {
                    S3::delete(trim($s3Key));
                } catch (Throwable $cleanupErr) {
                    error_log('PendaftaranSempro::uploadDraft rollback S3 error: ' . $cleanupErr->getMessage());
                }
            }

            Auth::flash('error', 'Gagal menyimpan data draft proposal. Silakan coba kembali.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        foreach ($oldKeys as $oldKey) {
            $oldKey = trim((string) $oldKey);
            if ($oldKey === '' || preg_match('#^https?://#i', $oldKey)) {
                continue;
            }
            try {
                S3::delete($oldKey);
            } catch (Throwable $e) {
                error_log('PendaftaranSempro::uploadDraft old S3 cleanup warning: ' . $e->getMessage());
            }
        }

        if ($approvalStatus === 'disetujui') {
            Auth::flash('success', 'Draft proposal berhasil diperbarui. Silakan kirim ulang pengajuan persetujuan seminar proposal ke dosen pembimbing.');
        } else {
            Auth::flash('success', 'Draft proposal berhasil diunggah dan diperbarui.');
        }
        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Mengirim notice "Pengajuan Mau Seminar Proposal" ke dosen pembimbing
     * (mengubah tugas_akhir.status menjadi pengajuan_seminar).
     */
    public function ajukan(): void
    {
        $user        = Auth::user();
        $userId      = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        if ($tugasAkhir === null) {
            Auth::flash('error', 'Data tugas akhir aktif belum ditemukan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $windowStatus = $this->checkRegistrationWindow($tugasAkhir);
        if (!$windowStatus['is_open']) {
            Auth::flash('error', (string) ($windowStatus['message'] ?? 'Periode pendaftaran seminar proposal belum aktif.'));
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        if (empty($tugasAkhir['dosen_pembimbing_id'])) {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan untuk tugas akhir ini.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $members = $this->model->getGroupMembersWithVerification(
            $mahasiswaId,
            null,
            (string) $tugasAkhir['tahun_akademik_id']
        );
        $currentMember = $members[0] ?? null;

        if ($currentMember === null || empty($currentMember['tugas_akhir_id'])) {
            Auth::flash('error', 'Data tugas akhir Anda tidak ditemukan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        if (!empty($currentMember['sudah_daftar'])) {
            Auth::flash('error', 'Anda sudah terdaftar untuk seminar proposal.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $approvalStatus = (string) ($currentMember['status_persetujuan_dosen'] ?? 'belum_diajukan');
        if ($approvalStatus === 'menunggu') {
            Auth::flash('error', 'Pengajuan Anda sedang menunggu persetujuan dosen pembimbing.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }
        if ($approvalStatus === 'disetujui') {
            Auth::flash('error', 'Pengajuan Anda sudah disetujui oleh dosen pembimbing.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $blockedReasons = [];
        if (empty($currentMember['bimbingan_cukup'])) {
            $blockedReasons[] = 'bimbingan ' . $currentMember['jumlah_bimbingan'] . '/' . $currentMember['min_bimbingan'];
        }
        if (empty($currentMember['draft_tersedia'])) {
            $blockedReasons[] = 'draft proposal belum diunggah';
        } elseif (empty($currentMember['draft_terbaru'])) {
            $blockedReasons[] = 'belum unggah draft proposal terbaru setelah perbaikan';
        }

        if (!empty($blockedReasons)) {
            Auth::flash('error', 'Pengajuan ke dosen pembimbing belum dapat dikirim. Syarat belum terpenuhi: ' . implode(', ', $blockedReasons) . '.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $eligibleTaIds = [(string) $currentMember['tugas_akhir_id']];

        try {
            if (!$this->model->ajukanSeminar($eligibleTaIds, $userId)) {
                Auth::flash('error', 'Pengajuan ke dosen pembimbing belum dapat diproses karena status pengajuan berubah atau syarat belum terpenuhi.');
            } else {
                Auth::flash('success', 'Notice "Pengajuan Mau Seminar Proposal" berhasil dikirim ke dosen pembimbing.');
            }
        } catch (DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PendaftaranSempro::ajukan error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal mengirim pengajuan ke dosen pembimbing. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Memfinalisasi pendaftaran seminar proposal untuk mahasiswa (atau anggota kelompok) yang dipilih & terverifikasi.
     */
    public function daftar(): void
    {
        $user        = Auth::user();
        $userId      = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        if ($tugasAkhir === null) {
            Auth::flash('error', 'Data tugas akhir aktif belum ditemukan.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $windowStatus = $this->checkRegistrationWindow($tugasAkhir);
        if (!$windowStatus['is_open']) {
            Auth::flash('error', (string) ($windowStatus['message'] ?? 'Periode pendaftaran seminar proposal belum aktif.'));
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $selectedRaw = $_POST['anggota_kelompok'] ?? [];
        if (!is_array($selectedRaw)) {
            $selectedRaw = [$selectedRaw];
        }

        $selectedIds = array_values(array_unique(array_filter(
            array_map(static fn($id): string => trim((string) $id), $selectedRaw),
            static fn(string $id): bool => $id !== ''
        )));

        if (empty($selectedIds)) {
            Auth::flash('error', 'Pilih minimal satu mahasiswa yang telah terverifikasi untuk didaftarkan seminar proposal.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $kelompokId = !empty($tugasAkhir['kelompok_id']) ? (string) $tugasAkhir['kelompok_id'] : null;
        $members    = $this->model->getGroupMembersWithVerification(
            $mahasiswaId,
            $kelompokId,
            (string) $tugasAkhir['tahun_akademik_id']
        );

        $membersById = [];
        foreach ($members as $member) {
            $membersById[(string) $member['mahasiswa_id']] = $member;
        }

        $taIdsToRegister = [];
        $registeredNames = [];
        $invalidReasons  = [];

        foreach ($selectedIds as $selectedId) {
            if (!isset($membersById[$selectedId])) {
                $invalidReasons[] = 'Mahasiswa yang dipilih tidak termasuk dalam kelompok tugas akhir Anda.';
                continue;
            }

            $member = $membersById[$selectedId];
            if (empty($member['siap_daftar'])) {
                $reason = !empty($member['alasan_belum_siap'])
                    ? (string) $member['alasan_belum_siap']
                    : 'komponen verifikasi belum lengkap';
                $invalidReasons[] = $member['nama'] . ' (' . $reason . ')';
                continue;
            }

            $taIdsToRegister[] = (string) $member['tugas_akhir_id'];
            $registeredNames[] = (string) $member['nama'];
        }

        if (!empty($invalidReasons)) {
            Auth::flash('error', 'Pendaftaran tidak dapat diproses: ' . implode('; ', $invalidReasons) . '.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            $this->model->daftarSeminar($taIdsToRegister, $userId);
            Auth::flash(
                'success',
                'Pendaftaran seminar proposal berhasil dikirim untuk: ' . implode(', ', $registeredNames) . '.'
            );
        } catch (DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('PendaftaranSempro::daftar error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memproses pendaftaran seminar proposal. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Mendeteksi MIME type file berdasarkan isi file secara aman (fail-closed tanpa fallback ekstensi).
     *
     * @param string $filePath Path file fisik (tmp_name)
     * @return string
     */
    private function detectMimeType(string $filePath): string
    {
        if ($filePath === '' || !is_file($filePath) || !is_readable($filePath)) {
            return 'application/octet-stream';
        }

        // 1. Coba mime_content_type jika fungsi tersedia (ext-fileinfo aktif)
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($filePath);
            if (!empty($mime)) {
                return (string) $mime;
            }
        }

        // 2. Coba finfo jika class tersedia
        if (class_exists('finfo')) {
            $finfo = @new finfo(FILEINFO_MIME_TYPE);
            $mime = @$finfo->file($filePath);
            if (!empty($mime)) {
                return (string) $mime;
            }
        }

        // 3. Coba getimagesize jika file adalah gambar
        $imgInfo = @getimagesize($filePath);
        if (!empty($imgInfo['mime'])) {
            return (string) $imgInfo['mime'];
        }

        // 4. Inspeksi magic bytes header file
        $handle = @fopen($filePath, 'rb');
        if ($handle) {
            $bytes = fread($handle, 16);
            fclose($handle);

            if ($bytes !== false) {
                if (str_starts_with($bytes, '%PDF')) {
                    return 'application/pdf';
                }
                if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
                    return 'image/jpeg';
                }
                if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
                    return 'image/png';
                }
                if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
                    return 'image/webp';
                }
            }
        }

        // 5. Fail-closed: jangan pernah fallback ke ekstensi nama file jika isi file tidak dikenali
        return 'application/octet-stream';
    }
}

<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../core/S3.php';
require_once __DIR__ . '/../../models/MahasiswaPendaftaranSkripsiModel.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class PendaftaranSkripsi
{
    private MahasiswaPendaftaranSkripsiModel $model;
    private Loader $load;
    private string $baseRoute = '/mahasiswa/skripsi/pendaftaran';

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

        $this->model = new MahasiswaPendaftaranSkripsiModel();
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
     * Periksa apakah periode pendaftaran sidang skripsi sedang dibuka.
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
        $openSkripsi  = $tugasAkhir['open_skripsi'] ?? null;
        $closeSkripsi = $tugasAkhir['close_skripsi'] ?? null;

        if (empty($openSkripsi) || empty($closeSkripsi)) {
            return [
                'is_open' => false,
                'message' => 'Periode pendaftaran sidang skripsi belum dibuka.',
            ];
        }

        $openTs  = strtotime((string) $openSkripsi);
        $closeTs = strtotime((string) $closeSkripsi);
        if ($openTs === false || $closeTs === false) {
            return [
                'is_open' => false,
                'message' => 'Periode pendaftaran sidang skripsi belum dibuka.',
            ];
        }

        if ($now < $openTs) {
            return [
                'is_open' => false,
                'message' => 'Periode pendaftaran sidang skripsi baru dibuka pada ' . date('d M Y H:i', $openTs) . ' WIB.',
            ];
        }

        if ($now > $closeTs) {
            return [
                'is_open' => false,
                'message' => 'Periode pendaftaran sidang skripsi telah ditutup pada ' . date('d M Y H:i', $closeTs) . ' WIB.',
            ];
        }

        return [
            'is_open' => true,
            'message' => null,
        ];
    }

    /**
     * Memastikan mahasiswa sudah membuka tahap Skripsi (tidak terkunci di Sempro/Revisi Sempro).
     */
    private function assertSkripsiUnlocked(?array $tugasAkhir, bool $renderGate = false): bool
    {
        $unlockedStages = ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus'];
        $statusTa = (string) ($tugasAkhir['status'] ?? '');
        if ($tugasAkhir !== null && in_array($statusTa, $unlockedStages, true)) {
            return true;
        }

        if ($renderGate) {
            $this->load->view('views/mahasiswa/skripsi-gate.php', [
                'page'          => 'skripsi',
                'title'         => 'Pendaftaran Sidang Skripsi Terkunci - SPIRIT Academic',
                'gateTitle'     => 'Pendaftaran Sidang Skripsi Belum Tersedia',
                'currentStatus' => $statusTa,
                'judul'         => (string) ($tugasAkhir['judul'] ?? ''),
            ]);
            return false;
        }

        Auth::flash('error', 'Pendaftaran Sidang Skripsi belum tersedia pada tahap tugas akhir Anda saat ini.');
        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Menampilkan halaman pendaftaran sidang skripsi mahasiswa.
     */
    public function index(): void
    {
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        if (!$this->assertSkripsiUnlocked($tugasAkhir, true)) {
            return;
        }

        $members       = [];
        $currentMember = null;
        $jadwalSkripsi = null;

        if ($tugasAkhir !== null) {
            $kelompokId = !empty($tugasAkhir['kelompok_id']) ? (string) $tugasAkhir['kelompok_id'] : null;
            $tahunAkademikId = (string) ($tugasAkhir['tahun_akademik_id'] ?? '');

            $members = $this->model->getGroupMembersWithVerification(
                $mahasiswaId,
                $kelompokId,
                $tahunAkademikId
            );

            foreach ($members as $member) {
                if ((string) $member['mahasiswa_id'] === $mahasiswaId) {
                    $currentMember = $member;
                    break;
                }
            }

            $jadwalSkripsi = $this->model->getJadwalSkripsiByMahasiswa($mahasiswaId);
        }

        $windowStatus = $this->checkRegistrationWindow($tugasAkhir);

        $this->load->view('views/mahasiswa/pendaftaran-skripsi/index.php', [
            'currentUser'   => Auth::user(),
            'mahasiswaId'   => $mahasiswaId,
            'tugasAkhir'    => $tugasAkhir,
            'members'       => $members,
            'currentMember' => $currentMember,
            'jadwalSkripsi' => $jadwalSkripsi,
            'windowStatus'  => $windowStatus,
            'baseRoute'     => $this->baseRoute,
            'success'       => Auth::pullFlash('success'),
            'error'         => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Mengirim notice "Pengajuan Mau Sidang Skripsi" ke dosen pembimbing.
     */
    public function ajukan(): void
    {
        $user        = Auth::user();
        $userId      = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        $this->assertSkripsiUnlocked($tugasAkhir, false);

        $windowStatus = $this->checkRegistrationWindow($tugasAkhir);
        if (!$windowStatus['is_open']) {
            Auth::flash('error', (string) ($windowStatus['message'] ?? 'Periode pendaftaran sidang skripsi belum dibuka.'));
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        if (empty($tugasAkhir['dosen_pembimbing_id'])) {
            Auth::flash('error', 'Dosen pembimbing belum ditetapkan untuk tugas akhir Anda.');
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        $kelompokId = !empty($tugasAkhir['kelompok_id']) ? (string) $tugasAkhir['kelompok_id'] : null;
        $tahunAkademikId = (string) ($tugasAkhir['tahun_akademik_id'] ?? '');

        $members = $this->model->getGroupMembersWithVerification(
            $mahasiswaId,
            $kelompokId,
            $tahunAkademikId
        );

        $eligibleTaIds   = [];
        $blockedMessages = [];

        foreach ($members as $member) {
            if (!empty($member['sudah_daftar'])) {
                continue;
            }

            if (($member['status_ta'] ?? '') !== 'bimbingan_skripsi') {
                $blockedMessages[] = $member['nama'] . ' (belum pada tahap bimbingan skripsi)';
                continue;
            }

            $approvalStatus = (string) ($member['status_persetujuan_dosen'] ?? 'belum_diajukan');
            if (in_array($approvalStatus, ['menunggu', 'disetujui'], true)) {
                continue;
            }

            if (empty($member['bimbingan_cukup'])) {
                $blockedMessages[] = $member['nama'] . ' (bimbingan ' . $member['jumlah_bimbingan'] . '/' . $member['min_bimbingan'] . ')';
                continue;
            }

            if (empty($member['sertifikat_cukup'])) {
                $blockedMessages[] = $member['nama'] . ' (belum unggah minimal 1 sertifikat)';
                continue;
            }

            if (empty($member['sertifikat_valid'])) {
                $certSummary = $member['sertifikat_summary'] ?? [];
                $blockedMessages[] = !empty($certSummary['pending_count'])
                    ? $member['nama'] . ' (sertifikat masih menunggu validasi admin)'
                    : $member['nama'] . ' (sertifikat ditolak oleh admin, perbarui di profil)';
                continue;
            }

            $eligibleTaIds[] = (string) $member['tugas_akhir_id'];
        }

        if (empty($eligibleTaIds)) {
            $detail = !empty($blockedMessages)
                ? ' Syarat belum terpenuhi: ' . implode(', ', $blockedMessages) . '.'
                : ' Semua anggota yang memenuhi syarat sudah mengajukan atau telah terdaftar.';
            Auth::flash('error', 'Pengajuan ke dosen pembimbing belum dapat dikirim.' . $detail);
            header('Location: ' . BASE_URL . $this->baseRoute);
            exit;
        }

        try {
            if (!$this->model->ajukanSidang($eligibleTaIds, $userId)) {
                Auth::flash('error', 'Pengajuan ke dosen pembimbing belum dapat diproses karena tahap atau syarat belum terpenuhi.');
            } else {
                Auth::flash('success', 'Notice "Pengajuan Mau Sidang Skripsi" berhasil dikirim ke dosen pembimbing.');
            }
        } catch (\Throwable $e) {
            error_log('PendaftaranSkripsi::ajukan error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal mengirim pengajuan ke dosen pembimbing. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }

    /**
     * Memfinalisasi pendaftaran sidang skripsi untuk mahasiswa yang dipilih & terverifikasi.
     */
    public function daftar(): void
    {
        $user        = Auth::user();
        $userId      = (string) ($user['id'] ?? '');
        $mahasiswaId = $this->getMahasiswaId();
        $tugasAkhir  = $this->model->getTugasAkhirByMahasiswa($mahasiswaId);

        $this->assertSkripsiUnlocked($tugasAkhir, false);

        $windowStatus = $this->checkRegistrationWindow($tugasAkhir);
        if (!$windowStatus['is_open']) {
            Auth::flash('error', (string) ($windowStatus['message'] ?? 'Periode pendaftaran sidang skripsi belum dibuka.'));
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

        // Jika form tidak mengirim anggota_kelompok (mode perorangan), gunakan mahasiswa login
        if (empty($selectedIds)) {
            $selectedIds = [$mahasiswaId];
        }

        $kelompokId = !empty($tugasAkhir['kelompok_id']) ? (string) $tugasAkhir['kelompok_id'] : null;
        $tahunAkademikId = (string) ($tugasAkhir['tahun_akademik_id'] ?? '');

        $members = $this->model->getGroupMembersWithVerification(
            $mahasiswaId,
            $kelompokId,
            $tahunAkademikId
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
                $invalidReasons[] = 'Mahasiswa yang dipilih tidak termasuk dalam kelompok atau data tugas akhir Anda.';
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
            if (!$this->model->daftarSidang($taIdsToRegister, $userId)) {
                Auth::flash('error', 'Pendaftaran sidang skripsi gagal diproses.');
            } else {
                Auth::flash(
                    'success',
                    'Pendaftaran sidang skripsi berhasil dikirim untuk: ' . implode(', ', $registeredNames) . '. Menunggu penetapan jadwal dari admin.'
                );
            }
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('PendaftaranSkripsi::daftar error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal memproses pendaftaran sidang skripsi. Silakan coba kembali.');
        }

        header('Location: ' . BASE_URL . $this->baseRoute);
        exit;
    }
}

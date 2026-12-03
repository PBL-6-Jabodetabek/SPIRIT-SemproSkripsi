<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/MahasiswaPengajuanJudulModel.php';

class PengajuanJudul
{
    private MahasiswaPengajuanJudulModel $model;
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
        $this->model = new MahasiswaPengajuanJudulModel();
        $this->load = new Loader();
    }

    public function index(): void
    {
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        if ($mahasiswaId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            return;
        }

        $year = $this->model->getCurrentAcademicYear();
        $submission = $this->model->getSubmissionForMahasiswa($mahasiswaId);
        $groupContext = $submission === null ? $this->model->getGroupContext($mahasiswaId) : null;
        $old = json_decode((string) Auth::pullFlash('old'), true) ?: [];
        if (!isset($old['topik_dosen_id']) && $groupContext === null && isset($_GET['topik_dosen_id'])) {
            $requestedTopicId = trim((string) $_GET['topik_dosen_id']);
            if ($year !== null && $this->model->getTopicDetail($requestedTopicId, $year['id']) !== null) $old['topik_dosen_id'] = $requestedTopicId;
        }
        $this->load->view('views/mahasiswa/pengajuan-judul/index.php', [
            'mahasiswaId' => $mahasiswaId,
            'hasSubmitted' => $submission !== null,
            'submission' => $submission,
            'academicYear' => $year,
            'topics' => $year ? $this->model->getTopics($year['id']) : [],
            'dosenOptions' => $this->model->getDosen(
                $year['id'] ?? null,
                (int) ($year['kuota_bimbingan_dosen'] ?? 0)
            ),
            'mahasiswaOptions' => $this->model->getMahasiswaOptions($mahasiswaId),
            'groupMembers' => $this->model->getGroupMembers($mahasiswaId),
            'groupContext' => $groupContext,
            'errors' => json_decode((string) Auth::pullFlash('errors'), true) ?: [],
            'error' => Auth::pullFlash('error'),
            'success' => Auth::pullFlash('success'),
            'old' => $old,
            'currentUser' => $user,
        ]);
    }

    public function store(): void
    {
        $this->storeSubmission('/mahasiswa/pengajuan-judul', 'judul');
    }

    private function storeSubmission(string $redirectPath, string $submissionLabel): void
    {
        $redirectUrl = BASE_URL . $redirectPath;
        $user = Auth::user();
        $mahasiswaId = $this->model->mahasiswaIdForUser((string) ($user['id'] ?? ''));
        $year = $this->model->getCurrentAcademicYear();
        $groupContext = $mahasiswaId === null ? null : $this->model->getGroupContext($mahasiswaId);
        if ($mahasiswaId === null || ($year === null && $groupContext === null)) {
            Auth::flash('error', $year === null ? 'Tahun akademik aktif belum tersedia.' : 'Profil mahasiswa tidak ditemukan.');
            header('Location: ' . $redirectUrl);
            exit;
        }
        if ($this->model->hasSubmitted($mahasiswaId)) {
            Auth::flash('error', 'Tugas akhir Anda sudah terdaftar. Pengajuan hanya dapat dikirim satu kali.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $references = $_POST['sumber_referensi'] ?? [];
        $advisorIds = $_POST['pembimbing_ids'] ?? [];
        $memberIds = $_POST['anggota_ids'] ?? [];
        $referencesAreValid = is_array($references);
        if ($referencesAreValid) {
            foreach ($references as $reference) {
                if (!is_scalar($reference)) { $referencesAreValid = false; break; }
            }
        }
        $advisorsAreValid = is_array($advisorIds);
        if ($advisorsAreValid) {
            foreach ($advisorIds as $advisorId) {
                if (!is_scalar($advisorId)) { $advisorsAreValid = false; break; }
            }
        }
        $membersAreValid = is_array($memberIds);
        if ($membersAreValid) foreach ($memberIds as $memberId) if (!is_scalar($memberId)) { $membersAreValid = false; break; }
        $data = [
            'mahasiswa_id' => $mahasiswaId,
            'user_id' => (string) ($user['id'] ?? ''),
            'member_ids' => $membersAreValid ? array_values(array_filter(array_map(static fn($id) => trim((string) $id), $memberIds))) : [],
            'members_valid' => $membersAreValid,
            'member_options' => array_column($this->model->getMahasiswaOptions($mahasiswaId), 'id'),
            'group_id' => $groupContext['kelompok_id'] ?? null,
            'tahun_akademik_id' => $groupContext['tahun_akademik_id'] ?? $year['id'],
            'judul' => trim((string) ($_POST['judul'] ?? '')),
            'sub_judul' => trim((string) ($_POST['sub_judul'] ?? '')),
            'abstrak' => trim((string) ($_POST['abstrak'] ?? '')),
            'topik_dosen_id' => trim((string) ($_POST['topik_dosen_id'] ?? '')),
            'sumber_referensi' => [],
            'pembimbing_ids' => $advisorsAreValid ? array_values(array_filter(array_map(static fn($id) => trim((string) $id), $advisorIds))) : [],
            'references_valid' => $referencesAreValid,
            'advisors_valid' => $advisorsAreValid,
        ];

        if ($groupContext !== null) {
            $data['judul'] = $groupContext['judul'];
            $data['topik_dosen_id'] = $groupContext['topik_dosen_id'] ?? '';
            $data['type'] = $groupContext['type'];
            $data['tahun_akademik_id'] = $groupContext['tahun_akademik_id'];
            $data['pembimbing_ids'] = array_column($groupContext['advisors'], 'dosen_id');
            $data['member_ids'] = [];
            $data['members_valid'] = true;
            $data['advisors_valid'] = true;
        }

        if ($groupContext === null && $data['topik_dosen_id'] !== '') {
            $topicOwner = $this->model->getTopicOwner($data['topik_dosen_id'], $data['tahun_akademik_id']);
            if ($topicOwner !== null) {
                $data['pembimbing_ids'] = array_values(array_unique(array_merge([$topicOwner], $data['pembimbing_ids'])));
            }
        }
        if ($groupContext === null) $data['type'] = $data['topik_dosen_id'] === '' ? 'topik_sendiri' : 'topik_dosen';
        $normalizedRefs = [];
        if ($referencesAreValid) {
            foreach ($references as $item) {
                $raw = trim((string) $item);
                if ($raw === '') {
                    continue;
                }
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $jenis = strtolower(trim((string) ($decoded['jenis'] ?? 'nasional')));
                    if (!in_array($jenis, ['nasional', 'internasional'], true)) {
                        $jenis = 'nasional';
                    }
                    $judulRef = trim((string) ($decoded['judul'] ?? ''));
                    $penulisRef = trim((string) ($decoded['penulis'] ?? ''));
                    $tahunRef = trim((string) ($decoded['tahun'] ?? ''));
                    $doiRef = trim((string) ($decoded['doi'] ?? ''));
                    if ($judulRef === '' && $penulisRef === '' && $tahunRef === '' && $doiRef === '') {
                        continue;
                    }
                    $normalizedRefs[] = [
                        'jenis'   => $jenis,
                        'judul'   => $judulRef,
                        'penulis' => $penulisRef,
                        'tahun'   => $tahunRef,
                        'doi'     => $doiRef,
                    ];
                } else {
                    $normalizedRefs[] = $raw;
                }
            }
        }
        $data['sumber_referensi'] = $normalizedRefs;

        $errors = $this->validate($data);
        if ($errors) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . $redirectUrl);
            exit;
        }

        $data['sumber_referensi'] = json_encode($data['sumber_referensi'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        unset($data['references_valid'], $data['advisors_valid'], $data['members_valid'], $data['member_options']);
        try {
            $id = $this->model->create($data);
            if ($id === null) {
                Auth::flash('error', 'Tugas akhir Anda sudah terdaftar. Pengajuan hanya dapat dikirim satu kali.');
                header('Location: ' . $redirectUrl);
                exit;
            }
            Auth::flash('success', 'Pengajuan ' . $submissionLabel . ' berhasil dikirim.');
            header('Location: ' . $redirectUrl);
        } catch (DomainException $e) {
            Auth::flash('error', $e->getMessage());
            header('Location: ' . $redirectUrl);
        } catch (Throwable $e) {
            error_log('MahasiswaPengajuanJudul::store gagal: ' . $e->getMessage());
            Auth::flash('error', 'Pengajuan ' . $submissionLabel . ' gagal disimpan. Silakan coba kembali.');
            header('Location: ' . $redirectUrl);
        }
        exit;
    }

    private function validate(array $data): array
    {
        $errors = [];
        if ($data['judul'] === '') $errors[] = 'Judul wajib diisi.';
        elseif (mb_strlen($data['judul']) > 255) $errors[] = 'Judul maksimal 255 karakter.';
        if (mb_strlen($data['sub_judul']) > 255) $errors[] = 'Subjudul maksimal 255 karakter.';
        if (!empty($data['group_id']) && $data['sub_judul'] === '') $errors[] = 'Subjudul wajib diisi untuk anggota kelompok.';
        if ($data['abstrak'] === '') $errors[] = 'Abstrak wajib diisi.';
        if (!$data['references_valid']) {
            $errors[] = 'Sumber referensi tidak valid.';
        } else {
            $nasionalCount = 0;
            $internasionalCount = 0;
            $seenTitles = [];
            $refIndex = 0;
            foreach ($data['sumber_referensi'] as $ref) {
                $refIndex++;
                if (is_array($ref)) {
                    $judulRef = trim((string) ($ref['judul'] ?? ''));
                    $penulisRef = trim((string) ($ref['penulis'] ?? ''));
                    $tahunRef = trim((string) ($ref['tahun'] ?? ''));
                    $doiRef = trim((string) ($ref['doi'] ?? ''));

                    if ($judulRef === '') {
                        $errors[] = "Judul referensi ke-{$refIndex} wajib diisi.";
                        break;
                    }
                    $normalizedTitle = mb_strtolower(preg_replace('/\s+/', ' ', $judulRef) ?? $judulRef);
                    if (isset($seenTitles[$normalizedTitle])) {
                        $errors[] = 'Judul antar sumber referensi yang Anda ajukan tidak boleh duplikat.';
                        break;
                    }
                    $seenTitles[$normalizedTitle] = true;

                    if ($penulisRef === '') {
                        $errors[] = "Penulis referensi ke-{$refIndex} wajib diisi.";
                        break;
                    }
                    if ($tahunRef === '' || preg_match('/^\d{4}$/', $tahunRef) !== 1) {
                        $errors[] = "Tahun terbit referensi ke-{$refIndex} wajib diisi dengan format 4 digit tahun.";
                        break;
                    }
                    if ($doiRef !== '') {
                        $isValidUrl = filter_var($doiRef, FILTER_VALIDATE_URL) !== false
                            && preg_match('#^https?://#i', $doiRef) === 1;
                        if (!$isValidUrl) {
                            $errors[] = "DOI / Link referensi ke-{$refIndex} tidak valid. Gunakan URL lengkap diawali http:// atau https:// (atau kosongkan jika tidak ada).";
                            break;
                        }
                    }

                    if (($ref['jenis'] ?? '') === 'internasional') {
                        $internasionalCount++;
                    } else {
                        $nasionalCount++;
                    }
                } elseif (is_string($ref) && trim($ref) !== '') {
                    $normalizedTitle = mb_strtolower(preg_replace('/\s+/', ' ', trim($ref)) ?? trim($ref));
                    if (isset($seenTitles[$normalizedTitle])) {
                        $errors[] = 'Judul antar sumber referensi yang Anda ajukan tidak boleh duplikat.';
                        break;
                    }
                    $seenTitles[$normalizedTitle] = true;
                    $nasionalCount++;
                }
            }
            if ($nasionalCount < 3) {
                $errors[] = 'Referensi Jurnal Nasional minimal 3.';
            }
            if ($internasionalCount < 2) {
                $errors[] = 'Referensi Jurnal Internasional minimal 2.';
            }
            if (($nasionalCount + $internasionalCount) < 5) {
                $errors[] = 'Total sumber referensi wajib minimal 5 (minimal 3 Nasional dan 2 Internasional).';
            }
        }
        if (!$data['advisors_valid']) $errors[] = 'Pilihan dosen pembimbing tidak valid.';
        if (!$data['members_valid']) $errors[] = 'Pilihan anggota kelompok tidak valid.';
        if (in_array($data['mahasiswa_id'], $data['member_ids'], true)) $errors[] = 'Anda tidak dapat memilih diri sendiri sebagai anggota kelompok.';
        if (count($data['member_ids']) !== count(array_unique($data['member_ids']))) $errors[] = 'Anggota kelompok tidak boleh dipilih lebih dari satu kali.';
        foreach ($data['member_ids'] as $memberId) if (!in_array($memberId, $data['member_options'], true)) { $errors[] = 'Anggota kelompok tidak tersedia atau sudah memiliki pengajuan.'; break; }
        if (empty($data['group_id'])) {
            $totalMembers = 1 + count($data['member_ids']);
            if ($data['topik_dosen_id'] !== '') {
                $topicQuota = $this->model->getTopicQuota($data['topik_dosen_id'], $data['tahun_akademik_id']);
                if ($topicQuota !== null) {
                    if ($totalMembers < $topicQuota['kuota_min']) {
                        $errors[] = 'Jumlah anggota kelompok untuk topik ini minimal ' . $topicQuota['kuota_min'] . ' mahasiswa.';
                    }
                    if ($totalMembers > $topicQuota['kuota_max']) {
                        $errors[] = 'Jumlah anggota kelompok melebihi kuota maksimum topik (' . $topicQuota['kuota_max'] . ' mahasiswa).';
                    }
                }
            } else {
                if ($totalMembers > MahasiswaPengajuanJudulModel::MAX_GROUP_MEMBERS) {
                    $errors[] = 'Jumlah anggota kelompok untuk topik sendiri maksimal ' . MahasiswaPengajuanJudulModel::MAX_GROUP_MEMBERS . ' mahasiswa.';
                }
            }
        }
        if (count($data['pembimbing_ids']) !== 3) $errors[] = 'Pilih tepat tiga dosen pembimbing.';
        if (count($data['pembimbing_ids']) !== count(array_unique($data['pembimbing_ids']))) $errors[] = 'Dosen pembimbing tidak boleh dipilih lebih dari satu kali.';
        foreach ($data['pembimbing_ids'] as $advisorId) {
            if (!$this->model->dosenExists($advisorId)) {
                $errors[] = 'Pilihan dosen pembimbing tidak valid.';
                break;
            }
            if (empty($data['group_id']) && $this->model->isDosenQuotaFull($advisorId, (string) $data['tahun_akademik_id'])) {
                $errors[] = 'Salah satu dosen pembimbing yang dipilih sudah memenuhi kuota bimbingan pada tahun akademik ini.';
                break;
            }
        }
        if ($data['topik_dosen_id'] !== '' && $this->model->getTopicOwner($data['topik_dosen_id'], $data['tahun_akademik_id']) === null) {
            $errors[] = 'Topik dosen yang dipilih tidak tersedia pada tahun akademik aktif.';
        }
        return $errors;
    }
}

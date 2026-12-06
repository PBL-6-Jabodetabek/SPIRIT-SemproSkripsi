<?php

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Loader.php';
require_once __DIR__ . '/../../models/DosenRevisiSkripsiModel.php';

class RevisiSkripsi
{
    private DosenRevisiSkripsiModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('dosen')) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $this->model = new DosenRevisiSkripsiModel();
        $this->load  = new Loader();
    }

    /**
     * Daftar pengajuan revisi skripsi mahasiswa untuk Dosen Ketua Penguji.
     */
    public function index(): void
    {
        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];

        $revisiList = $this->model->getDaftarRevisi($dosenId, $filters);

        $this->load->view('views/dosen/revisi-skripsi/index.php', [
            'currentUser' => $user,
            'revisiList'  => $revisiList,
            'filters'     => $filters,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Detail pengajuan revisi skripsi untuk review mendalam oleh Dosen Ketua Penguji.
     */
    public function detail(string $id): void
    {
        $user = Auth::user();
        $dosenId = $this->model->dosenIdForUser((string) ($user['id'] ?? ''));

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        $revisi = $this->model->getDetail($id, $dosenId);
        if (!$revisi) {
            Auth::flash('error', 'Data pengajuan revisi skripsi tidak ditemukan.');
            header('Location: ' . BASE_URL . '/dosen/skripsi/revisi');
            exit;
        }

        $this->load->view('views/dosen/revisi-skripsi/detail.php', [
            'currentUser' => $user,
            'revisi'      => $revisi,
            'success'     => Auth::pullFlash('success'),
            'error'       => Auth::pullFlash('error'),
        ]);
    }

    /**
     * Dosen Ketua Penguji menerima hasil revisi skripsi mahasiswa (Mahasiswa resmi lulus).
     */
    public function terima(string $id): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $dosenId = $this->model->dosenIdForUser($userId);

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        try {
            $res = $this->model->terimaRevisi($id, $dosenId, $userId);
            if (!empty($res['graduated'])) {
                Auth::flash('success', 'Revisi skripsi berhasil disetujui oleh Dosen Pembimbing sebagai penutup revisi. Mahasiswa resmi dinyatakan LULUS.');
            } else {
                $peran = (string) ($res['peran_label'] ?? 'Penguji');
                Auth::flash('success', "Persetujuan revisi ({$peran}) berhasil disimpan. Menunggu penguji lainnya dan persetujuan akhir Dosen Pembimbing.");
            }
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('DosenRevisiSkripsi::terima DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menyetujui revisi skripsi karena gangguan database.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('DosenRevisiSkripsi::terima error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menyetujui revisi skripsi.');
        }

        header('Location: ' . BASE_URL . '/dosen/skripsi/revisi');
        exit;
    }

    /**
     * Dosen Ketua Penguji menolak hasil revisi skripsi mahasiswa.
     */
    public function tolak(string $id): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $dosenId = $this->model->dosenIdForUser($userId);

        if ($dosenId === null) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }

        try {
            $this->model->tolakRevisi($id, $dosenId, $userId);
            Auth::flash('success', 'Hasil revisi skripsi ditolak. Mahasiswa harus mengirim ulang catatan revisi agar status pengajuan kembali Menunggu.');
        } catch (InvalidArgumentException | DomainException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('DosenRevisiSkripsi::tolak DB error: ' . $e->getMessage());
            Auth::flash('error', 'Gagal menolak revisi skripsi karena gangguan database.');
        } catch (RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            error_log('DosenRevisiSkripsi::tolak error: ' . $e->getMessage());
            Auth::flash('error', 'Terjadi kesalahan sistem saat menolak revisi skripsi.');
        }

        header('Location: ' . BASE_URL . '/dosen/skripsi/revisi');
        exit;
    }
}

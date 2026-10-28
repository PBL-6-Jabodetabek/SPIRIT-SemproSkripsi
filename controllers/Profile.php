<?php

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Loader.php';
require_once __DIR__ . '/../models/ProfileModel.php';

class Profile
{
    private ProfileModel $model;
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();

        if (!Auth::check()) {
            Auth::flash('login_error', 'Silakan login terlebih dahulu.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $this->model = new ProfileModel();
        $this->load  = new Loader();
    }

    /**
     * Halaman Profil Pengguna (GET /profile)
     */
    public function index(): void
    {
        $currentUser = Auth::user();
        $profile = $this->model->getProfile($currentUser['id']);

        if ($profile === null) {
            http_response_code(404);
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>404 Not Found</title></head><body><h1>404 - Profil Tidak Ditemukan</h1><p><a href="' . BASE_URL . '/dashboard">Kembali ke Dashboard</a></p></body></html>';
            return;
        }

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/profile/index.php', [
            'profile' => $profile,
            'success' => Auth::pullFlash('success'),
            'error'   => Auth::pullFlash('error'),
            'errors'  => $errors,
            'old'     => $old,
        ]);
    }

    /**
     * Halaman Edit Profil (GET /profile/edit)
     */
    public function edit(?string $id = null): void
    {
        $currentUser = Auth::user();
        $profile = $this->model->getProfile($currentUser['id']);

        if ($profile === null) {
            http_response_code(404);
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>404 Not Found</title></head><body><h1>404 - Profil Tidak Ditemukan</h1><p><a href="' . BASE_URL . '/dashboard">Kembali ke Dashboard</a></p></body></html>';
            return;
        }

        $errorsJson = Auth::pullFlash('errors');
        $errors = $errorsJson ? json_decode($errorsJson, true) : [];

        $oldJson = Auth::pullFlash('old');
        $old = $oldJson ? json_decode($oldJson, true) : [];

        $this->load->view('views/profile/edit.php', [
            'profile' => $profile,
            'success' => Auth::pullFlash('success'),
            'error'   => Auth::pullFlash('error'),
            'errors'  => $errors,
            'old'     => $old,
        ]);
    }

    /**
     * Proses Update Profil (POST /profile/update)
     */
    public function update(?string $id = null): void
    {
        $currentUser = Auth::user();
        $userId = $currentUser['id'];

        $profile = $this->model->getProfile($userId);
        if ($profile === null) {
            http_response_code(404);
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>404 Not Found</title></head><body><h1>404 - Profil Tidak Ditemukan</h1><p><a href="' . BASE_URL . '/dashboard">Kembali ke Dashboard</a></p></body></html>';
            return;
        }

        $fromPage = (string)($_POST['from_page'] ?? 'profile');
        $redirectBack = $fromPage === 'edit' ? BASE_URL . '/profile/edit' : BASE_URL . '/profile';

        $email                = trim((string)($_POST['email'] ?? ''));
        $password             = (string)($_POST['password'] ?? '');
        $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');
        $namaLengkap          = trim((string)($_POST['nama_lengkap'] ?? ''));

        $errors = [];

        // Validasi Email
        if ($email === '') {
            $errors[] = 'Email wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } elseif ($this->model->isEmailExists($email, $userId)) {
            $errors[] = 'Email sudah digunakan oleh akun lain.';
        }

        // Validasi Password Baru
        if ($password !== '') {
            if (strlen($password) < 6) {
                $errors[] = 'Password baru minimal terdiri dari 6 karakter.';
            }
            if ($passwordConfirmation !== '' && $password !== $passwordConfirmation) {
                $errors[] = 'Konfirmasi password baru tidak cocok.';
            }
        }

        // Validasi Nama Lengkap
        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        } elseif (strlen($namaLengkap) > 150) {
            $errors[] = 'Nama lengkap maksimal 150 karakter.';
        }

        $role = strtolower((string)$profile['role']);

        $updateData = [
            'email'        => $email,
            'password'     => $password,
            'nama_lengkap' => $namaLengkap,
        ];

        // Validasi khusus Role Dosen
        if ($role === 'dosen') {
            $nip           = trim((string)($_POST['nip'] ?? ''));
            $nidn          = trim((string)($_POST['nidn'] ?? ''));
            $gelarDepan    = trim((string)($_POST['gelar_depan'] ?? ''));
            $gelarBelakang = trim((string)($_POST['gelar_belakang'] ?? ''));

            if ($nip === '') {
                $errors[] = 'NIP wajib diisi.';
            } elseif (strlen($nip) > 20) {
                $errors[] = 'NIP maksimal 20 karakter.';
            } elseif ($this->model->isNipExists($nip, $profile['dosen_id'] ?? null)) {
                $errors[] = 'NIP sudah digunakan oleh dosen lain.';
            }

            if ($nidn === '') {
                $errors[] = 'NIDN wajib diisi.';
            } elseif (strlen($nidn) > 20) {
                $errors[] = 'NIDN maksimal 20 karakter.';
            } elseif ($this->model->isNidnExists($nidn, $profile['dosen_id'] ?? null)) {
                $errors[] = 'NIDN sudah digunakan oleh dosen lain.';
            }

            if (strlen($gelarDepan) > 50) {
                $errors[] = 'Gelar depan maksimal 50 karakter.';
            }

            if (strlen($gelarBelakang) > 50) {
                $errors[] = 'Gelar belakang maksimal 50 karakter.';
            }

            $updateData['nip']            = $nip;
            $updateData['nidn']           = $nidn;
            $updateData['gelar_depan']    = $gelarDepan;
            $updateData['gelar_belakang'] = $gelarBelakang;
        }

        // Validasi khusus Role Mahasiswa
        if ($role === 'mahasiswa') {
            $nim        = trim((string)($_POST['nim'] ?? ''));
            $kelas      = trim((string)($_POST['kelas'] ?? ''));
            $angkatan   = trim((string)($_POST['angkatan'] ?? ''));
            $namaOrtu   = trim((string)($_POST['nama_ortu'] ?? ''));
            $noTelpOrtu = trim((string)($_POST['no_telp_ortu'] ?? ''));

            if ($nim === '') {
                $errors[] = 'NIM wajib diisi.';
            } elseif (strlen($nim) > 20) {
                $errors[] = 'NIM maksimal 20 karakter.';
            } elseif ($this->model->isNimExists($nim, $profile['mahasiswa_id'] ?? null)) {
                $errors[] = 'NIM sudah digunakan oleh mahasiswa lain.';
            }

            if ($kelas === '') {
                $errors[] = 'Kelas wajib diisi.';
            } elseif (strlen($kelas) > 20) {
                $errors[] = 'Kelas maksimal 20 karakter.';
            }

            if ($angkatan === '') {
                $errors[] = 'Angkatan wajib diisi.';
            } elseif (strlen($angkatan) > 20) {
                $errors[] = 'Angkatan maksimal 20 karakter.';
            }

            if ($namaOrtu === '') {
                $errors[] = 'Nama orang tua wajib diisi.';
            } elseif (strlen($namaOrtu) > 150) {
                $errors[] = 'Nama orang tua maksimal 150 karakter.';
            }

            if ($noTelpOrtu === '') {
                $errors[] = 'Nomor telepon orang tua wajib diisi.';
            } elseif (strlen($noTelpOrtu) > 20) {
                $errors[] = 'Nomor telepon orang tua maksimal 20 karakter.';
            }

            $updateData['nim']          = $nim;
            $updateData['kelas']        = $kelas;
            $updateData['angkatan']     = $angkatan;
            $updateData['nama_ortu']    = $namaOrtu;
            $updateData['no_telp_ortu'] = $noTelpOrtu;
        }

        if (!empty($errors)) {
            Auth::flash('errors', json_encode($errors));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . $redirectBack);
            exit;
        }

        try {
            $this->model->updateProfile($userId, $updateData);

            // Perbarui email pada session agar tetap sinkron
            $_SESSION['auth']['email'] = $email;

            Auth::flash('success', 'Profil berhasil diperbarui.');
            header('Location: ' . BASE_URL . '/profile');
            exit;
        } catch (Throwable $e) {
            Auth::flash('errors', json_encode(['Gagal memperbarui profil: ' . $e->getMessage()]));
            Auth::flash('old', json_encode($_POST));
            header('Location: ' . $redirectBack);
            exit;
        }
    }
}


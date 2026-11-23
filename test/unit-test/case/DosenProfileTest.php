<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';

/**
 * Kumpulan Test Case Backend: Kategori 4 — Dosen Profile View and Edit
 * Mengacu pada dokumen spesifikasi: test/unit-test/docs/TC_Dosen_Profile.md
 */
function getDosenProfileTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-PRF-001',
            'group'    => 'dosen-profile',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses halaman profil dosen tanpa login diarahkan ke /login',
            'target'   => 'Profile::__construct()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new Profile();
                });

                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertEquals('Silakan login terlebih dahulu.', Auth::pullFlash('login_error'));
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-002',
            'group'    => 'dosen-profile',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Melihat profil lengkap dosen aktif beserta informasi program studi',
            'target'   => 'ProfileModel::getProfile(), Profile::index(), Profile::edit()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('dosen');

                $model   = new ProfileModel();
                $profile = $model->getProfile($user['id']);

                BackendTestCase::assertTrue($profile !== null);
                BackendTestCase::assertEquals('dosen', $profile['role']);
                BackendTestCase::assertEquals('198501012010121001', $profile['nip']);
                BackendTestCase::assertEquals('0001018501', $profile['nidn']);
                BackendTestCase::assertEquals('Budi Santoso', $profile['nama_lengkap']);
                BackendTestCase::assertEquals('Dr.', $profile['gelar_depan']);
                BackendTestCase::assertEquals('S.Kom., M.T.', $profile['gelar_belakang']);
                BackendTestCase::assertEquals('Teknik Informatika', $profile['nama_prodi']);

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->index();
                });
                BackendTestCase::assertEquals(200, $res->statusCode);
                BackendTestCase::assertContainsString('Budi Santoso', $res->body);
                BackendTestCase::assertContainsString('198501012010121001', $res->body);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-003',
            'group'    => 'dosen-profile',
            'category' => 'Boundary',
            'priority' => 'P2',
            'title'    => 'Melihat profil dosen yang belum memiliki baris di tabel dosen (Fallback)',
            'target'   => 'ProfileModel::getProfile() [unlinked dosen fallback]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $unlinkedUid = '22222222-2222-4222-8222-222222222208';

                $model   = new ProfileModel();
                $profile = $model->getProfile($unlinkedUid);

                BackendTestCase::assertTrue($profile !== null);
                BackendTestCase::assertEquals(null, $profile['dosen_id']);
                BackendTestCase::assertEquals('Dosen', $profile['nama_lengkap']);
                BackendTestCase::assertEquals('', $profile['nip']);
                BackendTestCase::assertEquals('', $profile['nidn']);
                BackendTestCase::assertEquals('-', $profile['nama_prodi']);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-004',
            'group'    => 'dosen-profile',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui profil dosen (nama, gelar depan/belakang, NIP, NIDN, email) tanpa ubah password',
            'target'   => 'Profile::update(), ProfileModel::updateProfile()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('dosen');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'budi.santoso@spirit.ac.id',
                    'password'              => '',
                    'password_confirmation' => '',
                    'nama_lengkap'          => 'Budi Santoso Wijaya',
                    'gelar_depan'           => 'Prof. Dr.',
                    'gelar_belakang'        => 'S.Kom., M.T., Ph.D.',
                    'nip'                   => '198501012010121099',
                    'nidn'                  => '0001018599',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil', $res->redirectUrl);
                BackendTestCase::assertEquals('Profil berhasil diperbarui.', Auth::pullFlash('success'));

                $model   = new ProfileModel();
                $updated = $model->getProfile($user['id']);
                BackendTestCase::assertEquals('Budi Santoso Wijaya', $updated['nama_lengkap']);
                BackendTestCase::assertEquals('Prof. Dr.', $updated['gelar_depan']);
                BackendTestCase::assertEquals('S.Kom., M.T., Ph.D.', $updated['gelar_belakang']);
                BackendTestCase::assertEquals('198501012010121099', $updated['nip']);
                BackendTestCase::assertEquals('0001018599', $updated['nidn']);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-005',
            'group'    => 'dosen-profile',
            'category' => 'Positif',
            'priority' => 'P2',
            'title'    => 'Memperbarui profil dosen dengan mengosongkan gelar depan & gelar belakang (NULL)',
            'target'   => 'ProfileModel::updateProfile()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('dosen');

                $model = new ProfileModel();
                $model->updateProfile($user['id'], [
                    'email'          => 'dosen@spirit.ac.id',
                    'password'       => '',
                    'nama_lengkap'   => 'Budi Santoso',
                    'nip'            => '198501012010121001',
                    'nidn'           => '0001018501',
                    'gelar_depan'    => '   ',
                    'gelar_belakang' => '',
                ]);

                $updated = $model->getProfile($user['id']);
                BackendTestCase::assertEquals(null, $updated['gelar_depan']);
                BackendTestCase::assertEquals(null, $updated['gelar_belakang']);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-006',
            'group'    => 'dosen-profile',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui profil dosen sekaligus mengganti password baru (>= 6 karakter) & sinkronisasi session',
            'target'   => 'Profile::update(), ProfileModel::updateProfile()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'dosen.sync@spirit.ac.id',
                    'password'              => 'dosenBaru6',
                    'password_confirmation' => 'dosenBaru6',
                    'nama_lengkap'          => 'Budi Santoso',
                    'gelar_depan'           => 'Dr.',
                    'gelar_belakang'        => 'M.T.',
                    'nip'                   => '198501012010121001',
                    'nidn'                  => '0001018501',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil', $res->redirectUrl);
                BackendTestCase::assertEquals('dosen.sync@spirit.ac.id', Auth::user()['email'] ?? null);

                $loginModel = new LoginModel();
                $userRow    = $loginModel->findActiveUserByEmail('dosen.sync@spirit.ac.id');
                BackendTestCase::assertTrue(password_verify('dosenBaru6', $userRow['password_hash']));
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-007',
            'group'    => 'dosen-profile',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui profil dosen jika field wajib kosong (email, nama_lengkap, nip, nidn)',
            'target'   => 'Profile::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => '',
                    'nama_lengkap' => '',
                    'nip'          => '',
                    'nidn'         => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Email wajib diisi.', $errors);
                BackendTestCase::assertInArray('Nama lengkap wajib diisi.', $errors);
                BackendTestCase::assertInArray('NIP wajib diisi.', $errors);
                BackendTestCase::assertInArray('NIDN wajib diisi.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-008',
            'group'    => 'dosen-profile',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui profil dosen jika NIP sudah digunakan oleh dosen lain',
            'target'   => 'ProfileModel::isNipExists(), Profile::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'dosen@spirit.ac.id',
                    'nama_lengkap' => 'Budi Santoso',
                    'nip'          => '198705052012122002', // Milik Ratna Sari
                    'nidn'         => '0001018501',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('NIP sudah digunakan oleh dosen lain.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-009',
            'group'    => 'dosen-profile',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui profil dosen jika NIDN sudah digunakan oleh dosen lain',
            'target'   => 'ProfileModel::isNidnExists(), Profile::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'dosen@spirit.ac.id',
                    'nama_lengkap' => 'Budi Santoso',
                    'nip'          => '198501012010121001',
                    'nidn'         => '0005058702', // Milik Ratna Sari
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('NIDN sudah digunakan oleh dosen lain.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-010',
            'group'    => 'dosen-profile',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui profil dosen jika Email sudah digunakan oleh akun lain',
            'target'   => 'ProfileModel::isEmailExists(), Profile::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'admin@spirit.ac.id',
                    'nama_lengkap' => 'Budi Santoso',
                    'nip'          => '198501012010121001',
                    'nidn'         => '0001018501',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Email sudah digunakan oleh akun lain.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-011',
            'group'    => 'dosen-profile',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Gagal memperbarui profil dosen jika panjang field melebihi batas (nip, nidn, nama, gelar)',
            'target'   => 'Profile::update() [max-length checks]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = [
                    'from_page'      => 'edit',
                    'email'          => 'dosen@spirit.ac.id',
                    'nama_lengkap'   => str_repeat('N', 151),
                    'nip'            => str_repeat('1', 21),
                    'nidn'           => str_repeat('2', 21),
                    'gelar_depan'    => str_repeat('G', 51),
                    'gelar_belakang' => str_repeat('B', 51),
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];

                BackendTestCase::assertInArray('Nama lengkap maksimal 150 karakter.', $errors);
                BackendTestCase::assertInArray('NIP maksimal 20 karakter.', $errors);
                BackendTestCase::assertInArray('NIDN maksimal 20 karakter.', $errors);
                BackendTestCase::assertInArray('Gelar depan maksimal 50 karakter.', $errors);
                BackendTestCase::assertInArray('Gelar belakang maksimal 50 karakter.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-012',
            'group'    => 'dosen-profile',
            'category' => 'Positif',
            'priority' => 'P2',
            'title'    => 'Pengalihan halaman kembali (redirectBack) berdasarkan from_page=edit vs profile saat error',
            'target'   => 'Profile::update() [$redirectBack]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_POST = ['from_page' => 'edit', 'email' => ''];
                $resEdit = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });
                BackendTestCase::assertEquals('/profil/edit', $resEdit->redirectUrl);

                $_POST = ['from_page' => 'profile', 'email' => ''];
                $resProfile = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });
                BackendTestCase::assertEquals('/profil', $resProfile->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-013',
            'group'    => 'dosen-profile',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Auto-insert baris dosen baru dengan getDefaultProdiId() saat user dosen pertama kali update profil',
            'target'   => 'ProfileModel::updateProfile(), ProfileModel::getDefaultProdiId()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $unlinkedUid = '22222222-2222-4222-8222-222222222208';

                $model = new ProfileModel();
                $before = $model->getProfile($unlinkedUid);
                BackendTestCase::assertEquals(null, $before['dosen_id']);

                $ok = $model->updateProfile($unlinkedUid, [
                    'email'          => 'dosen.unlinked@spirit.ac.id',
                    'password'       => '',
                    'nama_lengkap'   => 'Dosen Baru Terhubung',
                    'nip'            => '199301012023031001',
                    'nidn'           => '0001019301',
                    'gelar_depan'    => 'Ir.',
                    'gelar_belakang' => 'M.T.',
                ]);

                BackendTestCase::assertTrue($ok);
                $after = $model->getProfile($unlinkedUid);
                BackendTestCase::assertTrue($after['dosen_id'] !== null, 'Baris dosen baru harus otomatis di-insert');
                BackendTestCase::assertEquals('Dosen Baru Terhubung', $after['nama_lengkap']);
                BackendTestCase::assertEquals($model->getDefaultProdiId(), $after['prodi_id']);
            },
        ],
        [
            'id'       => 'TC-DSN-PRF-014',
            'group'    => 'dosen-profile',
            'category' => 'Positif',
            'priority' => 'P2',
            'title'    => 'Rute legacy /profile dan /profile/edit diarahkan (302) ke rute kanonik /profil beserta query string',
            'target'   => 'Profile::redirectLegacyProfileRoute(), Profile::index(), Profile::edit()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $_SERVER['REQUEST_URI'] = '/profile';
                $resIndex = TestRuntime::run(function () {
                    (new Profile())->index();
                });
                BackendTestCase::assertEquals('/profil', $resIndex->redirectUrl);

                $_SERVER['REQUEST_URI'] = '/profile/edit?tab=security';
                $resEdit = TestRuntime::run(function () {
                    (new Profile())->edit();
                });
                BackendTestCase::assertEquals('/profil/edit?tab=security', $resEdit->redirectUrl);

                unset($_SERVER['REQUEST_URI']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-profile';
    require dirname(__DIR__) . '/run.php';
}

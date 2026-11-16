<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';

/**
 * Kumpulan Test Case Backend: Kategori 2 — Dosen CRUD (Admin Dosen Management)
 * Mengacu pada dokumen spesifikasi: test/unit-test/docs/TC_Admin_Dosen.md
 */
function getDosenCrudTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-001',
            'group'    => 'dosen-crud',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Dosen tanpa login ditolak dan diarahkan ke /login',
            'target'   => 'Dosen::__construct() [controllers/admin/Dosen.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new Dosen();
                });

                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertEquals('Silakan login terlebih dahulu.', Auth::pullFlash('login_error'));
            },
        ],
        [
            'id'       => 'TC-DSN-002',
            'group'    => 'dosen-crud',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Dosen oleh role dosen atau mahasiswa ditolak dengan HTTP 403',
            'target'   => 'Dosen::__construct() [Auth::hasRole("admin")]',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);

                    $res = TestRuntime::run(function () {
                        new Dosen();
                    });

                    BackendTestCase::assertEquals(403, $res->statusCode, "Role {$role} harus ditolak dengan HTTP 403");
                }
            },
        ],
        [
            'id'       => 'TC-DSN-003',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil daftar dosen aktif dengan pagination dan perhitungan total data',
            'target'   => 'DosenModel::countAll(), DosenModel::getPaginated()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenModel();

                $total = $model->countAll();
                BackendTestCase::assertEquals(2, $total, 'Seed awal harus memiliki 2 dosen aktif');

                $page1 = $model->getPaginated(null, 1, 1);
                $page2 = $model->getPaginated(null, 2, 1);

                BackendTestCase::assertEquals(1, count($page1));
                BackendTestCase::assertEquals(1, count($page2));
                BackendTestCase::assertEquals('Budi Santoso', $page1[0]['nama_lengkap']);
                BackendTestCase::assertEquals('Ratna Sari', $page2[0]['nama_lengkap']);
            },
        ],
        [
            'id'       => 'TC-DSN-004',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pencarian dosen berdasarkan keyword nama, NIP, NIDN, email, atau nama prodi',
            'target'   => 'DosenModel::getAll(), DosenModel::getPaginated(), DosenModel::countAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new DosenModel();

                BackendTestCase::assertEquals(1, $model->countAll('Budi'));
                BackendTestCase::assertEquals(1, $model->countAll('198501012010121001'));
                BackendTestCase::assertEquals(1, $model->countAll('0005058702'));
                BackendTestCase::assertEquals(1, $model->countAll('Multimedia Digital'));
                BackendTestCase::assertEquals(0, $model->countAll('TidakAdaDosenIni'));
            },
        ],
        [
            'id'       => 'TC-DSN-005',
            'group'    => 'dosen-crud',
            'category' => 'Boundary',
            'priority' => 'P2',
            'title'    => 'Validasi batas halaman pagination (page < 1, page > totalPages, per_page > 100)',
            'target'   => 'Dosen::index(), DosenModel::getPaginated()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $model = new DosenModel();
                $rows  = $model->getPaginated(null, -5, 500);
                BackendTestCase::assertEquals(2, count($rows), 'Page negatif harus di-clamp ke page 1');

                $_GET = ['page' => 99, 'per_page' => 500];
                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->index();
                });

                BackendTestCase::assertEquals(200, $res->statusCode);
                BackendTestCase::assertContainsString('Budi Santoso', $res->body);
            },
        ],
        [
            'id'       => 'TC-DSN-006',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail dosen berdasarkan UUID valid',
            'target'   => 'DosenModel::getById(), Dosen::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $id    = '44444444-4444-4444-8444-444444444401';
                $model = new DosenModel();
                $dosen = $model->getById($id);

                BackendTestCase::assertTrue($dosen !== null);
                BackendTestCase::assertEquals('Budi Santoso', $dosen['nama_lengkap']);
                BackendTestCase::assertEquals('TI', $dosen['kode_prodi']);
            },
        ],
        [
            'id'       => 'TC-DSN-007',
            'group'    => 'dosen-crud',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail dosen dengan UUID tidak valid atau tidak ditemukan menghasilkan null / 404',
            'target'   => 'DosenModel::getById(), Dosen::detail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $model = new DosenModel();
                BackendTestCase::assertEquals(null, $model->getById('bukan-uuid'));
                BackendTestCase::assertEquals(null, $model->getById('00000000-0000-4000-8000-000000000999'));

                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->detail('00000000-0000-4000-8000-000000000999');
                });
                BackendTestCase::assertEquals(404, $res->statusCode);
            },
        ],
        [
            'id'       => 'TC-DSN-008',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Menambahkan akun dosen baru beserta akun users secara atomik',
            'target'   => 'Dosen::store(), DosenModel::create()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'          => 'siti.aminah@spirit.ac.id',
                    'password'       => 'password123',
                    'nip'            => '199002022020121002',
                    'nidn'           => '0002029002',
                    'nama_lengkap'   => 'Siti Aminah',
                    'gelar_depan'    => 'Dr.',
                    'gelar_belakang' => 'S.Kom., M.Kom.',
                    'prodi_id'       => '11111111-1111-4111-8111-111111111101',
                    'is_active'      => '1',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/dosen', $res->redirectUrl);
                BackendTestCase::assertEquals(
                    'Akun dosen Siti Aminah berhasil ditambahkan.',
                    Auth::pullFlash('success')
                );

                $loginModel = new LoginModel();
                $newUser = $loginModel->findActiveUserByEmail('siti.aminah@spirit.ac.id');
                BackendTestCase::assertTrue($newUser !== null, 'User dosen baru harus terbuat di tabel users');
                BackendTestCase::assertTrue(password_verify('password123', $newUser['password_hash']));
            },
        ],
        [
            'id'       => 'TC-DSN-009',
            'group'    => 'dosen-crud',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal menambah dosen jika field wajib kosong (email, password, NIP, NIDN, nama, prodi)',
            'target'   => 'Dosen::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'        => '',
                    'password'     => '',
                    'nip'          => '',
                    'nidn'         => '',
                    'nama_lengkap' => '',
                    'prodi_id'     => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/dosen/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];

                BackendTestCase::assertInArray('Email wajib diisi.', $errors);
                BackendTestCase::assertInArray('Password akun wajib diisi.', $errors);
                BackendTestCase::assertInArray('NIP wajib diisi.', $errors);
                BackendTestCase::assertInArray('NIDN wajib diisi.', $errors);
                BackendTestCase::assertInArray('Nama lengkap wajib diisi.', $errors);
                BackendTestCase::assertInArray('Program Studi wajib dipilih.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-010',
            'group'    => 'dosen-crud',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Gagal menambah dosen jika password kurang dari 8 karakter',
            'target'   => 'Dosen::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'        => 'dosen.baru@spirit.ac.id',
                    'password'     => '1234567',
                    'nip'          => '199103032020121003',
                    'nidn'         => '0003039103',
                    'nama_lengkap' => 'Dosen Uji',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/dosen/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Password minimal terdiri dari 8 karakter.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-011',
            'group'    => 'dosen-crud',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Gagal menambah dosen jika NIP/NIDN > 20 karakter atau nama lengkap > 150 karakter',
            'target'   => 'Dosen::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'        => 'dosen.panjang@spirit.ac.id',
                    'password'     => 'password123',
                    'nip'          => str_repeat('1', 21),
                    'nidn'         => str_repeat('2', 21),
                    'nama_lengkap' => str_repeat('A', 151),
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/dosen/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('NIP maksimal 20 karakter.', $errors);
                BackendTestCase::assertInArray('NIDN maksimal 20 karakter.', $errors);
                BackendTestCase::assertInArray('Nama lengkap maksimal 150 karakter.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-012',
            'group'    => 'dosen-crud',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal menambah dosen jika Email, NIP, atau NIDN sudah terdaftar',
            'target'   => 'DosenModel::isEmailExists(), isNipExists(), isNidnExists(), Dosen::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'        => 'dosen@spirit.ac.id',
                    'password'     => 'password123',
                    'nip'          => '198501012010121001',
                    'nidn'         => '0001018501',
                    'nama_lengkap' => 'Duplikat Dosen',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/admin/dosen/create', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Email sudah terdaftar untuk pengguna lain.', $errors);
                BackendTestCase::assertInArray('NIP sudah terdaftar.', $errors);
                BackendTestCase::assertInArray('NIDN sudah terdaftar.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-013',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui data dosen tanpa mengubah password',
            'target'   => 'Dosen::update(), DosenModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $id = '44444444-4444-4444-8444-444444444401';
                $_POST = [
                    'email'          => 'dosen@spirit.ac.id',
                    'password'       => '',
                    'nip'            => '198501012010121001',
                    'nidn'           => '0001018501',
                    'nama_lengkap'   => 'Budi Santoso Diperbarui',
                    'gelar_depan'    => 'Prof. Dr.',
                    'gelar_belakang' => 'S.Kom., M.T.',
                    'prodi_id'       => '11111111-1111-4111-8111-111111111101',
                    'is_active'      => '1',
                ];

                $res = TestRuntime::run(function () use ($id) {
                    $ctrl = new Dosen();
                    $ctrl->update($id);
                });

                BackendTestCase::assertEquals('/admin/dosen', $res->redirectUrl);
                $model   = new DosenModel();
                $updated = $model->getById($id);
                BackendTestCase::assertEquals('Budi Santoso Diperbarui', $updated['nama_lengkap']);
                BackendTestCase::assertEquals('Prof. Dr.', $updated['gelar_depan']);

                $loginModel = new LoginModel();
                $user = $loginModel->findActiveUserByEmail('dosen@spirit.ac.id');
                BackendTestCase::assertTrue(password_verify('dosen#123', $user['password_hash']), 'Password lama harus tetap berlaku');
            },
        ],
        [
            'id'       => 'TC-DSN-014',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Memperbarui data dosen sekaligus mengganti password baru (>= 8 karakter) & status aktif',
            'target'   => 'Dosen::update(), DosenModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $id = '44444444-4444-4444-8444-444444444401';
                $_POST = [
                    'email'          => 'budi.baru@spirit.ac.id',
                    'password'       => 'passwordBaru88',
                    'nip'            => '198501012010121001',
                    'nidn'           => '0001018501',
                    'nama_lengkap'   => 'Budi Santoso',
                    'gelar_depan'    => 'Dr.',
                    'gelar_belakang' => 'M.T.',
                    'prodi_id'       => '11111111-1111-4111-8111-111111111101',
                    'is_active'      => '1',
                ];

                $res = TestRuntime::run(function () use ($id) {
                    $ctrl = new Dosen();
                    $ctrl->update($id);
                });

                BackendTestCase::assertEquals('/admin/dosen', $res->redirectUrl);
                $loginModel = new LoginModel();
                $user = $loginModel->findActiveUserByEmail('budi.baru@spirit.ac.id');
                BackendTestCase::assertTrue($user !== null);
                BackendTestCase::assertTrue(password_verify('passwordBaru88', $user['password_hash']));
            },
        ],
        [
            'id'       => 'TC-DSN-015',
            'group'    => 'dosen-crud',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui dosen jika Email, NIP, atau NIDN bentrok dengan dosen lain',
            'target'   => 'Dosen::update() [excludeId uniqueness check]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $idDosen1 = '44444444-4444-4444-8444-444444444401';
                $_POST = [
                    'email'        => 'dosen2@spirit.ac.id',
                    'password'     => 'short',
                    'nip'          => '198705052012122002',
                    'nidn'         => '0005058702',
                    'nama_lengkap' => 'Budi Santoso',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111101',
                ];

                $res = TestRuntime::run(function () use ($idDosen1) {
                    $ctrl = new Dosen();
                    $ctrl->update($idDosen1);
                });

                BackendTestCase::assertEquals('/admin/dosen/' . $idDosen1 . '/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Email sudah digunakan oleh akun lain.', $errors);
                BackendTestCase::assertInArray('Password baru minimal terdiri dari 8 karakter.', $errors);
                BackendTestCase::assertInArray('NIP sudah digunakan oleh dosen lain.', $errors);
                BackendTestCase::assertInArray('NIDN sudah digunakan oleh dosen lain.', $errors);
            },
        ],
        [
            'id'       => 'TC-DSN-016',
            'group'    => 'dosen-crud',
            'category' => 'Boundary',
            'priority' => 'P2',
            'title'    => 'Validasi panjang gelar_depan dan gelar_belakang (> 50 karakter) terhadap batas DB',
            'target'   => 'Dosen::store() & Dosen::update() [controllers/admin/Dosen.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'email'          => 'gelar.panjang@spirit.ac.id',
                    'password'       => 'password123',
                    'nip'            => '199501012022121009',
                    'nidn'           => '0001019509',
                    'nama_lengkap'   => 'Dosen Gelar Panjang',
                    'gelar_depan'    => str_repeat('G', 55),
                    'gelar_belakang' => str_repeat('B', 55),
                    'prodi_id'       => '11111111-1111-4111-8111-111111111101',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Dosen();
                    $ctrl->store();
                });

                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                $hasValidationMsg = in_array('Gelar depan maksimal 50 karakter.', $errors, true)
                    && in_array('Gelar belakang maksimal 50 karakter.', $errors, true);

                BackendTestCase::assertTrue(
                    $hasValidationMsg,
                    'BUG [controllers/admin/Dosen.php#L114-L166 & #L247-L297]: Dosen::store() dan Dosen::update() belum memvalidasi strlen($gelarDepan) > 50 dan strlen($gelarBelakang) > 50 sehingga memicu raw SQLSTATE[22001] String data right truncated pada kolom VARCHAR(50). Errors aktual: ' . json_encode($errors)
                );
            },
        ],
        [
            'id'       => 'TC-DSN-017',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Soft delete akun dosen menonaktifkan users.is_active dan mengisi deleted_at',
            'target'   => 'Dosen::delete(), DosenModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $id = '44444444-4444-4444-8444-444444444401';
                $res = TestRuntime::run(function () use ($id) {
                    $ctrl = new Dosen();
                    $ctrl->delete($id);
                });

                BackendTestCase::assertEquals('/admin/dosen', $res->redirectUrl);
                $flashMsg = Auth::pullFlash('success_delete') ?: Auth::pullFlash('success');
                BackendTestCase::assertEquals('Akun dosen Budi Santoso berhasil dihapus.', $flashMsg);

                $model = new DosenModel();
                BackendTestCase::assertEquals(null, $model->getById($id), 'Dosen yang di-soft-delete tidak boleh muncul di getById');

                $loginModel = new LoginModel();
                BackendTestCase::assertEquals(null, $loginModel->findActiveUserByEmail('dosen@spirit.ac.id'), 'User terkait harus ikut dinonaktifkan');
            },
        ],
        [
            'id'       => 'TC-DSN-018',
            'group'    => 'dosen-crud',
            'category' => 'Positif',
            'priority' => 'P2',
            'title'    => 'Pemformatan nama lengkap dan gelar akademik (DosenModel::formatNamaGelar)',
            'target'   => 'DosenModel::formatNamaGelar()',
            'run'      => function (): void {
                BackendTestCase::assertEquals(
                    'Dr. Budi Santoso, S.Kom., M.T.',
                    DosenModel::formatNamaGelar([
                        'gelar_depan'    => 'Dr.',
                        'nama_lengkap'   => 'Budi Santoso',
                        'gelar_belakang' => 'S.Kom., M.T.',
                    ])
                );
                BackendTestCase::assertEquals(
                    'Budi Santoso, M.Kom.',
                    DosenModel::formatNamaGelar([
                        'gelar_depan'    => '',
                        'nama_lengkap'   => 'Budi Santoso',
                        'gelar_belakang' => 'M.Kom.',
                    ])
                );
                BackendTestCase::assertEquals(
                    'Prof. Budi Santoso',
                    DosenModel::formatNamaGelar([
                        'gelar_depan'    => 'Prof.',
                        'nama_lengkap'   => 'Budi Santoso',
                        'gelar_belakang' => '',
                    ])
                );
                BackendTestCase::assertEquals(
                    'Budi Santoso',
                    DosenModel::formatNamaGelar([
                        'gelar_depan'    => null,
                        'nama_lengkap'   => 'Budi Santoso',
                        'gelar_belakang' => null,
                    ])
                );
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-crud';
    require dirname(__DIR__) . '/run.php';
}

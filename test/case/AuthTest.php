<?php

declare(strict_types=1);

require_once __DIR__ . '/TestBootstrap.php';

/**
 * Kumpulan Test Case Backend: Kategori 1 — Auth (Authentication, Session & RBAC)
 * Mengacu pada dokumen spesifikasi: test/case/TC_Auth_Login.md
 */
function getAuthTestCases(): array
{
    return [
        [
            'id'       => 'TC-AUTH-001',
            'group'    => 'auth',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Login berhasil dengan kredensial Admin aktif',
            'target'   => 'LoginModel::findActiveUserByEmail(), Login::authenticate(), Auth::login()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $loginModel = new LoginModel();
                $user = $loginModel->findActiveUserByEmail('admin@spirit.ac.id');

                BackendTestCase::assertTrue($user !== null, 'Admin user harus ditemukan oleh LoginModel');
                BackendTestCase::assertEquals('admin', $user['role'], 'Role harus admin');

                $_POST = [
                    'email'    => 'admin@spirit.ac.id',
                    'password' => 'admin#123',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertTrue(Auth::check(), 'Auth::check() harus bernilai true setelah login');
                BackendTestCase::assertEquals('admin', Auth::user()['role'] ?? null, 'Session role harus admin');
                BackendTestCase::assertEquals('/dashboard', $res->redirectUrl, 'Harus redirect ke /dashboard setelah login admin berhasil');
            },
        ],
        [
            'id'       => 'TC-AUTH-002',
            'group'    => 'auth',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Login berhasil dengan kredensial Dosen aktif & email case-insensitive',
            'target'   => 'LoginModel::findActiveUserByEmail(), Login::authenticate()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $_POST = [
                    'email'    => '  DOSEN@SPIRIT.AC.ID  ',
                    'password' => 'dosen#123',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertTrue(Auth::check(), 'Auth::check() harus bernilai true');
                BackendTestCase::assertTrue(Auth::hasRole('dosen'), 'Auth::hasRole("dosen") harus bernilai true');
                BackendTestCase::assertEquals('/profile', $res->redirectUrl, 'Harus redirect ke /profile untuk role dosen');
            },
        ],
        [
            'id'       => 'TC-AUTH-003',
            'group'    => 'auth',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Login berhasil dengan kredensial Mahasiswa aktif',
            'target'   => 'Login::authenticate(), Auth::hasRole()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $_POST = [
                    'email'    => 'mahasiswa@spirit.ac.id',
                    'password' => 'mahasiswa#123',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertTrue(Auth::check(), 'Mahasiswa harus berhasil login');
                BackendTestCase::assertTrue(Auth::hasRole('mahasiswa'), 'Role harus mahasiswa');
                BackendTestCase::assertFalse(Auth::hasRole('admin'), 'Mahasiswa tidak boleh memiliki role admin');
                BackendTestCase::assertEquals('/profile', $res->redirectUrl, 'Harus redirect ke /profile untuk role mahasiswa');
            },
        ],
        [
            'id'       => 'TC-AUTH-004',
            'group'    => 'auth',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Login ditolak ketika email kosong atau format tidak valid',
            'target'   => 'Login::authenticate()',
            'run'      => function (): void {
                foreach (['', 'bukan-format-email'] as $badEmail) {
                    BackendTestCase::resetState();
                    $_POST = [
                        'email'    => $badEmail,
                        'password' => 'admin#123',
                    ];
                    $res = TestRuntime::run(function () {
                        $ctrl = new Login();
                        $ctrl->authenticate();
                    });

                    BackendTestCase::assertFalse(Auth::check(), 'Login harus ditolak untuk email: ' . $badEmail);
                    BackendTestCase::assertEquals('/login', $res->redirectUrl, 'Harus redirect ke /login');
                    BackendTestCase::assertEquals(
                        'Email dan password wajib diisi dengan format yang valid.',
                        Auth::pullFlash('login_error')
                    );
                }
            },
        ],
        [
            'id'       => 'TC-AUTH-005',
            'group'    => 'auth',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Login ditolak ketika password kosong',
            'target'   => 'Login::authenticate()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $_POST = [
                    'email'    => 'admin@spirit.ac.id',
                    'password' => '',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertFalse(Auth::check());
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertEquals(
                    'Email dan password wajib diisi dengan format yang valid.',
                    Auth::pullFlash('login_error')
                );
            },
        ],
        [
            'id'       => 'TC-AUTH-006',
            'group'    => 'auth',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Login ditolak ketika email tidak terdaftar',
            'target'   => 'LoginModel::findActiveUserByEmail(), Login::authenticate()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new LoginModel();
                BackendTestCase::assertEquals(null, $model->findActiveUserByEmail('tidakada@spirit.ac.id'));

                $_POST = [
                    'email'    => 'tidakada@spirit.ac.id',
                    'password' => 'admin#123',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertFalse(Auth::check());
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertEquals('Email atau password salah.', Auth::pullFlash('login_error'));
            },
        ],
        [
            'id'       => 'TC-AUTH-007',
            'group'    => 'auth',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Login ditolak ketika password salah',
            'target'   => 'Login::authenticate() [password_verify]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $_POST = [
                    'email'    => 'admin@spirit.ac.id',
                    'password' => 'password_salah_999',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertFalse(Auth::check());
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertEquals('Email atau password salah.', Auth::pullFlash('login_error'));
            },
        ],
        [
            'id'       => 'TC-AUTH-008',
            'group'    => 'auth',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Login ditolak ketika akun berstatus nonaktif (is_active = FALSE)',
            'target'   => 'LoginModel::findActiveUserByEmail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new LoginModel();
                BackendTestCase::assertEquals(null, $model->findActiveUserByEmail('nonaktif@spirit.ac.id'));

                $_POST = [
                    'email'    => 'nonaktif@spirit.ac.id',
                    'password' => 'dosen#123',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertFalse(Auth::check());
                BackendTestCase::assertEquals('Email atau password salah.', Auth::pullFlash('login_error'));
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-AUTH-009',
            'group'    => 'auth',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Login ditolak ketika akun telah di-soft-delete (deleted_at IS NOT NULL)',
            'target'   => 'LoginModel::findActiveUserByEmail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new LoginModel();
                BackendTestCase::assertEquals(null, $model->findActiveUserByEmail('deleted@spirit.ac.id'));

                $_POST = [
                    'email'    => 'deleted@spirit.ac.id',
                    'password' => 'dosen#123',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertFalse(Auth::check());
                BackendTestCase::assertEquals('Email atau password salah.', Auth::pullFlash('login_error'));
            },
        ],
        [
            'id'       => 'TC-AUTH-010',
            'group'    => 'auth',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Login ditolak ketika role pengguna tidak didukung sistem',
            'target'   => 'Auth::isSupportedRole(), Login::authenticate()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertFalse(Auth::isSupportedRole('guest'));
                BackendTestCase::assertFalse(Auth::isSupportedRole('superadmin'));
                BackendTestCase::assertTrue(Auth::isSupportedRole('ADMIN'));

                $_POST = [
                    'email'    => 'guest@spirit.ac.id',
                    'password' => 'guest#123',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->authenticate();
                });

                BackendTestCase::assertFalse(Auth::check());
                BackendTestCase::assertEquals('Email atau password salah.', Auth::pullFlash('login_error'));
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-AUTH-011',
            'group'    => 'auth',
            'category' => 'Positif',
            'priority' => 'P2',
            'title'    => 'Manajemen Flash Message satu kali baca (flash & pullFlash)',
            'target'   => 'Auth::flash(), Auth::pullFlash()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                Auth::flash('info_msg', 'Data tersimpan.');
                BackendTestCase::assertEquals('Data tersimpan.', Auth::pullFlash('info_msg'));
                BackendTestCase::assertEquals(null, Auth::pullFlash('info_msg'), 'pullFlash kedua harus null');
            },
        ],
        [
            'id'       => 'TC-AUTH-012',
            'group'    => 'auth',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Pemeriksaan multi-role case-insensitive pada Auth::hasRole()',
            'target'   => 'Auth::hasRole()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertFalse(Auth::hasRole('admin', 'dosen', 'mahasiswa'), 'Tanpa login harus false');

                $_SESSION['auth'] = ['id' => 'u1', 'email' => 'd@spirit.ac.id', 'role' => 'Dosen'];
                BackendTestCase::assertTrue(Auth::hasRole('dosen'));
                BackendTestCase::assertTrue(Auth::hasRole('ADMIN', 'DOSEN'));
                BackendTestCase::assertFalse(Auth::hasRole('admin', 'mahasiswa'));
            },
        ],
        [
            'id'       => 'TC-AUTH-013',
            'group'    => 'auth',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Logout menghancurkan session autentikasi dan mengarahkan ke /login',
            'target'   => 'Logout::index(), Auth::logout()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                BackendTestCase::assertTrue(Auth::check());

                $res = TestRuntime::run(function () {
                    $ctrl = new Logout();
                    $ctrl->index();
                });

                BackendTestCase::assertFalse(Auth::check(), 'Session harus kosong setelah logout');
                BackendTestCase::assertEquals(null, Auth::user());
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-AUTH-014',
            'group'    => 'auth',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Proteksi akses Dashboard::index() bagi pengguna belum login',
            'target'   => 'Dashboard::index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    $ctrl = new Dashboard();
                    $ctrl->index();
                });

                BackendTestCase::assertEquals('/login', $res->redirectUrl, 'Unauthenticated user harus diarahkan ke /login');
            },
        ],
        [
            'id'       => 'TC-AUTH-015',
            'group'    => 'auth',
            'category' => 'RBAC',
            'priority' => 'P2',
            'title'    => 'Pengguna yang sudah login mengakses GET /login diarahkan ke /dashboard',
            'target'   => 'Login::index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');

                $res = TestRuntime::run(function () {
                    $ctrl = new Login();
                    $ctrl->index();
                });

                BackendTestCase::assertEquals('/dashboard', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-AUTH-016',
            'group'    => 'auth',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Penegakan metode HTTP Front Controller untuk aksi POST-only & /logout',
            'target'   => 'index.php ($postOnlyActions & HTTP Method Check)',
            'run'      => function (): void {
                $indexSource = file_get_contents(dirname(__DIR__, 2) . '/index.php');
                BackendTestCase::assertContainsString(
                    "\$postOnlyActions = ['store', 'update', 'delete', 'authenticate', 'logout'];",
                    $indexSource
                );
                // Verifikasi bahwa README.md mendokumentasikan GET|POST /logout, tetapi index.php memetakan POST /logout ke action='index' ($expectsPost=false -> 404 ketika method=POST)
                $noIdActions = ['create', 'store', 'authenticate', 'logout'];
                $postOnlyActions = ['store', 'update', 'delete', 'authenticate', 'logout'];

                // Simulasi URI '/logout' dengan method POST di index.php:
                // segments = ['logout'], actionSegments = [] -> action = 'index'
                $actionForRootLogout = 'index';
                $expectsPostForRootLogout = in_array($actionForRootLogout, $postOnlyActions, true);
                $method = 'POST';
                $isRejected404 = (($expectsPostForRootLogout && $method !== 'POST') || (!$expectsPostForRootLogout && $method !== 'GET'));

                BackendTestCase::assertFalse(
                    $isRejected404,
                    'BUG [index.php#L61-L128]: Request POST /logout menghasilkan $action="index" ($expectsPost=false) sehingga ditolak HTTP 404, bertentangan dengan spesifikasi README.md ("GET|POST /logout destroys the authenticated session").'
                );
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=auth';
    require __DIR__ . '/run.php';
}

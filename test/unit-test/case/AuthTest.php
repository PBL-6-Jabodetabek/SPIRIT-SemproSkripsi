<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';

/**
 * Kumpulan Test Case Backend: Kategori 1 — Auth (Authentication, Session & RBAC)
 * Mengacu pada dokumen spesifikasi: test/unit-test/docs/TC_Auth_Login.md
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
                BackendTestCase::assertEquals('/dashboard', $res->redirectUrl, 'Harus redirect ke /dashboard setelah login berhasil');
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
                BackendTestCase::assertEquals('/dashboard', $res->redirectUrl, 'Harus redirect ke /dashboard setelah login berhasil');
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
            'target'   => 'routes/web.php & controllers/Logout.php',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertTrue(Auth::check(), 'Pengguna harus dalam status login');

                require_once dirname(__DIR__, 3) . '/core/Router.php';
                require_once dirname(__DIR__, 3) . '/routes/web.php';
                require_once dirname(__DIR__, 3) . '/controllers/Logout.php';

                $res = TestRuntime::run(function () {
                    $ctrl = new Logout();
                    $ctrl->logout();
                });

                BackendTestCase::assertFalse(Auth::check(), 'Sesi login harus dihancurkan setelah POST /logout');
                BackendTestCase::assertEquals('/login', $res->redirectUrl, 'POST /logout harus mengarahkan ke /login');
            },
        ],
        [
            'id'       => 'TC-AUTH-017',
            'group'    => 'auth',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Auth::generateCsrfToken() membuat token acak 64-hex dan tersimpan dalam session',
            'target'   => 'Auth::generateCsrfToken()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $token1 = Auth::generateCsrfToken();
                BackendTestCase::assertEquals(64, strlen($token1), 'Token CSRF harus berupa string hex 64 karakter (32 bytes)');
                BackendTestCase::assertEquals($token1, $_SESSION['_csrf_token'] ?? null, 'Token harus tersimpan di $_SESSION["_csrf_token"]');

                $token2 = Auth::generateCsrfToken();
                BackendTestCase::assertEquals($token1, $token2, 'Token tidak boleh berubah selama sesi yang sama');
            },
        ],
        [
            'id'       => 'TC-AUTH-018',
            'group'    => 'auth',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Auth::validateCsrfToken() memvalidasi kesesuaian token dan menolak token tidak sah',
            'target'   => 'Auth::validateCsrfToken()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $token = Auth::generateCsrfToken();

                BackendTestCase::assertTrue(Auth::validateCsrfToken($token), 'Token yang cocok harus bernilai true');

                BackendTestCase::assertFalse(Auth::validateCsrfToken('wrong_token_value'), 'Token salah harus bernilai false');
                BackendTestCase::assertFalse(Auth::validateCsrfToken(''), 'Token string kosong harus bernilai false');
                BackendTestCase::assertFalse(Auth::validateCsrfToken(null), 'Token null harus bernilai false');

                unset($_SESSION['_csrf_token']);
                BackendTestCase::assertFalse(Auth::validateCsrfToken($token), 'Validasi harus gagal jika token sesi kosong');
            },
        ],
        [
            'id'       => 'TC-AUTH-019',
            'group'    => 'auth',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Auth::csrfField() merender input hidden _csrf_token dengan benar',
            'target'   => 'Auth::csrfField()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $html = Auth::csrfField();
                $expectedToken = $_SESSION['_csrf_token'];

                BackendTestCase::assertTrue(strpos($html, 'name="_csrf_token"') !== false, 'HTML harus memiliki atribut name="_csrf_token"');
                BackendTestCase::assertTrue(strpos($html, 'type="hidden"') !== false, 'HTML harus berupa input type="hidden"');
                BackendTestCase::assertTrue(strpos($html, 'value="' . $expectedToken . '"') !== false, 'HTML harus memuat nilai token CSRF');
            },
        ],
        [
            'id'       => 'TC-AUTH-020',
            'group'    => 'auth',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Router::dispatch() menolak request mutasi (POST) tanpa token CSRF valid dengan HTTP 403',
            'target'   => 'Router::dispatch(), core/Router.php Anti-CSRF protection',
            'run'      => function (): void {
                BackendTestCase::resetState();
                require_once dirname(__DIR__, 3) . '/core/Router.php';
                require dirname(__DIR__, 3) . '/routes/web.php';

                // 1. Request POST tanpa token CSRF harus ditolak 403 Forbidden
                $_SERVER['REQUEST_METHOD'] = 'POST';
                $_POST = ['email' => 'admin@spirit.ac.id', 'password' => 'admin#123'];

                $res = TestRuntime::run(function () {
                    Router::dispatch('/login/authenticate', 'POST');
                });

                BackendTestCase::assertEquals(403, $res->statusCode, 'POST tanpa token CSRF wajib ditolak dengan HTTP 403 Forbidden');

                // 2. Request POST dengan token CSRF valid harus diizinkan
                BackendTestCase::resetState();
                require dirname(__DIR__, 3) . '/routes/web.php';
                $validToken = Auth::generateCsrfToken();
                $_SERVER['REQUEST_METHOD'] = 'POST';
                $_POST = [
                    '_csrf_token' => $validToken,
                    'email'       => 'admin@spirit.ac.id',
                    'password'    => 'admin#123',
                ];

                $res2 = TestRuntime::run(function () {
                    Router::dispatch('/login/authenticate', 'POST');
                });

                BackendTestCase::assertEquals('/dashboard', $res2->redirectUrl, 'POST dengan token CSRF valid harus berhasil lolos validasi router');
            },
        ],
        [
            'id'       => 'TC-AUTH-021',
            'group'    => 'auth',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Auth::check() mencabut sesi otomatis saat akun dinonaktifkan, dihapus (soft-delete), atau password diubah (hash_fp mismatch)',
            'target'   => 'Auth::check() [core/Auth.php]',
            'run'      => function (): void {
                global $conn;

                // 1. Akun dinonaktifkan (is_active = false) saat sesi masih aktif -> auto logout
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('dosen');
                BackendTestCase::assertTrue(Auth::check(), 'Sesi dosen aktif harus valid sebelum dinonaktifkan');
                $conn->tables['users'][$user['id']]['is_active'] = false;
                BackendTestCase::assertFalse(Auth::check(), 'Auth::check() wajib mengembalikan false setelah akun dinonaktifkan');
                BackendTestCase::assertNull(Auth::user(), 'Sesi auth harus dibersihkan setelah pencabutan otomatis');

                // 2. Akun di-soft-delete (deleted_at != null) saat sesi masih aktif -> auto logout
                BackendTestCase::resetState();
                $user2 = BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertTrue(Auth::check(), 'Sesi mahasiswa aktif harus valid sebelum soft-delete');
                $conn->tables['users'][$user2['id']]['deleted_at'] = date('Y-m-d H:i:s');
                BackendTestCase::assertFalse(Auth::check(), 'Auth::check() wajib mengembalikan false setelah akun di-soft-delete');
                BackendTestCase::assertNull(Auth::user());

                // 3. Password berubah di database (hash_fp mismatch) -> auto logout
                BackendTestCase::resetState();
                $user3 = BackendTestCase::loginAs('admin');
                BackendTestCase::assertTrue(Auth::check(), 'Sesi admin aktif harus valid sebelum perubahan password');
                $conn->tables['users'][$user3['id']]['password_hash'] = password_hash('NewAdminPass#999', PASSWORD_BCRYPT);
                BackendTestCase::assertFalse(Auth::check(), 'Auth::check() wajib mencabut sesi saat password_hash berubah');
                BackendTestCase::assertNull(Auth::user());
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=auth';
    require dirname(__DIR__) . '/run.php';
}

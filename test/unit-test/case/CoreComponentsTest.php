<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/core/Router.php';

function getCoreComponentsTestCases(): array
{
    return [
        [
            'id'       => 'TC-CORE-001',
            'group'    => 'core-components',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Router::group(), parameter dinamis {id}, dan Router::current() mencocokkan rute dan meneruskan parameter berurutan',
            'target'   => 'Router::group(), Router::get(), Router::dispatch(), Router::current() [core/Router.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $captured = [];

                Router::group('/api/v1', function () use (&$captured) {
                    Router::get('/items/{category}/{id}', function (string $category, string $id) use (&$captured) {
                        $captured = ['category' => $category, 'id' => $id];
                    });
                });

                $res = TestRuntime::run(fn() => Router::dispatch('/api/v1/items/skripsi/42', 'GET'));
                BackendTestCase::assertEquals(200, $res->statusCode);
                BackendTestCase::assertEquals('skripsi', $captured['category'] ?? null);
                BackendTestCase::assertEquals('42', $captured['id'] ?? null);
                BackendTestCase::assertEquals('/api/v1/items/{category}/{id}', Router::current()['path'] ?? null);
            },
        ],
        [
            'id'       => 'TC-CORE-002',
            'group'    => 'core-components',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Router::dispatch() mengembalikan HTTP 405 + header Allow saat metode salah dan memanggil fallback() untuk rute tidak terdaftar',
            'target'   => 'Router::handleMethodNotAllowed(), Router::fallback() [core/Router.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();

                Router::post('/only-post', fn() => null);
                $res405 = TestRuntime::run(fn() => Router::dispatch('/only-post', 'GET'));
                BackendTestCase::assertEquals(405, $res405->statusCode);
                BackendTestCase::assertInArray('Allow: POST', $res405->headers, 'Header Allow: POST wajib dikirim pada respons 405');

                $fallbackTriggered = false;
                Router::fallback(function () use (&$fallbackTriggered) {
                    $fallbackTriggered = true;
                });
                TestRuntime::run(fn() => Router::dispatch('/tidak-terdaftar/404', 'GET'));
                BackendTestCase::assertTrue($fallbackTriggered, 'Fallback handler wajib dijalankan saat URI tidak ditemukan');
            },
        ],
        [
            'id'       => 'TC-CORE-003',
            'group'    => 'core-components',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Router::dispatch() menerima token CSRF via header HTTP_X_CSRF_TOKEN untuk request mutasi dan menolak token salah (403)',
            'target'   => 'Router::dispatch() Anti-CSRF Header [core/Router.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $called = false;
                Router::post('/ajax/save', function () use (&$called) {
                    $called = true;
                });

                // Token salah di header -> 403
                $_SERVER['HTTP_X_CSRF_TOKEN'] = 'token-palsu';
                $resBad = TestRuntime::run(fn() => Router::dispatch('/ajax/save', 'POST'));
                BackendTestCase::assertEquals(403, $resBad->statusCode);
                BackendTestCase::assertFalse($called);

                // Token valid di header -> 200 & handler dijalankan
                $_SERVER['HTTP_X_CSRF_TOKEN'] = Auth::generateCsrfToken();
                $resOk = TestRuntime::run(fn() => Router::dispatch('/ajax/save', 'POST'));
                BackendTestCase::assertEquals(200, $resOk->statusCode);
                BackendTestCase::assertTrue($called, 'Handler POST harus berjalan saat header HTTP_X_CSRF_TOKEN valid');
            },
        ],
        [
            'id'       => 'TC-CORE-004',
            'group'    => 'core-components',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Router::resource() mendaftarkan seluruh 12 rute CRUD konvensional beserta metode HTTP-nya',
            'target'   => 'Router::resource(), Router::getRoutes() [core/Router.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                Router::resource('/admin/contoh', 'admin/Contoh');
                $routes = Router::getRoutes();

                BackendTestCase::assertEquals(12, count($routes));
                $paths = array_column($routes, 'path');
                BackendTestCase::assertInArray('/admin/contoh', $paths);
                BackendTestCase::assertInArray('/admin/contoh/create', $paths);
                BackendTestCase::assertInArray('/admin/contoh/store', $paths);
                BackendTestCase::assertInArray('/admin/contoh/{id}/update', $paths);
                BackendTestCase::assertInArray('/admin/contoh/{id}/delete', $paths);
            },
        ],
        [
            'id'       => 'TC-CORE-005',
            'group'    => 'core-components',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'loadEnv() dan env() mem-parsing komentar, tanda kutip, non-override guard, serta konversi boolean/null/default',
            'target'   => 'loadEnv(), env() [core/Env.php]',
            'run'      => function (): void {
                $prefix  = 'SPIRIT_UNIT_ENV_' . bin2hex(random_bytes(4));
                $tmpFile = sys_get_temp_dir() . '/spirit_env_' . bin2hex(random_bytes(4)) . '.env';

                $kStr   = $prefix . '_STR';
                $kTrue  = $prefix . '_TRUE';
                $kFalse = $prefix . '_FALSE';
                $kNull  = $prefix . '_NULL';
                $kKeep  = $prefix . '_KEEP';

                putenv("{$kKeep}=existing_value");
                $_ENV[$kKeep] = 'existing_value';

                $envContent = implode("\n", [
                    '# Baris komentar harus diabaikan',
                    "{$kStr}=\"Hello SPIRIT\"",
                    "{$kTrue}=(true)",
                    "{$kFalse}=false",
                    "{$kNull}=null",
                    "{$kKeep}=should_not_override",
                ]);
                file_put_contents($tmpFile, $envContent);

                try {
                    loadEnv($tmpFile);
                    BackendTestCase::assertEquals('Hello SPIRIT', env($kStr));
                    BackendTestCase::assertEquals(true, env($kTrue));
                    BackendTestCase::assertEquals(false, env($kFalse));
                    BackendTestCase::assertNull(env($kNull));
                    BackendTestCase::assertEquals('existing_value', env($kKeep));
                    BackendTestCase::assertEquals('fallback-val', env($prefix . '_MISSING', 'fallback-val'));
                } finally {
                    @unlink($tmpFile);
                    foreach ([$kStr, $kTrue, $kFalse, $kNull, $kKeep] as $k) {
                        putenv($k);
                        unset($_ENV[$k], $_SERVER[$k]);
                    }
                }
            },
        ],
        [
            'id'       => 'TC-CORE-006',
            'group'    => 'core-components',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Loader::view() mengekstrak array data ke scope template PHP dan merender output',
            'target'   => 'Loader::view() [core/Loader.php]',
            'run'      => function (): void {
                $loader = new Loader();
                $res = TestRuntime::run(function () use ($loader) {
                    $loader->view('views/errors/403.php', ['title' => 'Akses Ditolak Unit Test']);
                });

                BackendTestCase::assertEquals(200, $res->statusCode);
                BackendTestCase::assertContainsString('403', $res->body);
            },
        ],
        [
            'id'       => 'TC-CORE-007',
            'group'    => 'core-components',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'TestFailureDiagnostics memetakan file aplikasi (Controller/Model/Core) dan prosedur sumber kegagalan dengan akurat',
            'target'   => 'TestFailureDiagnostics::formatFailureDetails(), extractAppOrigin() [core/Router.php]',
            'run'      => function (): void {
                $projectRoot = dirname(__DIR__, 3);

                // 1) Assertion failure pada test case Controller & Model -> memetakan file Controller & Model
                $sampleTc = [
                    'id'     => 'TC-SAMPLE-001',
                    'group'  => 'dosen-crud',
                    'target' => 'Dosen::store(), DosenModel::create()',
                ];
                $diagAssert = TestFailureDiagnostics::formatFailureDetails(
                    $sampleTc,
                    new RuntimeException('Expected 200, got 500'),
                    $projectRoot
                );
                BackendTestCase::assertContainsString('controllers/admin/Dosen.php [Controller]', $diagAssert['suspects']);
                BackendTestCase::assertContainsString('models/DosenModel.php [Model]', $diagAssert['suspects']);
                BackendTestCase::assertEquals('Dosen::store(), DosenModel::create()', $diagAssert['target']);

                // 2) Exception runtime yang dilempar langsung di kode aplikasi (core/S3.php::uploadFile) -> origin terdeteksi
                require_once $projectRoot . '/core/S3.php';
                $caught = null;
                try {
                    S3::uploadFile('test/key.pdf', $projectRoot . '/tidak-ada-' . bin2hex(random_bytes(4)) . '.pdf');
                } catch (Throwable $ex) {
                    $caught = $ex;
                }
                BackendTestCase::assertNotNull($caught);
                $diagOrigin = TestFailureDiagnostics::formatFailureDetails(
                    ['id' => 'TC-SAMPLE-002', 'group' => 's3-storage', 'target' => 'S3::uploadFile()'],
                    $caught,
                    $projectRoot
                );
                BackendTestCase::assertNotNull($diagOrigin['origin']);
                BackendTestCase::assertContainsString('core/S3.php [Core]', (string) $diagOrigin['origin']);
                BackendTestCase::assertContainsString('S3::uploadFile()', (string) $diagOrigin['origin']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=core-components';
    require dirname(__DIR__) . '/run.php';
}

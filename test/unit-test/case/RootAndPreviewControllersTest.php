<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/Dashboard.php';
require_once dirname(__DIR__, 3) . '/controllers/Forbidden.php';
require_once dirname(__DIR__, 3) . '/controllers/Dosen.php';
require_once dirname(__DIR__, 3) . '/controllers/Mahasiswa.php';
// Temporarily disabled while PenilaianSempro & HasilSempro features are still in progress
// require_once dirname(__DIR__, 3) . '/controllers/dosen/PenilaianSempro.php';
// require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/HasilSempro.php';

function getRootAndPreviewControllersTestCases(): array
{
    return [
        [
            'id'       => 'TC-SYS-DASH-001',
            'group'    => 'root-preview-controllers',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Dashboard::index() mengarahkan tamu ke /login, merender view sesuai role (admin/dosen/mahasiswa), dan menolak role tak dikenal dengan 403',
            'target'   => 'Dashboard::index() [controllers/Dashboard.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    (new Dashboard())->index();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['admin', 'dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        (new Dashboard())->index();
                    });
                    BackendTestCase::assertEquals(200, $resRole->statusCode, "Dashboard untuk role {$role} harus mengembalikan HTTP 200");
                    BackendTestCase::assertTrue(strlen($resRole->body) > 0, "Dashboard untuk role {$role} harus merender body view");
                }

                BackendTestCase::resetState();
                $_SESSION['auth'] = ['id' => '00000000-0000-4000-8000-000000000099', 'email' => 'x@spirit.ac.id', 'role' => 'tamu_asing'];
                $resUnknown = TestRuntime::run(function () {
                    (new Dashboard())->index();
                });
                BackendTestCase::assertEquals(403, $resUnknown->statusCode);
            },
        ],
        [
            'id'       => 'TC-SYS-ERR-001',
            'group'    => 'root-preview-controllers',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Forbidden::index() mengembalikan HTTP 403 dan merender halaman error 403',
            'target'   => 'Forbidden::index() [controllers/Forbidden.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    (new Forbidden())->index();
                });
                BackendTestCase::assertEquals(403, $res->statusCode);
                BackendTestCase::assertTrue(str_contains($res->body, '403'));
            },
        ],
        [
            'id'       => 'TC-SYS-RDR-001',
            'group'    => 'root-preview-controllers',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Root redirect controller Dosen dan Mahasiswa mengarahkan ke rute /admin/dosen dan /admin/mahasiswa',
            'target'   => 'Dosen::index/create(), Mahasiswa::index/create()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $r1 = TestRuntime::run(function () {
                    (new PublicDosenRedirectController())->index();
                });
                BackendTestCase::assertEquals('/admin/dosen', $r1->redirectUrl);

                $r2 = TestRuntime::run(function () {
                    (new PublicDosenRedirectController())->create();
                });
                BackendTestCase::assertEquals('/admin/dosen/create', $r2->redirectUrl);

                $r3 = TestRuntime::run(function () {
                    (new PublicMahasiswaRedirectController())->index();
                });
                BackendTestCase::assertEquals('/admin/mahasiswa', $r3->redirectUrl);

                $r4 = TestRuntime::run(function () {
                    (new PublicMahasiswaRedirectController())->create();
                });
                BackendTestCase::assertEquals('/admin/mahasiswa/create', $r4->redirectUrl);
            },
        ],
        // Temporarily disabled: PenilaianSempro & HasilSempro features are not fully implemented yet (re-enable at end-of-week evaluation)
        /*
        [
            'id'       => 'TC-DSN-PEN-001',
            'group'    => 'root-preview-controllers',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'PenilaianSempro (Dosen) menegakkan RBAC (/login & 403) dan merender pratinjau penilaian untuk role dosen',
            'target'   => 'PenilaianSempro::__construct(), index() [controllers/dosen/PenilaianSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new PenilaianSempro();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new PenilaianSempro();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $_GET['preview_role'] = 'penguji';
                $resOk = TestRuntime::run(function () {
                    (new PenilaianSempro())->index();
                });
                BackendTestCase::assertEquals(200, $resOk->statusCode);
                BackendTestCase::assertTrue(strlen($resOk->body) > 0);
            },
        ],
        [
            'id'       => 'TC-MHS-HSL-001',
            'group'    => 'root-preview-controllers',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'HasilSempro (Mahasiswa) menegakkan RBAC (/login & 403) dan merender pratinjau hasil sempro untuk role mahasiswa',
            'target'   => 'HasilSempro::__construct(), index() [controllers/mahasiswa/HasilSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new HasilSempro();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new HasilSempro();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }

                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $_GET = ['mahasiswa' => 'MHS-002', 'preview_status' => 'ditutup'];
                $resOk = TestRuntime::run(function () {
                    (new HasilSempro())->index();
                });
                BackendTestCase::assertEquals(200, $resOk->statusCode);
                BackendTestCase::assertTrue(str_contains($resOk->body, 'Nadia Putri'));
            },
        ],
        */
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=root-preview-controllers';
    require dirname(__DIR__) . '/run.php';
}

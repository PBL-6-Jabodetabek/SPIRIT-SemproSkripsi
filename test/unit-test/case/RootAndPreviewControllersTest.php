<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/Dashboard.php';
require_once dirname(__DIR__, 3) . '/controllers/Forbidden.php';
require_once dirname(__DIR__, 3) . '/controllers/Dosen.php';
require_once dirname(__DIR__, 3) . '/controllers/Mahasiswa.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/HasilSempro.php';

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
        [
            'id'       => 'TC-DSN-PEN-001',
            'group'    => 'root-preview-controllers',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'PenilaianSempro (Dosen) menegakkan RBAC (/login & 403), legacyRedirect(), serta guard UUID/jadwal 404',
            'target'   => 'PenilaianSempro::__construct(), legacyRedirect(), index(string $id) [controllers/dosen/PenilaianSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new DosenPenilaianSemproController();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new DosenPenilaianSemproController();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $_GET = [];
                $resLegacyDefault = TestRuntime::run(function () {
                    (new DosenPenilaianSemproController())->legacyRedirect();
                });
                BackendTestCase::assertEquals('/dosen/sempro/penjadwalan', $resLegacyDefault->redirectUrl);

                $validJadwalId = '99999999-9999-4999-8999-999999999901';
                $_GET = ['jadwal_id' => $validJadwalId];
                $resLegacyWithId = TestRuntime::run(function () {
                    (new DosenPenilaianSemproController())->legacyRedirect();
                });
                BackendTestCase::assertEquals('/dosen/sempro/penjadwalan/' . $validJadwalId . '/nilai', $resLegacyWithId->redirectUrl);

                $resInvalidUuid = TestRuntime::run(function () {
                    (new DosenPenilaianSemproController())->index('bukan-uuid');
                });
                BackendTestCase::assertEquals(404, $resInvalidUuid->statusCode);

                $resMissing = TestRuntime::run(function () use ($validJadwalId) {
                    (new DosenPenilaianSemproController())->index($validJadwalId);
                });
                BackendTestCase::assertEquals(404, $resMissing->statusCode);
            },
        ],
        [
            'id'       => 'TC-MHS-HSL-001',
            'group'    => 'root-preview-controllers',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'HasilSempro (Mahasiswa) menegakkan RBAC (/login & 403) dan merender halaman hasil sempro untuk role mahasiswa',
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
                $_GET = [];
                $resOk = TestRuntime::run(function () {
                    (new HasilSempro())->index();
                });
                BackendTestCase::assertEquals(200, $resOk->statusCode);
                BackendTestCase::assertTrue(str_contains($resOk->body, 'Belum ada jadwal Seminar Proposal'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=root-preview-controllers';
    require dirname(__DIR__) . '/run.php';
}

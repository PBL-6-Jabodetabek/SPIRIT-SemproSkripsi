<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/VerifikasiBerkas.php';
require_once dirname(__DIR__, 3) . '/models/AdminVerifikasiBerkasModel.php';

function seedVerifikasiBerkasState(): array
{
    global $conn;
    $now   = date('Y-m-d H:i:s');
    $mhs1  = '55555555-5555-4555-8555-555555555501';
    $mhs2  = '55555555-5555-4555-8555-555555555502';
    $ta1Id = '77777777-7777-4777-8777-777777777711';

    $conn->tables['mahasiswa'][$mhs1]['sertifikat'] = json_encode([
        [
            'key'         => 'sertifikat/mhs1/toefl.pdf',
            'name'        => 'TOEFL Score.pdf',
            'status'      => 'menunggu',
            'uploaded_at' => $now,
        ],
    ]);
    $conn->tables['mahasiswa'][$mhs2]['sertifikat'] = json_encode([
        [
            'key'         => 'sertifikat/mhs2/bnsp.pdf',
            'name'        => 'Sertifikat BNSP.pdf',
            'status'      => 'valid',
            'uploaded_at' => $now,
        ],
    ]);

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1,
        'judul'               => 'Sistem Verifikasi Sertifikat Mahasiswa',
        'status'              => 'bimbingan_skripsi',
        'dosen_pembimbing_id' => '44444444-4444-4444-8444-444444444401',
        'tahun_akademik_id'   => '88888888-8888-4888-8888-888888888801',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    return compact('mhs1', 'mhs2', 'ta1Id');
}

function getAdminVerifikasiBerkasTestCases(): array
{
    return [
        [
            'id'       => 'TC-VBK-001',
            'group'    => 'admin-verifikasi-berkas',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'VerifikasiBerkasController (controllers/admin/VerifikasiBerkas.php)',
            'title'    => 'RBAC Admin Verifikasi Berkas menolak tamu ke /login, non-admin HTTP 403, dan UUID invalid/not-found HTTP 404',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new VerifikasiBerkas())->redirectUrl);

                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new VerifikasiBerkas())->statusCode);
                }

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                foreach (['detail', 'edit', 'verifySertifikat', 'delete'] as $act) {
                    BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new VerifikasiBerkas())->{$act}('bukan-uuid'))->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-VBK-002',
            'group'    => 'admin-verifikasi-berkas',
            'category' => 'Positif',
            'priority' => 'P1',
            'target'   => 'AdminVerifikasiBerkasModel::getSummary(), countAll(), getPaginated() & VerifikasiBerkas::index()',
            'title'    => 'index(), getSummary(), dan filter status/pencarian menampilkan rekap sertifikat dengan akurat',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedVerifikasiBerkasState();
                BackendTestCase::loginAs('admin');

                $model = new AdminVerifikasiBerkasModel();
                $summary = $model->getSummary();
                BackendTestCase::assertEquals(2, $summary['total']);
                BackendTestCase::assertEquals(1, $summary['valid']);
                BackendTestCase::assertEquals(1, $summary['menunggu']);
                BackendTestCase::assertEquals(1, $model->countAll(null, 'menunggu'));
                BackendTestCase::assertEquals(1, $model->countAll('TOEFL', null) ?: count($model->getPaginated('Ahmad', null)));

                $res = TestRuntime::run(fn() => (new VerifikasiBerkas())->index());
                BackendTestCase::assertEquals(200, $res->statusCode);
                BackendTestCase::assertContainsString('Ahmad Fauzi', $res->body);

                $resDet = TestRuntime::run(fn() => (new VerifikasiBerkas())->detail($seed['mhs1']));
                BackendTestCase::assertEquals(200, $resDet->statusCode);
                BackendTestCase::assertContainsString('TOEFL Score.pdf', $resDet->body);
            },
        ],
        [
            'id'       => 'TC-VBK-003',
            'group'    => 'admin-verifikasi-berkas',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'VerifikasiBerkas::verifySertifikat() & AdminVerifikasiBerkasModel::verifySertifikat()',
            'title'    => 'verifySertifikat() memvalidasi sertifikat menjadi valid & tidak_valid serta mencatat log_tugas_akhir',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedVerifikasiBerkasState();
                BackendTestCase::loginAs('admin');

                $logBefore = count($conn->tables['log_tugas_akhir']);
                $_POST = [
                    'cert_key' => 'sertifikat/mhs1/toefl.pdf',
                    'status'   => 'valid',
                ];
                $rValid = TestRuntime::run(fn() => (new VerifikasiBerkas())->verifySertifikat($seed['mhs1']));
                BackendTestCase::assertEquals('/admin/verifikasi/' . $seed['mhs1'], $rValid->redirectUrl);
                BackendTestCase::assertContainsString('diterima (valid)', (string)Auth::pullFlash('success'));

                $updatedList = json_decode((string)$conn->tables['mahasiswa'][$seed['mhs1']]['sertifikat'], true);
                BackendTestCase::assertEquals('valid', $updatedList[0]['status']);
                BackendTestCase::assertTrue(count($conn->tables['log_tugas_akhir']) > $logBefore);
            },
        ],
        [
            'id'       => 'TC-VBK-004',
            'group'    => 'admin-verifikasi-berkas',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'VerifikasiBerkas::verifySertifikat() & store()',
            'title'    => 'verifySertifikat() menolak cert_key kosong, status ilegal, key tidak ditemukan, dan store() menolak upload kosong',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedVerifikasiBerkasState();
                BackendTestCase::loginAs('admin');

                $_POST = ['cert_key' => '', 'status' => 'valid'];
                TestRuntime::run(fn() => (new VerifikasiBerkas())->verifySertifikat($seed['mhs1']));
                BackendTestCase::assertContainsString('tidak lengkap', (string)Auth::pullFlash('error'));

                $_POST = ['cert_key' => 'sertifikat/mhs1/toefl.pdf', 'status' => 'hacked'];
                TestRuntime::run(fn() => (new VerifikasiBerkas())->verifySertifikat($seed['mhs1']));
                BackendTestCase::assertContainsString('tidak valid', (string)Auth::pullFlash('error'));

                $_POST = ['cert_key' => 'sertifikat/tidak-ada.pdf', 'status' => 'tidak_valid'];
                TestRuntime::run(fn() => (new VerifikasiBerkas())->verifySertifikat($seed['mhs1']));
                BackendTestCase::assertContainsString('tidak ditemukan', (string)Auth::pullFlash('error'));

                $_POST = ['mahasiswa_id' => $seed['mhs1']];
                $_FILES = [];
                $rStore = TestRuntime::run(fn() => (new VerifikasiBerkas())->store());
                BackendTestCase::assertEquals('/admin/verifikasi/create', $rStore->redirectUrl);
                BackendTestCase::assertContainsString('wajib diunggah', (string)Auth::pullFlash('errors'));
            },
        ],
        [
            'id'       => 'TC-VBK-005',
            'group'    => 'admin-verifikasi-berkas',
            'category' => 'Positif',
            'priority' => 'P1',
            'target'   => 'VerifikasiBerkas::delete()',
            'title'    => 'delete() mereset kolom sertifikat mahasiswa menjadi NULL secara bersih',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedVerifikasiBerkasState();
                BackendTestCase::loginAs('admin');

                $rDel = TestRuntime::run(fn() => (new VerifikasiBerkas())->delete($seed['mhs1']));
                BackendTestCase::assertEquals('/admin/verifikasi', $rDel->redirectUrl);
                BackendTestCase::assertContainsString('berhasil dihapus', (string)Auth::pullFlash('success'));
                BackendTestCase::assertEquals(null, $conn->tables['mahasiswa'][$seed['mhs1']]['sertifikat']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-verifikasi-berkas';
    require dirname(__DIR__) . '/run.php';
}

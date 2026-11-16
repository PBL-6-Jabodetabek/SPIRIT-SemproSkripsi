<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PendaftaranSempro.php';
require_once dirname(__DIR__, 3) . '/models/AdminPendaftaranSemproModel.php';

function seedAdminPendaftaranSemproState(string $status = 'bimbingan_proposal', bool $withActiveJadwal = false): array
{
    global $conn;
    $now      = date('Y-m-d H:i:s');
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $dosen2Id = '44444444-4444-4444-8444-444444444402';
    $mhs1Id   = '55555555-5555-4555-8555-555555555501';
    $tahunId  = '88888888-8888-4888-8888-888888888801';
    $ta1Id    = '77777777-7777-4777-8777-777777777701';
    $jadId    = '99999999-9999-4999-8999-999999999901';

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Audit Pendaftaran Seminar Proposal',
        'sub_judul'           => 'Implementasi Backend',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $status,
        'draft_proposal'      => 'https://storage.spirit.local/draft-admin.pdf',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    if ($withActiveJadwal) {
        $conn->tables['jadwal'][$jadId] = [
            'id'                => $jadId,
            'tugas_akhir_id'    => $ta1Id,
            'lokasi_id'         => 1,
            'status'            => true,
            'type'              => 'sempro',
            'tahun_akademik_id' => $tahunId,
            'tanggal'           => '2026-12-01',
            'waktu_mulai'       => '09:00:00',
            'waktu_selesai'     => '10:30:00',
            'created_at'        => $now,
            'updated_at'        => null,
            'deleted_at'        => null,
        ];
    }

    return ['ta1Id' => $ta1Id, 'dosen1Id' => $dosen1Id, 'dosen2Id' => $dosen2Id];
}

function getAdminPendaftaranSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-PSEM-001',
            'group'    => 'admin-pendaftaran-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses Admin Pendaftaran Sempro tanpa login ke /login dan role non-admin ditolak 403',
            'target'   => 'AdminPendaftaranSempro::__construct() [controllers/admin/PendaftaranSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new AdminPendaftaranSempro();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new AdminPendaftaranSempro();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-PSEM-002',
            'group'    => 'admin-pendaftaran-sempro',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Parameter UUID tidak valid pada detail/edit/update menghasilkan 404 dan pada delete menghasilkan flash error',
            'target'   => 'AdminPendaftaranSempro::detail/edit/update/delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $resDetail = TestRuntime::run(function () {
                    (new AdminPendaftaranSempro())->detail('not-uuid');
                });
                BackendTestCase::assertEquals(404, $resDetail->statusCode);

                $resUpdate = TestRuntime::run(function () {
                    (new AdminPendaftaranSempro())->update('not-uuid');
                });
                BackendTestCase::assertEquals(404, $resUpdate->statusCode);

                $resDel = TestRuntime::run(function () {
                    (new AdminPendaftaranSempro())->delete('not-uuid');
                });
                BackendTestCase::assertEquals('/admin/sempro/pendaftaran', $resDel->redirectUrl);
                BackendTestCase::assertEquals('ID pendaftaran tidak valid.', Auth::pullFlash('error'));
            },
        ],
        [
            'id'       => 'TC-ADM-PSEM-003',
            'group'    => 'admin-pendaftaran-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'store() memvalidasi input dan dapat mendaftarkan TA hingga stage siap_dijadwalkan',
            'target'   => 'AdminPendaftaranSempro::store(), AdminPendaftaranSemproModel::createRegistration()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPendaftaranSemproState('bimbingan_proposal');

                // Input invalid -> redirect create
                $_POST = [
                    'tugas_akhir_id'      => 'invalid',
                    'stage'               => 'invalid_stage',
                    'dosen_pembimbing_id' => 'invalid',
                ];
                $resFail = TestRuntime::run(function () {
                    (new AdminPendaftaranSempro())->store();
                });
                BackendTestCase::assertEquals('/admin/sempro/pendaftaran/create', $resFail->redirectUrl);
                $errs = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertEquals(3, count($errs));

                // Input valid -> status tugas_akhir maju ke seminar_proposal
                $_POST = [
                    'tugas_akhir_id'      => $ids['ta1Id'],
                    'stage'               => 'siap_dijadwalkan',
                    'dosen_pembimbing_id' => $ids['dosen1Id'],
                    'catatan'             => 'Diverifikasi langsung oleh admin.',
                ];
                $resOk = TestRuntime::run(function () {
                    (new AdminPendaftaranSempro())->store();
                });
                BackendTestCase::assertEquals('/admin/sempro/pendaftaran/' . $ids['ta1Id'], $resOk->redirectUrl);
                BackendTestCase::assertEquals('Pendaftaran seminar proposal berhasil ditambahkan.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals('seminar_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-ADM-PSEM-004',
            'group'    => 'admin-pendaftaran-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'update() dapat mengubah pembimbing/tahapan dan memblokir penurunan status bila sudah ada jadwal sempro aktif',
            'target'   => 'AdminPendaftaranSempro::update(), AdminPendaftaranSemproModel::updateRegistration()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPendaftaranSemproState('pengajuan_seminar', false);

                // Update stage ke siap_dijadwalkan dan ganti dosen2
                $_POST = [
                    'stage'               => 'siap_dijadwalkan',
                    'dosen_pembimbing_id' => $ids['dosen2Id'],
                    'catatan'             => 'Update pembimbing & status.',
                ];
                $resOk = TestRuntime::run(function () use ($ids) {
                    (new AdminPendaftaranSempro())->update($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/admin/sempro/pendaftaran/' . $ids['ta1Id'], $resOk->redirectUrl);
                BackendTestCase::assertEquals($ids['dosen2Id'], $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['dosen_pembimbing_id']);
                BackendTestCase::assertEquals('seminar_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // Tambahkan jadwal sempro aktif -> turunkan status ke menunggu_verifikasi harus ditolak
                seedAdminPendaftaranSemproState('seminar_proposal', true);
                $_POST = [
                    'stage'               => 'menunggu_verifikasi',
                    'dosen_pembimbing_id' => $ids['dosen1Id'],
                ];
                $resBlocked = TestRuntime::run(function () use ($ids) {
                    (new AdminPendaftaranSempro())->update($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/admin/sempro/pendaftaran/' . $ids['ta1Id'] . '/edit', $resBlocked->redirectUrl);
                $errs = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(str_contains(implode(' ', $errs), 'jadwal seminar proposal aktif'));
            },
        ],
        [
            'id'       => 'TC-ADM-PSEM-005',
            'group'    => 'admin-pendaftaran-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'delete() mereset status ke bimbingan_proposal + mengosongkan draft, dan menolak hapus jika sudah ada jadwal sempro',
            'target'   => 'AdminPendaftaranSempro::delete(), AdminPendaftaranSemproModel::deleteRegistration()',
            'run'      => function (): void {
                // 1. Jika ada jadwal sempro -> ditolak
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPendaftaranSemproState('seminar_proposal', true);
                $resBlocked = TestRuntime::run(function () use ($ids) {
                    (new AdminPendaftaranSempro())->delete($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/admin/sempro/pendaftaran', $resBlocked->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'memiliki jadwal seminar proposal'));

                // 2. Tanpa jadwal -> berhasil reset
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPendaftaranSemproState('pengajuan_seminar', false);
                $resOk = TestRuntime::run(function () use ($ids) {
                    (new AdminPendaftaranSempro())->delete($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/admin/sempro/pendaftaran', $resOk->redirectUrl);
                BackendTestCase::assertEquals('Data pendaftaran seminar proposal berhasil dihapus.', Auth::pullFlash('success'));
                BackendTestCase::assertEquals('bimbingan_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);
                BackendTestCase::assertNull($GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['draft_proposal']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-pendaftaran-sempro';
    require dirname(__DIR__) . '/run.php';
}

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PengajuanSempro.php';
require_once dirname(__DIR__, 3) . '/models/DosenPengajuanSemproModel.php';

function seedDosenPengajuanSemproState(string $status = 'pengajuan_seminar', int $acceptedBimbingan = 3): array
{
    global $conn;
    $now      = date('Y-m-d H:i:s');
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $dosen2Id = '44444444-4444-4444-8444-444444444402';
    $mhs1Id   = '55555555-5555-4555-8555-555555555501';
    $mhs2Id   = '55555555-5555-4555-8555-555555555502';
    $tahunId  = '88888888-8888-4888-8888-888888888801';
    $pemb1Id  = '66666666-6666-4666-8666-666666666601';
    $ta1Id    = '77777777-7777-4777-8777-777777777701';
    $taOther  = '77777777-7777-4777-8777-777777777709';

    $conn->tables['pembimbing'][$pemb1Id] = [
        'id'           => $pemb1Id,
        'dosen_id'     => $dosen1Id,
        'mahasiswa_id' => $mhs1Id,
        'created_at'   => $now,
        'deleted_at'   => null,
    ];

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Klasifikasi Serangan Siber Kampus',
        'sub_judul'           => 'Studi Kasus',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $status,
        'draft_proposal'      => 'https://storage.spirit.local/draft-ok.pdf',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['tugas_akhir'][$taOther] = [
        'id'                  => $taOther,
        'mahasiswa_id'        => $mhs2Id,
        'topik_dosen_id'      => null,
        'judul'               => 'TA Milik Dosen Lain',
        'sub_judul'           => '',
        'abstrak'             => '',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen2Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'pengajuan_seminar',
        'draft_proposal'      => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['log_tugas_akhir']['log-sub-001'] = [
        'id'             => 'log-sub-001',
        'tugas_akhir_id' => $ta1Id,
        'user_id'        => '22222222-2222-4222-8222-222222222204',
        'tipe'           => 'sempro',
        'aktivitas'      => 'Pengajuan Mau Seminar Proposal',
        'status_lama'    => 'bimbingan_proposal',
        'status_baru'    => 'pengajuan_seminar',
        'keterangan'     => 'Diajukan oleh mahasiswa.',
        'created_at'     => $now,
    ];

    for ($i = 1; $i <= $acceptedBimbingan; $i++) {
        $bid = sprintf('bbbbbbbb-bbbb-4bbb-8bbb-1000000000%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => $pemb1Id,
            'tugas_akhir_id'    => $ta1Id,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'sempro',
            'tanggal_bimbingan' => $now,
            'topik_bimbingan'   => 'Bimbingan #' . $i,
            'catatan'           => null,
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    return ['ta1Id' => $ta1Id, 'taOther' => $taOther, 'dosen1Id' => $dosen1Id];
}

function getDosenPengajuanSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-DSN-PSEM-001',
            'group'    => 'dosen-pengajuan-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses Pengajuan Sempro Dosen tanpa login redirect ke /login dan role non-dosen ditolak 403',
            'target'   => 'PengajuanSempro::__construct() [controllers/dosen/PengajuanSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new PengajuanSempro();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['admin', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new PengajuanSempro();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-DSN-PSEM-002',
            'group'    => 'dosen-pengajuan-sempro',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'detail() mengembalikan 404 untuk UUID tidak valid maupun tugas akhir mahasiswa bimbingan dosen lain (Anti-IDOR)',
            'target'   => 'PengajuanSempro::detail(), DosenPengajuanSemproModel::getRequestDetail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenPengajuanSemproState();

                $resInvalid = TestRuntime::run(function () {
                    (new PengajuanSempro())->detail('invalid-uuid');
                });
                BackendTestCase::assertEquals(404, $resInvalid->statusCode);

                $resOther = TestRuntime::run(function () use ($ids) {
                    (new PengajuanSempro())->detail($ids['taOther']);
                });
                BackendTestCase::assertEquals(404, $resOther->statusCode);
            },
        ],
        [
            'id'       => 'TC-DSN-PSEM-003',
            'group'    => 'dosen-pengajuan-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'approve() menolak bila bimbingan < minimum dan menyetujui pengajuan saat syarat bimbingan terpenuhi',
            'target'   => 'PengajuanSempro::approve(), DosenPengajuanSemproModel::approveSubmission()',
            'run'      => function (): void {
                // 1. Bimbingan hanya 2 -> ditolak model
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenPengajuanSemproState('pengajuan_seminar', 2);
                $_POST = ['catatan' => 'Coba setujui'];
                $resMin = TestRuntime::run(function () use ($ids) {
                    (new PengajuanSempro())->approve($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/pengajuan/' . $ids['ta1Id'], $resMin->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), '2/3'));

                // 2. Bimbingan 3 -> disetujui dan log tertulis
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenPengajuanSemproState('pengajuan_seminar', 3);
                $_POST = ['catatan' => 'Disetujui untuk seminar proposal.'];
                $resOk = TestRuntime::run(function () use ($ids) {
                    (new PengajuanSempro())->approve($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/pengajuan/' . $ids['ta1Id'], $resOk->redirectUrl);
                BackendTestCase::assertEquals('Pengajuan maju seminar proposal berhasil disetujui.', Auth::pullFlash('success'));

                $detail = (new DosenPengajuanSemproModel())->getRequestDetail($ids['ta1Id'], $ids['dosen1Id']);
                BackendTestCase::assertEquals('disetujui', $detail['status_key'] ?? null);
            },
        ],
        [
            'id'       => 'TC-DSN-PSEM-004',
            'group'    => 'dosen-pengajuan-sempro',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'reject() wajib menyertakan catatan dan mengembalikan status tugas_akhir ke bimbingan_proposal',
            'target'   => 'PengajuanSempro::reject(), DosenPengajuanSemproModel::rejectSubmission()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedDosenPengajuanSemproState('pengajuan_seminar', 3);

                // Catatan kosong -> ditolak validasi
                $_POST = ['catatan' => '   '];
                $resEmpty = TestRuntime::run(function () use ($ids) {
                    (new PengajuanSempro())->reject($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/pengajuan/' . $ids['ta1Id'], $resEmpty->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'Catatan penolakan wajib diisi'));
                BackendTestCase::assertEquals('pengajuan_seminar', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // Catatan valid -> status kembali ke bimbingan_proposal
                $_POST = ['catatan' => 'Lengkapi metode evaluasi model.'];
                $resOk = TestRuntime::run(function () use ($ids) {
                    (new PengajuanSempro())->reject($ids['ta1Id']);
                });
                BackendTestCase::assertEquals('/dosen/sempro/pengajuan/' . $ids['ta1Id'], $resOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'ditolak'));
                BackendTestCase::assertEquals('bimbingan_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=dosen-pengajuan-sempro';
    require dirname(__DIR__) . '/run.php';
}

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/PendaftaranSempro.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaPendaftaranSemproModel.php';

function seedMhsPendaftaranSemproState(string $status = 'bimbingan_proposal', int $acceptedBimbingan = 3, ?string $draft = 'https://storage.spirit.local/draft-v1.pdf'): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $mhs2Id    = '55555555-5555-4555-8555-555555555502';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $pembId    = '66666666-6666-4666-8666-666666666601';
    $ta1Id     = '77777777-7777-4777-8777-777777777701';
    $ta2Id     = '77777777-7777-4777-8777-777777777702';

    $conn->tables['tahun_akademik'][$tahunId]['open_sempro']  = date('Y-m-d H:i:s', strtotime('-7 days'));
    $conn->tables['tahun_akademik'][$tahunId]['close_sempro'] = date('Y-m-d H:i:s', strtotime('+14 days'));

    $conn->tables['pembimbing'][$pembId] = [
        'id'           => $pembId,
        'dosen_id'     => $dosen1Id,
        'mahasiswa_id' => $mhs1Id,
        'created_at'   => $now,
        'deleted_at'   => null,
    ];

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Sistem Verifikasi Seminar Proposal',
        'sub_judul'           => 'Studi Kasus Kampus',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $status,
        'draft_proposal'      => $draft,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    // Mahasiswa 2 (di luar kelompok mahasiswa 1 — dipakai untuk uji SEC-04 IDOR)
    $conn->tables['tugas_akhir'][$ta2Id] = [
        'id'                  => $ta2Id,
        'mahasiswa_id'        => $mhs2Id,
        'topik_dosen_id'      => null,
        'judul'               => 'TA Mahasiswa Lain',
        'sub_judul'           => '',
        'abstrak'             => '',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'pengajuan_seminar',
        'draft_proposal'      => 'https://storage.spirit.local/other.pdf',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    for ($i = 1; $i <= $acceptedBimbingan; $i++) {
        $bid = sprintf('bbbbbbbb-bbbb-4bbb-8bbb-0000000000%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => $pembId,
            'tugas_akhir_id'    => $ta1Id,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'sempro',
            'tanggal_bimbingan' => $now,
            'topik_bimbingan'   => 'Bimbingan ke-' . $i,
            'catatan'           => null,
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    return [
        'mhs1Id'  => $mhs1Id,
        'mhs2Id'  => $mhs2Id,
        'ta1Id'   => $ta1Id,
        'ta2Id'   => $ta2Id,
        'tahunId' => $tahunId,
    ];
}

function getMahasiswaPendaftaranSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-PSEM-001',
            'group'    => 'mahasiswa-pendaftaran-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses Pendaftaran Sempro tanpa login redirect ke /login dan non-mahasiswa ditolak 403',
            'target'   => 'MahasiswaPendaftaranSempro::__construct() [controllers/mahasiswa/PendaftaranSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest = TestRuntime::run(function () {
                    new MahasiswaPendaftaranSempro();
                });
                BackendTestCase::assertEquals('/login', $resGuest->redirectUrl);

                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resRole = TestRuntime::run(function () {
                        new MahasiswaPendaftaranSempro();
                    });
                    BackendTestCase::assertEquals(403, $resRole->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-MHS-PSEM-002',
            'group'    => 'mahasiswa-pendaftaran-sempro',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'Periode pendaftaran sempro yang sudah ditutup memblokir ajukan() dan daftar()',
            'target'   => 'MahasiswaPendaftaranSempro::ajukan(), daftar()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $ids = seedMhsPendaftaranSemproState();
                $GLOBALS['conn']->tables['tahun_akademik'][$ids['tahunId']]['close_sempro'] = '2020-01-01 00:00:00';

                $resAjukan = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->ajukan();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resAjukan->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'telah ditutup'));

                $_POST = ['anggota_kelompok' => [$ids['mhs1Id']]];
                $resDaftar = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->daftar();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resDaftar->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'telah ditutup'));

                // Periode belum diatur (open_sempro / close_sempro null) -> blokir ajukan() dan daftar()
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $idsUnset = seedMhsPendaftaranSemproState();
                $GLOBALS['conn']->tables['tahun_akademik'][$idsUnset['tahunId']]['open_sempro'] = null;
                $GLOBALS['conn']->tables['tahun_akademik'][$idsUnset['tahunId']]['close_sempro'] = null;

                $resUnsetAjukan = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->ajukan();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resUnsetAjukan->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'belum diatur'));

                $_POST = ['anggota_kelompok' => [$idsUnset['mhs1Id']]];
                $resUnsetDaftar = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->daftar();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resUnsetDaftar->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'belum diatur'));
            },
        ],
        [
            'id'       => 'TC-MHS-PSEM-003',
            'group'    => 'mahasiswa-pendaftaran-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'ajukan() menolak jika bimbingan < 3 dan berhasil memindahkan status ke pengajuan_seminar jika >= 3',
            'target'   => 'MahasiswaPendaftaranSempro::ajukan(), MahasiswaPendaftaranSemproModel::ajukanSeminar()',
            'run'      => function (): void {
                // 1. Bimbingan baru 2 -> ditolak
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $ids = seedMhsPendaftaranSemproState('bimbingan_proposal', 2);

                $resFail = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->ajukan();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resFail->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), '2/3'));
                BackendTestCase::assertEquals('bimbingan_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // 2. Bimbingan 3 -> berhasil ajukan
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $ids = seedMhsPendaftaranSemproState('bimbingan_proposal', 3);

                $resOk = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->ajukan();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil dikirim'));
                BackendTestCase::assertEquals('pengajuan_seminar', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-MHS-PSEM-004',
            'group'    => 'mahasiswa-pendaftaran-sempro',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => '[SEC-04] daftar() menolak ID mahasiswa di luar kelompok/belum disetujui dan memfinalisasi peserta terverifikasi',
            'target'   => 'MahasiswaPendaftaranSempro::daftar(), MahasiswaPendaftaranSemproModel::daftarSeminar()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $ids = seedMhsPendaftaranSemproState('pengajuan_seminar', 3);

                // Tandai persetujuan pembimbing untuk mahasiswa 1
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['sempro_approval_status'] = 'disetujui';
                $GLOBALS['conn']->tables['log_tugas_akhir']['log-approve-001'] = [
                    'id'             => 'log-approve-001',
                    'tugas_akhir_id' => $ids['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'sempro',
                    'aktivitas'      => 'Pengajuan seminar disetujui pembimbing',
                    'status_lama'    => 'pengajuan_seminar',
                    'status_baru'    => 'pengajuan_seminar',
                    'keterangan'     => 'Silakan daftar sempro.',
                    'created_at'     => date('Y-m-d H:i:s'),
                ];

                // 1. Tampering SEC-04: menyisipkan ID mahasiswa 2 yang bukan bagian dari kelompok mahasiswa 1
                $_POST = ['anggota_kelompok' => [$ids['mhs1Id'], $ids['mhs2Id']]];
                $resIdor = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->daftar();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resIdor->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tidak termasuk dalam kelompok'));
                BackendTestCase::assertEquals('pengajuan_seminar', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // 2. Pendaftaran valid hanya mahasiswa 1
                $_POST = ['anggota_kelompok' => [$ids['mhs1Id']]];
                $resOk = TestRuntime::run(function () {
                    (new MahasiswaPendaftaranSempro())->daftar();
                });
                BackendTestCase::assertEquals('/mahasiswa/sempro/pendaftaran', $resOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil dikirim'));
                BackendTestCase::assertEquals('seminar_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-MHS-PSEM-005',
            'group'    => 'mahasiswa-pendaftaran-sempro',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Riwayat penolakan pembimbing menaikkan min_bimbingan menjadi 4 dan mewajibkan draft terbaru setelah penolakan',
            'target'   => 'MahasiswaPendaftaranSemproModel::getGroupMembersWithVerification()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $ids = seedMhsPendaftaranSemproState('bimbingan_proposal', 3, 'https://storage.spirit.local/old-draft.pdf');
                $pastUpload = date('Y-m-d H:i:s', time() - 7200);
                $rejectTime = date('Y-m-d H:i:s', time() - 3600);

                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['updated_at'] = $rejectTime;
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['draft_proposal_updated_at'] = $pastUpload;
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['sempro_rejection_count'] = 1;
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['sempro_last_rejected_at'] = $rejectTime;
                $GLOBALS['conn']->tables['log_tugas_akhir']['log-up-old'] = [
                    'id'             => 'log-up-old',
                    'tugas_akhir_id' => $ids['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222204',
                    'tipe'           => 'sempro',
                    'aktivitas'      => 'Unggah draft proposal',
                    'status_lama'    => 'bimbingan_proposal',
                    'status_baru'    => 'bimbingan_proposal',
                    'keterangan'     => 'Draft awal',
                    'created_at'     => $pastUpload,
                ];
                $GLOBALS['conn']->tables['log_tugas_akhir']['log-rej-001'] = [
                    'id'             => 'log-rej-001',
                    'tugas_akhir_id' => $ids['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222202',
                    'tipe'           => 'sempro',
                    'aktivitas'      => 'Pengajuan seminar ditolak pembimbing',
                    'status_lama'    => 'pengajuan_seminar',
                    'status_baru'    => 'bimbingan_proposal',
                    'keterangan'     => 'Perlu perbaikan Bab III.',
                    'created_at'     => $rejectTime,
                ];

                $model = new MahasiswaPendaftaranSemproModel();
                $members = $model->getGroupMembersWithVerification($ids['mhs1Id'], null, $ids['tahunId']);
                BackendTestCase::assertEquals(1, count($members));
                BackendTestCase::assertEquals(4, $members[0]['min_bimbingan']);
                BackendTestCase::assertFalse($members[0]['bimbingan_cukup']);
                BackendTestCase::assertFalse($members[0]['draft_terbaru']);
                BackendTestCase::assertTrue($members[0]['pernah_ditolak']);
            },
        ],
        [
            'id'       => 'TC-MHS-PSEM-006',
            'group'    => 'mahasiswa-pendaftaran-sempro',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Penolakan penguji memakai min_bimbingan_baru dari jadwal/snapshot dan bertambah jika ada penolakan pembimbing berikutnya',
            'target'   => 'MahasiswaPendaftaranSemproModel::getGroupMembersWithVerification() [examiner retake threshold]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $ids = seedMhsPendaftaranSemproState('bimbingan_proposal', 5, 'https://storage.spirit.local/draft-retake.pdf');
                $examinerRejTime = date('Y-m-d H:i:s', time() - 3600);
                $advisorRejTime  = date('Y-m-d H:i:s', time() - 1800);
                $latestUpload    = date('Y-m-d H:i:s', time() - 600);

                // 1. Penolakan penguji dengan min_bimbingan_baru = 6 pada result_snapshot jadwal
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['draft_proposal_updated_at'] = $latestUpload;
                $GLOBALS['conn']->tables['jadwal']['jad-exm-rej'] = [
                    'id'                => 'jad-exm-rej',
                    'tugas_akhir_id'    => $ids['ta1Id'],
                    'tahun_akademik_id' => $ids['tahunId'],
                    'lokasi_id'         => 1,
                    'type'              => 'sempro',
                    'status'            => false,
                    'final_decision'    => 'tidak_lulus',
                    'needs_reschedule'  => true,
                    'session_closed'    => $examinerRejTime,
                    'result_snapshot'   => json_encode(['min_bimbingan_baru' => 6]),
                    'created_at'        => $examinerRejTime,
                    'updated_at'        => $examinerRejTime,
                    'deleted_at'        => null,
                ];
                $GLOBALS['conn']->tables['log_tugas_akhir']['log-up-new'] = [
                    'id'             => 'log-up-new',
                    'tugas_akhir_id' => $ids['ta1Id'],
                    'user_id'        => '22222222-2222-4222-8222-222222222204',
                    'tipe'           => 'sempro',
                    'aktivitas'      => 'Unggah draft proposal',
                    'status_lama'    => 'bimbingan_proposal',
                    'status_baru'    => 'bimbingan_proposal',
                    'keterangan'     => 'Draft baru',
                    'created_at'     => $latestUpload,
                ];

                $model = new MahasiswaPendaftaranSemproModel();
                $members1 = $model->getGroupMembersWithVerification($ids['mhs1Id'], null, $ids['tahunId']);
                BackendTestCase::assertEquals(6, $members1[0]['min_bimbingan']);
                BackendTestCase::assertFalse($members1[0]['bimbingan_cukup']);
                BackendTestCase::assertTrue($members1[0]['draft_terbaru']);

                // 2. Tambah 1 penolakan pembimbing setelah penolakan penguji -> min_bimbingan naik menjadi 7
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['sempro_rejection_count'] = 1;
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['sempro_last_rejected_at'] = $advisorRejTime;
                $members2 = $model->getGroupMembersWithVerification($ids['mhs1Id'], null, $ids['tahunId']);
                BackendTestCase::assertEquals(7, $members2[0]['min_bimbingan']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mahasiswa-pendaftaran-sempro';
    require dirname(__DIR__) . '/run.php';
}

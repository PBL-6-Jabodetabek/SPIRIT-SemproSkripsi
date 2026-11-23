<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilSeminar.php';
require_once dirname(__DIR__, 3) . '/models/AdminPenilaianSemproModel.php';

function seedAdminPenilaianSemproState(string $statusTa = 'seminar_proposal', bool $withChair = true): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $taId      = '77777777-7777-4777-8777-777777777701';
    $jadwalId  = '99999999-9999-4999-8999-999999999911';
    $pembId    = '66666666-6666-4666-8666-666666666601';
    $comp1Id   = 'aaaaaaa1-aaaa-4aaa-8aaa-aaaaaaaaaa01';
    $comp2Id   = 'aaaaaaa1-aaaa-4aaa-8aaa-aaaaaaaaaa02';
    $rubrikId  = '99999999-9999-4999-8999-999999999901';

    $conn->tables['tahun_akademik'][$tahunId]['min_sempro'] = 70;
    $conn->tables['komponen_penilaian'][$comp1Id] = [
        'id'         => $comp1Id,
        'rubrik_id'  => $rubrikId,
        'nama'       => 'Presentasi Proposal',
        'bobot'      => 0.5,
        'max_nilai'  => 50,
        'created_at' => $now,
        'updated_at' => null,
        'deleted_at' => null,
    ];
    $conn->tables['komponen_penilaian'][$comp2Id] = [
        'id'         => $comp2Id,
        'rubrik_id'  => $rubrikId,
        'nama'       => 'Penguasaan Materi',
        'bobot'      => 0.5,
        'max_nilai'  => 50,
        'created_at' => $now,
        'updated_at' => null,
        'deleted_at' => null,
    ];

    $conn->tables['pembimbing'][$pembId] = [
        'id'           => $pembId,
        'dosen_id'     => $dosen1Id,
        'mahasiswa_id' => $mhs1Id,
        'created_at'   => $now,
        'deleted_at'   => null,
    ];

    $conn->tables['tugas_akhir'][$taId] = [
        'id'                  => $taId,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Sistem Monitoring Penilaian Seminar Proposal',
        'sub_judul'           => 'Studi Kasus Kampus',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $statusTa,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    for ($i = 1; $i <= 3; $i++) {
        $bid = sprintf('bbbbbbb3-bbbb-4bbb-8bbb-0000000000%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => $pembId,
            'tugas_akhir_id'    => $taId,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'sempro',
            'tanggal_bimbingan' => '2026-11-0' . $i,
            'topik_bimbingan'   => 'Bimbingan ' . $i,
            'catatan'           => null,
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    $conn->tables['jadwal'][$jadwalId] = [
        'id'                => $jadwalId,
        'tugas_akhir_id'    => $taId,
        'lokasi_id'         => 3,
        'status'            => true,
        'type'              => 'sempro',
        'tahun_akademik_id' => $tahunId,
        'tanggal'           => '2026-11-20',
        'waktu_mulai'       => '09:00',
        'waktu_selesai'     => '10:30',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];

    if ($withChair) {
        $conn->tables['penguji']['pg-chair-001'] = [
            'id'             => 'pg-chair-001',
            'tugas_akhir_id' => $taId,
            'dosen_id'       => $dosen1Id,
            'kategori'       => 'sempro',
            'peran'          => 'ketua',
            'created_at'     => $now,
            'deleted_at'     => null,
        ];
        $conn->tables['penguji']['pg-member-001'] = [
            'id'             => 'pg-member-001',
            'tugas_akhir_id' => $taId,
            'dosen_id'       => $dosen2Id,
            'kategori'       => 'sempro',
            'peran'          => 'anggota',
            'created_at'     => $now,
            'deleted_at'     => null,
        ];
    }

    return compact('tahunId', 'mhs1Id', 'dosen1Id', 'dosen2Id', 'taId', 'jadwalId', 'comp1Id', 'comp2Id');
}

function getAdminPenilaianSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-PNS-001',
            'group'    => 'admin-penilaian-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses Admin Penilaian Sempro & Hasil Seminar menegakkan RBAC (/login & 403 non-admin) dan merender halaman untuk admin',
            'target'   => 'AdminPenilaianSemproController::__construct(), AdminHasilSeminarController::__construct(), index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resGuest1 = TestRuntime::run(fn () => new AdminPenilaianSemproController());
                BackendTestCase::assertEquals('/login', $resGuest1->redirectUrl);
                $resGuest2 = TestRuntime::run(fn () => new AdminHasilSeminarController());
                BackendTestCase::assertEquals('/login', $resGuest2->redirectUrl);

                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $r1 = TestRuntime::run(fn () => new AdminPenilaianSemproController());
                    BackendTestCase::assertEquals(403, $r1->statusCode);
                    $r2 = TestRuntime::run(fn () => new AdminHasilSeminarController());
                    BackendTestCase::assertEquals(403, $r2->statusCode);
                }

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $resHasil = TestRuntime::run(fn () => (new AdminHasilSeminarController())->index());
                BackendTestCase::assertEquals(200, $resHasil->statusCode);
                BackendTestCase::assertTrue(strlen($resHasil->body) > 0);
            },
        ],
        [
            'id'       => 'TC-ADM-PNS-002',
            'group'    => 'admin-penilaian-sempro',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Guard UUID tidak valid/tidak ditemukan mengembalikan 404 pada detail/edit/update/delete dan flash error pada store()',
            'target'   => 'AdminPenilaianSemproController::detail(), edit(), update(), delete(), store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');

                $rDetail = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->detail('invalid-uuid'));
                BackendTestCase::assertEquals(404, $rDetail->statusCode);

                $rEdit = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->edit('invalid-uuid'));
                BackendTestCase::assertEquals(404, $rEdit->statusCode);

                $rUpdate = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->update('invalid-uuid'));
                BackendTestCase::assertEquals(404, $rUpdate->statusCode);

                $rDelete = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->delete('invalid-uuid'));
                BackendTestCase::assertEquals(404, $rDelete->statusCode);

                $_POST = ['jadwal_id' => 'bukan-uuid'];
                $rStore = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->store());
                BackendTestCase::assertEquals('/admin/sempro/penilaian/create', $rStore->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'wajib dipilih'));
            },
        ],
        [
            'id'       => 'TC-ADM-PNS-003',
            'group'    => 'admin-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'getSummaryAndList() dan index() menghitung ringkasan penilaian, mendukung filter status/pencarian, dan menampilkan jadwal creatable',
            'target'   => 'AdminPenilaianSemproModel::getSummaryAndList(), getCreatableScheduleOptions(), AdminPenilaianSemproController::index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPenilaianSemproState();

                $model = new AdminPenilaianSemproModel();
                $data = $model->getSummaryAndList();
                BackendTestCase::assertEquals(1, $data['summary']['total']);
                BackendTestCase::assertEquals(1, $data['summary']['belum']);
                BackendTestCase::assertEquals('belum', $data['items'][0]['assessment_key']);
                BackendTestCase::assertEquals(1, count($model->getCreatableScheduleOptions()));

                $filtered = $model->getSummaryAndList(['q' => 'Monitoring', 'status' => 'belum']);
                BackendTestCase::assertEquals(1, count($filtered['items']));

                $emptyFilter = $model->getSummaryAndList(['status' => 'selesai']);
                BackendTestCase::assertEquals(0, count($emptyFilter['items']));

                $_GET = [];
                $resIdx = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->index());
                BackendTestCase::assertEquals(200, $resIdx->statusCode);
                BackendTestCase::assertTrue(str_contains($resIdx->body, 'Sistem Monitoring Penilaian Seminar Proposal'));
            },
        ],
        [
            'id'       => 'TC-ADM-PNS-004',
            'group'    => 'admin-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'store() mode draft menyimpan nilai parsial & catatan revisi tanpa menutup jadwal',
            'target'   => 'AdminPenilaianSemproController::store(), AdminPenilaianSemproModel::saveAssessment()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPenilaianSemproState();

                $_POST = [
                    'jadwal_id' => $ids['jadwalId'],
                    'mode'      => 'draft',
                    'scores'    => [
                        $ids['taId'] => [
                            $ids['comp1Id'] => '42',
                            $ids['comp2Id'] => '',
                        ],
                    ],
                    'revision'  => [
                        $ids['taId'] => 'Perjelas batasan masalah Bab I.',
                    ],
                ];

                $res = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->store());
                BackendTestCase::assertEquals('/admin/sempro/penilaian/' . $ids['jadwalId'], $res->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'Draft penilaian'));

                $detail = (new AdminPenilaianSemproModel())->getDetailByJadwalId($ids['jadwalId']);
                BackendTestCase::assertNotNull($detail);
                BackendTestCase::assertEquals('draft', $detail['assessment_key']);
                BackendTestCase::assertFalse($detail['is_closed']);
                BackendTestCase::assertEquals('42', $detail['members'][0]['scores'][$ids['comp1Id']]);
                BackendTestCase::assertTrue($GLOBALS['conn']->tables['jadwal'][$ids['jadwalId']]['status']);
            },
        ],
        [
            'id'       => 'TC-ADM-PNS-005',
            'group'    => 'admin-penilaian-sempro',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'store() mode final memvalidasi kelengkapan & batas skor [0, max_nilai] lalu memfinalisasi Diterima (revisi_proposal)',
            'target'   => 'AdminPenilaianSemproController::store(), AdminPenilaianSemproModel::saveAssessment()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPenilaianSemproState();

                // 1. Skor melebihi max_nilai (50) -> ditolak
                $_POST = [
                    'jadwal_id' => $ids['jadwalId'],
                    'mode'      => 'final',
                    'scores'    => [
                        $ids['taId'] => [
                            $ids['comp1Id'] => '55',
                            $ids['comp2Id'] => '40',
                        ],
                    ],
                    'revision'  => [$ids['taId'] => ''],
                ];
                $resOver = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->store());
                BackendTestCase::assertEquals('/admin/sempro/penilaian/create?jadwal_id=' . $ids['jadwalId'], $resOver->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'antara 0 hingga 50'));

                // 2. Komponen kosong pada mode final -> ditolak
                $_POST['scores'][$ids['taId']][$ids['comp1Id']] = '40';
                $_POST['scores'][$ids['taId']][$ids['comp2Id']] = '';
                $resMissing = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->store());
                BackendTestCase::assertEquals('/admin/sempro/penilaian/create?jadwal_id=' . $ids['jadwalId'], $resMissing->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'wajib diisi'));

                // 3. Skor lengkap 40 + 40 = 80 (>= min_sempro 70) -> final Diterima
                $_POST['scores'][$ids['taId']][$ids['comp2Id']] = '40';
                $_POST['revision'][$ids['taId']] = 'Perbaiki format sitasi.';
                $resOk = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->store());
                BackendTestCase::assertEquals('/admin/sempro/penilaian/' . $ids['jadwalId'], $resOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil disimpan'));

                BackendTestCase::assertEquals('revisi_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status']);
                BackendTestCase::assertFalse($GLOBALS['conn']->tables['jadwal'][$ids['jadwalId']]['status']);

                $detail = (new AdminPenilaianSemproModel())->getDetailByJadwalId($ids['jadwalId']);
                BackendTestCase::assertTrue($detail['is_closed']);
                BackendTestCase::assertEquals('selesai', $detail['assessment_key']);
                BackendTestCase::assertEquals(80.0, (float) $detail['members'][0]['total_score']);
                BackendTestCase::assertEquals('Diterima', $detail['members'][0]['status_hasil']);
            },
        ],
        [
            'id'       => 'TC-ADM-PNS-006',
            'group'    => 'admin-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'update() dapat mengubah hasil final menjadi Tidak Diterima (min_bimbingan_baru = 4), menolak downgrade ke draft, dan memblokir jika sudah tahap skripsi',
            'target'   => 'AdminPenilaianSemproController::update(), AdminPenilaianSemproModel::saveAssessment()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPenilaianSemproState();
                $adminUid = (string) Auth::user()['id'];

                $model = new AdminPenilaianSemproModel();
                $model->saveAssessment($ids['jadwalId'], $adminUid, [
                    $ids['taId'] => [$ids['comp1Id'] => '40', $ids['comp2Id'] => '40'],
                ], [$ids['taId'] => 'Awal'], 'final', true);

                // 1. Coba downgrade penilaian final ke draft -> ditolak
                $_POST = [
                    'mode'     => 'draft',
                    'scores'   => [$ids['taId'] => [$ids['comp1Id'] => '30', $ids['comp2Id'] => '30']],
                    'revision' => [$ids['taId'] => 'Draft'],
                ];
                $resDowngrade = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->update($ids['jadwalId']));
                BackendTestCase::assertEquals('/admin/sempro/penilaian/' . $ids['jadwalId'] . '/edit', $resDowngrade->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tidak dapat dikembalikan menjadi draft'));

                // 2. Update nilai final menjadi 30 + 30 = 60 (< 70) -> Tidak Diterima, status bimbingan_proposal, min_bimbingan_baru = 4
                $_POST['mode'] = 'final';
                $_POST['revision'][$ids['taId']] = 'Perlu mengulang bimbingan dan seminar.';
                $resFailScore = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->update($ids['jadwalId']));
                BackendTestCase::assertEquals('/admin/sempro/penilaian/' . $ids['jadwalId'], $resFailScore->redirectUrl);
                BackendTestCase::assertEquals('bimbingan_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status']);

                $detail = $model->getDetailByJadwalId($ids['jadwalId']);
                BackendTestCase::assertEquals('Tidak Diterima', $detail['members'][0]['status_hasil']);
                BackendTestCase::assertEquals(4, $detail['members'][0]['min_bimbingan_baru']);

                // 3. Jika mahasiswa sudah tahap bimbingan_skripsi -> update ditolak
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status'] = 'bimbingan_skripsi';
                $resLocked = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->update($ids['jadwalId']));
                BackendTestCase::assertEquals('/admin/sempro/penilaian/' . $ids['jadwalId'] . '/edit', $resLocked->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tahap skripsi'));
            },
        ],
        [
            'id'       => 'TC-ADM-PNS-007',
            'group'    => 'admin-penilaian-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'delete() menolak jika belum ada penilaian atau sudah tahap skripsi, dan mereset penilaian + membuka kembali jadwal jika valid',
            'target'   => 'AdminPenilaianSemproController::delete(), AdminPenilaianSemproModel::deleteAssessment()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedAdminPenilaianSemproState();
                $adminUid = (string) Auth::user()['id'];

                // 1. Belum ada penilaian -> ditolak flash error
                $resEmpty = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->delete($ids['jadwalId']));
                BackendTestCase::assertEquals('/admin/sempro/penilaian', $resEmpty->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'belum memiliki data penilaian'));

                // 2. Simpan penilaian final lalu ubah status mahasiswa ke bimbingan_skripsi -> ditolak
                $model = new AdminPenilaianSemproModel();
                $model->saveAssessment($ids['jadwalId'], $adminUid, [
                    $ids['taId'] => [$ids['comp1Id'] => '45', $ids['comp2Id'] => '40'],
                ], [$ids['taId'] => 'Baik'], 'final', true);
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status'] = 'bimbingan_skripsi';

                $resLocked = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->delete($ids['jadwalId']));
                BackendTestCase::assertEquals('/admin/sempro/penilaian', $resLocked->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tahap skripsi'));

                // 3. Kembalikan ke revisi_proposal -> delete berhasil, jadwal aktif lagi & status TA kembali seminar_proposal
                $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status'] = 'revisi_proposal';
                $resOk = TestRuntime::run(fn () => (new AdminPenilaianSemproController())->delete($ids['jadwalId']));
                BackendTestCase::assertEquals('/admin/sempro/penilaian', $resOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil dihapus'));
                BackendTestCase::assertTrue($GLOBALS['conn']->tables['jadwal'][$ids['jadwalId']]['status']);
                BackendTestCase::assertEquals('seminar_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['taId']]['status']);

                $detailAfter = $model->getDetailByJadwalId($ids['jadwalId']);
                BackendTestCase::assertEquals('belum', $detailAfter['assessment_key']);
                BackendTestCase::assertFalse($detailAfter['is_closed']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-penilaian-sempro';
    require dirname(__DIR__) . '/run.php';
}

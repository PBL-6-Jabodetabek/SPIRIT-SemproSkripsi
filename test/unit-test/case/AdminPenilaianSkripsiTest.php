<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PenilaianSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/AdminPenilaianSkripsiModel.php';

function seedAdminPenilaianSkripsiState(string $taStatus = 'sidang_skripsi', bool $jadwalAktif = true): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $rubrikId  = '99999999-9999-4999-8999-999999999902';
    $comp1Id   = 'aaaaaaa2-aaaa-4aaa-8aaa-aaaaaaaaaa01';
    $comp2Id   = 'aaaaaaa2-aaaa-4aaa-8aaa-aaaaaaaaaa02';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $ta1Id     = '77777777-7777-4777-8777-777777777901';
    $jadwalId  = '14141414-1414-4141-8141-141414141401';
    $pgChairId = '15151515-1515-4151-8151-151515151501';
    $pgMemId   = '15151515-1515-4151-8151-151515151502';

    $conn->tables['tahun_akademik'][$tahunId]['min_skripsi'] = 75;

    $conn->tables['komponen_penilaian'][$comp1Id] = [
        'id'            => $comp1Id,
        'rubrik_id'     => $rubrikId,
        'nama'          => 'A1. Presentasi & Penguasaan Materi',
        'parameter_uji' => 'A. Pembimbingan Skripsi (NA)',
        'bobot'         => 40,
        'min_nilai'     => 10,
        'max_nilai'     => '40',
        'created_at'    => $now,
        'updated_at'    => null,
        'deleted_at'    => null,
    ];
    $conn->tables['komponen_penilaian'][$comp2Id] = [
        'id'            => $comp2Id,
        'rubrik_id'     => $rubrikId,
        'nama'          => 'B1. Kualitas Sistem & Laporan Skripsi',
        'parameter_uji' => 'B. Ujian Sidang Skripsi (NB)',
        'bobot'         => 60,
        'min_nilai'     => 15,
        'max_nilai'     => '60',
        'created_at'    => $now,
        'updated_at'    => null,
        'deleted_at'    => null,
    ];

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Arsitektur Microservices untuk Sistem Akademik',
        'sub_judul'           => 'Studi Kasus PNJ',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $taStatus,
        'draft_proposal'      => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['jadwal'][$jadwalId] = [
        'id'                => $jadwalId,
        'tugas_akhir_id'    => $ta1Id,
        'tahun_akademik_id' => $tahunId,
        'lokasi_id'         => 1,
        'type'              => 'skripsi',
        'tanggal'           => date('Y-m-d'),
        'waktu_mulai'       => '08:00',
        'waktu_selesai'     => '09:30',
        'status'            => $jadwalAktif,
        'created_at'        => $now,
        'updated_at'        => $now,
        'deleted_at'        => null,
    ];

    $conn->tables['penguji'][$pgChairId] = [
        'id'             => $pgChairId,
        'tugas_akhir_id' => $ta1Id,
        'dosen_id'       => $dosen1Id,
        'kategori'       => 'skripsi',
        'peran'          => 'Ketua Penguji',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];
    $conn->tables['penguji'][$pgMemId] = [
        'id'             => $pgMemId,
        'tugas_akhir_id' => $ta1Id,
        'dosen_id'       => $dosen2Id,
        'kategori'       => 'skripsi',
        'peran'          => 'Anggota Penguji',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];

    for ($i = 1; $i <= 10; $i++) {
        $bid = sprintf('bbbbbbbb-bbbb-4bbb-8bbb-0000000005%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => null,
            'tugas_akhir_id'    => $ta1Id,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'skripsi',
            'tanggal_bimbingan' => date('Y-m-d', strtotime("-{$i} days")),
            'topik_bimbingan'   => "Bimbingan #{$i}",
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    return compact('tahunId', 'rubrikId', 'comp1Id', 'comp2Id', 'mhs1Id', 'dosen1Id', 'dosen2Id', 'ta1Id', 'jadwalId', 'pgChairId', 'pgMemId');
}

function getAdminPenilaianSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-PNSK-001',
            'group'    => 'admin-penilaian-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'AdminPenilaianSkripsiController',
            'title'    => 'RBAC Admin Penilaian Skripsi mengarahkan tamu ke /login, menolak dosen/mahasiswa 403, dan menegakkan guard UUID 404',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new AdminPenilaianSkripsiController())->redirectUrl);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new AdminPenilaianSkripsiController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new AdminPenilaianSkripsiController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                foreach (['detail', 'edit', 'update', 'delete'] as $act) {
                    BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->{$act}('bukan-uuid'))->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-PNSK-002',
            'group'    => 'admin-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P1',
            'target'   => 'AdminPenilaianSkripsiModel::getSummaryAndList(), getCreatableScheduleOptions() & index()/create()',
            'title'    => 'Ringkasan daftar penilaian admin menghitung counter status jadwal, menyediakan opsi jadwal baru, dan merender index/create',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedAdminPenilaianSkripsiState();
                BackendTestCase::loginAs('admin');

                $model = new AdminPenilaianSkripsiModel();
                $data  = $model->getSummaryAndList();
                BackendTestCase::assertEquals(1, $data['summary']['total']);
                BackendTestCase::assertEquals(1, $data['summary']['belum']);
                BackendTestCase::assertEquals(1, count($model->getCreatableScheduleOptions()));

                $rIdx = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rIdx->statusCode);
                BackendTestCase::assertContainsString('Arsitektur Microservices untuk Sistem Akademik', $rIdx->body);

                $_GET = ['jadwal_id' => $seed['jadwalId']];
                $rCreate = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->create());
                BackendTestCase::assertEquals(200, $rCreate->statusCode);
                BackendTestCase::assertContainsString('Penguasaan Materi', $rCreate->body);
            },
        ],
        [
            'id'       => 'TC-ADM-PNSK-003',
            'group'    => 'admin-penilaian-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'AdminPenilaianSkripsiController::store()',
            'title'    => 'store() menolak jadwal tidak valid, komponen kosong saat final, dan skor di luar rentang 0..max_nilai',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedAdminPenilaianSkripsiState();
                BackendTestCase::loginAs('admin');

                // 1) jadwal_id tidak valid
                $_POST = ['jadwal_id' => 'invalid-uuid', 'mode' => 'final'];
                $r1 = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->store());
                BackendTestCase::assertEquals('/admin/skripsi/penilaian/create', $r1->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'wajib dipilih'));

                // 2) Skor kosong saat final
                $_POST = [
                    'jadwal_id' => $seed['jadwalId'],
                    'mode'      => 'final',
                    'scores'    => [$seed['ta1Id'] => [$seed['comp1Id'] => '30', $seed['comp2Id'] => '']],
                ];
                $r2 = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->store());
                BackendTestCase::assertTrue(str_contains((string)$r2->redirectUrl, '/admin/skripsi/penilaian/create'));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'wajib diisi'));

                // 3) Skor di bawah min_nilai (5 < 10)
                $_POST = [
                    'jadwal_id' => $seed['jadwalId'],
                    'mode'      => 'final',
                    'scores'    => [$seed['ta1Id'] => [$seed['comp1Id'] => '5', $seed['comp2Id'] => '40']],
                ];
                TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->store());
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'di bawah batas minimum'));

                // 4) Skor melebihi max_nilai (45 > 40)
                $_POST = [
                    'jadwal_id' => $seed['jadwalId'],
                    'mode'      => 'final',
                    'scores'    => [$seed['ta1Id'] => [$seed['comp1Id'] => '45', $seed['comp2Id'] => '40']],
                ];
                TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->store());
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'melebihi batas'));
            },
        ],
        [
            'id'       => 'TC-ADM-PNSK-004',
            'group'    => 'admin-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminPenilaianSkripsiController::store() (mode draft)',
            'title'    => 'store() mode draft menyimpan skor sementara ke nilai_skripsi tanpa menutup jadwal atau mengubah status tugas_akhir',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedAdminPenilaianSkripsiState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'jadwal_id' => $seed['jadwalId'],
                    'mode'      => 'draft',
                    'scores'    => [$seed['ta1Id'] => [$seed['comp1Id'] => '34', $seed['comp2Id'] => '']],
                    'revision'  => [$seed['ta1Id'] => 'Draft catatan revisi sementara.'],
                ];
                $rDraft = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->store());
                BackendTestCase::assertEquals('/admin/skripsi/penilaian/' . $seed['jadwalId'], $rDraft->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'Draft penilaian sidang skripsi'));
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertTrue((bool)$conn->tables['jadwal'][$seed['jadwalId']]['status']);
                BackendTestCase::assertEquals(1, count($conn->tables['nilai_skripsi']));

                $summary = (new AdminPenilaianSkripsiModel())->getSummaryAndList()['summary'];
                BackendTestCase::assertEquals(1, $summary['draft']);
            },
        ],
        [
            'id'       => 'TC-ADM-PNSK-005',
            'group'    => 'admin-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminPenilaianSkripsiController::store() (final lulus) & detail()',
            'title'    => 'store() final dengan nilai >= min_skripsi memajukan tugas_akhir ke revisi_skripsi, menutup jadwal, dan menyimpan snapshot mutu',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedAdminPenilaianSkripsiState();
                BackendTestCase::loginAs('admin');

                $_POST = [
                    'jadwal_id' => $seed['jadwalId'],
                    'mode'      => 'final',
                    'scores'    => [$seed['ta1Id'] => [$seed['comp1Id'] => '35', $seed['comp2Id'] => '50']],
                    'revision'  => [$seed['ta1Id'] => 'Perbaiki daftar pustaka Bab V.'],
                ];
                $rFinal = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->store());
                BackendTestCase::assertEquals('/admin/skripsi/penilaian/' . $seed['jadwalId'], $rFinal->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil disimpan'));
                BackendTestCase::assertEquals('revisi_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertFalse((bool)$conn->tables['jadwal'][$seed['jadwalId']]['status']);
                BackendTestCase::assertTrue(!empty($conn->tables['jadwal'][$seed['jadwalId']]['session_closed'] ?? null));

                $snap = json_decode((string)($conn->tables['jadwal'][$seed['jadwalId']]['result_snapshot'] ?? ''), true);
                BackendTestCase::assertEquals(85.0, (float)($snap['total_score'] ?? 0));
                BackendTestCase::assertEquals('A', (string)($snap['huruf_mutu'] ?? ''));

                // Render detail()
                $rDet = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->detail($seed['jadwalId']));
                BackendTestCase::assertEquals(200, $rDet->statusCode);
                BackendTestCase::assertContainsString('Arsitektur Microservices untuk Sistem Akademik', $rDet->body);
            },
        ],
        [
            'id'       => 'TC-ADM-PNSK-006',
            'group'    => 'admin-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminPenilaianSkripsiController::edit() & update()',
            'title'    => 'update() final dengan nilai < min_skripsi mengembalikan status ke bimbingan_skripsi dan menghitung min_bimbingan_baru (11)',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedAdminPenilaianSkripsiState();
                BackendTestCase::loginAs('admin');

                // Render edit()
                $rEdit = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->edit($seed['jadwalId']));
                BackendTestCase::assertEquals(200, $rEdit->statusCode);

                // Update dengan total 55 (< 75) -> Tidak Diterima -> bimbingan_skripsi
                $_POST = [
                    'mode'     => 'final',
                    'scores'   => [$seed['ta1Id'] => [$seed['comp1Id'] => '25', $seed['comp2Id'] => '30']],
                    'revision' => [$seed['ta1Id'] => 'Implementasi belum memenuhi spesifikasi.'],
                ];
                $rUpd = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->update($seed['jadwalId']));
                BackendTestCase::assertEquals('/admin/skripsi/penilaian/' . $seed['jadwalId'], $rUpd->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil diperbarui'));
                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                $detail = (new AdminPenilaianSkripsiModel())->getDetailByJadwalId($seed['jadwalId']);
                BackendTestCase::assertNotNull($detail);
                BackendTestCase::assertEquals('Tidak Diterima', $detail['members'][0]['status_hasil']);
                BackendTestCase::assertEquals(55.0, (float)$detail['members'][0]['total_score']);
                BackendTestCase::assertEquals(11, (int)$detail['members'][0]['min_bimbingan_baru']);
            },
        ],
        [
            'id'       => 'TC-ADM-PNSK-007',
            'group'    => 'admin-penilaian-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminPenilaianSkripsiController::delete() & deleteAssessment()',
            'title'    => 'delete() mereset penilaian ke sidang_skripsi + jadwal aktif, dan menolak penghapusan jika mahasiswa sudah berstatus lulus',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedAdminPenilaianSkripsiState();
                BackendTestCase::loginAs('admin');

                // Simpan penilaian final dulu (36 + 52 = 88 -> revisi_skripsi)
                $_POST = [
                    'jadwal_id' => $seed['jadwalId'],
                    'mode'      => 'final',
                    'scores'    => [$seed['ta1Id'] => [$seed['comp1Id'] => '36', $seed['comp2Id'] => '52']],
                    'revision'  => [$seed['ta1Id'] => 'Revisi minor'],
                ];
                TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->store());
                Auth::pullFlash('success');

                // Hapus penilaian -> status kembali sidang_skripsi, jadwal aktif TRUE
                $rDel = TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->delete($seed['jadwalId']));
                BackendTestCase::assertEquals('/admin/skripsi/penilaian', $rDel->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil dihapus'));
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertTrue((bool)$conn->tables['jadwal'][$seed['jadwalId']]['status']);

                // Jika jadwal memiliki penilaian & status mahasiswa sudah lulus -> penghapusan ditolak
                $conn->tables['jadwal'][$seed['jadwalId']]['session_started'] = $conn->tables['jadwal'][$seed['jadwalId']]['session_started'] ?? date('Y-m-d H:i:s');
                $conn->tables['jadwal'][$seed['jadwalId']]['session_closed']  = date('Y-m-d H:i:s');
                $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']          = 'lulus';
                TestRuntime::run(fn() => (new AdminPenilaianSkripsiController())->delete($seed['jadwalId']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak dapat dihapus'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-penilaian-skripsi';
    require dirname(__DIR__) . '/run.php';
}

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/PengajuanSkripsi.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PengajuanSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/DosenPengajuanSkripsiModel.php';

function seedPengajuanSkripsiState(
    int $acceptedBimbingan = 8,
    ?array $sertifikatList = null,
    string $statusTa = 'bimbingan_skripsi',
    bool $withSubmissionLog = true
): array {
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $mhs2Id    = '55555555-5555-4555-8555-555555555502';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $ta1Id     = '77777777-7777-4777-8777-777777777801';
    $ta2Id     = '77777777-7777-4777-8777-777777777802';
    $pb1Id     = '66666666-6666-4666-8666-666666666801';

    $defaultCerts = [
        [
            'key'         => 'mahasiswa/sertifikat/cert-bnsp-01.pdf',
            'name'        => 'Sertifikat BNSP Junior Web Developer.pdf',
            'status'      => 'menunggu',
            'catatan'     => null,
            'uploaded_at' => $now,
        ],
    ];
    $certs = $sertifikatList === null ? $defaultCerts : $sertifikatList;
    $conn->tables['mahasiswa'][$mhs1Id]['sertifikat'] = empty($certs) ? null : json_encode($certs);
    $conn->tables['mahasiswa'][$mhs2Id]['sertifikat'] = json_encode($defaultCerts);

    $conn->tables['pembimbing'][$pb1Id] = [
        'id'           => $pb1Id,
        'dosen_id'     => $dosen1Id,
        'mahasiswa_id' => $mhs1Id,
        'status'       => 'diterima',
        'created_at'   => $now,
        'deleted_at'   => null,
    ];

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Sistem Prediksi Kelulusan Berbasis Machine Learning',
        'sub_judul'           => 'Studi Kasus PNJ',
        'abstrak'             => 'Abstrak skripsi mahasiswa 1.',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $statusTa,
        'draft_proposal'      => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['tugas_akhir'][$ta2Id] = [
        'id'                  => $ta2Id,
        'mahasiswa_id'        => $mhs2Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Skripsi Bimbingan Dosen Lain',
        'sub_judul'           => '',
        'abstrak'             => '',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen2Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'bimbingan_skripsi',
        'draft_proposal'      => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    for ($i = 1; $i <= $acceptedBimbingan; $i++) {
        $bid = sprintf('bbbbbbbb-bbbb-4bbb-8bbb-0000000001%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => $pb1Id,
            'tugas_akhir_id'    => $ta1Id,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'skripsi',
            'tanggal_bimbingan' => date('Y-m-d', strtotime("-{$i} days")),
            'topik_bimbingan'   => "Bimbingan Skripsi Bab {$i}",
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    if ($withSubmissionLog) {
        $conn->tables['log_tugas_akhir']['log-pjs-submit-1'] = [
            'id'             => 'log-pjs-submit-1',
            'tugas_akhir_id' => $ta1Id,
            'user_id'        => '33333333-3333-4333-8333-333333333301',
            'tipe'           => 'skripsi',
            'aktivitas'      => 'Pengajuan Mau Sidang Skripsi',
            'status_lama'    => 'bimbingan_skripsi',
            'status_baru'    => 'bimbingan_skripsi',
            'keterangan'     => 'Mahasiswa mengajukan persetujuan maju sidang skripsi ke dosen pembimbing.',
            'created_at'     => date('Y-m-d H:i:s', strtotime('-10 minutes')),
        ];
    }

    return compact('tahunId', 'mhs1Id', 'mhs2Id', 'dosen1Id', 'dosen2Id', 'ta1Id', 'ta2Id', 'pb1Id');
}

function getPengajuanSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-PJS-001',
            'group'    => 'pengajuan-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaPengajuanSkripsiController, DosenPengajuanSkripsiController',
            'title'    => 'RBAC PengajuanSkripsi mahasiswa & dosen mengarahkan tamu ke /login, menolak lintas role 403, dan merender halaman mahasiswa',
            'run'      => function (): void {
                // 1) Tamu -> /login
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new MahasiswaPengajuanSkripsiController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new DosenPengajuanSkripsiController())->redirectUrl);

                // 2) MahasiswaPengajuanSkripsiController: role dosen -> 403
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new MahasiswaPengajuanSkripsiController())->statusCode);

                // 3) MahasiswaPengajuanSkripsiController: role mahasiswa -> render 200
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $rMhs = TestRuntime::run(fn() => (new MahasiswaPengajuanSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rMhs->statusCode);
                BackendTestCase::assertTrue(strlen($rMhs->body) > 50, 'View pengajuan skripsi mahasiswa harus ter-render.');

                // 4) DosenPengajuanSkripsiController: role mahasiswa & admin -> 403
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenPengajuanSkripsiController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenPengajuanSkripsiController())->statusCode);
            },
        ],
        [
            'id'       => 'TC-PJS-002',
            'group'    => 'pengajuan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenPengajuanSkripsiModel::getRequestsForDosen(), parseSertifikat(), getSertifikatSummary()',
            'title'    => 'Daftar pengajuan dosen memfilter mahasiswa bimbingan, menghitung status persetujuan, dan mem-parsing ringkasan sertifikat',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $certs = [
                    [
                        'key'    => 'mahasiswa/sertifikat/cert-1.pdf',
                        'name'   => 'Sertifikat Valid.pdf',
                        'status' => 'valid',
                    ],
                    [
                        'key'    => 'mahasiswa/sertifikat/cert-2.pdf',
                        'name'   => 'Sertifikat Pending.pdf',
                        'status' => 'menunggu',
                    ],
                    [
                        'key'     => 'mahasiswa/sertifikat/cert-3.pdf',
                        'name'    => 'Sertifikat Ditolak.pdf',
                        'status'  => 'tidak_valid',
                        'catatan' => 'Dokumen buram',
                    ],
                ];
                $seed = seedPengajuanSkripsiState(8, $certs);
                BackendTestCase::loginAs('dosen');

                $model = new DosenPengajuanSkripsiModel();
                $list  = $model->getRequestsForDosen($seed['dosen1Id']);
                BackendTestCase::assertEquals(1, count($list), 'Dosen 1 hanya boleh melihat mahasiswa bimbingannya sendiri.');
                BackendTestCase::assertEquals($seed['ta1Id'], $list[0]['id']);
                BackendTestCase::assertEquals('menunggu', $list[0]['status_persetujuan']);
                BackendTestCase::assertEquals(8, $list[0]['bimbingan_count']);
                BackendTestCase::assertEquals(8, $list[0]['min_bimbingan']);
                BackendTestCase::assertTrue((bool)$list[0]['bimbingan_cukup']);
                BackendTestCase::assertTrue((bool)$list[0]['sertifikat_cukup']);
                BackendTestCase::assertEquals(3, $list[0]['sertifikat_count']);
                BackendTestCase::assertEquals(1, $list[0]['sertifikat_valid_count']);

                // Verifikasi parseSertifikat + getSertifikatSummary pada detail
                $detail = $model->getRequestDetail($seed['ta1Id'], $seed['dosen1Id']);
                BackendTestCase::assertNotNull($detail);
                BackendTestCase::assertEquals(3, $detail['sertifikat_summary']['total']);
                BackendTestCase::assertEquals(1, $detail['sertifikat_summary']['valid_count']);
                BackendTestCase::assertEquals(1, $detail['sertifikat_summary']['pending_count']);
                BackendTestCase::assertEquals(1, $detail['sertifikat_summary']['rejected_count']);

                // Filter status & nama
                BackendTestCase::assertEquals(1, count($model->getRequestsForDosen($seed['dosen1Id'], ['status' => 'menunggu'])));
                BackendTestCase::assertEquals(0, count($model->getRequestsForDosen($seed['dosen1Id'], ['status' => 'disetujui'])));
                BackendTestCase::assertEquals(0, count($model->getRequestsForDosen($seed['dosen1Id'], ['nama' => 'NamaTidakAda'])));

                // Render controller index()
                $rIdx = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rIdx->statusCode);
                BackendTestCase::assertTrue(strlen($rIdx->body) > 50);
            },
        ],
        [
            'id'       => 'TC-PJS-003',
            'group'    => 'pengajuan-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'DosenPengajuanSkripsiController::detail(), approve(), reject()',
            'title'    => 'Anti-IDOR & validasi UUID menolak akses detail/keputusan untuk UUID tidak valid maupun mahasiswa bimbingan dosen lain',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedPengajuanSkripsiState(8);
                BackendTestCase::loginAs('dosen');

                // UUID tidak valid -> 404 pada detail, approve, reject
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->detail('invalid-uuid'))->statusCode);
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->approve('invalid-uuid'))->statusCode);
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->reject('invalid-uuid'))->statusCode);

                // Anti-IDOR: detail TA milik bimbingan dosen 2 -> 404
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->detail($seed['ta2Id']))->statusCode);

                // Anti-IDOR: approve TA milik bimbingan dosen 2 -> flash error
                $_POST = ['catatan' => 'Mencoba approve milik dosen lain'];
                $rApp = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->approve($seed['ta2Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/pengajuan/' . $seed['ta2Id'], $rApp->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Pengajuan mahasiswa bimbingan tidak ditemukan'));

                // Anti-IDOR: reject TA milik bimbingan dosen 2 -> flash error
                $_POST = ['catatan' => 'Mencoba tolak milik dosen lain'];
                $rRej = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->reject($seed['ta2Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/pengajuan/' . $seed['ta2Id'], $rRej->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Pengajuan mahasiswa bimbingan tidak ditemukan'));
            },
        ],
        [
            'id'       => 'TC-PJS-004',
            'group'    => 'pengajuan-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'DosenPengajuanSkripsiController::approve() & approveSubmission()',
            'title'    => 'Persetujuan dosen ditolak bila bimbingan skripsi kurang dari batas minimal (8) atau belum ada sertifikat pendukung',
            'run'      => function (): void {
                // Kasus 1: Bimbingan baru 7 (< 8)
                BackendTestCase::resetState();
                $seed = seedPengajuanSkripsiState(7);
                BackendTestCase::loginAs('dosen');
                $_POST = ['catatan' => 'Setuju'];
                $r1 = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->approve($seed['ta1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/pengajuan/' . $seed['ta1Id'], $r1->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), '7/8 kali'));

                // Kasus 2: Bimbingan 8 cukup, tetapi sertifikat kosong
                BackendTestCase::resetState();
                $seed2 = seedPengajuanSkripsiState(8, []);
                BackendTestCase::loginAs('dosen');
                $_POST = ['catatan' => 'Setuju'];
                $r2 = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->approve($seed2['ta1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/pengajuan/' . $seed2['ta1Id'], $r2->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'sertifikat minimal 1'));
            },
        ],
        [
            'id'       => 'TC-PJS-005',
            'group'    => 'pengajuan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenPengajuanSkripsiController::approve(), detail()',
            'title'    => 'Persetujuan dosen berhasil saat bimbingan >= 8 dan sertifikat >= 1, mencatat log persetujuan dan audit trail',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedPengajuanSkripsiState(8);
                BackendTestCase::loginAs('dosen');
                $_POST = ['catatan' => 'Naskah skripsi dan sertifikat sudah layak maju sidang.'];

                $rApp = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->approve($seed['ta1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/pengajuan/' . $seed['ta1Id'], $rApp->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil disetujui'));

                // Pastikan log persetujuan tercatat dan resolveDecisionInfo -> disetujui
                $model  = new DosenPengajuanSkripsiModel();
                $detail = $model->getRequestDetail($seed['ta1Id'], $seed['dosen1Id']);
                BackendTestCase::assertNotNull($detail);
                BackendTestCase::assertEquals('disetujui', $detail['status_persetujuan']);
                BackendTestCase::assertTrue(count($conn->tables['audit_trail']) >= 1, 'Audit trail harus mencatat persetujuan dosen.');

                // Render detail controller (200)
                $rDet = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->detail($seed['ta1Id']));
                BackendTestCase::assertEquals(200, $rDet->statusCode);
                BackendTestCase::assertTrue(strlen($rDet->body) > 50);
            },
        ],
        [
            'id'       => 'TC-PJS-006',
            'group'    => 'pengajuan-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'DosenPengajuanSkripsiController::reject() & getRejectionHistory()',
            'title'    => 'Penolakan dosen wajib menyertakan catatan, mengembalikan status ke bimbingan_skripsi, dan menaikkan batas min_bimbingan menjadi 9',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedPengajuanSkripsiState(8, null, 'sidang_skripsi');
                BackendTestCase::loginAs('dosen');

                // Catatan kosong -> ditolak controller
                $_POST = ['catatan' => '   '];
                $rEmpty = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->reject($seed['ta1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/pengajuan/' . $seed['ta1Id'], $rEmpty->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Catatan penolakan wajib diisi'));

                // Catatan valid -> berhasil ditolak, status kembali bimbingan_skripsi, min_bimbingan naik 8 -> 9
                $_POST = ['catatan' => 'Lengkapi pengujian akurasi pada Bab IV sebelum maju sidang.'];
                $rRej = TestRuntime::run(fn() => (new DosenPengajuanSkripsiController())->reject($seed['ta1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/pengajuan/' . $seed['ta1Id'], $rRej->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'ditolak'));

                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                $model = new DosenPengajuanSkripsiModel();
                $rej   = $model->getRejectionHistory($seed['ta1Id']);
                BackendTestCase::assertEquals(1, $rej['count']);
                BackendTestCase::assertEquals(1, $rej['advisor_count']);

                $detail = $model->getRequestDetail($seed['ta1Id'], $seed['dosen1Id']);
                BackendTestCase::assertNotNull($detail);
                BackendTestCase::assertEquals(9, $detail['min_bimbingan']);
                BackendTestCase::assertEquals('ditolak', $detail['status_persetujuan']);
                BackendTestCase::assertFalse((bool)$detail['bimbingan_cukup'], 'Setelah ditolak 1x, 8 bimbingan tidak lagi cukup karena min_bimbingan menjadi 9.');
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=pengajuan-skripsi';
    require dirname(__DIR__) . '/run.php';
}

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/PendaftaranSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaPendaftaranSkripsiModel.php';

function seedMahasiswaPendaftaranSkripsiState(
    int $acceptedBimbingan = 10,
    ?array $sertifikatList = null,
    string $statusTa = 'bimbingan_skripsi',
    ?string $openSkripsi = null,
    ?string $closeSkripsi = null,
    bool $withGroupMate = false,
    bool $withDosenApproval = false
): array {
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $mhs2Id    = '55555555-5555-4555-8555-555555555502';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $kelId     = '99999999-9999-4999-8999-999999999801';
    $ta1Id     = '77777777-7777-4777-8777-777777777811';
    $ta2Id     = '77777777-7777-4777-8777-777777777812';
    $pb1Id     = '66666666-6666-4666-8666-666666666811';

    $conn->tables['tahun_akademik'][$tahunId]['open_skripsi']  = $openSkripsi ?? date('Y-m-d H:i:s', strtotime('-7 days'));
    $conn->tables['tahun_akademik'][$tahunId]['close_skripsi'] = $closeSkripsi ?? date('Y-m-d H:i:s', strtotime('+14 days'));
    $conn->tables['tahun_akademik'][$tahunId]['min_skripsi']   = 75;

    $defaultCerts = [
        [
            'key'         => 'mahasiswa/sertifikat/cert-skripsi-01.pdf',
            'name'        => 'Sertifikat Kompetensi.pdf',
            'status'      => 'valid',
            'catatan'     => 'Terverifikasi',
            'uploaded_at' => $now,
        ],
    ];
    $certs = $sertifikatList === null ? $defaultCerts : $sertifikatList;
    $conn->tables['mahasiswa'][$mhs1Id]['sertifikat']  = empty($certs) ? null : json_encode($certs);
    $conn->tables['mahasiswa'][$mhs1Id]['kelompok_id'] = $withGroupMate ? $kelId : null;
    $conn->tables['mahasiswa'][$mhs2Id]['kelompok_id'] = $withGroupMate ? $kelId : null;
    $conn->tables['mahasiswa'][$mhs2Id]['sertifikat']  = null;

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
        'judul'               => 'Rancang Bangun Sistem Informasi Akademik Skripsi',
        'sub_judul'           => 'Studi Kasus PNJ',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'       => $tahunId,
        'status'                  => $statusTa,
        'skripsi_approval_status' => $withDosenApproval ? 'disetujui' : 'belum_diajukan',
        'skripsi_rejection_count' => 0,
        'draft_proposal'          => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    if ($withGroupMate) {
        $conn->tables['tugas_akhir'][$ta2Id] = [
            'id'                  => $ta2Id,
            'mahasiswa_id'        => $mhs2Id,
            'topik_dosen_id'      => null,
            'judul'               => 'Rancang Bangun Sistem Informasi Akademik Skripsi',
            'sub_judul'           => 'Anggota 2',
            'abstrak'             => 'Abstrak',
            'sumber_referensi'    => '[]',
            'type'                => 'mandiri',
            'dosen_pembimbing_id' => $dosen1Id,
            'tahun_akademik_id'   => $tahunId,
            'status'              => 'bimbingan_skripsi',
            'draft_proposal'      => null,
            'created_at'          => $now,
            'updated_at'          => $now,
            'deleted_at'          => null,
        ];
    }

    for ($i = 1; $i <= $acceptedBimbingan; $i++) {
        $bid = sprintf('bbbbbbbb-bbbb-4bbb-8bbb-0000000002%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => $pb1Id,
            'tugas_akhir_id'    => $ta1Id,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'skripsi',
            'tanggal_bimbingan' => date('Y-m-d', strtotime("-{$i} days")),
            'topik_bimbingan'   => "Bimbingan Skripsi #{$i}",
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    if ($withDosenApproval) {
        $conn->tables['log_tugas_akhir']['log-mhs-pskr-submit'] = [
            'id'             => 'log-mhs-pskr-submit',
            'tugas_akhir_id' => $ta1Id,
            'user_id'        => '33333333-3333-4333-8333-333333333301',
            'tipe'           => 'skripsi',
            'aktivitas'      => 'Pengajuan Mau Sidang Skripsi',
            'status_lama'    => 'bimbingan_skripsi',
            'status_baru'    => 'bimbingan_skripsi',
            'keterangan'     => 'Pengajuan mahasiswa',
            'created_at'     => date('Y-m-d H:i:s', strtotime('-20 minutes')),
        ];
        $conn->tables['log_tugas_akhir']['log-mhs-pskr-approve'] = [
            'id'             => 'log-mhs-pskr-approve',
            'tugas_akhir_id' => $ta1Id,
            'user_id'        => '22222222-2222-4222-8222-222222222201',
            'tipe'           => 'skripsi',
            'aktivitas'      => 'Pengajuan sidang disetujui pembimbing',
            'status_lama'    => 'bimbingan_skripsi',
            'status_baru'    => 'bimbingan_skripsi',
            'keterangan'     => 'Disetujui maju sidang.',
            'created_at'     => date('Y-m-d H:i:s', strtotime('-5 minutes')),
        ];
    }

    return compact('tahunId', 'mhs1Id', 'mhs2Id', 'dosen1Id', 'dosen2Id', 'kelId', 'ta1Id', 'ta2Id');
}

function getMahasiswaPendaftaranSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-PSKR-001',
            'group'    => 'mahasiswa-pendaftaran-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaPendaftaranSkripsiController::__construct(), index()',
            'title'    => 'RBAC PendaftaranSkripsi mahasiswa mengarahkan tamu ke /login, menolak admin/dosen 403, dan merender halaman mahasiswa',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new MahasiswaPendaftaranSkripsiController())->redirectUrl);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new MahasiswaPendaftaranSkripsiController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new MahasiswaPendaftaranSkripsiController())->statusCode);

                BackendTestCase::resetState();
                seedMahasiswaPendaftaranSkripsiState(10);
                BackendTestCase::loginAs('mahasiswa');
                $rIdx = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rIdx->statusCode);
                BackendTestCase::assertTrue(strlen($rIdx->body) > 50, 'Halaman pendaftaran sidang skripsi mahasiswa harus ter-render.');
            },
        ],
        [
            'id'       => 'TC-MHS-PSKR-002',
            'group'    => 'mahasiswa-pendaftaran-skripsi',
            'category' => 'Boundary',
            'priority' => 'P0',
            'target'   => 'MahasiswaPendaftaranSkripsiController::ajukan(), daftar() window guard',
            'title'    => 'Periode open_skripsi / close_skripsi yang belum dibuka atau sudah berakhir memblokir ajukan() dan daftar()',
            'run'      => function (): void {
                // Belum dibuka (open_skripsi di masa depan)
                BackendTestCase::resetState();
                seedMahasiswaPendaftaranSkripsiState(
                    10,
                    null,
                    'bimbingan_skripsi',
                    date('Y-m-d H:i:s', strtotime('+5 days')),
                    date('Y-m-d H:i:s', strtotime('+20 days'))
                );
                BackendTestCase::loginAs('mahasiswa');
                $rEarly = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rEarly->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'baru dibuka pada'));

                // Sudah ditutup (close_skripsi di masa lalu)
                BackendTestCase::resetState();
                seedMahasiswaPendaftaranSkripsiState(
                    10,
                    null,
                    'bimbingan_skripsi',
                    date('Y-m-d H:i:s', strtotime('-20 days')),
                    date('Y-m-d H:i:s', strtotime('-1 day')),
                    false,
                    true
                );
                BackendTestCase::loginAs('mahasiswa');
                $rClosed = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->daftar());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rClosed->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'telah ditutup'));

                // Belum diatur (open_skripsi / close_skripsi null) -> blokir ajukan() dan daftar()
                BackendTestCase::resetState();
                $seedUnset = seedMahasiswaPendaftaranSkripsiState(10, null, 'bimbingan_skripsi');
                $GLOBALS['conn']->tables['tahun_akademik'][$seedUnset['tahunId']]['open_skripsi'] = null;
                $GLOBALS['conn']->tables['tahun_akademik'][$seedUnset['tahunId']]['close_skripsi'] = null;
                BackendTestCase::loginAs('mahasiswa');

                $rUnsetAjukan = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rUnsetAjukan->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'belum diatur'));

                $_POST = ['anggota_kelompok' => [$seedUnset['mhs1Id']]];
                $rUnsetDaftar = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->daftar());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rUnsetDaftar->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'belum diatur'));
            },
        ],
        [
            'id'       => 'TC-MHS-PSKR-003',
            'group'    => 'mahasiswa-pendaftaran-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'MahasiswaPendaftaranSkripsiController::ajukan()',
            'title'    => 'ajukan() menolak pengajuan jika bimbingan skripsi < 10, sertifikat kosong, atau seluruh sertifikat ditolak admin',
            'run'      => function (): void {
                // 1) Bimbingan baru 9 (< 10)
                BackendTestCase::resetState();
                seedMahasiswaPendaftaranSkripsiState(9);
                BackendTestCase::loginAs('mahasiswa');
                $r1 = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $r1->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'bimbingan 9/10'));

                // 2) Sertifikat kosong
                BackendTestCase::resetState();
                seedMahasiswaPendaftaranSkripsiState(10, []);
                BackendTestCase::loginAs('mahasiswa');
                $r2 = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $r2->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'belum unggah minimal 1 sertifikat'));

                // 3) Semua sertifikat ditolak admin
                BackendTestCase::resetState();
                seedMahasiswaPendaftaranSkripsiState(10, [
                    [
                        'key'     => 'mahasiswa/sertifikat/cert-rej.pdf',
                        'name'    => 'Ditolak.pdf',
                        'status'  => 'tidak_valid',
                        'catatan' => 'Tidak terbaca',
                    ],
                ]);
                BackendTestCase::loginAs('mahasiswa');
                $r3 = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $r3->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'sertifikat ditolak oleh admin'));
            },
        ],
        [
            'id'       => 'TC-MHS-PSKR-004',
            'group'    => 'mahasiswa-pendaftaran-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'MahasiswaPendaftaranSkripsiController::ajukan() & ajukanSidang()',
            'title'    => 'ajukan() berhasil mengirim notice Pengajuan Mau Sidang Skripsi dan mengubah status persetujuan menjadi menunggu',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedMahasiswaPendaftaranSkripsiState(10, [
                    [
                        'key'    => 'mahasiswa/sertifikat/cert-valid.pdf',
                        'name'   => 'Sertifikat Valid.pdf',
                        'status' => 'valid',
                    ],
                ]);
                BackendTestCase::loginAs('mahasiswa');

                $rOk = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'Pengajuan Mau Sidang Skripsi'));

                // Verifikasi log dan status persetujuan -> menunggu
                $model   = new MahasiswaPendaftaranSkripsiModel();
                $members = $model->getGroupMembersWithVerification($seed['mhs1Id'], null, $seed['tahunId']);
                BackendTestCase::assertEquals(1, count($members));
                BackendTestCase::assertEquals('menunggu', $members[0]['status_persetujuan_dosen']);
                BackendTestCase::assertTrue(count($conn->tables['log_tugas_akhir']) >= 1);
            },
        ],
        [
            'id'       => 'TC-MHS-PSKR-005',
            'group'    => 'mahasiswa-pendaftaran-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaPendaftaranSkripsiController::daftar()',
            'title'    => 'daftar() menegakkan Anti-IDOR anggota luar kelompok dan menolak anggota kelompok yang belum terverifikasi siap daftar',
            'run'      => function (): void {
                // 1) Anti-IDOR: mahasiswa menyertakan ID mahasiswa lain di luar kelompok
                BackendTestCase::resetState();
                $seed = seedMahasiswaPendaftaranSkripsiState(10, null, 'bimbingan_skripsi', null, null, false, true);
                BackendTestCase::loginAs('mahasiswa');
                $_POST = ['anggota_kelompok' => [$seed['mhs1Id'], $seed['mhs2Id']]];
                $rIdor = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->daftar());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rIdor->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak termasuk dalam kelompok'));

                // 2) Kelompok: anggota 2 belum memenuhi bimbingan & sertifikat -> ditolak
                BackendTestCase::resetState();
                $seedGrp = seedMahasiswaPendaftaranSkripsiState(10, null, 'bimbingan_skripsi', null, null, true, true);
                BackendTestCase::loginAs('mahasiswa');
                $_POST = ['anggota_kelompok' => [$seedGrp['mhs1Id'], $seedGrp['mhs2Id']]];
                $rGrp = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->daftar());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rGrp->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Pendaftaran tidak dapat diproses'));
            },
        ],
        [
            'id'       => 'TC-MHS-PSKR-006',
            'group'    => 'mahasiswa-pendaftaran-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'MahasiswaPendaftaranSkripsiController::daftar(), index(), getJadwalSkripsiByMahasiswa()',
            'title'    => 'daftar() memfinalisasi status menjadi sidang_skripsi dan index() menampilkan jadwal sidang skripsi aktif beserta penguji',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedMahasiswaPendaftaranSkripsiState(10, null, 'bimbingan_skripsi', null, null, false, true);
                BackendTestCase::loginAs('mahasiswa');

                $_POST = ['anggota_kelompok' => [$seed['mhs1Id']]];
                $rDaftar = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->daftar());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/pendaftaran', $rDaftar->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'Pendaftaran sidang skripsi berhasil dikirim'));
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                // Seed jadwal skripsi aktif + penguji, lalu verifikasi getJadwalSkripsiByMahasiswa() & index()
                $jadwalId = '12121212-1212-4121-8121-121212121201';
                $locId    = array_key_first($conn->tables['lokasi']);
                $conn->tables['jadwal'][$jadwalId] = [
                    'id'                => $jadwalId,
                    'tugas_akhir_id'    => $seed['ta1Id'],
                    'tahun_akademik_id' => $seed['tahunId'],
                    'lokasi_id'         => $locId,
                    'type'              => 'skripsi',
                    'tanggal'           => date('Y-m-d', strtotime('+7 days')),
                    'waktu_mulai'       => '09:00:00',
                    'waktu_selesai'     => '10:30:00',
                    'status'            => true,
                    'created_at'        => date('Y-m-d H:i:s'),
                    'updated_at'        => date('Y-m-d H:i:s'),
                    'deleted_at'        => null,
                ];
                $conn->tables['penguji']['pg-skripsi-ketua'] = [
                    'id'             => 'pg-skripsi-ketua',
                    'tugas_akhir_id' => $seed['ta1Id'],
                    'dosen_id'       => $seed['dosen2Id'],
                    'kategori'       => 'skripsi',
                    'peran'          => 'ketua',
                    'created_at'     => date('Y-m-d H:i:s'),
                    'deleted_at'     => null,
                ];

                $model  = new MahasiswaPendaftaranSkripsiModel();
                $jadwal = $model->getJadwalSkripsiByMahasiswa($seed['mhs1Id']);
                BackendTestCase::assertNotNull($jadwal, 'Jadwal sidang skripsi aktif harus ditemukan.');
                BackendTestCase::assertEquals($jadwalId, $jadwal['jadwal_id']);
                BackendTestCase::assertEquals(1, count($jadwal['penguji']));
                BackendTestCase::assertEquals('ketua', $jadwal['penguji'][0]['peran']);

                $rIdx = TestRuntime::run(fn() => (new MahasiswaPendaftaranSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rIdx->statusCode);
                BackendTestCase::assertTrue(strlen($rIdx->body) > 50);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mahasiswa-pendaftaran-skripsi';
    require dirname(__DIR__) . '/run.php';
}

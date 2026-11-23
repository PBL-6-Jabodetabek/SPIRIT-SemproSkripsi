<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PendaftaranSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/AdminPendaftaranSkripsiModel.php';

function seedAdminPendaftaranSkripsiState(
    string $ta1Status = 'bimbingan_skripsi',
    string $certStatus = 'menunggu',
    bool $withDosenApproval = false,
    bool $withActiveJadwal = false
): array {
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $mhs2Id    = '55555555-5555-4555-8555-555555555502';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $ta1Id     = '77777777-7777-4777-8777-777777777821';
    $ta2Id     = '77777777-7777-4777-8777-777777777822';
    $pb1Id     = '66666666-6666-4666-8666-666666666821';
    $certKey   = 'mahasiswa/sertifikat/cert-admin-01.pdf';

    $conn->tables['mahasiswa'][$mhs1Id]['sertifikat'] = json_encode([
        [
            'key'         => $certKey,
            'name'        => 'Sertifikat TOEIC.pdf',
            'status'      => $certStatus,
            'catatan'     => null,
            'uploaded_at' => $now,
        ],
    ]);
    $conn->tables['mahasiswa'][$mhs2Id]['sertifikat'] = json_encode([
        [
            'key'         => 'mahasiswa/sertifikat/cert-admin-02.pdf',
            'name'        => 'Sertifikat BNSP.pdf',
            'status'      => 'valid',
            'catatan'     => 'OK',
            'uploaded_at' => $now,
        ],
    ]);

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
        'judul'               => 'Deteksi Anomali Jaringan Berbasis Deep Learning',
        'sub_judul'           => 'Studi Kasus Kampus',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $ta1Status,
        'draft_proposal'      => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['tugas_akhir'][$ta2Id] = [
        'id'                  => $ta2Id,
        'mahasiswa_id'        => $mhs2Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Implementasi DevSecOps pada Pipeline CI/CD',
        'sub_judul'           => '',
        'abstrak'             => '',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen2Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'sidang_skripsi',
        'draft_proposal'      => null,
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    for ($i = 1; $i <= 8; $i++) {
        $bid = sprintf('bbbbbbbb-bbbb-4bbb-8bbb-0000000003%02d', $i);
        $conn->tables['bimbingan'][$bid] = [
            'id'                => $bid,
            'pembimbing_id'     => $pb1Id,
            'tugas_akhir_id'    => $ta1Id,
            'tahun_akademik_id' => $tahunId,
            'tahapan'           => $i,
            'status'            => 'diterima',
            'tipe'              => 'skripsi',
            'tanggal_bimbingan' => date('Y-m-d', strtotime("-{$i} days")),
            'topik_bimbingan'   => "Konsultasi Bab {$i}",
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    if ($withDosenApproval) {
        $conn->tables['log_tugas_akhir']['log-adm-pskr-approve'] = [
            'id'             => 'log-adm-pskr-approve',
            'tugas_akhir_id' => $ta1Id,
            'user_id'        => '22222222-2222-4222-8222-222222222201',
            'tipe'           => 'skripsi',
            'aktivitas'      => 'Pengajuan sidang disetujui pembimbing',
            'status_lama'    => 'bimbingan_skripsi',
            'status_baru'    => 'bimbingan_skripsi',
            'keterangan'     => 'Pembimbing menyetujui maju sidang.',
            'created_at'     => $now,
        ];
    }

    $jadwalId = null;
    if ($withActiveJadwal) {
        $jadwalId = '13131313-1313-4131-8131-131313131301';
        $locId    = array_key_first($conn->tables['lokasi']);
        $conn->tables['jadwal'][$jadwalId] = [
            'id'                => $jadwalId,
            'tugas_akhir_id'    => $ta2Id,
            'tahun_akademik_id' => $tahunId,
            'lokasi_id'         => $locId,
            'type'              => 'skripsi',
            'tanggal'           => date('Y-m-d', strtotime('+5 days')),
            'waktu_mulai'       => '10:00:00',
            'waktu_selesai'     => '11:30:00',
            'status'            => true,
            'created_at'        => $now,
            'updated_at'        => $now,
            'deleted_at'        => null,
        ];
    }

    return compact('tahunId', 'mhs1Id', 'mhs2Id', 'dosen1Id', 'dosen2Id', 'ta1Id', 'ta2Id', 'certKey', 'jadwalId');
}

function getAdminPendaftaranSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-PSKR-001',
            'group'    => 'admin-pendaftaran-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'AdminPendaftaranSkripsiController::__construct() & UUID guards',
            'title'    => 'RBAC Admin PendaftaranSkripsi mengarahkan tamu ke /login, menolak dosen/mahasiswa 403, dan menegakkan guard UUID 404',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new AdminPendaftaranSkripsiController())->redirectUrl);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new AdminPendaftaranSkripsiController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new AdminPendaftaranSkripsiController())->statusCode);

                // Admin: UUID tidak valid -> 404 pada detail, verifySertifikat, edit, update, delete
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                foreach (['detail', 'verifySertifikat', 'edit', 'update', 'delete'] as $action) {
                    $r = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->{$action}('bukan-uuid'));
                    BackendTestCase::assertEquals(404, $r->statusCode, "Action {$action} wajib mengembalikan 404 untuk UUID tidak valid.");
                }
            },
        ],
        [
            'id'       => 'TC-ADM-PSKR-002',
            'group'    => 'admin-pendaftaran-skripsi',
            'category' => 'Positif',
            'priority' => 'P1',
            'target'   => 'AdminPendaftaranSkripsiModel::getSummaryAndList() & index()',
            'title'    => 'Daftar pendaftaran admin mengklasifikasikan status sertifikat/jadwal, menghitung ringkasan counter, dan mendukung filter',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminPendaftaranSkripsiState('bimbingan_skripsi', 'pending', false, true);
                BackendTestCase::loginAs('admin');

                $model = new AdminPendaftaranSkripsiModel();
                $res   = $model->getSummaryAndList();
                BackendTestCase::assertEquals(2, $res['summary']['total']);
                BackendTestCase::assertEquals(1, $res['summary']['Menunggu Verifikasi Sertifikat']);
                BackendTestCase::assertEquals(1, $res['summary']['Jadwal Ditentukan']);

                // Filter status terjadwal
                $filtered = $model->getSummaryAndList(['status' => 'Jadwal Ditentukan']);
                BackendTestCase::assertEquals(1, count($filtered['registrations']));
                BackendTestCase::assertEquals('Jadwal Ditentukan', $filtered['registrations'][0]['status']);

                // Filter kata kunci pencarian
                $searched = $model->getSummaryAndList(['q' => 'Anomali']);
                BackendTestCase::assertEquals(1, count($searched['registrations']));

                // Render index()
                $rIdx = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rIdx->statusCode);
                BackendTestCase::assertTrue(strlen($rIdx->body) > 50);
            },
        ],
        [
            'id'       => 'TC-ADM-PSKR-003',
            'group'    => 'admin-pendaftaran-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'AdminPendaftaranSkripsiController::verifySertifikat()',
            'title'    => 'verifySertifikat() menolak parameter tidak lengkap, status di luar valid/tidak_valid, dan penolakan tanpa catatan',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedAdminPendaftaranSkripsiState();
                BackendTestCase::loginAs('admin');

                // 1) Parameter mahasiswa_id / cert_key tidak lengkap
                $_POST = ['mahasiswa_id' => 'invalid', 'cert_key' => '', 'status' => 'valid'];
                $r1 = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->verifySertifikat($seed['ta1Id']));
                BackendTestCase::assertEquals('/admin/skripsi/pendaftaran/' . $seed['ta1Id'], $r1->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Parameter verifikasi sertifikat tidak lengkap'));

                // 2) Status di luar valid/tidak_valid
                $_POST = ['mahasiswa_id' => $seed['mhs1Id'], 'cert_key' => $seed['certKey'], 'status' => 'pending'];
                TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->verifySertifikat($seed['ta1Id']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Status verifikasi sertifikat tidak valid'));

                // 3) Status tidak_valid tanpa catatan
                $_POST = ['mahasiswa_id' => $seed['mhs1Id'], 'cert_key' => $seed['certKey'], 'status' => 'tidak_valid', 'catatan' => '   '];
                TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->verifySertifikat($seed['ta1Id']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Catatan penolakan sertifikat wajib diisi'));
            },
        ],
        [
            'id'       => 'TC-ADM-PSKR-004',
            'group'    => 'admin-pendaftaran-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminPendaftaranSkripsiController::verifySertifikat() & model',
            'title'    => 'verifySertifikat() memperbarui JSONB sertifikat mahasiswa (valid & tidak_valid), mencatat log skripsi dan audit trail',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedAdminPendaftaranSkripsiState();
                BackendTestCase::loginAs('admin');

                // Verifikasi menjadi valid
                $_POST = [
                    'mahasiswa_id' => $seed['mhs1Id'],
                    'cert_key'     => $seed['certKey'],
                    'status'       => 'valid',
                    'catatan'      => 'Sertifikat asli dan berlaku.',
                ];
                $rValid = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->verifySertifikat($seed['ta1Id']));
                BackendTestCase::assertEquals('/admin/skripsi/pendaftaran/' . $seed['ta1Id'], $rValid->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'diterima (valid)'));

                $savedCerts = json_decode((string)$conn->tables['mahasiswa'][$seed['mhs1Id']]['sertifikat'], true);
                BackendTestCase::assertEquals('valid', $savedCerts[0]['status']);
                BackendTestCase::assertEquals('Sertifikat asli dan berlaku.', $savedCerts[0]['catatan']);
                BackendTestCase::assertNotNull($savedCerts[0]['verified_at']);
                BackendTestCase::assertTrue(count($conn->tables['audit_trail']) >= 1);

                // Ubah menjadi tidak_valid dengan catatan wajib
                $_POST = [
                    'mahasiswa_id' => $seed['mhs1Id'],
                    'cert_key'     => $seed['certKey'],
                    'status'       => 'tidak_valid',
                    'catatan'      => 'Masa berlaku sertifikat telah habis.',
                ];
                TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->verifySertifikat($seed['ta1Id']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'ditolak (tidak valid)'));
                $savedCerts2 = json_decode((string)$conn->tables['mahasiswa'][$seed['mhs1Id']]['sertifikat'], true);
                BackendTestCase::assertEquals('tidak_valid', $savedCerts2[0]['status']);
                BackendTestCase::assertEquals('Masa berlaku sertifikat telah habis.', $savedCerts2[0]['catatan']);
            },
        ],
        [
            'id'       => 'TC-ADM-PSKR-005',
            'group'    => 'admin-pendaftaran-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminPendaftaranSkripsiController::create(), store(), edit(), update()',
            'title'    => 'Admin CRUD create/store mencatat pendaftaran manual menjadi sidang_skripsi dan edit/update memperbarui dosen pembimbing',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedAdminPendaftaranSkripsiState('bimbingan_skripsi', 'valid', true);
                BackendTestCase::loginAs('admin');

                // Render create()
                $rCreate = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->create());
                BackendTestCase::assertEquals(200, $rCreate->statusCode);
                BackendTestCase::assertTrue(strlen($rCreate->body) > 50);

                // store() gagal bila tugas_akhir_id kosong/invalid
                $_POST = ['tugas_akhir_id' => 'invalid-uuid', 'dosen_pembimbing_id' => $seed['dosen1Id']];
                $rBad = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->store());
                BackendTestCase::assertEquals(200, $rBad->statusCode);
                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);

                // store() valid -> status menjadi sidang_skripsi + redirect ke detail
                $_POST = [
                    'tugas_akhir_id'      => $seed['ta1Id'],
                    'dosen_pembimbing_id' => $seed['dosen2Id'],
                    'catatan'             => 'Pendaftaran manual oleh admin prodi.',
                ];
                $rStore = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->store());
                BackendTestCase::assertEquals('/admin/skripsi/pendaftaran/' . $seed['ta1Id'], $rStore->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil dicatat'));
                BackendTestCase::assertEquals('sidang_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertEquals($seed['dosen2Id'], $conn->tables['tugas_akhir'][$seed['ta1Id']]['dosen_pembimbing_id']);

                // Render edit() + update() ganti pembimbing kembali ke dosen 1
                $rEdit = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->edit($seed['ta1Id']));
                BackendTestCase::assertEquals(200, $rEdit->statusCode);
                BackendTestCase::assertTrue(strlen($rEdit->body) > 50);

                $_POST = [
                    'dosen_pembimbing_id' => $seed['dosen1Id'],
                    'catatan'             => 'Pembaruan dosen pembimbing.',
                ];
                $rUpd = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->update($seed['ta1Id']));
                BackendTestCase::assertEquals('/admin/skripsi/pendaftaran/' . $seed['ta1Id'], $rUpd->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil diperbarui'));
                BackendTestCase::assertEquals($seed['dosen1Id'], $conn->tables['tugas_akhir'][$seed['ta1Id']]['dosen_pembimbing_id']);
            },
        ],
        [
            'id'       => 'TC-ADM-PSKR-006',
            'group'    => 'admin-pendaftaran-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminPendaftaranSkripsiController::delete() & deleteRegistration()',
            'title'    => 'Admin delete() membatalkan pendaftaran sidang skripsi dan mengembalikan status tugas_akhir ke bimbingan_skripsi',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedAdminPendaftaranSkripsiState('sidang_skripsi', 'valid', true, false);
                BackendTestCase::loginAs('admin');

                $rDel = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->delete($seed['ta1Id']));
                BackendTestCase::assertEquals('/admin/skripsi/pendaftaran', $rDel->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil dibatalkan'));
                BackendTestCase::assertEquals('bimbingan_skripsi', $conn->tables['tugas_akhir'][$seed['ta1Id']]['status']);
                BackendTestCase::assertTrue(count($conn->tables['audit_trail']) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-PSKR-007',
            'group'    => 'admin-pendaftaran-skripsi',
            'category' => 'Boundary',
            'priority' => 'P1',
            'target'   => 'AdminPendaftaranSkripsiController::detail() & getRegistrationDetail()',
            'title'    => 'Detail pendaftaran admin merender riwayat bimbingan, sertifikat, status kelayakan, dan mengembalikan 404 untuk UUID tak ditemukan',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedAdminPendaftaranSkripsiState('sidang_skripsi', 'valid', true, true);
                BackendTestCase::loginAs('admin');

                // Detail valid (ta1 tanpa jadwal aktif)
                $model  = new AdminPendaftaranSkripsiModel();
                $detail = $model->getRegistrationDetail($seed['ta1Id']);
                BackendTestCase::assertNotNull($detail);
                BackendTestCase::assertEquals(8, $detail['bimbingan_count']);
                BackendTestCase::assertEquals(8, $detail['min_bimbingan']);
                BackendTestCase::assertTrue((bool)$detail['bimbingan_cukup']);
                BackendTestCase::assertTrue((bool)$detail['sertifikat_summary']['is_valid']);
                BackendTestCase::assertEquals('Disetujui Pembimbing', $detail['status_pembimbing']);

                // Render detail controller (200)
                $rDet = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->detail($seed['ta1Id']));
                BackendTestCase::assertEquals(200, $rDet->statusCode);
                BackendTestCase::assertTrue(strlen($rDet->body) > 50);

                // UUID valid tetapi tidak ada di DB -> 404
                $rMissing = TestRuntime::run(fn() => (new AdminPendaftaranSkripsiController())->detail('00000000-0000-4000-8000-000000000999'));
                BackendTestCase::assertEquals(404, $rMissing->statusCode);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-pendaftaran-skripsi';
    require dirname(__DIR__) . '/run.php';
}

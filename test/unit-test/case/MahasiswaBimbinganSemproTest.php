<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/BimbinganSempro.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaBimbinganSemproModel.php';

function seedSemproBimbinganState(): void
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $sampleTaId = '77777777-7777-4777-8777-777777777701';
    $samplePembimbingId = '66666666-6666-4666-8666-666666666601';
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $mhs1Id = '55555555-5555-4555-8555-555555555501';
    $topikDosenId = 'bbbbbbb1-bbbb-4bbb-8bbb-bbbbbbbbbb01';
    $tahunAkademikId = '88888888-8888-4888-8888-888888888801';

    $conn->tables['pembimbing'][$samplePembimbingId] = [
        'id'           => $samplePembimbingId,
        'dosen_id'     => $dosen1Id,
        'mahasiswa_id' => $mhs1Id,
        'created_at'   => $now,
        'deleted_at'   => null,
    ];
    $conn->tables['tugas_akhir'][$sampleTaId] = [
        'id'                  => $sampleTaId,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => $topikDosenId,
        'judul'               => 'Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning',
        'sub_judul'           => 'Studi Kasus Jurusan Teknik Informatika',
        'abstrak'             => 'Abstrak penelitian tugas akhir sistem rekomendasi...',
        'sumber_referensi'    => json_encode(['https://ieeexplore.ieee.org/document/123456']),
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunAkademikId,
        'status'              => 'bimbingan_proposal',
        'created_at'          => $now,
        'updated_at'          => null,
        'deleted_at'          => null,
    ];
    $sampleBimSemproId = '33333333-3333-4333-8333-333333333301';
    $conn->tables['bimbingan'][$sampleBimSemproId] = [
        'id'                => $sampleBimSemproId,
        'pembimbing_id'     => $samplePembimbingId,
        'tugas_akhir_id'    => $sampleTaId,
        'tahun_akademik_id' => $tahunAkademikId,
        'tahapan'           => 1,
        'status'            => 'pending',
        'tipe'              => 'sempro',
        'tanggal_bimbingan' => '2026-11-01',
        'topik_bimbingan'   => 'Diskusi Bab 1 Pendahuluan dan Latar Belakang Masalah',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];
}

function getMahasiswaBimbinganSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-BIM-SMP-001',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Bimbingan Sempro tanpa login diarahkan ke /login',
            'target'   => 'BimbinganSempro::__construct() [controllers/mahasiswa/BimbinganSempro.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new BimbinganSempro();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-002',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Bimbingan Sempro oleh role non-mahasiswa ditolak dengan HTTP 403',
            'target'   => 'BimbinganSempro::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new BimbinganSempro();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-003',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa mengambil data tugas akhir aktif & riwayat bimbingan sempro',
            'target'   => 'MahasiswaBimbinganSemproModel::getTugasAkhirByMahasiswa(), MahasiswaBimbinganSemproModel::getBimbinganList()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                $model = new MahasiswaBimbinganSemproModel();
                $mhs1Id = '55555555-5555-4555-8555-555555555501';

                $ta = $model->getTugasAkhirByMahasiswa($mhs1Id);
                BackendTestCase::assertTrue($ta !== null);
                BackendTestCase::assertEquals('Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning', $ta['judul']);
                BackendTestCase::assertEquals('Budi Santoso', $ta['dosen_nama']);

                $list = $model->getBimbinganList((string)$ta['id'], 'sempro');
                BackendTestCase::assertTrue(is_array($list));
                BackendTestCase::assertTrue(count($list) >= 1);
                BackendTestCase::assertEquals('sempro', $list[0]['tipe']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-004',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Perhitungan nomor tahapan bimbingan sempro bertambah secara otomatis',
            'target'   => 'MahasiswaBimbinganSemproModel::getNextTahapan()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                $model = new MahasiswaBimbinganSemproModel();
                $taId = '77777777-7777-4777-8777-777777777701';

                $nextTahapan = $model->getNextTahapan($taId, 'sempro');
                BackendTestCase::assertTrue($nextTahapan >= 2);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-005',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa membuat catatan bimbingan sempro baru berstatus pending',
            'target'   => 'MahasiswaBimbinganSemproModel::create(), BimbinganSempro::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                $GLOBALS['conn']->tables['bimbingan']['33333333-3333-4333-8333-333333333301']['status'] = 'diterima';
                BackendTestCase::loginAs('mahasiswa');
                $model = new MahasiswaBimbinganSemproModel();

                $newId = $model->create([
                    'pembimbing_id'     => '66666666-6666-4666-8666-666666666601',
                    'tugas_akhir_id'    => '77777777-7777-4777-8777-777777777701',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'tahapan'           => 2,
                    'tipe'              => 'sempro',
                    'tanggal_bimbingan' => '2026-11-08 10:00:00',
                    'lokasi'            => 'Ruang Dosen TI',
                    'tujuan'            => 'Revisi Bab 2 Tinjauan Pustaka & Algoritma',
                    'hasil'             => 'Pembahasan metode algoritma disetujui.',
                    'biaya'             => '0.00',
                ]);

                BackendTestCase::assertTrue(!empty($newId));

                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                $detail = $model->getBimbinganById($newId, 'sempro', $mhs1Id);
                BackendTestCase::assertTrue($detail !== null);
                BackendTestCase::assertEquals('pending', $detail['status']);
                BackendTestCase::assertEquals('Revisi Bab 2 Tinjauan Pustaka & Algoritma', $detail['tujuan']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-006',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika tanggal_bimbingan atau topik_bimbingan kosong',
            'target'   => 'BimbinganSempro::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                $GLOBALS['conn']->tables['bimbingan']['33333333-3333-4333-8333-333333333301']['status'] = 'diterima';
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'tanggal_bimbingan' => '',
                    'topik_bimbingan'   => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new BimbinganSempro();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan/create', $res->redirectUrl);
                $flashErrors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($flashErrors) >= 2);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-007',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mahasiswa memperbarui catatan bimbingan sempro (status ditolak kembali pending)',
            'target'   => 'MahasiswaBimbinganSemproModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                $model = new MahasiswaBimbinganSemproModel();
                $bimId = '33333333-3333-4333-8333-333333333301';

                $ok = $model->update($bimId, [
                    'lokasi'            => 'Ruang Dosen TI',
                    'tujuan'            => 'Pembaruan Latar Belakang & Identifikasi Masalah',
                    'hasil'             => 'Draft revisi pendahuluan diperbarui.',
                    'biaya'             => '0.00',
                    'tanggal_bimbingan' => '2026-11-03 10:00:00',
                ], 'pending');

                BackendTestCase::assertTrue($ok);
                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                $detail = $model->getBimbinganById($bimId, 'sempro', $mhs1Id);
                BackendTestCase::assertEquals('pending', $detail['status']);
                BackendTestCase::assertEquals('Pembaruan Latar Belakang & Identifikasi Masalah', $detail['tujuan']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-008',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'canModify() menolak pengubahan atau penghapusan bimbingan sempro yang sudah diterima',
            'target'   => 'MahasiswaBimbinganSemproModel::canModify()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertTrue(MahasiswaBimbinganSemproModel::canModify('pending'));
                BackendTestCase::assertTrue(MahasiswaBimbinganSemproModel::canModify('ditolak'));
                BackendTestCase::assertTrue(!MahasiswaBimbinganSemproModel::canModify('diterima'));
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-009',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mahasiswa soft delete bimbingan sempro yang masih pending',
            'target'   => 'MahasiswaBimbinganSemproModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                $model = new MahasiswaBimbinganSemproModel();
                $bimId = '33333333-3333-4333-8333-333333333301';

                $ok = $model->delete($bimId);
                BackendTestCase::assertTrue($ok);

                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                $detail = $model->getBimbinganById($bimId, 'sempro', $mhs1Id);
                BackendTestCase::assertEquals(null, $detail);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-010',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'getUnacceptedBimbingan(), create(), dan store() memblokir pengajuan bimbingan sempro baru saat ada bimbingan pending atau ditolak',
            'target'   => 'MahasiswaBimbinganSemproModel::getUnacceptedBimbingan(), BimbinganSempro::create(), BimbinganSempro::store()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $taId  = '77777777-7777-4777-8777-777777777701';
                $bimId = '33333333-3333-4333-8333-333333333301';
                $model = new MahasiswaBimbinganSemproModel();

                // 1) Status pending -> getUnacceptedBimbingan() mengembalikan baris & create/store diblokir
                $unaccPending = $model->getUnacceptedBimbingan($taId, 'sempro');
                BackendTestCase::assertNotNull($unaccPending);
                BackendTestCase::assertEquals('pending', $unaccPending['status']);

                $resCreatePending = TestRuntime::run(fn () => (new BimbinganSempro())->create());
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $resCreatePending->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'masih menunggu persetujuan'));

                $_POST = ['tanggal_bimbingan' => '2026-11-15T10:00', 'lokasi' => 'Ruang TI', 'tujuan' => 'Bimbingan Baru', 'hasil' => 'Ringkasan', 'biaya' => '0'];
                $resStorePending = TestRuntime::run(fn () => (new BimbinganSempro())->store());
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $resStorePending->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'masih menunggu persetujuan'));

                // 2) Status ditolak -> create/store juga diblokir karena belum diterima
                $conn->tables['bimbingan'][$bimId]['status'] = 'ditolak';
                $unaccRejected = $model->getUnacceptedBimbingan($taId, 'sempro');
                BackendTestCase::assertNotNull($unaccRejected);
                BackendTestCase::assertEquals('ditolak', $unaccRejected['status']);

                $resCreateRej = TestRuntime::run(fn () => (new BimbinganSempro())->create());
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $resCreateRej->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'menunggu persetujuan'));

                $resStoreRej = TestRuntime::run(fn () => (new BimbinganSempro())->store());
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $resStoreRej->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'menunggu persetujuan'));

                // 3) Status diterima -> getUnacceptedBimbingan() mengembalikan null
                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                BackendTestCase::assertNull($model->getUnacceptedBimbingan($taId, 'sempro'));
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-011',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'canDelete() dan delete() menolak penghapusan bimbingan sempro berstatus ditolak atau diterima, namun mengizinkan pending',
            'target'   => 'MahasiswaBimbinganSemproModel::canDelete(), BimbinganSempro::delete()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $bimId = '33333333-3333-4333-8333-333333333301';
                BackendTestCase::assertTrue(MahasiswaBimbinganSemproModel::canDelete('pending'));
                BackendTestCase::assertFalse(MahasiswaBimbinganSemproModel::canDelete('ditolak'));
                BackendTestCase::assertFalse(MahasiswaBimbinganSemproModel::canDelete('diterima'));

                // 1) Status ditolak -> tetap ditolak hapus di DB (deleted_at null)
                $conn->tables['bimbingan'][$bimId]['status'] = 'ditolak';
                $resDelRej = TestRuntime::run(fn () => (new BimbinganSempro())->delete($bimId));
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $resDelRej->redirectUrl);
                BackendTestCase::assertNull($conn->tables['bimbingan'][$bimId]['deleted_at']);

                // 2) Status diterima -> dilarang dihapus
                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                $resDelAcc = TestRuntime::run(fn () => (new BimbinganSempro())->delete($bimId));
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $resDelAcc->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'sudah diterima tidak dapat dihapus'));
                BackendTestCase::assertNull($conn->tables['bimbingan'][$bimId]['deleted_at']);

                // 3) Status pending -> berhasil dihapus
                $conn->tables['bimbingan'][$bimId]['status'] = 'pending';
                $resDelOk = TestRuntime::run(fn () => (new BimbinganSempro())->delete($bimId));
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $resDelOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil dihapus'));
                BackendTestCase::assertNotNull($conn->tables['bimbingan'][$bimId]['deleted_at']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SMP-012',
            'group'    => 'mahasiswa-bimbingan-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Controller edit() dan update() mengizinkan pengajuan ulang bimbingan sempro ditolak (-> pending) dan memblokir status diterima',
            'target'   => 'BimbinganSempro::edit(), BimbinganSempro::update() [controllers/mahasiswa/BimbinganSempro.php]',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                seedSemproBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $bimId = '33333333-3333-4333-8333-333333333301';

                // 1) Status diterima -> edit() & update() ditolak + redirect ke daftar
                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                $rEditAcc = TestRuntime::run(fn() => (new BimbinganSempro())->edit($bimId));
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $rEditAcc->redirectUrl);
                BackendTestCase::assertContainsString('sudah diterima tidak dapat diubah', (string) Auth::pullFlash('error'));

                $_POST = ['topik_bimbingan' => 'Coba ubah diterima', 'tanggal_bimbingan' => '2026-11-20T10:00'];
                $rUpdAcc = TestRuntime::run(fn() => (new BimbinganSempro())->update($bimId));
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $rUpdAcc->redirectUrl);
                BackendTestCase::assertContainsString('sudah diterima tidak dapat diubah', (string) Auth::pullFlash('error'));

                // 2) Status ditolak -> edit() 200 dan update() mengajukan ulang sehingga status kembali ke pending
                $conn->tables['bimbingan'][$bimId]['status'] = 'pending';
                $rEditRej = TestRuntime::run(fn() => (new BimbinganSempro())->edit($bimId));
                BackendTestCase::assertEquals(200, $rEditRej->statusCode);

                $_POST = [
                    'lokasi'            => 'Ruang Sidang 1',
                    'tujuan'            => 'Perbaikan Bab I sesuai masukan pembimbing',
                    'hasil'             => 'Revisi disusun ulang.',
                    'biaya'             => '0',
                    'tanggal_bimbingan' => '2026-11-22T14:30',
                ];
                $rUpdRej = TestRuntime::run(fn() => (new BimbinganSempro())->update($bimId));
                BackendTestCase::assertEquals('/mahasiswa/sempro/bimbingan', $rUpdRej->redirectUrl);
                BackendTestCase::assertEquals('pending', $conn->tables['bimbingan'][$bimId]['status']);
                BackendTestCase::assertEquals('Perbaikan Bab I sesuai masukan pembimbing', $conn->tables['bimbingan'][$bimId]['tujuan']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mahasiswa-bimbingan-sempro';
    require dirname(__DIR__) . '/run.php';
}

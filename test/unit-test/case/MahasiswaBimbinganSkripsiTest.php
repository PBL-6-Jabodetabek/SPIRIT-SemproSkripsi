<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/BimbinganSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaBimbinganSkripsiModel.php';

function seedSkripsiBimbinganState(): void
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
        'status'              => 'bimbingan_skripsi',
        'created_at'          => $now,
        'updated_at'          => null,
        'deleted_at'          => null,
    ];
    $sampleBimSkripsiId = '33333333-3333-4333-8333-333333333302';
    $conn->tables['bimbingan'][$sampleBimSkripsiId] = [
        'id'                => $sampleBimSkripsiId,
        'pembimbing_id'     => $samplePembimbingId,
        'tugas_akhir_id'    => $sampleTaId,
        'tahun_akademik_id' => $tahunAkademikId,
        'tahapan'           => 1,
        'status'            => 'pending',
        'tipe'              => 'skripsi',
        'tanggal_bimbingan' => '2026-11-05',
        'topik_bimbingan'   => 'Diskusi Metodologi Penelitian dan Pengumpulan Dataset',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];
}

function getMahasiswaBimbinganSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-BIM-SKR-001',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Bimbingan Skripsi tanpa login diarahkan ke /login',
            'target'   => 'BimbinganSkripsi::__construct() [controllers/mahasiswa/BimbinganSkripsi.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new BimbinganSkripsi();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-002',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Bimbingan Skripsi oleh role non-mahasiswa ditolak dengan HTTP 403',
            'target'   => 'BimbinganSkripsi::__construct()',
            'run'      => function (): void {
                foreach (['admin', 'dosen'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $res = TestRuntime::run(function () {
                        new BimbinganSkripsi();
                    });
                    BackendTestCase::assertEquals(403, $res->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-003',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa mengambil data tugas akhir & riwayat bimbingan skripsi',
            'target'   => 'MahasiswaBimbinganSkripsiModel::getTugasAkhirByMahasiswa(), MahasiswaBimbinganSkripsiModel::getBimbinganList()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                $model = new MahasiswaBimbinganSkripsiModel();
                $mhs1Id = '55555555-5555-4555-8555-555555555501';

                $ta = $model->getTugasAkhirByMahasiswa($mhs1Id);
                BackendTestCase::assertTrue($ta !== null);
                BackendTestCase::assertEquals('Sistem Rekomendasi Topik Skripsi Menggunakan Machine Learning', $ta['judul']);

                $list = $model->getBimbinganList((string)$ta['id'], 'skripsi');
                BackendTestCase::assertTrue(is_array($list));
                BackendTestCase::assertTrue(count($list) >= 1);
                BackendTestCase::assertEquals('skripsi', $list[0]['tipe']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-004',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Perhitungan nomor tahapan bimbingan skripsi bertambah secara otomatis',
            'target'   => 'MahasiswaBimbinganSkripsiModel::getNextTahapan()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                $model = new MahasiswaBimbinganSkripsiModel();
                $taId = '77777777-7777-4777-8777-777777777701';

                $nextTahapan = $model->getNextTahapan($taId, 'skripsi');
                BackendTestCase::assertTrue($nextTahapan >= 2);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-005',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa membuat catatan bimbingan skripsi baru berstatus pending',
            'target'   => 'MahasiswaBimbinganSkripsiModel::create(), BimbinganSkripsi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                $GLOBALS['conn']->tables['bimbingan']['33333333-3333-4333-8333-333333333302']['status'] = 'diterima';
                BackendTestCase::loginAs('mahasiswa');
                $model = new MahasiswaBimbinganSkripsiModel();

                $newId = $model->create([
                    'pembimbing_id'     => '66666666-6666-4666-8666-666666666601',
                    'tugas_akhir_id'    => '77777777-7777-4777-8777-777777777701',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'tahapan'           => 2,
                    'tipe'              => 'skripsi',
                    'tanggal_bimbingan' => '2026-11-08 10:00:00',
                    'lokasi'            => 'Ruang Bimbingan TI',
                    'tujuan'            => 'Konsultasi Implementasi Arsitektur Model Transformer',
                    'hasil'             => 'Evaluasi metrik validasi berhasil.',
                    'biaya'             => '0.00',
                ]);

                BackendTestCase::assertTrue(!empty($newId));

                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                $detail = $model->getBimbinganById($newId, 'skripsi', $mhs1Id);
                BackendTestCase::assertTrue($detail !== null);
                BackendTestCase::assertEquals('pending', $detail['status']);
                BackendTestCase::assertEquals('Konsultasi Implementasi Arsitektur Model Transformer', $detail['tujuan']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-006',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Validasi store() menolak jika tanggal_bimbingan atau topik_bimbingan kosong',
            'target'   => 'BimbinganSkripsi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                $GLOBALS['conn']->tables['bimbingan']['33333333-3333-4333-8333-333333333302']['status'] = 'diterima';
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'tanggal_bimbingan' => '',
                    'topik_bimbingan'   => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new BimbinganSkripsi();
                    $ctrl->store();
                });

                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan/create', $res->redirectUrl);
                $flashErrors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(count($flashErrors) >= 2);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-007',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mahasiswa memperbarui catatan bimbingan skripsi',
            'target'   => 'MahasiswaBimbinganSkripsiModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                $model = new MahasiswaBimbinganSkripsiModel();
                $bimId = '33333333-3333-4333-8333-333333333302';

                $ok = $model->update($bimId, [
                    'lokasi'            => 'Lab Komputasi',
                    'tujuan'            => 'Revisi Bab 3 Metodologi Penelitian & Desain Sistem',
                    'hasil'             => 'Diagram sistem disempurnakan.',
                    'biaya'             => '0.00',
                    'tanggal_bimbingan' => '2026-11-06 11:00:00',
                ], 'pending');

                BackendTestCase::assertTrue($ok);
                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                $detail = $model->getBimbinganById($bimId, 'skripsi', $mhs1Id);
                BackendTestCase::assertEquals('pending', $detail['status']);
                BackendTestCase::assertEquals('Revisi Bab 3 Metodologi Penelitian & Desain Sistem', $detail['tujuan']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-008',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'canModify() menolak pengubahan catatan bimbingan skripsi yang berstatus diterima',
            'target'   => 'MahasiswaBimbinganSkripsiModel::canModify()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertTrue(MahasiswaBimbinganSkripsiModel::canModify('pending'));
                BackendTestCase::assertTrue(MahasiswaBimbinganSkripsiModel::canModify('ditolak'));
                BackendTestCase::assertTrue(!MahasiswaBimbinganSkripsiModel::canModify('diterima'));
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-009',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Mahasiswa soft delete bimbingan skripsi yang masih pending',
            'target'   => 'MahasiswaBimbinganSkripsiModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                $model = new MahasiswaBimbinganSkripsiModel();
                $bimId = '33333333-3333-4333-8333-333333333302';

                $ok = $model->delete($bimId);
                BackendTestCase::assertTrue($ok);

                $mhs1Id = '55555555-5555-4555-8555-555555555501';
                $detail = $model->getBimbinganById($bimId, 'skripsi', $mhs1Id);
                BackendTestCase::assertEquals(null, $detail);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-010',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'BimbinganSkripsi::index() merender halaman dengan ambang minimum bimbingan skripsi 10 kali',
            'target'   => 'BimbinganSkripsi::index() [controllers/mahasiswa/BimbinganSkripsi.php]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $res = TestRuntime::run(function () {
                    (new BimbinganSkripsi())->index();
                });
                BackendTestCase::assertEquals(200, $res->statusCode);
                BackendTestCase::assertContainsString('/10 sesi', $res->body, 'Halaman bimbingan skripsi harus menampilkan ambang minimum 10 sesi');
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-011',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'getUnacceptedBimbingan(), create(), dan store() memblokir pengajuan bimbingan skripsi baru saat ada bimbingan pending atau ditolak',
            'target'   => 'MahasiswaBimbinganSkripsiModel::getUnacceptedBimbingan(), BimbinganSkripsi::create(), BimbinganSkripsi::store()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $taId  = '77777777-7777-4777-8777-777777777701';
                $bimId = '33333333-3333-4333-8333-333333333302';
                $conn->tables['tugas_akhir'][$taId]['status'] = 'bimbingan_skripsi';
                $model = new MahasiswaBimbinganSkripsiModel();

                // 1) Status pending -> diblokir pada create() & store()
                $unaccPending = $model->getUnacceptedBimbingan($taId, 'skripsi');
                BackendTestCase::assertNotNull($unaccPending);
                BackendTestCase::assertEquals('pending', $unaccPending['status']);

                $resCreatePending = TestRuntime::run(fn () => (new BimbinganSkripsi())->create());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resCreatePending->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'masih menunggu persetujuan'));

                $_POST = ['tanggal_bimbingan' => '2026-11-15T10:00', 'lokasi' => 'Lab TI', 'tujuan' => 'Bimbingan Skripsi Baru', 'hasil' => 'Progres baru', 'biaya' => '0'];
                $resStorePending = TestRuntime::run(fn () => (new BimbinganSkripsi())->store());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resStorePending->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'masih menunggu persetujuan'));

                // 2) Status ditolak -> diblokir sebelum disetujui
                $conn->tables['bimbingan'][$bimId]['status'] = 'ditolak';
                $unaccRejected = $model->getUnacceptedBimbingan($taId, 'skripsi');
                BackendTestCase::assertNotNull($unaccRejected);
                BackendTestCase::assertEquals('ditolak', $unaccRejected['status']);

                $resCreateRej = TestRuntime::run(fn () => (new BimbinganSkripsi())->create());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resCreateRej->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'menunggu persetujuan'));

                $resStoreRej = TestRuntime::run(fn () => (new BimbinganSkripsi())->store());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resStoreRej->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'menunggu persetujuan'));

                // 3) Status diterima -> getUnacceptedBimbingan() mengembalikan null
                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                BackendTestCase::assertNull($model->getUnacceptedBimbingan($taId, 'skripsi'));
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-012',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Boundary',
            'priority' => 'P0',
            'title'    => 'canDelete() dan delete() menolak penghapusan bimbingan skripsi berstatus ditolak atau diterima, namun mengizinkan pending',
            'target'   => 'MahasiswaBimbinganSkripsiModel::canDelete(), BimbinganSkripsi::delete()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $bimId = '33333333-3333-4333-8333-333333333302';
                BackendTestCase::assertTrue(MahasiswaBimbinganSkripsiModel::canDelete('pending'));
                BackendTestCase::assertFalse(MahasiswaBimbinganSkripsiModel::canDelete('ditolak'));
                BackendTestCase::assertFalse(MahasiswaBimbinganSkripsiModel::canDelete('diterima'));

                // 1) Status ditolak -> tidak dapat dihapus
                $conn->tables['bimbingan'][$bimId]['status'] = 'ditolak';
                $resDelRej = TestRuntime::run(fn () => (new BimbinganSkripsi())->delete($bimId));
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resDelRej->redirectUrl);
                BackendTestCase::assertNull($conn->tables['bimbingan'][$bimId]['deleted_at']);

                // 2) Status diterima -> dilarang dihapus
                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                $resDelAcc = TestRuntime::run(fn () => (new BimbinganSkripsi())->delete($bimId));
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resDelAcc->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'sudah diterima tidak dapat dihapus'));
                BackendTestCase::assertNull($conn->tables['bimbingan'][$bimId]['deleted_at']);

                // 3) Status pending -> berhasil dihapus
                $conn->tables['bimbingan'][$bimId]['status'] = 'pending';
                $resDelOk = TestRuntime::run(fn () => (new BimbinganSkripsi())->delete($bimId));
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resDelOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil dihapus'));
                BackendTestCase::assertNotNull($conn->tables['bimbingan'][$bimId]['deleted_at']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-013',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Controller edit() dan update() mengizinkan pengajuan ulang bimbingan skripsi ditolak (-> pending) dan memblokir status diterima',
            'target'   => 'BimbinganSkripsi::edit(), BimbinganSkripsi::update() [controllers/mahasiswa/BimbinganSkripsi.php]',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $bimId = '33333333-3333-4333-8333-333333333302';

                // 1) Status diterima -> edit() & update() ditolak + redirect ke daftar
                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                $rEditAcc = TestRuntime::run(fn() => (new BimbinganSkripsi())->edit($bimId));
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $rEditAcc->redirectUrl);
                BackendTestCase::assertContainsString('sudah diterima tidak dapat diubah', (string) Auth::pullFlash('error'));

                $_POST = ['topik_bimbingan' => 'Coba ubah diterima', 'tanggal_bimbingan' => '2026-11-20T10:00'];
                $rUpdAcc = TestRuntime::run(fn() => (new BimbinganSkripsi())->update($bimId));
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $rUpdAcc->redirectUrl);
                BackendTestCase::assertContainsString('sudah diterima tidak dapat diubah', (string) Auth::pullFlash('error'));

                // 2) Status ditolak -> edit() 200 dan update() mengajukan ulang sehingga status kembali ke pending
                $conn->tables['bimbingan'][$bimId]['status'] = 'pending';
                $rEditRej = TestRuntime::run(fn() => (new BimbinganSkripsi())->edit($bimId));
                BackendTestCase::assertEquals(200, $rEditRej->statusCode);

                $_POST = [
                    'lokasi'            => 'Ruang Lab Skripsi',
                    'tujuan'            => 'Perbaikan Bab IV Analisis Skripsi',
                    'hasil'             => 'Hasil pengujian diperbaiki.',
                    'biaya'             => '0',
                    'tanggal_bimbingan' => '2026-11-25T15:00',
                ];
                $rUpdRej = TestRuntime::run(fn() => (new BimbinganSkripsi())->update($bimId));
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $rUpdRej->redirectUrl);
                BackendTestCase::assertEquals('pending', $conn->tables['bimbingan'][$bimId]['status']);
                BackendTestCase::assertEquals('Perbaikan Bab IV Analisis Skripsi', $conn->tables['bimbingan'][$bimId]['tujuan']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIM-SKR-014',
            'group'    => 'mahasiswa-bimbingan-skripsi',
            'category' => 'State Transition',
            'priority' => 'P0',
            'title'    => 'Menambah bimbingan skripsi setelah ACC sebelum daftar sidang mereset skripsi_approval_status ke belum_diajukan, tidak mereset jika sudah daftar atau tahap sidang_skripsi',
            'target'   => 'MahasiswaBimbinganSkripsiModel::create(), BimbinganSkripsi::store()',
            'run'      => function (): void {
                global $conn;

                // 1) Status bimbingan_skripsi + ACC disetujui + belum daftar -> reset ke belum_diajukan + flash reminder
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $taId  = '77777777-7777-4777-8777-777777777701';
                $bimId = '33333333-3333-4333-8333-333333333302';
                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                $conn->tables['tugas_akhir'][$taId]['status'] = 'bimbingan_skripsi';
                $conn->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'disetujui';
                $conn->tables['tugas_akhir'][$taId]['skripsi_approval_note'] = 'ACC awal';
                $conn->tables['tugas_akhir'][$taId]['skripsi_registered_at'] = null;

                $_POST = [
                    'lokasi'            => 'Ruang Bimbingan TI',
                    'tujuan'            => 'Konsultasi Revisi Bab V',
                    'hasil'             => 'Penyesuaian kesimpulan.',
                    'biaya'             => '0',
                    'tanggal_bimbingan' => '2026-11-18T10:00',
                ];
                $resReset = TestRuntime::run(fn () => (new BimbinganSkripsi())->store());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resReset->redirectUrl);
                BackendTestCase::assertEquals('belum_diajukan', $conn->tables['tugas_akhir'][$taId]['skripsi_approval_status']);
                BackendTestCase::assertNull($conn->tables['tugas_akhir'][$taId]['skripsi_approval_note']);
                BackendTestCase::assertNull($conn->tables['tugas_akhir'][$taId]['skripsi_registered_at']);
                BackendTestCase::assertContainsString('persetujuan', (string) Auth::pullFlash('success'));

                // 2) skripsi_registered_at sudah terisi -> tidak mereset persetujuan
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                $conn->tables['tugas_akhir'][$taId]['status'] = 'bimbingan_skripsi';
                $conn->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'disetujui';
                $conn->tables['tugas_akhir'][$taId]['skripsi_approval_note'] = 'Sudah daftar';
                $conn->tables['tugas_akhir'][$taId]['skripsi_registered_at'] = '2026-11-20 09:00:00';

                $model = new MahasiswaBimbinganSkripsiModel();
                $model->create([
                    'pembimbing_id'     => '66666666-6666-4666-8666-666666666601',
                    'tugas_akhir_id'    => $taId,
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'tahapan'           => 2,
                    'tipe'              => 'skripsi',
                    'tanggal_bimbingan' => '2026-11-21 10:00:00',
                    'lokasi'            => 'Ruang Bimbingan TI',
                    'tujuan'            => 'Konsultasi Pra-Sidang',
                    'hasil'             => 'Slide presentasi dicek.',
                    'biaya'             => '0.00',
                ]);
                BackendTestCase::assertEquals('disetujui', $conn->tables['tugas_akhir'][$taId]['skripsi_approval_status']);
                BackendTestCase::assertEquals('Sudah daftar', $conn->tables['tugas_akhir'][$taId]['skripsi_approval_note']);
                BackendTestCase::assertEquals('2026-11-20 09:00:00', $conn->tables['tugas_akhir'][$taId]['skripsi_registered_at']);

                // 3) Status sudah masuk sidang_skripsi -> store() diblokir & tidak terjadi reset
                BackendTestCase::resetState();
                seedSkripsiBimbinganState();
                BackendTestCase::loginAs('mahasiswa');

                $conn->tables['bimbingan'][$bimId]['status'] = 'diterima';
                $conn->tables['tugas_akhir'][$taId]['status'] = 'sidang_skripsi';
                $conn->tables['tugas_akhir'][$taId]['skripsi_approval_status'] = 'disetujui';
                $conn->tables['tugas_akhir'][$taId]['skripsi_registered_at'] = '2026-11-20 09:00:00';

                $_POST = [
                    'lokasi'            => 'Ruang Bimbingan TI',
                    'tujuan'            => 'Coba tambah saat sidang',
                    'hasil'             => 'Tidak boleh masuk.',
                    'biaya'             => '0',
                    'tanggal_bimbingan' => '2026-11-22T10:00',
                ];
                $resBlocked = TestRuntime::run(fn () => (new BimbinganSkripsi())->store());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/bimbingan', $resBlocked->redirectUrl);
                BackendTestCase::assertContainsString('belum berada pada tahap bimbingan skripsi', (string) Auth::pullFlash('error'));
                BackendTestCase::assertEquals('disetujui', $conn->tables['tugas_akhir'][$taId]['skripsi_approval_status']);
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mahasiswa-bimbingan-skripsi';
    require dirname(__DIR__) . '/run.php';
}

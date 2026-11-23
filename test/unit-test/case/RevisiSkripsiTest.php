<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/RevisiSkripsi.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/RevisiSkripsi.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/RevisiSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaRevisiSkripsiModel.php';
require_once dirname(__DIR__, 3) . '/models/DosenRevisiSkripsiModel.php';
require_once dirname(__DIR__, 3) . '/models/AdminRevisiSkripsiModel.php';

function seedRevisiSkripsiState(string $statusTa = 'revisi_skripsi', bool $withRevision = false): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $mhs2Id    = '55555555-5555-4555-8555-555555555502';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $ta1Id     = '77777777-7777-4777-8777-777777777921';
    $ta2Id     = '77777777-7777-4777-8777-777777777922';
    $rev1Id    = '22223333-4444-4555-8666-777788889901';
    $rev2Id    = '22223333-4444-4555-8666-777788889902';

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Implementasi Revisi Sidang Skripsi Akademik',
        'sub_judul'           => 'Studi Kasus SPIRIT',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $statusTa,
        'draft_proposal'      => 'https://storage.spirit.local/skripsi-v1.pdf',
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
        'status'              => 'revisi_skripsi',
        'draft_proposal'      => 'https://storage.spirit.local/other-skripsi.pdf',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['penguji']['pg-rev-skr-chair'] = [
        'id'             => 'pg-rev-skr-chair',
        'tugas_akhir_id' => $ta1Id,
        'dosen_id'       => $dosen2Id,
        'kategori'       => 'skripsi',
        'peran'          => 'Ketua Penguji',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];

    $conn->tables['log_tugas_akhir']['log-rev-skr-note'] = [
        'id'             => 'log-rev-skr-note',
        'tugas_akhir_id' => $ta1Id,
        'user_id'        => '22222222-2222-4222-8222-222222222202',
        'tipe'           => 'skripsi',
        'aktivitas'      => 'Hasil Sidang Skripsi: Diterima',
        'status_lama'    => 'sidang_skripsi',
        'status_baru'    => 'revisi_skripsi',
        'keterangan'     => json_encode(['catatan_revisi' => 'Lengkapi analisis kesimpulan dan lampiran kode.']),
        'created_at'     => $now,
    ];

    if ($withRevision) {
        $conn->tables['revisi_skripsi'][$rev1Id] = [
            'id'             => $rev1Id,
            'dosen_id'       => $dosen1Id,
            'tugas_akhir_id' => $ta1Id,
            'status'         => false,
            'catatan'        => 'Sudah melengkapi Bab V dan lampiran.',
            'catatan_dosen'  => null,
            'deadline'       => date('Y-m-d H:i:s', strtotime('+14 days')),
            'file_path'      => 'https://storage.spirit.local/revisi-skripsi-v1.pdf',
            'created_at'     => $now,
        ];
        $conn->tables['revisi_skripsi'][$rev2Id] = [
            'id'             => $rev2Id,
            'dosen_id'       => $dosen2Id,
            'tugas_akhir_id' => $ta2Id,
            'status'         => false,
            'catatan'        => 'Revisi milik bimbingan dosen lain.',
            'catatan_dosen'  => null,
            'deadline'       => date('Y-m-d H:i:s', strtotime('+14 days')),
            'file_path'      => 'https://storage.spirit.local/revisi-skripsi-other.pdf',
            'created_at'     => $now,
        ];
    }

    return compact('tahunId', 'mhs1Id', 'mhs2Id', 'dosen1Id', 'dosen2Id', 'ta1Id', 'ta2Id', 'rev1Id', 'rev2Id');
}

function getRevisiSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-REV-SKR-001',
            'group'    => 'revisi-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'target'   => 'MahasiswaRevisiSkripsiController, DosenRevisiSkripsiController, AdminRevisiSkripsiController',
            'title'    => 'RBAC 3 role pada modul Revisi Skripsi (/login tamu, 403 lintas role) serta legacyRedirect() admin ke /admin/skripsi/revisi',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new MahasiswaRevisiSkripsiController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new DosenRevisiSkripsiController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => new AdminRevisiSkripsiController())->redirectUrl);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new MahasiswaRevisiSkripsiController())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenRevisiSkripsiController())->statusCode);
                BackendTestCase::assertEquals('/admin/skripsi/revisi', TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->legacyRedirect())->redirectUrl);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new MahasiswaRevisiSkripsiController())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new AdminRevisiSkripsiController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new DosenRevisiSkripsiController())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => new AdminRevisiSkripsiController())->statusCode);
            },
        ],
        [
            'id'       => 'TC-REV-SKR-002',
            'group'    => 'revisi-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'MahasiswaRevisiSkripsiController::index(), ajukan()',
            'title'    => 'Mahasiswa index() merender catatan penguji skripsi dan ajukan() memvalidasi tahap revisi_skripsi, catatan wajib, serta berkas PDF',
            'run'      => function (): void {
                // 1. Status masih sidang_skripsi -> ajukan ditolak
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                seedRevisiSkripsiState('sidang_skripsi', false);
                $_POST  = ['catatan_perubahan' => 'Perbaikan'];
                $_FILES = [];
                $rStage = TestRuntime::run(fn() => (new MahasiswaRevisiSkripsiController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/skripsi/revisi', $rStage->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tahap revisi skripsi'));

                // 2. Status revisi_skripsi -> index() render 200 & getCatatanPenguji() memuat catatan ketua penguji
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                $ids = seedRevisiSkripsiState('revisi_skripsi', false);
                $rIdx = TestRuntime::run(fn() => (new MahasiswaRevisiSkripsiController())->index());
                BackendTestCase::assertEquals(200, $rIdx->statusCode);
                $notes = (new MahasiswaRevisiSkripsiModel())->getCatatanPenguji($ids['ta1Id']);
                BackendTestCase::assertEquals(1, count($notes));
                BackendTestCase::assertTrue(str_contains($notes[0]['catatan'], 'lampiran kode'));

                // 3. Catatan perubahan kosong -> ditolak
                $_POST  = ['catatan_perubahan' => '   '];
                $_FILES = [];
                TestRuntime::run(fn() => (new MahasiswaRevisiSkripsiController())->ajukan());
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'wajib diisi'));

                // 4. Tanpa file -> ditolak
                $_POST  = ['catatan_perubahan' => 'Sudah diperbaiki'];
                $_FILES = ['draft_skripsi' => ['name' => '', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE]];
                TestRuntime::run(fn() => (new MahasiswaRevisiSkripsiController())->ajukan());
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'wajib diunggah'));

                // 5. File bukan PDF -> ditolak
                $_FILES = ['draft_skripsi' => ['name' => 'revisi.docx', 'tmp_name' => __FILE__, 'size' => 256, 'error' => UPLOAD_ERR_OK]];
                TestRuntime::run(fn() => (new MahasiswaRevisiSkripsiController())->ajukan());
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Hanya file PDF'));
            },
        ],
        [
            'id'       => 'TC-REV-SKR-003',
            'group'    => 'revisi-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'MahasiswaRevisiSkripsiModel::ajukanRevisi(), getRevisiSkripsi()',
            'title'    => 'ajukanRevisi() membuat record baru (menunggu_review) dan mengganti draft lama + mereset catatan_dosen saat ajukan ulang',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $ids   = seedRevisiSkripsiState('revisi_skripsi', false);
                $model = new MahasiswaRevisiSkripsiModel();

                $old1 = $model->ajukanRevisi(
                    $ids['ta1Id'],
                    $ids['dosen1Id'],
                    'https://storage.spirit.local/rev-skripsi-1.pdf',
                    'Revisi pertama Bab V',
                    '33333333-3333-4333-8333-333333333301'
                );
                BackendTestCase::assertEquals(null, $old1);

                $rev = $model->getRevisiSkripsi($ids['ta1Id']);
                BackendTestCase::assertNotNull($rev);
                BackendTestCase::assertEquals('menunggu_review', $rev['status_code']);
                BackendTestCase::assertEquals('https://storage.spirit.local/rev-skripsi-1.pdf', $rev['file_path']);

                // Simulasi ditolak dosen lalu ajukan ulang -> mengganti draft lama dan reset catatan_dosen
                $conn->tables['revisi_skripsi'][$rev['id']]['catatan_dosen'] = 'Perbaiki daftar pustaka';
                $old2 = $model->ajukanRevisi(
                    $ids['ta1Id'],
                    $ids['dosen1Id'],
                    'https://storage.spirit.local/rev-skripsi-2.pdf',
                    'Revisi kedua setelah masukan',
                    '33333333-3333-4333-8333-333333333301'
                );
                BackendTestCase::assertEquals('https://storage.spirit.local/rev-skripsi-1.pdf', $old2);

                $rev2 = $model->getRevisiSkripsi($ids['ta1Id']);
                BackendTestCase::assertEquals('menunggu_review', $rev2['status_code']);
                BackendTestCase::assertEquals(null, $rev2['catatan_dosen']);
                BackendTestCase::assertEquals('https://storage.spirit.local/rev-skripsi-2.pdf', $rev2['file_path']);
            },
        ],
        [
            'id'       => 'TC-REV-SKR-004',
            'group'    => 'revisi-skripsi',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'target'   => 'DosenRevisiSkripsiController::index(), detail() & DosenRevisiSkripsiModel',
            'title'    => 'Anti-IDOR Dosen Revisi Skripsi: getDaftarRevisi() & detail() hanya mengizinkan revisi bimbingan dosen login dan menolak UUID invalid',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedRevisiSkripsiState('revisi_skripsi', true);

                $model = new DosenRevisiSkripsiModel();
                $list  = $model->getDaftarRevisi($ids['dosen1Id']);
                BackendTestCase::assertEquals(1, count($list));
                BackendTestCase::assertEquals($ids['rev1Id'], $list[0]['revisi_id']);

                // Detail milik dosen login -> 200
                $rOk = TestRuntime::run(fn() => (new DosenRevisiSkripsiController())->detail($ids['rev1Id']));
                BackendTestCase::assertEquals(200, $rOk->statusCode);

                // Anti-IDOR: detail milik dosen 2 -> redirect + error
                $rIdor = TestRuntime::run(fn() => (new DosenRevisiSkripsiController())->detail($ids['rev2Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/revisi', $rIdor->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak ditemukan'));

                // UUID invalid -> redirect + error
                $rBad = TestRuntime::run(fn() => (new DosenRevisiSkripsiController())->detail('invalid-uuid'));
                BackendTestCase::assertEquals('/dosen/skripsi/revisi', $rBad->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak ditemukan'));
            },
        ],
        [
            'id'       => 'TC-REV-SKR-005',
            'group'    => 'revisi-skripsi',
            'category' => 'Negatif',
            'priority' => 'P0',
            'target'   => 'DosenRevisiSkripsiController::tolak() & tolakRevisi()',
            'title'    => 'Dosen tolak() mewajibkan catatan perbaikan, menyimpan catatan_dosen, dan mempertahankan status tugas_akhir di revisi_skripsi',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedRevisiSkripsiState('revisi_skripsi', true);

                // Catatan kosong -> ditolak
                $_POST = ['catatan_dosen' => '   '];
                $rEmpty = TestRuntime::run(fn() => (new DosenRevisiSkripsiController())->tolak($ids['rev1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/revisi/' . $ids['rev1Id'], $rEmpty->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'Catatan perbaikan wajib diisi'));

                // Catatan valid -> status tetap FALSE, catatan tersimpan, TA tetap revisi_skripsi
                $_POST = ['catatan_dosen' => 'Tambahkan pengujian beban di Bab IV.'];
                $rOk = TestRuntime::run(fn() => (new DosenRevisiSkripsiController())->tolak($ids['rev1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/revisi', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'ditolak'));
                BackendTestCase::assertFalse((bool)$conn->tables['revisi_skripsi'][$ids['rev1Id']]['status']);
                BackendTestCase::assertEquals('Tambahkan pengujian beban di Bab IV.', $conn->tables['revisi_skripsi'][$ids['rev1Id']]['catatan_dosen']);
                BackendTestCase::assertEquals('revisi_skripsi', $conn->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-REV-SKR-006',
            'group'    => 'revisi-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'DosenRevisiSkripsiController::terima() & terimaRevisi()',
            'title'    => 'Dosen terima() menyetujui revisi skripsi (status = true) dan memajukan tugas_akhir ke status lulus',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedRevisiSkripsiState('revisi_skripsi', true);

                $_POST = ['catatan_dosen' => 'Revisi final sudah lengkap, selamat lulus.'];
                $rOk = TestRuntime::run(fn() => (new DosenRevisiSkripsiController())->terima($ids['rev1Id']));
                BackendTestCase::assertEquals('/dosen/skripsi/revisi', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'LULUS'));
                BackendTestCase::assertTrue((bool)$conn->tables['revisi_skripsi'][$ids['rev1Id']]['status']);
                BackendTestCase::assertEquals('lulus', $conn->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // Anti-IDOR terima revisi milik dosen lain -> gagal
                TestRuntime::run(fn() => (new DosenRevisiSkripsiController())->terima($ids['rev2Id']));
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'bukan dosen pembimbing'));
            },
        ],
        [
            'id'       => 'TC-REV-SKR-007',
            'group'    => 'revisi-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'target'   => 'AdminRevisiSkripsiController::index(), create(), store(), update()',
            'title'    => 'Admin index() filter, store() validasi & tambah revisi, serta update() menyinkronkan transisi revisi_skripsi <-> lulus',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedRevisiSkripsiState('revisi_skripsi', true);

                // Render index() & create()
                BackendTestCase::assertEquals(200, TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->index())->statusCode);
                BackendTestCase::assertEquals(200, TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->create())->statusCode);

                // store() invalid -> redirect ke /create + error
                $_POST = ['tugas_akhir_id' => 'invalid', 'dosen_id' => 'invalid'];
                $rBad = TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->store());
                BackendTestCase::assertEquals('/admin/skripsi/revisi/create', $rBad->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'wajib dipilih'));

                // store() valid dengan status=1 -> TA maju ke lulus
                $_POST = [
                    'tugas_akhir_id' => $ids['ta1Id'],
                    'dosen_id'       => $ids['dosen1Id'],
                    'status'         => '1',
                    'catatan'        => 'Ditambahkan admin',
                    'file_path'      => 'https://storage.spirit.local/admin-rev-skripsi.pdf',
                ];
                $rStore = TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->store());
                BackendTestCase::assertEquals('/admin/skripsi/revisi', $rStore->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil ditambahkan'));
                BackendTestCase::assertEquals('lulus', $conn->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // update() revisi 1 menjadi status=1 lalu kembalikan status=0 -> TA kembali revisi_skripsi
                $conn->tables['tugas_akhir'][$ids['ta1Id']]['status'] = 'revisi_skripsi';
                $_POST = ['status' => '1', 'catatan' => 'Disetujui admin', 'catatan_dosen' => 'OK'];
                TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->update($ids['rev1Id']));
                BackendTestCase::assertEquals('lulus', $conn->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                $_POST = ['status' => '0', 'catatan' => 'Dibuka ulang', 'catatan_dosen' => 'Perlu revisi tambahan'];
                TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->update($ids['rev1Id']));
                BackendTestCase::assertEquals('revisi_skripsi', $conn->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-REV-SKR-008',
            'group'    => 'revisi-skripsi',
            'category' => 'Positif',
            'priority' => 'P1',
            'target'   => 'AdminRevisiSkripsiController::detail(), edit(), delete()',
            'title'    => 'Admin detail()/edit() menolak UUID tidak valid dan delete() menghapus record revisi skripsi',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedRevisiSkripsiState('revisi_skripsi', true);

                $rBadDetail = TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->detail('bukan-uuid'));
                BackendTestCase::assertEquals('/admin/skripsi/revisi', $rBadDetail->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak ditemukan'));

                $rBadEdit = TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->edit('bukan-uuid'));
                BackendTestCase::assertEquals('/admin/skripsi/revisi', $rBadEdit->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('error'), 'tidak ditemukan'));

                BackendTestCase::assertEquals(200, TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->detail($ids['rev1Id']))->statusCode);
                BackendTestCase::assertEquals(200, TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->edit($ids['rev1Id']))->statusCode);

                $rDel = TestRuntime::run(fn() => (new AdminRevisiSkripsiController())->delete($ids['rev1Id']));
                BackendTestCase::assertEquals('/admin/skripsi/revisi', $rDel->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string)Auth::pullFlash('success'), 'berhasil dihapus'));
                BackendTestCase::assertEquals(null, (new AdminRevisiSkripsiModel())->getById($ids['rev1Id']));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=revisi-skripsi';
    require dirname(__DIR__) . '/run.php';
}

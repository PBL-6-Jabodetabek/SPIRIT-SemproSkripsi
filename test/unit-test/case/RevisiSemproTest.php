<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/RevisiSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/RevisiSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/RevisiSempro.php';
require_once dirname(__DIR__, 3) . '/models/MahasiswaRevisiSemproModel.php';
require_once dirname(__DIR__, 3) . '/models/DosenRevisiSemproModel.php';
require_once dirname(__DIR__, 3) . '/models/AdminRevisiSemproModel.php';

function seedRevisiSemproState(string $statusTa = 'revisi_proposal', bool $withRevision = false): array
{
    global $conn;
    $now       = date('Y-m-d H:i:s');
    $tahunId   = '88888888-8888-4888-8888-888888888801';
    $mhs1Id    = '55555555-5555-4555-8555-555555555501';
    $mhs2Id    = '55555555-5555-4555-8555-555555555502';
    $dosen1Id  = '44444444-4444-4444-8444-444444444401';
    $dosen2Id  = '44444444-4444-4444-8444-444444444402';
    $ta1Id     = '77777777-7777-4777-8777-777777777701';
    $ta2Id     = '77777777-7777-4777-8777-777777777702';
    $rev1Id    = '11112222-3333-4444-8555-666677778801';
    $rev2Id    = '11112222-3333-4444-8555-666677778802';

    $conn->tables['tugas_akhir'][$ta1Id] = [
        'id'                  => $ta1Id,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Implementasi Revisi Proposal Akademik',
        'sub_judul'           => 'Studi Kasus SPIRIT',
        'abstrak'             => 'Abstrak',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => $statusTa,
        'draft_proposal'      => 'https://storage.spirit.local/proposal-v1.pdf',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['tugas_akhir'][$ta2Id] = [
        'id'                  => $ta2Id,
        'mahasiswa_id'        => $mhs2Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Proposal Bimbingan Dosen Lain',
        'sub_judul'           => '',
        'abstrak'             => '',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen2Id,
        'tahun_akademik_id'   => $tahunId,
        'status'              => 'revisi_proposal',
        'draft_proposal'      => 'https://storage.spirit.local/other.pdf',
        'created_at'          => $now,
        'updated_at'          => $now,
        'deleted_at'          => null,
    ];

    $conn->tables['penguji']['pg-rev-chair'] = [
        'id'             => 'pg-rev-chair',
        'tugas_akhir_id' => $ta1Id,
        'dosen_id'       => $dosen2Id,
        'kategori'       => 'sempro',
        'peran'          => 'ketua',
        'created_at'     => $now,
        'deleted_at'     => null,
    ];

    $conn->tables['jadwal']['jad-rev-sempro'] = [
        'id'                => 'jad-rev-sempro',
        'tugas_akhir_id'    => $ta1Id,
        'tahun_akademik_id' => $tahunId,
        'lokasi_id'         => 1,
        'type'              => 'sempro',
        'status'            => false,
        'session_closed'    => $now,
        'result_snapshot'   => json_encode(['catatan_revisi' => 'Perbaiki diagram arsitektur Bab III.']),
        'created_at'        => $now,
        'updated_at'        => $now,
        'deleted_at'        => null,
    ];

    $conn->tables['log_tugas_akhir']['log-rev-note'] = [
        'id'             => 'log-rev-note',
        'tugas_akhir_id' => $ta1Id,
        'user_id'        => '22222222-2222-4222-8222-222222222202',
        'tipe'           => 'sempro',
        'aktivitas'      => 'Hasil Seminar Proposal: Diterima',
        'status_lama'    => 'seminar_proposal',
        'status_baru'    => 'revisi_proposal',
        'keterangan'     => json_encode(['catatan_revisi' => 'Perbaiki diagram arsitektur Bab III.']),
        'created_at'     => $now,
    ];

    if ($withRevision) {
        $conn->tables['revisi_sempro'][$rev1Id] = [
            'id'             => $rev1Id,
            'dosen_id'       => $dosen1Id,
            'tugas_akhir_id' => $ta1Id,
            'status'         => false,
            'catatan'        => 'Sudah memperbaiki diagram Bab III.',
            'catatan_dosen'  => null,
            'deadline'       => date('Y-m-d H:i:s', strtotime('+14 days')),
            'file_path'      => 'https://storage.spirit.local/revisi-v1.pdf',
            'created_at'     => $now,
        ];
        $conn->tables['revisi_sempro'][$rev2Id] = [
            'id'             => $rev2Id,
            'dosen_id'       => $dosen2Id,
            'tugas_akhir_id' => $ta2Id,
            'status'         => false,
            'catatan'        => 'Revisi milik bimbingan dosen lain.',
            'catatan_dosen'  => null,
            'deadline'       => date('Y-m-d H:i:s', strtotime('+14 days')),
            'file_path'      => 'https://storage.spirit.local/revisi-other.pdf',
            'created_at'     => $now,
        ];
    }

    return compact('tahunId', 'mhs1Id', 'mhs2Id', 'dosen1Id', 'dosen2Id', 'ta1Id', 'ta2Id', 'rev1Id', 'rev2Id');
}

function getRevisiSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-REV-SEM-001',
            'group'    => 'revisi-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'RBAC 3 role (Mahasiswa, Dosen, Admin) pada modul Revisi Sempro (/login untuk tamu & 403 untuk role tidak berwenang)',
            'target'   => 'MahasiswaRevisiSemproController, DosenRevisiSemproController, AdminRevisiSemproController',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn () => new MahasiswaRevisiSemproController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn () => new DosenRevisiSemproController())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn () => new AdminRevisiSemproController())->redirectUrl);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => new MahasiswaRevisiSemproController())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => new DosenRevisiSemproController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => new MahasiswaRevisiSemproController())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => new AdminRevisiSemproController())->statusCode);

                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => new DosenRevisiSemproController())->statusCode);
                BackendTestCase::assertEquals(403, TestRuntime::run(fn () => new AdminRevisiSemproController())->statusCode);
            },
        ],
        [
            'id'       => 'TC-REV-SEM-002',
            'group'    => 'revisi-sempro',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Mahasiswa index() merender catatan penguji dan ajukan() memvalidasi status revisi_proposal, catatan perubahan, serta unggahan PDF',
            'target'   => 'MahasiswaRevisiSemproController::index(), ajukan()',
            'run'      => function (): void {
                // 1. Status masih bimbingan_proposal -> ajukan ditolak
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                seedRevisiSemproState('bimbingan_proposal', false);
                $_POST = ['catatan_perubahan' => 'Perbaikan'];
                $_FILES = [];
                $rStage = TestRuntime::run(fn () => (new MahasiswaRevisiSemproController())->ajukan());
                BackendTestCase::assertEquals('/mahasiswa/sempro/revisi', $rStage->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tahap revisi proposal'));

                // 2. Status revisi_proposal -> index() merender catatan penguji
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');
                seedRevisiSemproState('revisi_proposal', false);
                $rIdx = TestRuntime::run(fn () => (new MahasiswaRevisiSemproController())->index());
                BackendTestCase::assertEquals(200, $rIdx->statusCode);
                BackendTestCase::assertTrue(str_contains($rIdx->body, 'Perbaiki diagram arsitektur Bab III.'));

                // 3. Catatan perubahan kosong -> ditolak
                $_POST = ['catatan_perubahan' => ''];
                $_FILES = [];
                $rNoNote = TestRuntime::run(fn () => (new MahasiswaRevisiSemproController())->ajukan());
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'wajib diisi'));

                // 4. Tanpa file unggahan -> ditolak
                $_POST = ['catatan_perubahan' => 'Sudah diperbaiki'];
                $_FILES = ['proposal' => ['error' => UPLOAD_ERR_NO_FILE]];
                $rNoFile = TestRuntime::run(fn () => (new MahasiswaRevisiSemproController())->ajukan());
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'wajib diunggah'));

                // 5. File bukan PDF -> ditolak
                $_FILES = [
                    'proposal' => [
                        'name'     => 'revisi.txt',
                        'tmp_name' => __FILE__,
                        'size'     => 100,
                        'error'    => UPLOAD_ERR_OK,
                    ],
                ];
                $rBadMime = TestRuntime::run(fn () => (new MahasiswaRevisiSemproController())->ajukan());
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'Hanya file PDF'));
            },
        ],
        [
            'id'       => 'TC-REV-SEM-003',
            'group'    => 'revisi-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'ajukanRevisi() membuat record baru (menunggu_review) dan mengganti draft lama + mereset catatan_dosen saat ajukan ulang',
            'target'   => 'MahasiswaRevisiSemproModel::ajukanRevisi(), getRevisiSempro()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $ids = seedRevisiSemproState('revisi_proposal', false);
                $mhsUid = '22222222-2222-4222-8222-222222222204';
                $model = new MahasiswaRevisiSemproModel();

                // 1. Pengajuan pertama -> mengembalikan null (belum ada file lama)
                $old1 = $model->ajukanRevisi($ids['ta1Id'], $ids['dosen1Id'], 'https://storage.spirit.local/rev-1.pdf', 'Revisi Bab III', $mhsUid);
                BackendTestCase::assertEquals(null, $old1);

                $rev1 = $model->getRevisiSempro($ids['ta1Id']);
                BackendTestCase::assertNotNull($rev1);
                BackendTestCase::assertEquals('menunggu_review', $rev1['status_code']);
                BackendTestCase::assertEquals('https://storage.spirit.local/rev-1.pdf', $rev1['file_url']);

                // Simulasikan penolakan dosen terlebih dahulu
                $GLOBALS['conn']->tables['revisi_sempro'][$rev1['id']]['catatan_dosen'] = 'Masih kurang detail.';
                $revRejected = $model->getRevisiSempro($ids['ta1Id']);
                BackendTestCase::assertEquals('ditolak', $revRejected['status_code']);

                // 2. Ajukan ulang -> mengembalikan oldFilePath & mereset catatan_dosen menjadi null
                $old2 = $model->ajukanRevisi($ids['ta1Id'], $ids['dosen1Id'], 'https://storage.spirit.local/rev-2.pdf', 'Revisi Bab III v2', $mhsUid);
                BackendTestCase::assertEquals('https://storage.spirit.local/rev-1.pdf', $old2);

                $rev2 = $model->getRevisiSempro($ids['ta1Id']);
                BackendTestCase::assertEquals('menunggu_review', $rev2['status_code']);
                BackendTestCase::assertEquals(null, $rev2['catatan_dosen']);
                BackendTestCase::assertEquals('https://storage.spirit.local/rev-2.pdf', $rev2['file_url']);
            },
        ],
        [
            'id'       => 'TC-REV-SEM-004',
            'group'    => 'revisi-sempro',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Anti-IDOR Dosen Revisi Sempro: getDaftarRevisi() & detail() hanya mengizinkan revisi bimbingan dosen login dan menolak UUID tidak valid',
            'target'   => 'DosenRevisiSemproController::index(), detail(), DosenRevisiSemproModel::getDaftarRevisi(), getDetail()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedRevisiSemproState('revisi_proposal', true);

                $model = new DosenRevisiSemproModel();
                $list = $model->getDaftarRevisi($ids['dosen1Id']);
                BackendTestCase::assertEquals(1, count($list));
                BackendTestCase::assertEquals($ids['rev1Id'], $list[0]['revisi_id']);

                // Detail milik sendiri -> 200 & memuat catatan penguji
                $rOwn = TestRuntime::run(fn () => (new DosenRevisiSemproController())->detail($ids['rev1Id']));
                BackendTestCase::assertEquals(200, $rOwn->statusCode);
                BackendTestCase::assertTrue(str_contains($rOwn->body, 'Perbaiki diagram arsitektur Bab III.'));

                // Anti-IDOR: detail revisi milik dosen lain -> redirect & flash error
                $rOther = TestRuntime::run(fn () => (new DosenRevisiSemproController())->detail($ids['rev2Id']));
                BackendTestCase::assertEquals('/dosen/sempro/revisi', $rOther->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tidak ditemukan'));

                // Non-UUID -> redirect & flash error
                $rBad = TestRuntime::run(fn () => (new DosenRevisiSemproController())->detail('not-a-uuid'));
                BackendTestCase::assertEquals('/dosen/sempro/revisi', $rBad->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tidak ditemukan'));
            },
        ],
        [
            'id'       => 'TC-REV-SEM-005',
            'group'    => 'revisi-sempro',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Dosen tolak() mewajibkan catatan perbaikan, menyimpan catatan_dosen, dan mempertahankan status tugas_akhir di revisi_proposal',
            'target'   => 'DosenRevisiSemproController::tolak(), DosenRevisiSemproModel::tolakRevisi()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedRevisiSemproState('revisi_proposal', true);

                // 1. Catatan kosong -> ditolak dan redirect kembali ke detail
                $_POST = ['catatan_dosen' => ''];
                $rEmpty = TestRuntime::run(fn () => (new DosenRevisiSemproController())->tolak($ids['rev1Id']));
                BackendTestCase::assertEquals('/dosen/sempro/revisi/' . $ids['rev1Id'], $rEmpty->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'wajib diisi'));

                // 2. Catatan valid -> status revisi tetap false, catatan_dosen tersimpan, TA tetap revisi_proposal
                $_POST = ['catatan_dosen' => 'Tambahkan uji skalabilitas pada Bab III.'];
                $rOk = TestRuntime::run(fn () => (new DosenRevisiSemproController())->tolak($ids['rev1Id']));
                BackendTestCase::assertEquals('/dosen/sempro/revisi', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'ditolak'));

                $detail = (new DosenRevisiSemproModel())->getDetail($ids['rev1Id'], $ids['dosen1Id']);
                BackendTestCase::assertEquals('ditolak', $detail['status_code']);
                BackendTestCase::assertEquals('Tambahkan uji skalabilitas pada Bab III.', $detail['catatan_dosen']);
                BackendTestCase::assertEquals('revisi_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-REV-SEM-006',
            'group'    => 'revisi-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Dosen terima() menyetujui revisi (status = true) dan memajukan tugas_akhir ke tahap bimbingan_skripsi',
            'target'   => 'DosenRevisiSemproController::terima(), DosenRevisiSemproModel::terimaRevisi()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('dosen');
                $ids = seedRevisiSemproState('revisi_proposal', true);

                $_POST = ['catatan_dosen' => 'Revisi sudah lengkap, silakan lanjut skripsi.'];
                $rOk = TestRuntime::run(fn () => (new DosenRevisiSemproController())->terima($ids['rev1Id']));
                BackendTestCase::assertEquals('/dosen/sempro/revisi', $rOk->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil disetujui'));

                BackendTestCase::assertTrue((bool) $GLOBALS['conn']->tables['revisi_sempro'][$ids['rev1Id']]['status']);
                BackendTestCase::assertEquals('bimbingan_skripsi', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // Anti-IDOR: dosen1 tidak bisa terima revisi milik dosen2
                $rIdor = TestRuntime::run(fn () => (new DosenRevisiSemproController())->terima($ids['rev2Id']));
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tidak ditemukan'));
            },
        ],
        [
            'id'       => 'TC-REV-SEM-007',
            'group'    => 'revisi-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Admin index() filter, store() validasi & tambah revisi, serta update() menyinkronkan transisi revisi_proposal <-> bimbingan_skripsi',
            'target'   => 'AdminRevisiSemproController::index(), store(), update(), AdminRevisiSemproModel',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedRevisiSemproState('revisi_proposal', false);

                // 1. store() gagal jika tugas_akhir_id / dosen_id tidak valid
                $_POST = ['tugas_akhir_id' => 'bad', 'dosen_id' => 'bad'];
                $rBad = TestRuntime::run(fn () => (new AdminRevisiSemproController())->store());
                BackendTestCase::assertEquals('/admin/sempro/revisi/create', $rBad->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'wajib dipilih'));

                // 2. store() valid dengan status = 0 (menunggu)
                $_POST = [
                    'tugas_akhir_id' => $ids['ta1Id'],
                    'dosen_id'       => $ids['dosen1Id'],
                    'status'         => '0',
                    'catatan'        => 'Draft revisi dari admin.',
                    'catatan_dosen'  => '',
                    'file_path'      => 'https://storage.spirit.local/admin-rev.pdf',
                    'deadline'       => '2026-12-10 23:59:00',
                ];
                $rStore = TestRuntime::run(fn () => (new AdminRevisiSemproController())->store());
                BackendTestCase::assertEquals('/admin/sempro/revisi', $rStore->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil ditambahkan'));

                $model = new AdminRevisiSemproModel();
                $all = $model->getAll(['status' => 'menunggu']);
                BackendTestCase::assertEquals(1, count($all));
                $revId = (string) $all[0]['revisi_id'];

                // 3. update() menyetujui (status = 1) -> status TA maju ke bimbingan_skripsi
                $_POST = [
                    'status'        => '1',
                    'catatan'       => 'Draft revisi dari admin.',
                    'catatan_dosen' => 'Disetujui via admin.',
                    'file_path'     => 'https://storage.spirit.local/admin-rev.pdf',
                    'deadline'      => '2026-12-10 23:59:00',
                ];
                $rApprove = TestRuntime::run(fn () => (new AdminRevisiSemproController())->update($revId));
                BackendTestCase::assertEquals('/admin/sempro/revisi', $rApprove->redirectUrl);
                BackendTestCase::assertEquals('bimbingan_skripsi', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);

                // 4. update() membatalkan persetujuan (status = 0) -> status TA kembali revisi_proposal
                $_POST['status'] = '0';
                $rRevert = TestRuntime::run(fn () => (new AdminRevisiSemproController())->update($revId));
                BackendTestCase::assertEquals('/admin/sempro/revisi', $rRevert->redirectUrl);
                BackendTestCase::assertEquals('revisi_proposal', $GLOBALS['conn']->tables['tugas_akhir'][$ids['ta1Id']]['status']);
            },
        ],
        [
            'id'       => 'TC-REV-SEM-008',
            'group'    => 'revisi-sempro',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Admin detail()/edit() menolak UUID tidak valid dan delete() menghapus record revisi sempro',
            'target'   => 'AdminRevisiSemproController::detail(), edit(), delete(), AdminRevisiSemproModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                $ids = seedRevisiSemproState('revisi_proposal', true);

                // Kosongkan file_path agar tidak memicu S3 network call pada lingkungan offline
                $GLOBALS['conn']->tables['revisi_sempro'][$ids['rev1Id']]['file_path'] = '';

                $rBadDetail = TestRuntime::run(fn () => (new AdminRevisiSemproController())->detail('bukan-uuid'));
                BackendTestCase::assertEquals('/admin/sempro/revisi', $rBadDetail->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tidak ditemukan'));

                $rBadEdit = TestRuntime::run(fn () => (new AdminRevisiSemproController())->edit('bukan-uuid'));
                BackendTestCase::assertEquals('/admin/sempro/revisi', $rBadEdit->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('error'), 'tidak ditemukan'));

                $rDetailOk = TestRuntime::run(fn () => (new AdminRevisiSemproController())->detail($ids['rev1Id']));
                BackendTestCase::assertEquals(200, $rDetailOk->statusCode);

                $rDel = TestRuntime::run(fn () => (new AdminRevisiSemproController())->delete($ids['rev1Id']));
                BackendTestCase::assertEquals('/admin/sempro/revisi', $rDel->redirectUrl);
                BackendTestCase::assertTrue(str_contains((string) Auth::pullFlash('success'), 'berhasil dihapus'));
                BackendTestCase::assertEquals(null, (new AdminRevisiSemproModel())->getById($ids['rev1Id']));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=revisi-sempro';
    require dirname(__DIR__) . '/run.php';
}

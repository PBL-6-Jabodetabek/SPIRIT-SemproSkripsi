<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PenjadwalanSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/PenjadwalanSkripsi.php';
require_once dirname(__DIR__, 3) . '/models/AdminPenjadwalanSemproModel.php';
require_once dirname(__DIR__, 3) . '/models/AdminPenjadwalanSkripsiModel.php';

function seedAdminPenjadwalanState(): void
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $sampleTaId = '77777777-7777-4777-8777-777777777701';
    $dosen1Id = '44444444-4444-4444-8444-444444444401';
    $mhs1Id = '55555555-5555-4555-8555-555555555501';
    $tahunAkademikId = '88888888-8888-4888-8888-888888888801';
    $sampleJadwalId = '99999999-9999-4999-8999-999999999901';

    $conn->tables['tugas_akhir'][$sampleTaId] = [
        'id'                  => $sampleTaId,
        'mahasiswa_id'        => $mhs1Id,
        'topik_dosen_id'      => null,
        'judul'               => 'Rancang Bangun Sistem Informasi Seminar dan Sidang',
        'sub_judul'           => 'Studi Kasus Jurusan Teknik Informatika',
        'abstrak'             => 'Abstrak penelitian tugas akhir sistem...',
        'sumber_referensi'    => '[]',
        'type'                => 'mandiri',
        'dosen_pembimbing_id' => $dosen1Id,
        'tahun_akademik_id'   => $tahunAkademikId,
        'status'              => 'seminar_proposal',
        'created_at'          => $now,
        'updated_at'          => null,
        'deleted_at'          => null,
    ];

    $conn->tables['jadwal'][$sampleJadwalId] = [
        'id'                => $sampleJadwalId,
        'tugas_akhir_id'    => $sampleTaId,
        'lokasi_id'         => 1,
        'status'            => true,
        'type'              => 'sempro',
        'tahun_akademik_id' => $tahunAkademikId,
        'tanggal'           => '2026-11-25',
        'waktu_mulai'       => '08:30:00',
        'waktu_selesai'     => '10:00:00',
        'created_at'        => $now,
        'updated_at'        => null,
        'deleted_at'        => null,
    ];
}

function seedExtraDosenForPenjadwalan(): array
{
    global $conn;
    $now = date('Y-m-d H:i:s');
    $d3 = '44444444-4444-4444-8444-444444444403';
    $d4 = '44444444-4444-4444-8444-444444444404';
    $prodiId = '11111111-1111-4111-8111-111111111101';

    $u3 = '22222222-2222-4222-8222-222222222293';
    $u4 = '22222222-2222-4222-8222-222222222294';

    $conn->tables['users'][$u3] = [
        'id' => $u3, 'email' => 'penguji3@spirit.ac.id', 'password_hash' => '', 'role' => 'dosen',
        'is_active' => true, 'created_at' => $now, 'updated_at' => null, 'deleted_at' => null,
    ];
    $conn->tables['users'][$u4] = [
        'id' => $u4, 'email' => 'penguji4@spirit.ac.id', 'password_hash' => '', 'role' => 'dosen',
        'is_active' => true, 'created_at' => $now, 'updated_at' => null, 'deleted_at' => null,
    ];

    $conn->tables['dosen'][$d3] = [
        'id' => $d3, 'user_id' => $u3, 'prodi_id' => $prodiId,
        'nip' => '198801012019031003', 'nidn' => '0001018803', 'nama_lengkap' => 'Dr. Penguji Tiga',
        'gelar_depan' => 'Dr.', 'gelar_belakang' => 'M.T.', 'created_at' => $now, 'deleted_at' => null,
    ];
    $conn->tables['dosen'][$d4] = [
        'id' => $d4, 'user_id' => $u4, 'prodi_id' => $prodiId,
        'nip' => '198901012019031004', 'nidn' => '0001018904', 'nama_lengkap' => 'Ir. Penguji Empat',
        'gelar_depan' => 'Ir.', 'gelar_belakang' => 'M.Kom.', 'created_at' => $now, 'deleted_at' => null,
    ];

    return [
        '44444444-4444-4444-8444-444444444401',
        '44444444-4444-4444-8444-444444444402',
        $d3,
        $d4,
    ];
}

function getAdminPenjadwalanTestCases(): array
{
    return [
        [
            'id'       => 'TC-ADM-JDW-001',
            'group'    => 'admin-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Penjadwalan Sempro & Skripsi tanpa login diarahkan ke /login',
            'target'   => 'AdminPenjadwalanSempro::__construct(), AdminPenjadwalanSkripsi::__construct()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $resSempro = TestRuntime::run(fn () => new AdminPenjadwalanSempro());
                BackendTestCase::assertEquals('/login', $resSempro->redirectUrl);

                $resSkripsi = TestRuntime::run(fn () => new AdminPenjadwalanSkripsi());
                BackendTestCase::assertEquals('/login', $resSkripsi->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-002',
            'group'    => 'admin-penjadwalan',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses modul Admin Penjadwalan Sempro & Skripsi oleh role non-admin ditolak HTTP 403',
            'target'   => 'AdminPenjadwalanSempro::__construct(), AdminPenjadwalanSkripsi::__construct()',
            'run'      => function (): void {
                foreach (['dosen', 'mahasiswa'] as $role) {
                    BackendTestCase::resetState();
                    BackendTestCase::loginAs($role);
                    $resSempro = TestRuntime::run(fn () => new AdminPenjadwalanSempro());
                    BackendTestCase::assertEquals(403, $resSempro->statusCode);

                    $resSkripsi = TestRuntime::run(fn () => new AdminPenjadwalanSkripsi());
                    BackendTestCase::assertEquals(403, $resSkripsi->statusCode);
                }
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-003',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil dropdown options: Tahun Akademik aktif, Master Lokasi terpisah, Dosen Penguji, dan Mahasiswa per tipe',
            'target'   => 'AdminPenjadwalanSemproModel & AdminPenjadwalanSkripsiModel',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminPenjadwalanState();
                $semproModel  = new AdminPenjadwalanSemproModel();
                $skripsiModel = new AdminPenjadwalanSkripsiModel();

                $ta = $semproModel->getActiveTahunAkademik();
                BackendTestCase::assertNotNull($ta);
                BackendTestCase::assertEquals('2026', $ta['tahun']);

                $lokasiDaring = $semproModel->getLokasiOptions();
                BackendTestCase::assertTrue(count($lokasiDaring) >= 1);
                foreach ($lokasiDaring as $loc) {
                    BackendTestCase::assertEquals('daring', $loc['jenis_pelaksanaan']);
                }

                $lokasiSkripsi = $skripsiModel->getLokasiOptions();
                BackendTestCase::assertTrue(count($lokasiSkripsi) >= 1);
                foreach ($lokasiSkripsi as $loc) {
                    BackendTestCase::assertEquals('luring', $loc['jenis_pelaksanaan']);
                }

                BackendTestCase::assertTrue(count($semproModel->getDosenOptions()) >= 1);
                BackendTestCase::assertTrue(count($semproModel->getStudentOptions()) >= 1);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-004',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Mengambil seluruh jadwal aktif (getAll) terisolasi per tipe Sempro dan Skripsi',
            'target'   => 'AdminPenjadwalanSemproModel::getAll(), AdminPenjadwalanSkripsiModel::getAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminPenjadwalanState();

                $GLOBALS['conn']->tables['penguji']['pg-sempro-anggota'] = [
                    'id'             => 'pg-sempro-anggota',
                    'tugas_akhir_id' => '77777777-7777-4777-8777-777777777701',
                    'dosen_id'       => '44444444-4444-4444-8444-444444444401',
                    'kategori'       => 'sempro',
                    'peran'          => 'anggota',
                    'created_at'     => '2026-11-20 08:00:00',
                    'deleted_at'     => null,
                ];
                $GLOBALS['conn']->tables['penguji']['pg-sempro-ketua'] = [
                    'id'             => 'pg-sempro-ketua',
                    'tugas_akhir_id' => '77777777-7777-4777-8777-777777777701',
                    'dosen_id'       => '44444444-4444-4444-8444-444444444402',
                    'kategori'       => 'sempro',
                    'peran'          => 'ketua',
                    'created_at'     => '2026-11-20 08:01:00',
                    'deleted_at'     => null,
                ];

                $semproRows = (new AdminPenjadwalanSemproModel())->getAll();
                BackendTestCase::assertTrue(count($semproRows) >= 1);
                BackendTestCase::assertTrue(isset($semproRows[0]['penguji_ids']) && is_array($semproRows[0]['penguji_ids']));
                BackendTestCase::assertEquals(
                    ['44444444-4444-4444-8444-444444444402', '44444444-4444-4444-8444-444444444401'],
                    $semproRows[0]['penguji_ids']
                );
                BackendTestCase::assertEquals('Rancang Bangun Sistem Informasi Seminar dan Sidang', $semproRows[0]['judul']);
                BackendTestCase::assertEquals('sempro', $semproRows[0]['type']);

                $skripsiRows = (new AdminPenjadwalanSkripsiModel())->getAll();
                BackendTestCase::assertEquals(0, count($skripsiRows));
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-005',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Pencarian jadwal berdasarkan keyword judul atau nama mahasiswa',
            'target'   => 'AdminPenjadwalanSemproModel::getAll()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                seedAdminPenjadwalanState();
                $model = new AdminPenjadwalanSemproModel();

                $filtered = $model->getAll('Rancang Bangun');
                BackendTestCase::assertTrue(count($filtered) >= 1);
                BackendTestCase::assertEquals('Rancang Bangun Sistem Informasi Seminar dan Sidang', $filtered[0]['judul']);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-006',
            'group'    => 'admin-penjadwalan',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Mengambil detail jadwal dengan ID non-UUID menghasilkan null / false',
            'target'   => 'AdminPenjadwalanModel::getById()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new AdminPenjadwalanSemproModel();

                BackendTestCase::assertNull($model->getById('not-a-uuid'));
                BackendTestCase::assertNull($model->getById('00000000-0000-0000-0000-000000000000'));
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-007',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalanSemproModel::create() & AdminPenjadwalanSkripsi::store() menyimpan jadwal dengan 3 penguji dan log_tugas_akhir',
            'target'   => 'AdminPenjadwalanSemproModel::create(), AdminPenjadwalanSkripsi::store()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminPenjadwalanState();
                [$d1, $d2, $d3] = seedExtraDosenForPenjadwalan();
                $adminUserId = (string) (Auth::user()['id'] ?? '');

                // TODO(BUG-JDW-01): Uji lewat model karena PenjadwalanSempro::store() belum memakai input conference 'link'.
                $taSemproId = '77777777-7777-4777-8777-777777777702';
                $GLOBALS['conn']->tables['tugas_akhir'][$taSemproId] = [
                    'id'                  => $taSemproId,
                    'mahasiswa_id'        => '55555555-5555-4555-8555-555555555502',
                    'topik_dosen_id'      => null,
                    'judul'               => 'Klasifikasi Trafik Terenkripsi',
                    'sub_judul'           => '',
                    'abstrak'             => 'Abstrak',
                    'sumber_referensi'    => '[]',
                    'type'                => 'mandiri',
                    'dosen_pembimbing_id' => $d1,
                    'tahun_akademik_id'   => '88888888-8888-4888-8888-888888888801',
                    'status'              => 'seminar_proposal',
                    'created_at'          => date('Y-m-d H:i:s'),
                    'updated_at'          => null,
                    'deleted_at'          => null,
                ];

                $semproModel = new AdminPenjadwalanSemproModel();
                $createdSemproId = $semproModel->create([
                    'tugas_akhir_id' => $taSemproId,
                    'tanggal'        => '2026-12-01',
                    'waktu_mulai'    => '09:00',
                    'waktu_selesai'  => '10:30',
                    'type'           => 'sempro',
                    'link'           => 'https://zoom.us/j/9876543210',
                    'penguji_ids'    => [$d1, $d2, $d3],
                ], $adminUserId);
                $semproDetail = $semproModel->getById($createdSemproId);
                BackendTestCase::assertNotNull($semproDetail);
                BackendTestCase::assertEquals('daring', $semproDetail['jenis_pelaksanaan'] ?? null);
                BackendTestCase::assertEquals(3, count($semproDetail['penguji'] ?? []));

                // Skripsi controller store() menggunakan lokasi_id luring
                $taSkripsiId = '77777777-7777-4777-8777-777777777703';
                $GLOBALS['conn']->tables['tugas_akhir'][$taSkripsiId] = [
                    'id'                  => $taSkripsiId,
                    'mahasiswa_id'        => '55555555-5555-4555-8555-555555555503',
                    'topik_dosen_id'      => null,
                    'judul'               => 'Deteksi Phishing Real-Time',
                    'sub_judul'           => '',
                    'abstrak'             => 'Abstrak',
                    'sumber_referensi'    => '[]',
                    'type'                => 'mandiri',
                    'dosen_pembimbing_id' => $d1,
                    'tahun_akademik_id'   => '88888888-8888-4888-8888-888888888801',
                    'status'              => 'sidang_skripsi',
                    'created_at'          => date('Y-m-d H:i:s'),
                    'updated_at'          => null,
                    'deleted_at'          => null,
                ];

                $_POST = [
                    'tugas_akhir_id' => $taSkripsiId,
                    'tanggal'        => '2026-12-02',
                    'waktu_mulai'    => '13:00',
                    'lokasi_id'      => '1',
                    'penguji_ids'    => [$d1, $d2, $d3],
                ];

                $res = TestRuntime::run(fn () => (new AdminPenjadwalanSkripsi())->store());
                BackendTestCase::assertEquals('/admin/skripsi/penjadwalan', $res->redirectUrl);
                $errors = Auth::pullFlash('errors');
                BackendTestCase::assertNull($errors, 'Tidak boleh ada error: ' . (string) $errors);
                BackendTestCase::assertEquals('Jadwal Sidang Skripsi berhasil ditambahkan.', Auth::pullFlash('success'));
                BackendTestCase::assertTrue(count($GLOBALS['conn']->tables['log_tugas_akhir']) >= 2);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-008',
            'group'    => 'admin-penjadwalan',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalanSkripsi::store() menolak duplikat jadwal aktif pada TA yang sama dan bentrok ruangan luring',
            'target'   => 'AdminPenjadwalanSkripsi::store(), AdminPenjadwalanModel::validateEntitiesAndConflicts()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminPenjadwalanState();
                [$d1, $d2, $d3] = seedExtraDosenForPenjadwalan();

                // Tambah jadwal skripsi aktif pada TA 777...702 di lokasi 2
                $taSkripsiA = '77777777-7777-4777-8777-777777777702';
                $GLOBALS['conn']->tables['tugas_akhir'][$taSkripsiA] = [
                    'id' => $taSkripsiA, 'mahasiswa_id' => '55555555-5555-4555-8555-555555555502',
                    'judul' => 'TA Skripsi A', 'status' => 'sidang_skripsi', 'dosen_pembimbing_id' => $d1,
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'created_at' => date('Y-m-d H:i:s'), 'deleted_at' => null,
                ];
                $GLOBALS['conn']->tables['jadwal']['99999999-9999-4999-8999-999999999902'] = [
                    'id' => '99999999-9999-4999-8999-999999999902', 'tugas_akhir_id' => $taSkripsiA,
                    'lokasi_id' => 2, 'status' => true, 'type' => 'skripsi',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'tanggal' => '2026-12-05', 'waktu_mulai' => '13:00:00', 'waktu_selesai' => '14:30:00',
                    'created_at' => date('Y-m-d H:i:s'), 'deleted_at' => null,
                ];

                // 1. Duplikat jadwal skripsi aktif pada TA 777...702 (beda ruangan agar lolos cek ruangan)
                $_POST = [
                    'tugas_akhir_id' => $taSkripsiA,
                    'tanggal'        => '2026-12-06',
                    'waktu_mulai'    => '13:00',
                    'lokasi_id'      => '1',
                    'penguji_ids'    => [$d1, $d2, $d3],
                ];
                $resDup = TestRuntime::run(fn () => (new AdminPenjadwalanSkripsi())->store());
                BackendTestCase::assertEquals('/admin/skripsi/penjadwalan', $resDup->redirectUrl);
                $dupErr = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(str_contains(implode(' ', $dupErr), 'sudah memiliki jadwal aktif'));

                // 2. Bentrok ruangan luring id=1 pada 2026-11-25 jam 09:00-10:30 via PenjadwalanSkripsi
                $taSkripsiB = '77777777-7777-4777-8777-777777777703';
                $GLOBALS['conn']->tables['tugas_akhir'][$taSkripsiB] = [
                    'id' => $taSkripsiB, 'mahasiswa_id' => '55555555-5555-4555-8555-555555555503',
                    'judul' => 'TA Skripsi B', 'status' => 'sidang_skripsi', 'dosen_pembimbing_id' => $d1,
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'created_at' => date('Y-m-d H:i:s'), 'deleted_at' => null,
                ];
                $_POST = [
                    'tugas_akhir_id' => $taSkripsiB,
                    'tanggal'        => '2026-11-25',
                    'waktu_mulai'    => '09:00',
                    'lokasi_id'      => '1',
                    'penguji_ids'    => [$d1, $d2, $d3],
                ];
                $resRoom = TestRuntime::run(fn () => (new AdminPenjadwalanSkripsi())->store());
                BackendTestCase::assertEquals('/admin/skripsi/penjadwalan', $resRoom->redirectUrl);
                $roomErr = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(str_contains(implode(' ', $roomErr), 'Bentrok jadwal di lokasi'));
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-009',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalanSkripsi::update() memperbarui tanggal/jam dan menolak penguji kembar',
            'target'   => 'AdminPenjadwalanSkripsi::update(), AdminPenjadwalanModel::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminPenjadwalanState();
                [$d1, $d2, $d3] = seedExtraDosenForPenjadwalan();
                $GLOBALS['conn']->tables['tugas_akhir']['77777777-7777-4777-8777-777777777701']['status'] = 'sidang_skripsi';

                $jadwalSkripsiId = '99999999-9999-4999-8999-999999999902';
                $GLOBALS['conn']->tables['jadwal'][$jadwalSkripsiId] = [
                    'id' => $jadwalSkripsiId,
                    'tugas_akhir_id' => '77777777-7777-4777-8777-777777777701',
                    'lokasi_id' => 1, 'status' => true, 'type' => 'skripsi',
                    'tahun_akademik_id' => '88888888-8888-4888-8888-888888888801',
                    'tanggal' => '2026-12-08', 'waktu_mulai' => '09:00:00', 'waktu_selesai' => '10:30:00',
                    'created_at' => date('Y-m-d H:i:s'), 'deleted_at' => null,
                ];

                $_POST = [
                    'tugas_akhir_id' => '77777777-7777-4777-8777-777777777701',
                    'tanggal'        => '2026-12-10',
                    'waktu_mulai'    => '10:00',
                    'lokasi_id'      => '1',
                    'penguji_ids'    => [$d1, $d1, $d3],
                ];
                $resSame = TestRuntime::run(fn () => (new AdminPenjadwalanSkripsi())->update($jadwalSkripsiId));
                BackendTestCase::assertEquals('/admin/skripsi/penjadwalan?edit=' . $jadwalSkripsiId, $resSame->redirectUrl);
                $sameErr = json_decode((string) Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertTrue(str_contains(implode(' ', $sameErr), 'tiga dosen penguji yang berbeda'));

                $_POST['penguji_ids'] = [$d1, $d2, $d3];
                $resOk = TestRuntime::run(fn () => (new AdminPenjadwalanSkripsi())->update($jadwalSkripsiId));
                BackendTestCase::assertEquals('/admin/skripsi/penjadwalan', $resOk->redirectUrl);
                BackendTestCase::assertEquals('Perubahan jadwal Sidang Skripsi berhasil disimpan.', Auth::pullFlash('success'));

                $updated = $GLOBALS['conn']->tables['jadwal'][$jadwalSkripsiId];
                BackendTestCase::assertEquals('2026-12-10', $updated['tanggal']);
                BackendTestCase::assertEquals('11:30', $updated['waktu_selesai']);
            },
        ],
        [
            'id'       => 'TC-ADM-JDW-010',
            'group'    => 'admin-penjadwalan',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'AdminPenjadwalanSempro::delete() melakukan soft-delete jadwal dan menangani ID tidak valid',
            'target'   => 'AdminPenjadwalanSempro::delete(), AdminPenjadwalanModel::delete()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('admin');
                seedAdminPenjadwalanState();

                $resInvalid = TestRuntime::run(fn () => (new AdminPenjadwalanSempro())->delete('bukan-uuid'));
                BackendTestCase::assertEquals('/admin/sempro/penjadwalan', $resInvalid->redirectUrl);
                BackendTestCase::assertEquals('ID jadwal tidak valid.', Auth::pullFlash('error'));

                $resOk = TestRuntime::run(fn () => (new AdminPenjadwalanSempro())->delete('99999999-9999-4999-8999-999999999901'));
                BackendTestCase::assertEquals('/admin/sempro/penjadwalan', $resOk->redirectUrl);
                BackendTestCase::assertEquals('Jadwal Seminar Proposal berhasil dihapus.', Auth::pullFlash('success'));

                $row = $GLOBALS['conn']->tables['jadwal']['99999999-9999-4999-8999-999999999901'];
                BackendTestCase::assertFalse((bool) $row['status']);
                BackendTestCase::assertTrue($row['deleted_at'] !== null);
                BackendTestCase::assertNull((new AdminPenjadwalanSemproModel())->getById('99999999-9999-4999-8999-999999999901'));
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=admin-penjadwalan';
    require dirname(__DIR__) . '/run.php';
}

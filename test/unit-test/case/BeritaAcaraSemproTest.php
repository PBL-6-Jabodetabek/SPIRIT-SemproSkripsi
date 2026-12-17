<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once dirname(__DIR__, 3) . '/core/BeritaAcaraSemproPdfGenerator.php';
require_once dirname(__DIR__, 3) . '/models/BeritaAcaraSemproModel.php';
require_once dirname(__DIR__, 3) . '/controllers/mahasiswa/HasilSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/dosen/PenilaianSempro.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilPenilaianSempro.php';

/**
 * Seeds a minimal Sempro schedule, thesis task, examiners, and advisor in TestMockPDO.
 *
 * @param bool $closed Whether `jadwal.session_closed` is populated
 * @return array{jadwalId: string, taId: string, mhsId: string, dosenChairId: string, dosenEx2Id: string, dosenOutsiderId: string}
 */
function seedBeritaAcaraSemproState(bool $closed = true): array
{
    global $conn;

    $mhsId = '55555555-5555-4555-8555-555555555501';
    $dosenChairId = '44444444-4444-4444-8444-444444444401';
    $dosenEx2Id = '44444444-4444-4444-8444-444444444402';
    $prodiTiId = '11111111-1111-4111-8111-111111111101';
    $taActiveId = '88888888-8888-4888-8888-888888888801';
    $dosenOutsiderId = '99999999-9999-4999-8999-999999999991';
    $taId = 'ba000001-0001-4001-8001-000000000001';
    $jadwalId = 'ba000002-0002-4002-8002-000000000002';

    $conn->tables['dosen'][$dosenOutsiderId] = [
        'id'             => $dosenOutsiderId,
        'user_id'        => '99999999-9999-4999-8999-999999999992',
        'nip'            => '198801012015041099',
        'nidn'           => '0001018899',
        'nama_lengkap'   => 'Dosen Luar Panel',
        'gelar_depan'    => '',
        'gelar_belakang' => 'M.Kom.',
        'prodi_id'       => $prodiTiId,
        'deleted_at'     => null,
        'created_at'     => '2026-01-01 00:00:00',
    ];
    $conn->tables['users']['99999999-9999-4999-8999-999999999992'] = [
        'id'            => '99999999-9999-4999-8999-999999999992',
        'email'         => 'outsider@pnj.ac.id',
        'password_hash' => password_hash('password123', PASSWORD_BCRYPT),
        'role'          => 'dosen',
        'is_active'     => true,
        'deleted_at'    => null,
    ];

    $conn->tables['tugas_akhir'][$taId] = [
        'id'                  => $taId,
        'mahasiswa_id'        => $mhsId,
        'dosen_pembimbing_id' => $dosenEx2Id,
        'tahun_akademik_id'   => $taActiveId,
        'judul'               => 'Rancang Bangun Sistem Informasi Pengelolaan Sempro Berbasis Web',
        'status'              => 'revisi_sempro',
        'deleted_at'          => null,
        'created_at'          => '2026-10-01 08:00:00',
    ];

    $conn->tables['jadwal'][$jadwalId] = [
        'id'                => $jadwalId,
        'tugas_akhir_id'    => $taId,
        'tahun_akademik_id' => $taActiveId,
        'lokasi_id'         => null,
        'type'              => 'sempro',
        'tanggal'           => '2026-12-17',
        'waktu_mulai'       => '09:00:00',
        'waktu_selesai'     => '10:30:00',
        'status'            => !$closed,
        'session_started'   => '2026-12-17 09:00:00',
        'session_closed'    => $closed ? '2026-12-17 10:15:30' : null,
        'deleted_at'        => null,
        'created_at'        => '2026-12-01 08:00:00',
    ];

    $conn->tables['penguji']['ba000003-0003-4003-8003-000000000001'] = [
        'id'             => 'ba000003-0003-4003-8003-000000000001',
        'tugas_akhir_id' => $taId,
        'dosen_id'       => $dosenChairId,
        'peran'          => 'ketua',
        'kategori'       => 'sempro',
        'deleted_at'     => null,
        'created_at'     => '2026-12-01 08:00:00',
    ];
    $conn->tables['penguji']['ba000003-0003-4003-8003-000000000002'] = [
        'id'             => 'ba000003-0003-4003-8003-000000000002',
        'tugas_akhir_id' => $taId,
        'dosen_id'       => $dosenEx2Id,
        'peran'          => 'penguji_2',
        'kategori'       => 'sempro',
        'deleted_at'     => null,
        'created_at'     => '2026-12-01 08:01:00',
    ];

    return [
        'jadwalId'        => $jadwalId,
        'taId'            => $taId,
        'mhsId'           => $mhsId,
        'dosenChairId'    => $dosenChairId,
        'dosenEx2Id'      => $dosenEx2Id,
        'dosenOutsiderId' => $dosenOutsiderId,
    ];
}

function getBeritaAcaraSemproTestCases(): array
{
    return [
        [
            'id'       => 'TC-BA-SEMPRO-001',
            'group'    => 'berita-acara-sempro',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Rute Berita Acara Sempro terdaftar di routes/web.php dan RBAC menolak tamu, lintas role, dosen luar panel, dan sesi belum ditutup',
            'target'   => 'routes/web.php, HasilSempro::downloadBeritaAcara(), HasilPenilaianSempro::downloadBeritaAcara(), PenilaianSempro::downloadBeritaAcara()',
            'run'      => function (): void {
                $routesSrc = (string) file_get_contents(dirname(__DIR__, 3) . '/routes/web.php');
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/mahasiswa/sempro/hasil/berita-acara', 'mahasiswa/HasilSempro@downloadBeritaAcara');"),
                    'Rute GET /mahasiswa/sempro/hasil/berita-acara harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/dosen/sempro/hasil/{id}/berita-acara', 'dosen/HasilPenilaianSempro@downloadBeritaAcara');"),
                    'Rute GET /dosen/sempro/hasil/{id}/berita-acara harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/dosen/sempro/penjadwalan/{id}/nilai/berita-acara/{taId}', 'dosen/PenilaianSempro@downloadBeritaAcara');"),
                    'Rute GET /dosen/sempro/penjadwalan/{id}/nilai/berita-acara/{taId} harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/{id}/berita-acara', 'admin/HasilPenilaianSempro@downloadBeritaAcara');"),
                    'Rute GET /admin/sempro/hasil/{id}/berita-acara harus terdaftar'
                );

                // Tamu -> /login
                BackendTestCase::resetState();
                $seed = seedBeritaAcaraSemproState(true);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new HasilSempro())->downloadBeritaAcara())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new PenilaianSempro())->downloadBeritaAcara($seed['jadwalId'], $seed['taId']))->redirectUrl);

                // Dosen di luar panel (dosen2 tidak terdaftar sebagai penguji/pembimbing pada $taId) -> 403
                BackendTestCase::resetState();
                $seed = seedBeritaAcaraSemproState(true);
                global $conn;
                $conn->tables['tugas_akhir'][$seed['taId']]['dosen_pembimbing_id'] = $seed['dosenChairId'];
                unset($conn->tables['penguji']['ba000003-0003-4003-8003-000000000002']);
                BackendTestCase::loginAs('dosen2');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new PenilaianSempro())->downloadBeritaAcara($seed['jadwalId'], $seed['taId']))->statusCode);

                // Sesi belum ditutup -> 404 untuk Mahasiswa & Dosen panel
                BackendTestCase::resetState();
                $seedOpen = seedBeritaAcaraSemproState(false);
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new HasilSempro())->downloadBeritaAcara())->statusCode);

                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new PenilaianSempro())->downloadBeritaAcara($seedOpen['jadwalId'], $seedOpen['taId']))->statusCode);
            },
        ],
        [
            'id'       => 'TC-BA-SEMPRO-002',
            'group'    => 'berita-acara-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'BeritaAcaraSemproModel merakit data lengkap Form F3 (mahasiswa, prodi, penguji, pembimbing) dan validasi akses dosen/mahasiswa',
            'target'   => 'BeritaAcaraSemproModel::getBeritaAcaraDataForTask(), canDosenAccessBeritaAcara(), canMahasiswaAccessBeritaAcara()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $seed = seedBeritaAcaraSemproState(true);
                $model = new BeritaAcaraSemproModel();

                $data = $model->getBeritaAcaraDataForTask($seed['taId']);
                BackendTestCase::assertNotNull($data, 'Data Berita Acara Sempro harus ditemukan untuk sesi tertutup');
                BackendTestCase::assertEquals($seed['jadwalId'], $data['jadwal_id']);
                BackendTestCase::assertEquals('2026-12-17', $data['jadwal_tanggal']);
                BackendTestCase::assertEquals('TI', $data['kode_prodi']);
                BackendTestCase::assertTrue(str_contains($data['judul_skripsi'], 'Pengelolaan Sempro'), 'Judul skripsi harus terisi');
                BackendTestCase::assertTrue($data['ketua_nama'] !== '', 'Nama Ketua Penguji harus terisi');
                BackendTestCase::assertTrue($data['penguji_2_nama'] !== '', 'Nama Penguji 2 harus terisi');
                BackendTestCase::assertTrue($data['pembimbing_nama'] !== '', 'Nama Pembimbing 1 harus terisi');

                // Access guards
                BackendTestCase::assertTrue($model->canMahasiswaAccessBeritaAcara($seed['taId'], $seed['mhsId']), 'Mahasiswa pemilik TA harus diizinkan');
                BackendTestCase::assertFalse($model->canMahasiswaAccessBeritaAcara($seed['taId'], '55555555-5555-4555-8555-555555555502'), 'Mahasiswa lain harus ditolak (anti-IDOR)');
                BackendTestCase::assertTrue($model->canDosenAccessBeritaAcara($seed['taId'], $seed['dosenChairId'], $seed['jadwalId']), 'Ketua Penguji harus diizinkan');
                BackendTestCase::assertTrue($model->canDosenAccessBeritaAcara($seed['taId'], $seed['dosenEx2Id'], $seed['jadwalId']), 'Pembimbing / Penguji 2 harus diizinkan');
                BackendTestCase::assertFalse($model->canDosenAccessBeritaAcara($seed['taId'], $seed['dosenOutsiderId'], $seed['jadwalId']), 'Dosen luar panel harus ditolak');
            },
        ],
        [
            'id'       => 'TC-BA-SEMPRO-003',
            'group'    => 'berita-acara-sempro',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'BeritaAcaraSemproPdfGenerator menghasilkan HTML Form F3 akurat (hari/tanggal Indonesia, coretan prodi, pelaksana) dan byte PDF valid (%PDF-)',
            'target'   => 'BeritaAcaraSemproPdfGenerator::formatIndonesianDate(), renderHtml(), renderPdfBytes(), buildFilename()',
            'run'      => function (): void {
                $dateParts = BeritaAcaraSemproPdfGenerator::formatIndonesianDate('2026-12-17');
                BackendTestCase::assertEquals('Kamis', $dateParts['weekday']);
                BackendTestCase::assertEquals('17', $dateParts['day']);
                BackendTestCase::assertEquals('Desember', $dateParts['month']);
                BackendTestCase::assertEquals('2026', $dateParts['year']);
                BackendTestCase::assertEquals('17 Desember 2026', $dateParts['full']);

                $payload = [
                    'jadwal_id'       => 'ba000002-0002-4002-8002-000000000002',
                    'tugas_akhir_id'  => 'ba000001-0001-4001-8001-000000000001',
                    'nama_mahasiswa'  => 'Budi Santoso',
                    'nim_mahasiswa'   => '2507411004',
                    'kode_prodi'      => 'TI',
                    'nama_prodi'      => 'Teknik Informatika',
                    'judul_skripsi'   => 'Implementasi Sistem Penilaian Proposal Berbasis Web',
                    'jadwal_tanggal'  => '2026-12-17',
                    'session_closed'  => '2026-12-17 10:15:30',
                    'tahun'           => 2026,
                    'ketua_nama'      => 'Dr. Ahmad Fauzi, M.Kom.',
                    'ketua_nip'       => '198001012005011001',
                    'penguji_2_nama'  => 'Siti Rahma, M.T.',
                    'penguji_3_nama'  => 'Dedi Kurniawan, M.Kom.',
                    'pembimbing_nama' => 'Ir. Hendra Wijaya, M.Sc.',
                ];

                $html = BeritaAcaraSemproPdfGenerator::renderHtml($payload);
                BackendTestCase::assertTrue(str_contains($html, 'BERITA ACARA PROPOSAL SKRIPSI'), 'Judul dokumen harus tampil');
                BackendTestCase::assertFalse(str_contains($html, '>F3<'), 'Kotak kode F3 tidak boleh tampil pada kop surat');
                BackendTestCase::assertTrue(str_contains($html, 'Kamis'), 'Hari Indonesia harus tampil');
                BackendTestCase::assertTrue(str_contains($html, '17 Desember 2026'), 'Tanggal Depok harus tampil');
                BackendTestCase::assertTrue(str_contains($html, 'Budi Santoso'), 'Nama mahasiswa harus tampil');
                BackendTestCase::assertTrue(str_contains($html, '<span>TI</span>'), 'Prodi TI aktif tidak dicoret');
                BackendTestCase::assertTrue(str_contains($html, '<span class="strike">TMD</span>'), 'Prodi TMD dicoret');
                BackendTestCase::assertTrue(str_contains($html, '<span class="strike">TMJ</span>'), 'Prodi TMJ dicoret');
                BackendTestCase::assertTrue(str_contains($html, '<span class="strike">RKS</span>'), 'Prodi RKS dicoret');
                BackendTestCase::assertTrue(str_contains($html, 'Dr. Ahmad Fauzi, M.Kom.'), 'Nama Ketua Penguji harus tampil');
                BackendTestCase::assertTrue(str_contains($html, 'Ir. Hendra Wijaya, M.Sc.'), 'Nama Pembimbing 1 harus tampil');

                $filename = BeritaAcaraSemproPdfGenerator::buildFilename($payload);
                BackendTestCase::assertEquals('Berita-Acara-Sempro-2026-2507411004-20261217101530.pdf', $filename);

                $pdfBytes = BeritaAcaraSemproPdfGenerator::renderPdfBytes($payload);
                BackendTestCase::assertTrue(str_starts_with($pdfBytes, '%PDF-'), 'Output Dompdf harus diawali header %PDF-');
                BackendTestCase::assertTrue(strlen($pdfBytes) > 1500, 'Ukuran binary PDF harus valid');
            },
        ],
    ];
}

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';
require_once __DIR__ . '/DosenPenilaianSkripsiTest.php';
require_once dirname(__DIR__, 3) . '/core/BeritaAcaraSkripsiPdfGenerator.php';
require_once dirname(__DIR__, 3) . '/models/BeritaAcaraSkripsiModel.php';
require_once dirname(__DIR__, 3) . '/controllers/admin/HasilPenilaianSkripsi.php';

function getBeritaAcaraSkripsiTestCases(): array
{
    return [
        [
            'id'       => 'TC-BA-SKRIPSI-001',
            'group'    => 'berita-acara-skripsi',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Rute Berita Acara Sidang Skripsi terdaftar di routes/web.php dan RBAC menolak tamu, dosen luar panel, serta sesi belum ditutup',
            'target'   => 'routes/web.php, HasilSkripsi::downloadBeritaAcara(), PenilaianSkripsi::downloadBeritaAcara(), HasilPenilaianSkripsi::downloadBeritaAcara()',
            'run'      => function (): void {
                $routesSrc = (string) file_get_contents(dirname(__DIR__, 3) . '/routes/web.php');
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/mahasiswa/skripsi/hasil/berita-acara', 'mahasiswa/HasilSkripsi@downloadBeritaAcara');"),
                    'Rute GET /mahasiswa/skripsi/hasil/berita-acara harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/dosen/skripsi/hasil/{id}/berita-acara', 'dosen/HasilPenilaianSkripsi@downloadBeritaAcara');"),
                    'Rute GET /dosen/skripsi/hasil/{id}/berita-acara harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/dosen/skripsi/penjadwalan/{id}/nilai/berita-acara/{taId}', 'dosen/PenilaianSkripsi@downloadBeritaAcara');"),
                    'Rute GET /dosen/skripsi/penjadwalan/{id}/nilai/berita-acara/{taId} harus terdaftar'
                );
                BackendTestCase::assertTrue(
                    str_contains($routesSrc, "Route::get('/{id}/berita-acara', 'admin/HasilPenilaianSkripsi@downloadBeritaAcara');"),
                    'Rute GET /admin/skripsi/hasil/{id}/berita-acara harus terdaftar'
                );

                // Tamu -> /login
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->downloadBeritaAcara())->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadBeritaAcara($seed['jadwalId'], $seed['ta1Id']))->redirectUrl);
                BackendTestCase::assertEquals('/login', TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->downloadBeritaAcara($seed['ta1Id']))->redirectUrl);

                // Dosen di luar panel (dosen2 bukan penguji/pembimbing pada $seed) -> 403
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('dosen2');
                BackendTestCase::assertEquals(403, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadBeritaAcara($seed['jadwalId'], $seed['ta1Id']))->statusCode);

                // Sesi belum ditutup -> 404 untuk Mahasiswa, Dosen panel, & Admin
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                BackendTestCase::loginAs('mahasiswa');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new MahasiswaHasilSkripsiController())->downloadBeritaAcara())->statusCode);

                BackendTestCase::loginAs('dosen');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new DosenPenilaianSkripsiController())->downloadBeritaAcara($seed['jadwalId'], $seed['ta1Id']))->statusCode);

                BackendTestCase::loginAs('admin');
                BackendTestCase::assertEquals(404, TestRuntime::run(fn() => (new HasilPenilaianSkripsi())->downloadBeritaAcara($seed['ta1Id']))->statusCode);
            },
        ],
        [
            'id'       => 'TC-BA-SKRIPSI-002',
            'group'    => 'berita-acara-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'BeritaAcaraSkripsiModel merakit data lengkap Sidang Skripsi (mahasiswa, prodi, penguji, pembimbing) dan validasi akses dosen/mahasiswa',
            'target'   => 'BeritaAcaraSkripsiModel::getBeritaAcaraDataForTask(), canDosenAccessBeritaAcara(), canMahasiswaAccessBeritaAcara()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $seed = seedDosenPenilaianSkripsiState();
                $conn->tables['jadwal'][$seed['jadwalId']]['tanggal'] = '2026-12-17';
                $conn->tables['jadwal'][$seed['jadwalId']]['session_closed'] = '2026-12-17 14:30:00';

                $model = new BeritaAcaraSkripsiModel();
                $data = $model->getBeritaAcaraDataForTask($seed['ta1Id']);
                BackendTestCase::assertNotNull($data, 'Data Berita Acara Sidang Skripsi harus ditemukan untuk sesi tertutup');
                BackendTestCase::assertEquals($seed['jadwalId'], $data['jadwal_id']);
                BackendTestCase::assertEquals('2026-12-17', $data['jadwal_tanggal']);
                BackendTestCase::assertEquals('TI', $data['kode_prodi']);
                BackendTestCase::assertTrue($data['ketua_nama'] !== '', 'Nama Ketua Penguji harus terisi');
                BackendTestCase::assertTrue($data['pembimbing_nama'] !== '', 'Nama Pembimbing harus terisi');

                // Access guards
                BackendTestCase::assertTrue($model->canMahasiswaAccessBeritaAcara($seed['ta1Id'], '55555555-5555-4555-8555-555555555501'), 'Mahasiswa pemilik TA harus diizinkan');
                BackendTestCase::assertFalse($model->canMahasiswaAccessBeritaAcara($seed['ta1Id'], '55555555-5555-4555-8555-555555555502'), 'Mahasiswa lain harus ditolak (anti-IDOR)');
                BackendTestCase::assertTrue($model->canDosenAccessBeritaAcara($seed['ta1Id'], '44444444-4444-4444-8444-444444444401', $seed['jadwalId']), 'Ketua Penguji harus diizinkan');
                BackendTestCase::assertFalse($model->canDosenAccessBeritaAcara($seed['ta1Id'], '99999999-9999-4999-8999-999999999991', $seed['jadwalId']), 'Dosen luar panel harus ditolak');
            },
        ],
        [
            'id'       => 'TC-BA-SKRIPSI-003',
            'group'    => 'berita-acara-skripsi',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'BeritaAcaraSkripsiPdfGenerator menghasilkan HTML BERITA ACARA SIDANG SKRIPSI tanpa kotak F5 dan byte PDF valid (%PDF-)',
            'target'   => 'BeritaAcaraSkripsiPdfGenerator::renderHtml(), renderPdfBytes(), buildFilename()',
            'run'      => function (): void {
                $payload = [
                    'jadwal_id'       => 'ba000002-0002-4002-8002-000000000099',
                    'tugas_akhir_id'  => 'ba000001-0001-4001-8001-000000000099',
                    'nama_mahasiswa'  => 'Aryo Bagas Sasongko',
                    'nim_mahasiswa'   => '2507411002',
                    'kode_prodi'      => 'TI',
                    'nama_prodi'      => 'Teknik Informatika',
                    'judul_skripsi'   => 'Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
                    'jadwal_tanggal'  => '2026-12-17',
                    'session_closed'  => '2026-12-17 14:30:00',
                    'tahun'           => 2026,
                    'ketua_nama'      => 'Iklima Ermis, S.Kom., M.Kom.',
                    'ketua_nip'       => '198807122018032001',
                    'penguji_2_nama'  => 'Siti Rahma, M.T.',
                    'penguji_3_nama'  => 'Dedi Kurniawan, M.Kom.',
                    'pembimbing_nama' => 'Ir. Hendra Wijaya, M.Sc.',
                ];

                $html = BeritaAcaraSkripsiPdfGenerator::renderHtml($payload);
                BackendTestCase::assertTrue(str_contains($html, 'BERITA ACARA SIDANG SKRIPSI'), 'Judul dokumen harus BERITA ACARA SIDANG SKRIPSI');
                BackendTestCase::assertFalse(str_contains($html, '>F5<'), 'Kotak kode F5 tidak boleh tampil pada kop surat');
                BackendTestCase::assertTrue(str_contains($html, 'telah diadakan Sidang skripsi untuk saudara'), 'Kalimat pembuka Sidang Skripsi harus tampil');
                BackendTestCase::assertTrue(str_contains($html, 'Bertindak sebagai pelaksana sidang :'), 'Label pelaksana sidang harus tampil');
                BackendTestCase::assertTrue(str_contains($html, '4. Pembimbing'), 'Label 4. Pembimbing harus tampil');
                BackendTestCase::assertTrue(str_contains($html, 'Depok, <span class="depok-date">17 Desember 2026</span>'), 'Tanggal Depok harus tampil di atas Ketua Sidang');

                $filename = BeritaAcaraSkripsiPdfGenerator::buildFilename($payload);
                BackendTestCase::assertEquals('Berita-Acara-Sidang-Skripsi-2026-2507411002-20261217143000.pdf', $filename);

                $pdfBytes = BeritaAcaraSkripsiPdfGenerator::renderPdfBytes($payload);
                BackendTestCase::assertTrue(str_starts_with($pdfBytes, '%PDF-'), 'Output Dompdf harus diawali header %PDF-');
                BackendTestCase::assertTrue(strlen($pdfBytes) > 1500, 'Ukuran binary PDF harus valid');
            },
        ],
    ];
}

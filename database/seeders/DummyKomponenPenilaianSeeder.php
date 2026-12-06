<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DummyKomponenPenilaianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menambahkan komponen penilaian untuk rubrik seminar proposal dan sidang skripsi.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        // 1. Ambil rubrik sempro aktif / terbaru
        $semproStmt = $pdo->prepare("
            SELECT id FROM rubrik 
            WHERE tipe = 'sempro' AND deleted_at IS NULL 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $semproStmt->execute();
        $semproRubrikId = $semproStmt->fetchColumn();

        // 2. Ambil rubrik skripsi aktif / terbaru
        $skripsiStmt = $pdo->prepare("
            SELECT id FROM rubrik 
            WHERE tipe = 'skripsi' AND deleted_at IS NULL 
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $skripsiStmt->execute();
        $skripsiRubrikId = $skripsiStmt->fetchColumn();

        if (!$semproRubrikId || !$skripsiRubrikId) {
            throw new RuntimeException('Rubrik sempro atau skripsi tidak ditemukan. Jalankan DummyRubrikPenilaianSeeder terlebih dahulu.');
        }

        // 3. Komponen Penilaian Sempro (4 komponen, skala skor 1-5 x bobot = total maks 500)
        $komponenSempro = [
            [
                'nama'      => 'Tata Tulis dan Format Proposal',
                'bobot'     => 25,
                'max_nilai' => 5,
            ],
            [
                'nama'      => 'Latar Belakang dan Perumusan Masalah',
                'bobot'     => 25,
                'max_nilai' => 5,
            ],
            [
                'nama'      => 'Tinjauan Pustaka dan Metodologi',
                'bobot'     => 25,
                'max_nilai' => 5,
            ],
            [
                'nama'      => 'Presentasi dan Penguasaan Materi',
                'bobot'     => 25,
                'max_nilai' => 5,
            ],
        ];

        // 4. Komponen Penilaian Skripsi (8 komponen: A1-A3 Pengetahuan [maks 40], B1-B5 Keterampilan [maks 60], total = 100)
        $komponenSkripsi = [
            [
                'nama'          => 'A1. Penguasaan Konsep dan Teori Pendukung',
                'parameter_uji' => 'Pengetahuan (NA)',
                'bobot'         => 15,
                'min_nilai'     => 5.5,
                'max_nilai'     => 15,
            ],
            [
                'nama'          => 'A2. Penguasaan Metodologi dan Analisis',
                'parameter_uji' => 'Pengetahuan (NA)',
                'bobot'         => 15,
                'min_nilai'     => 5.5,
                'max_nilai'     => 15,
            ],
            [
                'nama'          => 'A3. Kemampuan Argumentasi dan Tanya Jawab',
                'parameter_uji' => 'Pengetahuan (NA)',
                'bobot'         => 10,
                'min_nilai'     => 4.5,
                'max_nilai'     => 10,
            ],
            [
                'nama'          => 'B1. Kualitas Produk / Sistem / Hasil Karya',
                'parameter_uji' => 'Keterampilan (NB)',
                'bobot'         => 15,
                'min_nilai'     => 5.5,
                'max_nilai'     => 15,
            ],
            [
                'nama'          => 'B2. Implementasi dan Pengujian Sistem',
                'parameter_uji' => 'Keterampilan (NB)',
                'bobot'         => 15,
                'min_nilai'     => 5.5,
                'max_nilai'     => 15,
            ],
            [
                'nama'          => 'B3. Tata Tulis dan Sistematika Laporan',
                'parameter_uji' => 'Keterampilan (NB)',
                'bobot'         => 10,
                'min_nilai'     => 4.5,
                'max_nilai'     => 10,
            ],
            [
                'nama'          => 'B4. Penyajian Presentasi dan Demonstrasi',
                'parameter_uji' => 'Keterampilan (NB)',
                'bobot'         => 10,
                'min_nilai'     => 4.5,
                'max_nilai'     => 10,
            ],
            [
                'nama'          => 'B5. Etika Akademik dan Sikap Ilmiah',
                'parameter_uji' => 'Keterampilan (NB)',
                'bobot'         => 10,
                'min_nilai'     => 4.5,
                'max_nilai'     => 10,
            ],
        ];

        $daftarKomponen = [
            $semproRubrikId  => $komponenSempro,
            $skripsiRubrikId => $komponenSkripsi,
        ];

        foreach ($daftarKomponen as $rubrikId => $komponens) {
            foreach ($komponens as $k) {
                $parameterUji = isset($k['parameter_uji']) && trim((string) $k['parameter_uji']) !== ''
                    ? trim((string) $k['parameter_uji'])
                    : null;

                $checkStmt = $pdo->prepare('
                    SELECT id FROM komponen_penilaian 
                    WHERE rubrik_id = ? AND LOWER(nama) = LOWER(?) AND deleted_at IS NULL 
                    LIMIT 1
                ');
                $checkStmt->execute([$rubrikId, $k['nama']]);
                $existingId = $checkStmt->fetchColumn();

                if ($existingId) {
                    $updateStmt = $pdo->prepare('
                        UPDATE komponen_penilaian 
                        SET parameter_uji = ?, bobot = ?, min_nilai = ?, max_nilai = ?, updated_at = CURRENT_TIMESTAMP 
                        WHERE id = ?
                    ');
                    $updateStmt->execute([
                        $parameterUji,
                        $k['bobot'],
                        (float) ($k['min_nilai'] ?? 0),
                        $k['max_nilai'],
                        $existingId,
                    ]);
                } else {
                    $insertStmt = $pdo->prepare('
                        INSERT INTO komponen_penilaian (id, rubrik_id, nama, parameter_uji, bobot, min_nilai, max_nilai, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ');
                    $insertStmt->execute([
                        Uuid::uuid4()->toString(),
                        $rubrikId,
                        $k['nama'],
                        $parameterUji,
                        $k['bobot'],
                        (float) ($k['min_nilai'] ?? 0),
                        $k['max_nilai'],
                    ]);
                }
            }
        }
    }
}

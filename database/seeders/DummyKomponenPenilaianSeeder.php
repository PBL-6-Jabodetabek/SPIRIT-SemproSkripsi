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

        // 3. Komponen Penilaian Sempro (4 komponen, bobot 0.25 masing-masing = total 1.0)
        $komponenSempro = [
            [
                'nama'      => 'Tata Tulis dan Format Proposal',
                'bobot'     => 0.25,
                'max_nilai' => 100,
            ],
            [
                'nama'      => 'Latar Belakang dan Perumusan Masalah',
                'bobot'     => 0.25,
                'max_nilai' => 100,
            ],
            [
                'nama'      => 'Tinjauan Pustaka dan Metodologi',
                'bobot'     => 0.25,
                'max_nilai' => 100,
            ],
            [
                'nama'      => 'Presentasi dan Penguasaan Materi',
                'bobot'     => 0.25,
                'max_nilai' => 100,
            ],
        ];

        // 4. Komponen Penilaian Skripsi (4 komponen, bobot proporsional: 0.35 + 0.25 + 0.20 + 0.20 = total 1.00)
        $komponenSkripsi = [
            [
                'nama'          => 'Kualitas Produk / Sistem / Hasil Karya',
                'parameter_uji' => 'Produk / Sistem',
                'bobot'         => 0.35,
                'max_nilai'     => 100,
            ],
            [
                'nama'          => 'Metodologi dan Analisis Pembahasan',
                'parameter_uji' => 'Laporan & Metodologi',
                'bobot'         => 0.25,
                'max_nilai'     => 100,
            ],
            [
                'nama'          => 'Tata Tulis Laporan Skripsi dan Publikasi Ilmiah',
                'parameter_uji' => 'Laporan & Metodologi',
                'bobot'         => 0.20,
                'max_nilai'     => 100,
            ],
            [
                'nama'          => 'Presentasi, Demonstrasi, dan Tanya Jawab',
                'parameter_uji' => 'Presentasi & Tanya Jawab',
                'bobot'         => 0.20,
                'max_nilai'     => 100,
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
                        SET parameter_uji = ?, bobot = ?, max_nilai = ?, updated_at = CURRENT_TIMESTAMP 
                        WHERE id = ?
                    ');
                    $updateStmt->execute([
                        $parameterUji,
                        $k['bobot'],
                        $k['max_nilai'],
                        $existingId,
                    ]);
                } else {
                    $insertStmt = $pdo->prepare('
                        INSERT INTO komponen_penilaian (id, rubrik_id, nama, parameter_uji, bobot, max_nilai, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ');
                    $insertStmt->execute([
                        Uuid::uuid4()->toString(),
                        $rubrikId,
                        $k['nama'],
                        $parameterUji,
                        $k['bobot'],
                        $k['max_nilai'],
                    ]);
                }
            }
        }
    }
}

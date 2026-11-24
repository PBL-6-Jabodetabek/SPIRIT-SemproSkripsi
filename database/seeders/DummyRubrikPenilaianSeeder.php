<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DummyRubrikPenilaianSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menambahkan 2 data rubrik penilaian: 1 sempro dan 1 skripsi.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        // 1. Ambil tahun akademik aktif
        $taStmt = $pdo->prepare('
            SELECT id FROM tahun_akademik 
            WHERE is_active = TRUE AND deleted_at IS NULL 
            LIMIT 1
        ');
        $taStmt->execute();
        $tahunAkademikId = $taStmt->fetchColumn();

        if (!$tahunAkademikId) {
            $fallbackTaStmt = $pdo->query('
                SELECT id FROM tahun_akademik 
                WHERE deleted_at IS NULL 
                ORDER BY tahun DESC, semester ASC 
                LIMIT 1
            ');
            $tahunAkademikId = $fallbackTaStmt ? $fallbackTaStmt->fetchColumn() : null;
        }

        if (!$tahunAkademikId) {
            throw new RuntimeException('Tahun akademik tidak ditemukan. Jalankan DummyTahunAkademikSeeder terlebih dahulu.');
        }

        // 2. Definisi 2 data rubrik penilaian (1 sempro, 1 skripsi)
        $rubriks = [
            [
                'nama' => 'Rubrik Penilaian Seminar Proposal',
                'tipe' => 'sempro',
            ],
            [
                'nama' => 'Rubrik Penilaian Sidang Skripsi',
                'tipe' => 'skripsi',
            ],
        ];

        foreach ($rubriks as $r) {
            $checkStmt = $pdo->prepare('
                SELECT id FROM rubrik 
                WHERE tahun_akademik_id = ? AND tipe = ? AND deleted_at IS NULL 
                LIMIT 1
            ');
            $checkStmt->execute([$tahunAkademikId, $r['tipe']]);
            $existingId = $checkStmt->fetchColumn();

            if ($existingId) {
                $updateStmt = $pdo->prepare('
                    UPDATE rubrik 
                    SET nama = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ');
                $updateStmt->execute([$r['nama'], $existingId]);
            } else {
                $insertStmt = $pdo->prepare('
                    INSERT INTO rubrik (id, tahun_akademik_id, nama, tipe, created_at)
                    VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
                ');
                $insertStmt->execute([
                    Uuid::uuid4()->toString(),
                    $tahunAkademikId,
                    $r['nama'],
                    $r['tipe'],
                ]);
            }
        }
    }
}

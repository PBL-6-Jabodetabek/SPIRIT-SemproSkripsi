<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DummyTahunAkademikSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menambahkan 2 data tahun akademik:
     * 1. 2025 (genap) - Non-aktif
     * 2. 2026 (genap) - Aktif
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        $tahunAkademiks = [
            [
                'tahun'     => 2025,
                'semester'  => 'genap',
                'is_active' => false,
            ],
            [
                'tahun'     => 2026,
                'semester'  => 'genap',
                'is_active' => true,
            ],
        ];

        foreach ($tahunAkademiks as $ta) {
            $checkStmt = $pdo->prepare('
                SELECT id FROM tahun_akademik 
                WHERE tahun = ? AND semester = ? AND deleted_at IS NULL 
                LIMIT 1
            ');
            $checkStmt->execute([$ta['tahun'], $ta['semester']]);
            $existingId = $checkStmt->fetchColumn();

            if ($existingId) {
                $updateStmt = $pdo->prepare('
                    UPDATE tahun_akademik 
                    SET is_active = ?, updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ');
                $updateStmt->execute([$ta['is_active'] ? 'true' : 'false', $existingId]);
            } else {
                $id = Uuid::uuid4()->toString();
                $insertStmt = $pdo->prepare('
                    INSERT INTO tahun_akademik (id, tahun, semester, is_active, created_at)
                    VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
                ');
                $insertStmt->execute([
                    $id,
                    $ta['tahun'],
                    $ta['semester'],
                    $ta['is_active'] ? 'true' : 'false',
                ]);
            }
        }
    }
}

<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

use Ramsey\Uuid\Uuid;

class DummyTahunAkademikSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menambahkan 3 data tahun akademik (genap):
     * 1. 2024/2025 (genap)
     * 2. 2025/2026 (genap)
     * 3. 2026/2027 (genap) - Aktif
     */
    public function run(PDO $pdo): void
    {
        $tahunAkademiks = [
            [
                'tahun'     => 2024, // Merepresentasikan 2024/2025
                'semester'  => 'genap',
                'is_active' => false,
            ],
            [
                'tahun'     => 2025, // Merepresentasikan 2025/2026
                'semester'  => 'genap',
                'is_active' => false,
            ],
            [
                'tahun'     => 2026, // Merepresentasikan 2026/2027 (semester berjalan / aktif)
                'semester'  => 'genap',
                'is_active' => true,
            ],
        ];

        foreach ($tahunAkademiks as $ta) {
            // Cek apakah tahun akademik sudah ada
            $checkStmt = $pdo->prepare('
                SELECT id FROM tahun_akademik 
                WHERE tahun = ? AND semester = ? AND deleted_at IS NULL 
                LIMIT 1
            ');
            $checkStmt->execute([$ta['tahun'], $ta['semester']]);
            $existingId = $checkStmt->fetchColumn();

            if ($existingId) {
                // Perbarui status aktif jika sudah ada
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


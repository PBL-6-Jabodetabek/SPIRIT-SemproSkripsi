<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

class DummyLokasiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menambahkan 4 data dummy lokasi: 2 online (daring) dan 2 offline (luring).
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        $lokasis = [
            // 2 Lokasi Online (Daring)
            [
                'gedung'            => 'Daring',
                'ruangan'           => 'Zoom Meeting 01',
                'jenis_pelaksanaan' => 'daring',
                'link'              => 'https://zoom.us/j/1234567890?pwd=spiritzoomruang1',
            ],
            [
                'gedung'            => 'Daring',
                'ruangan'           => 'Google Meet 02',
                'jenis_pelaksanaan' => 'daring',
                'link'              => 'https://meet.google.com/abc-defg-hij',
            ],
            // 2 Lokasi Offline (Luring)
            [
                'gedung'            => 'Gedung Laboratorium TIK',
                'ruangan'           => 'Ruang 201',
                'jenis_pelaksanaan' => 'luring',
                'link'              => null,
            ],
            [
                'gedung'            => 'Gedung Serba Guna',
                'ruangan'           => 'Ruang 204',
                'jenis_pelaksanaan' => 'luring',
                'link'              => null,
            ],
        ];

        foreach ($lokasis as $lokasi) {
            $checkStmt = $pdo->prepare('
                SELECT id FROM lokasi 
                WHERE LOWER(gedung) = LOWER(?) AND LOWER(ruangan) = LOWER(?) 
                LIMIT 1
            ');
            $checkStmt->execute([$lokasi['gedung'], $lokasi['ruangan']]);
            $existingId = $checkStmt->fetchColumn();

            if ($existingId) {
                $updateStmt = $pdo->prepare('
                    UPDATE lokasi 
                    SET jenis_pelaksanaan = ?, link = ?, deleted_at = NULL, updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ');
                $updateStmt->execute([
                    $lokasi['jenis_pelaksanaan'],
                    $lokasi['link'],
                    $existingId,
                ]);
            } else {
                $nextIdStmt = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM lokasi');
                $nextId = (int) $nextIdStmt->fetchColumn();

                $insertStmt = $pdo->prepare('
                    INSERT INTO lokasi (id, gedung, ruangan, jenis_pelaksanaan, link, created_at)
                    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ');
                $insertStmt->execute([
                    $nextId,
                    $lokasi['gedung'],
                    $lokasi['ruangan'],
                    $lokasi['jenis_pelaksanaan'],
                    $lokasi['link'],
                ]);
            }
        }
    }
}

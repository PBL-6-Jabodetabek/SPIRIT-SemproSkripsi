<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DummyProdiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        $prodis = [
            [
                'kode_prodi' => 'TI',
                'nama_prodi' => 'Teknik Informatika',
                'jenjang'    => 'D4',
            ],
            [
                'kode_prodi' => 'TMD',
                'nama_prodi' => 'Teknik Multimedia Digital',
                'jenjang'    => 'D4',
            ],
            [
                'kode_prodi' => 'TMJ',
                'nama_prodi' => 'Teknik Multimedia dan Jaringan',
                'jenjang'    => 'D4',
            ],
            [
                'kode_prodi' => 'RKS',
                'nama_prodi' => 'Rekayasa Keamanan Siber',
                'jenjang'    => 'D4',
            ],
            [
                'kode_prodi' => 'TKJ',
                'nama_prodi' => 'Teknik Komputer dan Jaringan',
                'jenjang'    => 'D1',
            ],
        ];

        foreach ($prodis as $p) {
            $check = $pdo->prepare('SELECT id FROM prodi WHERE kode_prodi = ? LIMIT 1');
            $check->execute([$p['kode_prodi']]);
            if (!$check->fetch()) {
                $stmt = $pdo->prepare('
                    INSERT INTO prodi (id, kode_prodi, nama_prodi, jenjang, created_at)
                    VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
                ');
                $stmt->execute([
                    Uuid::uuid4()->toString(),
                    $p['kode_prodi'],
                    $p['nama_prodi'],
                    $p['jenjang'],
                ]);
            }
        }
    }
}

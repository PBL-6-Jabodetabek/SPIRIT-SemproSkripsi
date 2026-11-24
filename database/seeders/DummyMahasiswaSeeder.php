<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DummyMahasiswaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        $passwordHash = password_hash('User#123', PASSWORD_BCRYPT);

        $mahasiswas = [
            [
                'email'         => 'aditya.pratama@student.spirit.ac.id',
                'kode_prodi'    => 'TI',
                'nim'           => '2207411001',
                'nama_lengkap'  => 'Aditya Pratama',
                'kelas'         => 'TI-4A',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Merdeka No. 10, Bandung',
                'no_telp'       => '081234567001',
                'nama_ortu'     => 'Joko Pratama',
                'no_telp_ortu'  => '081234567801',
            ],
            [
                'email'         => 'annisa.maharani@student.spirit.ac.id',
                'kode_prodi'    => 'TI',
                'nim'           => '2207411002',
                'nama_lengkap'  => 'Annisa Putri Maharani',
                'kelas'         => 'TI-4A',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Sudirman No. 22, Bandung',
                'no_telp'       => '081234567002',
                'nama_ortu'     => 'Bambang Sudrajat',
                'no_telp_ortu'  => '081234567802',
            ],
            [
                'email'         => 'bagas.wicaksono@student.spirit.ac.id',
                'kode_prodi'    => 'TI',
                'nim'           => '2207411003',
                'nama_lengkap'  => 'Bagas Wicaksono',
                'kelas'         => 'TI-4B',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Asia Afrika No. 5, Bandung',
                'no_telp'       => '081234567003',
                'nama_ortu'     => 'Gunawan Wicaksono',
                'no_telp_ortu'  => '081234567803',
            ],
        ];

        foreach ($mahasiswas as $m) {
            $check = $pdo->prepare('SELECT id FROM mahasiswa WHERE nim = ? LIMIT 1');
            $check->execute([$m['nim']]);
            if ($check->fetch()) {
                continue;
            }

            $prodiStmt = $pdo->prepare('SELECT id FROM prodi WHERE kode_prodi = ? LIMIT 1');
            $prodiStmt->execute([$m['kode_prodi']]);
            $prodiId = $prodiStmt->fetchColumn();
            if (!$prodiId) {
                $prodiId = $pdo->query('SELECT id FROM prodi LIMIT 1')->fetchColumn();
            }

            $userStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $userStmt->execute([$m['email']]);
            $userId = $userStmt->fetchColumn();

            if (!$userId) {
                $userId = Uuid::uuid4()->toString();
                $insertUser = $pdo->prepare('
                    INSERT INTO users (id, email, password_hash, role, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ');
                $insertUser->execute([
                    $userId,
                    $m['email'],
                    $passwordHash,
                    'mahasiswa',
                    true,
                ]);
            }

            $insertMhs = $pdo->prepare('
                INSERT INTO mahasiswa (id, user_id, prodi_id, nim, nama_lengkap, kelas, angkatan, alamat, no_telp, nama_ortu, no_telp_ortu, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            
            $insertMhs->execute([
                Uuid::uuid4()->toString(),
                $userId,
                $prodiId,
                $m['nim'],
                $m['nama_lengkap'],
                $m['kelas'],
                $m['angkatan'],
                $m['alamat'],
                $m['no_telp'],
                $m['nama_ortu'],
                $m['no_telp_ortu'],
            ]);
        }
    }
}

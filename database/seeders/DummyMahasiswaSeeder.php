<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

use Ramsey\Uuid\Uuid;

class DummyMahasiswaSeeder extends Seeder
{
    /**
     * Run the database seeds.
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
            [
                'email'         => 'cantika.rahmadani@student.spirit.ac.id',
                'kode_prodi'    => 'TI',
                'nim'           => '2207411004',
                'nama_lengkap'  => 'Cantika Rahmadani',
                'kelas'         => 'TI-4B',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Diponegoro No. 8, Bandung',
                'no_telp'       => '081234567004',
                'nama_ortu'     => 'Rahmat Hidayat',
                'no_telp_ortu'  => '081234567804',
            ],
            [
                'email'         => 'dimas.setiawan@student.spirit.ac.id',
                'kode_prodi'    => 'TMD',
                'nim'           => '2207421001',
                'nama_lengkap'  => 'Dimas Arya Setiawan',
                'kelas'         => 'TMD-4A',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Gatot Subroto No. 15, Bandung',
                'no_telp'       => '081234567005',
                'nama_ortu'     => 'Agus Setiawan',
                'no_telp_ortu'  => '081234567805',
            ],
            [
                'email'         => 'farhan.alamsyah@student.spirit.ac.id',
                'kode_prodi'    => 'TMD',
                'nim'           => '2207421002',
                'nama_lengkap'  => 'Farhan Alamsyah',
                'kelas'         => 'TMD-4A',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Ahmad Yani No. 30, Bandung',
                'no_telp'       => '081234567006',
                'nama_ortu'     => 'Alamsyah Putra',
                'no_telp_ortu'  => '081234567806',
            ],
            [
                'email'         => 'gita.permata@student.spirit.ac.id',
                'kode_prodi'    => 'TMD',
                'nim'           => '2207421003',
                'nama_lengkap'  => 'Gita Permata Sari',
                'kelas'         => 'TMD-4B',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Buah Batu No. 12, Bandung',
                'no_telp'       => '081234567007',
                'nama_ortu'     => 'Hendri Susanto',
                'no_telp_ortu'  => '081234567807',
            ],
            [
                'email'         => 'hafiz.ramadhan@student.spirit.ac.id',
                'kode_prodi'    => 'TMJ',
                'nim'           => '2207431001',
                'nama_lengkap'  => 'Hafiz Ramadhan',
                'kelas'         => 'TMJ-4A',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Soekarno Hatta No. 99, Bandung',
                'no_telp'       => '081234567008',
                'nama_ortu'     => 'Ramadhan Syah',
                'no_telp_ortu'  => '081234567808',
            ],
            [
                'email'         => 'indah.kusuma@student.spirit.ac.id',
                'kode_prodi'    => 'TMJ',
                'nim'           => '2207431002',
                'nama_lengkap'  => 'Indah Kusuma Wardani',
                'kelas'         => 'TMJ-4A',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Kiaracondong No. 44, Bandung',
                'no_telp'       => '081234567009',
                'nama_ortu'     => 'Kusuma Wardana',
                'no_telp_ortu'  => '081234567809',
            ],
            [
                'email'         => 'kevin.sanjaya@student.spirit.ac.id',
                'kode_prodi'    => 'TMJ',
                'nim'           => '2207431003',
                'nama_lengkap'  => 'Kevin Sanjaya',
                'kelas'         => 'TMJ-4B',
                'angkatan'      => '2022',
                'alamat'        => 'Jl. Cibiru No. 7, Bandung',
                'no_telp'       => '081234567010',
                'nama_ortu'     => 'Rudi Sanjaya',
                'no_telp_ortu'  => '081234567810',
            ],
        ];

        foreach ($mahasiswas as $m) {
            // Skip jika NIM sudah ada
            $check = $pdo->prepare('SELECT id FROM mahasiswa WHERE nim = ? LIMIT 1');
            $check->execute([$m['nim']]);
            if ($check->fetch()) {
                continue;
            }

            // Cari prodi_id
            $prodiStmt = $pdo->prepare('SELECT id FROM prodi WHERE kode_prodi = ? LIMIT 1');
            $prodiStmt->execute([$m['kode_prodi']]);
            $prodi = $prodiStmt->fetch(PDO::FETCH_ASSOC);
            if (!$prodi) {
                throw new RuntimeException("Prodi '{$m['kode_prodi']}' tidak ditemukan. Jalankan ProdiSeeder terlebih dahulu.");
            }

            // Cek user
            $userStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $userStmt->execute([$m['email']]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $userId = $user['id'];
            } else {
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

            // Insert mahasiswa
            $insertMhs = $pdo->prepare('
                INSERT INTO mahasiswa (id, user_id, prodi_id, nim, nama_lengkap, kelas, angkatan, alamat, no_telp, nama_ortu, no_telp_ortu, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $insertMhs->execute([
                Uuid::uuid4()->toString(),
                $userId,
                $prodi['id'],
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
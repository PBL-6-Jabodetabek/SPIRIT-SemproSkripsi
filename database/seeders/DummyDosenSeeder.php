<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/core/Env.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DummyDosenSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        if (strtolower(trim((string) env('APP_ENV', 'production'))) !== 'local') {
            throw new RuntimeException('DummyDosenSeeder hanya dapat dijalankan pada APP_ENV=local.');
        }

        $passwordHash = password_hash('User#123', PASSWORD_BCRYPT);

        $dosens = [
            [
                'email'          => 'bambang.wahyudi@spirit.ac.id',
                'kode_prodi'     => 'TI',
                'nip'            => '197503122000121001',
                'nidn'           => '0012037501',
                'nama_lengkap'   => 'Bambang Wahyudi',
                'gelar_depan'    => 'Dr. Eng.',
                'gelar_belakang' => 'S.T., M.T.',
                'peminatan'      => 'Rekayasa Perangkat Lunak',
            ],
            [
                'email'          => 'siti.nurhaliza@spirit.ac.id',
                'kode_prodi'     => 'TI',
                'nip'            => '198205142006042002',
                'nidn'           => '0014058202',
                'nama_lengkap'   => 'Siti Nurhaliza',
                'gelar_depan'    => null,
                'gelar_belakang' => 'S.Kom., M.Cs.',
                'peminatan'      => 'Kecerdasan Buatan',
            ],
            [
                'email'          => 'hendra.kurniawan@spirit.ac.id',
                'kode_prodi'     => 'TMD',
                'nip'            => '197908202005011003',
                'nidn'           => '0020087903',
                'nama_lengkap'   => 'Hendra Kurniawan',
                'gelar_depan'    => null,
                'gelar_belakang' => 'S.T., M.Kom.',
                'peminatan'      => 'Multimedia Interaktif',
            ],
            [
                'email'          => 'dewi.sartika@spirit.ac.id',
                'kode_prodi'     => 'TMD',
                'nip'            => '198011052008122001',
                'nidn'           => '0005118001',
                'nama_lengkap'   => 'Dewi Sartika',
                'gelar_depan'    => 'Dr.',
                'gelar_belakang' => 'S.Kom., M.T.',
                'peminatan'      => 'Desain Grafis & Animasi',
            ],
            [
                'email'          => 'agus.prasetyo@spirit.ac.id',
                'kode_prodi'     => 'TMJ',
                'nip'            => '198501152010121002',
                'nidn'           => '0015018502',
                'nama_lengkap'   => 'Agus Prasetyo',
                'gelar_depan'    => null,
                'gelar_belakang' => 'S.T., M.Sc.',
                'peminatan'      => 'Jaringan Komputer',
            ],
            [
                'email'          => 'rina.wulandari@spirit.ac.id',
                'kode_prodi'     => 'TMJ',
                'nip'            => '198704222014042001',
                'nidn'           => '0022048701',
                'nama_lengkap'   => 'Rina Wulandari',
                'gelar_depan'    => null,
                'gelar_belakang' => 'S.Kom., M.Kom.',
                'peminatan'      => 'Keamanan Jaringan',
            ],
            [
                'email'          => 'eko.budiyanto@spirit.ac.id',
                'kode_prodi'     => 'TI',
                'nip'            => '196809101994031001',
                'nidn'           => '0010096801',
                'nama_lengkap'   => 'Eko Budiyanto',
                'gelar_depan'    => 'Prof. Dr. Ir.',
                'gelar_belakang' => 'M.T.',
                'peminatan'      => 'Sistem Cerdas',
            ],
            [
                'email'          => 'maya.anggraini@spirit.ac.id',
                'kode_prodi'     => 'TMD',
                'nip'            => '198902182015042002',
                'nidn'           => '0018028902',
                'nama_lengkap'   => 'Maya Anggraini',
                'gelar_depan'    => null,
                'gelar_belakang' => 'S.T., M.T.',
                'peminatan'      => 'Game Development',
            ],
            [
                'email'          => 'fajar.nugraha@spirit.ac.id',
                'kode_prodi'     => 'TMJ',
                'nip'            => '198307252009121003',
                'nidn'           => '0025078303',
                'nama_lengkap'   => 'Fajar Nugraha',
                'gelar_depan'    => null,
                'gelar_belakang' => 'S.Kom., M.Eng.',
                'peminatan'      => 'Cloud Computing',
            ],
            [
                'email'          => 'nurul.hidayati@spirit.ac.id',
                'kode_prodi'     => 'TI',
                'nip'            => '198612032012122001',
                'nidn'           => '0003128601',
                'nama_lengkap'   => 'Nurul Hidayati',
                'gelar_depan'    => null,
                'gelar_belakang' => 'S.T., M.Kom.',
                'peminatan'      => 'Data Science',
            ],
        ];

        foreach ($dosens as $d) {
            $check = $pdo->prepare('SELECT id FROM dosen WHERE nip = ? LIMIT 1');
            $check->execute([$d['nip']]);
            if ($check->fetch()) {
                continue;
            }

            $prodiStmt = $pdo->prepare('SELECT id FROM prodi WHERE kode_prodi = ? LIMIT 1');
            $prodiStmt->execute([$d['kode_prodi']]);
            $prodiId = $prodiStmt->fetchColumn();
            if (!$prodiId) {
                $prodiId = $pdo->query('SELECT id FROM prodi LIMIT 1')->fetchColumn();
            }

            $userStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $userStmt->execute([$d['email']]);
            $userId = $userStmt->fetchColumn();

            if (!$userId) {
                $userId = Uuid::uuid4()->toString();
                $insertUser = $pdo->prepare('
                    INSERT INTO users (id, email, password_hash, role, is_active, created_at)
                    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ');
                $insertUser->execute([
                    $userId,
                    $d['email'],
                    $passwordHash,
                    'dosen',
                    true,
                ]);
            }

            $insertDosen = $pdo->prepare('
                INSERT INTO dosen (id, user_id, prodi_id, nip, nidn, nama_lengkap, gelar_depan, gelar_belakang, peminatan, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ');
            $insertDosen->execute([
                Uuid::uuid4()->toString(),
                $userId,
                $prodiId,
                $d['nip'],
                $d['nidn'],
                $d['nama_lengkap'],
                $d['gelar_depan'],
                $d['gelar_belakang'],
                $d['peminatan'],
            ]);
        }
    }
}

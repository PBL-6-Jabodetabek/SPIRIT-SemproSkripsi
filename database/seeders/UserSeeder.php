<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(PDO $pdo): void
    {
        // Contoh:
        // $stmt = $pdo->prepare("INSERT INTO users (id, email, password_hash, role) VALUES (gen_random_uuid(), ?, ?, ?)");
        // $stmt->execute([ 'admin@admin.com', password_hash('admin', PASSWORD_BCRYPT), 'admin']);

        $users = [
            [
                'email'    => 'admin@spirit.ac.id',
                'password' => 'admin#123',
                'role'     => 'admin',
            ],
            [
                'email'    => 'dosen@spirit.ac.id',
                'password' => 'dosen#123',
                'role'     => 'dosen',
            ],
            [
                'email'    => 'mahasiswa@spirit.ac.id',
                'password' => 'mahasiswa#123',
                'role'     => 'mahasiswa',
            ],
        ];

        foreach ($users as $user) {
            $stmt = $pdo->prepare("INSERT INTO users (id, email, password_hash, role) VALUES (gen_random_uuid(), ?, ?, ?)");
            $stmt->execute([
                $user['email'], 
                password_hash($user['password'], PASSWORD_BCRYPT), 
                $user['role']
            ]);
        }
    }
}

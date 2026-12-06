<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/core/Env.php';
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        $userId  = Uuid::uuid4()->toString();
        $adminId = Uuid::uuid4()->toString();

        $appEnv   = strtolower(trim((string) env('APP_ENV', 'production')));
        $envPass  = trim((string) env('ADMIN_PASSWORD', ''));

        if ($appEnv !== 'local' && ($envPass === '' || strlen($envPass) < 8 || $envPass === 'admin#123')) {
            throw new RuntimeException('ADMIN_PASSWORD yang kuat (minimal 8 karakter, bukan default) wajib dikonfigurasi pada environment non-local.');
        }

        $email    = !empty(env('ADMIN_EMAIL')) ? (string) env('ADMIN_EMAIL') : 'admin@spirit.ac.id';
        $password = $envPass !== '' ? $envPass : 'admin#123';
        $name     = !empty(env('ADMIN_NAME')) ? (string) env('ADMIN_NAME') : 'Administrator';

        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1');
        $checkStmt->execute([$email]);
        if ($checkStmt->fetchColumn() !== false) {
            return;
        }

        $stmtUser = $pdo->prepare("
            INSERT INTO users (id, email, password_hash, role, is_active, created_at) VALUES (?, ?, ?, 'admin', TRUE, CURRENT_TIMESTAMP)
        ");

        $stmtUser->execute([
            $userId,
            $email,
            password_hash($password, PASSWORD_BCRYPT),
        ]);

        $stmtAdmin = $pdo->prepare("
            INSERT INTO admin (id, user_id, nama_lengkap, created_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP)
        ");
        
        $stmtAdmin->execute([
            $adminId,
            $userId,
            $name,
        ]);
    }
}

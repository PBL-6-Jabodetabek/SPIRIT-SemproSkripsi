<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__);
$dir  = $root . '/database/migrations';

function allMigrations(string $dir): array
{
    $files = glob($dir . '/*.php');
    sort($files);

    return array_map(fn($f) => basename($f, '.php'), $files);
}

function runUp(PDO $pdo, string $dir): void
{
    $migrations = allMigrations($dir);

    if (!$migrations) {
        echo "\n  [INFO] Nothing to migrate.\n";
        return;
    }

    echo "\n";
    foreach ($migrations as $name) {
        $migration = require "{$dir}/{$name}.php";

        try {
            $migration->up($pdo);
            echo "\tDONE | {$name}\n";
        } catch (PDOException $e) {
            echo "\n";
            if ($e->getCode() === '42S01' || (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1050)) {
                fwrite(STDERR, "\t[ERROR] Tabel {$name} sudah ada di database (table already exists).\n\n");
            } else {
                fwrite(STDERR, "\t[ERROR] " . $e->getMessage() . "\n\n");
            }
            exit(1);
        }
    }
    echo "\n";
    echo "\t[INFO] Semua migration berhasil dijalankan.\n\n";
}

function runRollback(PDO $pdo, string $dir): void
{
    $migrations = allMigrations($dir);

    if (!$migrations) {
        echo "\n\t[INFO] Nothing to rollback.\n\n";
        return;
    }

    rsort($migrations);

    echo "\n";
    foreach ($migrations as $name) {
        $migration = require "{$dir}/{$name}.php";
        try {
            $migration->down($pdo);
            echo "\tDONE | {$name}\n";
        } catch (PDOException $e) {
            echo "\n";
            fwrite(STDERR, "\t[ERROR] " . $e->getMessage() . "\n\n");
            exit(1);
        }
    }
    echo "\n";
    echo "\t[INFO] Semua rollback berhasil dijalankan.\n\n";
}

function runFresh(PDO $pdo, string $dir): void
{
    if (!function_exists('env')) {
        require_once dirname(__DIR__) . '/core/Env.php';
    }
    if (strtolower(trim((string) env('APP_ENV', 'local'))) === 'production') {
        fwrite(STDERR, "\n\t[ERROR] Perintah migrate:fresh diblokir saat APP_ENV=production.\n\n");
        exit(1);
    }

    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'mysql') {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    }

    $migrations = allMigrations($dir);
    if ($migrations) {
        rsort($migrations);
        echo "\n";
        foreach ($migrations as $name) {
            $migration = require "{$dir}/{$name}.php";
            try {
                $migration->down($pdo);
                echo "\tDONE | {$name}\n";
            } catch (PDOException $e) {
                // Abaikan jika tabel memang belum ada
            }
        }
        echo "\n";
        echo "\t[INFO] Berhasil drop semua tabel.\n";
    }

    // Bersihkan tabel apa pun yang mungkin tersisa di luar migration
    if ($driver === 'pgsql') {
        $stmt = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $pdo->exec("DROP TABLE IF EXISTS \"{$table}\" CASCADE");
        }
    } else {
        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_Type = 'BASE TABLE'");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }

    runUp($pdo, $dir);
}

function createMigration(string $dir, ?string $name): void
{
    if (!$name) {
        fwrite(STDERR, "\n  [ERROR] Nama migration harus disertakan.\n");
        fwrite(STDERR, "\n  Usage: php jabodetabek make:migration <nama_migration>");
        fwrite(STDERR, "\n  Contoh:");
        fwrite(STDERR, "\n    php jabodetabek make:migration create_users_table");
        fwrite(STDERR, "\n    php jabodetabek make:migration alter_mahasiswa_add_fk_kelompok\n\n");
        exit(1);
    }

    $raw = strtolower(trim($name));
    $migrationName = preg_replace('/[^a-z0-9_]/', '_', $raw);
    $fileName = date('Y_m_d_His') . "_{$migrationName}.php";

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filePath = "{$dir}/{$fileName}";

    // Template otomatis jika nama migration berupa create_{table}_table
    if (preg_match('/^create_(.+)_table$/', $migrationName, $matches)) {
        $tableName = $matches[1];
        $upBody = <<<SQL
        \$pdo->exec("
            CREATE TABLE {$tableName} (
                id INT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
SQL;
        $downBody = <<<SQL
        \$pdo->exec("DROP TABLE IF EXISTS {$tableName}");
SQL;
    } else {
        $upBody = <<<SQL
        // \$pdo->exec("ALTER TABLE ... ");
SQL;
        $downBody = <<<SQL
        // \$pdo->exec("ALTER TABLE ... ");
SQL;
    }

    $migrationTemplate = <<<PHP
<?php

return new class {
    public function up(PDO \$pdo): void
    {
{$upBody}
    }

    public function down(PDO \$pdo): void
    {
{$downBody}
    }
};

PHP;

    file_put_contents($filePath, $migrationTemplate);
    echo "\n";
    echo "\tDONE | /database/migrations/{$fileName}\n";
    echo "\n";
    echo "\t[INFO] Migration berhasil dibuat.\n\n";
}

$command = $argv[1] ?? 'make';
$arg     = $argv[2] ?? null;

if ($command === 'make') {
    createMigration($dir, $arg);
} else {
    require_once $root . '/config/database.php';
    $pdo = $conn;

    if ($command === 'up') {
        runUp($pdo, $dir);
    } elseif ($command === 'rollback') {
        runRollback($pdo, $dir);
    } elseif ($command === 'fresh') {
        runFresh($pdo, $dir);
    }
}

<?php

$root = dirname(__DIR__);
$dir  = $root . '/migrations';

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
        fwrite(STDERR, "\n  [ERROR] Nama migration/tabel harus disertakan.\n");
        fwrite(STDERR, "\n  Usage: php jabodetabek make:migration <nama_tabel>");
        fwrite(STDERR, "\n  Contoh: php jabodetabek make:migration users\n\n");
        exit(1);
    }

    $raw = strtolower(trim($name));
    if (preg_match('/^create_(.+)_table$/', $raw, $matches)) {
        $tableName = $matches[1];
    } else {
        $tableName = $raw;
    }

    $cleanTableName = preg_replace('/[^a-z0-9_]/', '_', $tableName);
    $fileName = date('Y_m_d_His') . "_create_{$cleanTableName}_table.php";

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filePath = "{$dir}/{$fileName}";

    $migrationTemplate = <<<PHP
<?php

return new class {
    public function up(PDO \$pdo): void
    {
        \$pdo->exec("
            CREATE TABLE {$cleanTableName} (
                id INT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    public function down(PDO \$pdo): void
    {
        \$pdo->exec("DROP TABLE IF EXISTS {$cleanTableName}");
    }
};

PHP;

    file_put_contents($filePath, $migrationTemplate);
    echo "\n";
    echo "\tDONE | migrations/{$fileName}\n";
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

<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__);
$dir  = $root . '/database/seeders';

if (!class_exists('Seeder')) {
    abstract class Seeder
    {
        protected ?PDO $db = null;
        protected static array $called = [];

        public function setDb(PDO $db): void
        {
            $this->db = $db;
        }

        public function getDb(): ?PDO
        {
            return $this->db;
        }

        /**
         * Run the database seeds.
         */
        abstract public function run(PDO $pdo);

        /**
         * Call another seeder or an array of seeders.
         *
         * @param string|array $class
         */
        public function call($class): void
        {
            $classes = is_array($class) ? $class : [$class];
            $root = dirname(__DIR__);
            $seedDir = $root . '/database/seeders';

            foreach ($classes as $c) {
                $c = basename(str_replace('\\', '/', trim($c)), '.php');
                $file = "{$seedDir}/{$c}.php";

                if (!class_exists($c)) {
                    if (file_exists($file)) {
                        require_once $file;
                    } else {
                        fwrite(STDERR, "\n\t[ERROR] Class seeder '{$c}' tidak ditemukan di database/seeders/{$c}.php.\n\n");
                        exit(1);
                    }
                }

                if (!class_exists($c)) {
                    fwrite(STDERR, "\n\t[ERROR] Class '{$c}' tidak ditemukan di dalam file database/seeders/{$c}.php.\n\n");
                    exit(1);
                }

                self::$called[] = $c;

                $instance = new $c();
                if ($instance instanceof Seeder && $this->db) {
                    $instance->setDb($this->db);
                }

                try {
                    $instance->run($this->db);
                    echo "\tDONE | {$c}\n";
                } catch (Throwable $e) {
                    fwrite(STDERR, "\n\t[ERROR] Gagal menjalankan seeder {$c}: " . $e->getMessage() . "\n\n");
                    exit(1);
                }
            }
        }

        /**
         * Call another seeder or an array of seeders only once.
         *
         * @param string|array $class
         */
        public function callOnce($class): void
        {
            $classes = is_array($class) ? $class : [$class];
            $filtered = [];
            foreach ($classes as $c) {
                $name = basename(str_replace('\\', '/', trim($c)), '.php');
                if (!in_array($name, self::$called, true)) {
                    $filtered[] = $c;
                }
            }

            if (!empty($filtered)) {
                $this->call($filtered);
            }
        }
    }
}

spl_autoload_register(function ($class) use ($dir) {
    $classClean = basename(str_replace('\\', '/', $class), '.php');
    $file = $dir . '/' . $classClean . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

function createSeeder(string $dir, ?string $name): void
{
    if (!$name) {
        fwrite(STDERR, "\n  [ERROR] Nama seeder harus disertakan.\n");
        fwrite(STDERR, "\n  Usage: php jabodetabek make:seeder <NamaSeeder>");
        fwrite(STDERR, "\n  Contoh:");
        fwrite(STDERR, "\n    php jabodetabek make:seeder UserSeeder\n\n");
        exit(1);
    }

    $raw = trim($name);
    $clean = preg_replace('/[^a-zA-Z0-9_]/', '', $raw);

    if (empty($clean) || !preg_match('/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*$/', $clean)) {
        fwrite(STDERR, "\n  [ERROR] Nama seeder '{$name}' tidak valid sebagai nama class PHP.\n\n");
        exit(1);
    }

    $className = ucfirst($clean);

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filePath = "{$dir}/{$className}.php";

    if (file_exists($filePath)) {
        fwrite(STDERR, "\n  [ERROR] Seeder {$className} sudah ada di /database/seeders/{$className}.php.\n\n");
        exit(1);
    }

    $template = <<<PHP
<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

class {$className} extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(PDO \$pdo): void
    {
        // Contoh:
        // \$stmt = \$pdo->prepare("INSERT INTO users (id, email, password_hash, role) VALUES (?, ?, ?, ?)");
        // \$stmt->execute([...]);
    }
}

PHP;

    file_put_contents($filePath, $template);

    echo "\n";
    echo "\tDONE | /database/seeders/{$className}.php\n";
    echo "\n";
    echo "\t[INFO] Seeder berhasil dibuat.\n\n";
}

function runSeed(PDO $pdo, string $dir, string $class = 'DatabaseSeeder'): void
{
    $class = basename(str_replace('\\', '/', trim($class)), '.php');

    $file = "{$dir}/{$class}.php";
    if (!class_exists($class)) {
        if (file_exists($file)) {
            require_once $file;
        } else {
            fwrite(STDERR, "\n\t[ERROR] Seeder '{$class}' tidak ditemukan di database/seeders/{$class}.php.\n\n");
            exit(1);
        }
    }

    if (!class_exists($class)) {
        fwrite(STDERR, "\n\t[ERROR] Class '{$class}' tidak ditemukan di dalam file database/seeders/{$class}.php.\n\n");
        exit(1);
    }

    $instance = new $class();
    if ($instance instanceof Seeder) {
        $instance->setDb($pdo);
    }

    echo "\n";
    try {
        $instance->run($pdo);
        echo "\tDONE | {$class}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "\n\t[ERROR] Gagal menjalankan seeder {$class}: " . $e->getMessage() . "\n\n");
        exit(1);
    }
    echo "\n";
    echo "\t[INFO] Database seeding berhasil dijalankan.\n\n";
}

$command = $argv[1] ?? 'make';
$arg     = $argv[2] ?? null;

if ($command === 'make') {
    createSeeder($dir, $arg);
} else {
    if (file_exists($root . '/vendor/autoload.php')) {
        require_once $root . '/vendor/autoload.php';
    }

    require_once $root . '/config/database.php';
    $pdo = $conn;

    $targetClass = 'DatabaseSeeder';
    for ($i = 1; $i < count($argv); $i++) {
        $a = $argv[$i];
        if (str_starts_with($a, '--class=')) {
            $targetClass = substr($a, 8);
        } elseif ($a === '--class' && isset($argv[$i + 1])) {
            $targetClass = $argv[++$i];
        } elseif ($i >= 2 && !str_starts_with($a, '--')) {
            $targetClass = $a;
        }
    }

    runSeed($pdo, $dir, $targetClass);
}

<?php

declare(strict_types=1);

ob_start();

if (!defined('BASE_URL')) {
    define('BASE_URL', '');
}

// Polyfill ringan ext-fileinfo khusus lingkungan CLI lokal tanpa fileinfo
if (!defined('FILEINFO_MIME_TYPE')) {
    define('FILEINFO_MIME_TYPE', 16);
}
if (!class_exists('finfo', false)) {
    class finfo
    {
        public function __construct(int $flags = FILEINFO_MIME_TYPE) {}
        public function file(string $filename): string|false
        {
            $head = @file_get_contents($filename, false, null, 0, 12);
            if ($head === false) return false;
            if (str_starts_with($head, '%PDF-')) return 'application/pdf';
            if (str_starts_with($head, "\x89PNG")) return 'image/png';
            if (str_starts_with($head, "\xFF\xD8\xFF")) return 'image/jpeg';
            if (strlen($head) >= 12 && str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') return 'image/webp';
            return 'text/plain';
        }
    }
}
if (!function_exists('mime_content_type')) {
    function mime_content_type(string $filename): string|false
    {
        return (new finfo(FILEINFO_MIME_TYPE))->file($filename);
    }
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// =============================================================================
// Komponen Modular Test Harness SPIRIT Academic
// =============================================================================
require_once __DIR__ . '/harness/TestRuntime.php';
require_once __DIR__ . '/harness/TestMockStatement.php';
require_once __DIR__ . '/harness/TestMockPDO.php';
require_once __DIR__ . '/harness/TestFileInterceptor.php';
require_once __DIR__ . '/harness/BackendTestCase.php';
require_once __DIR__ . '/harness/TestFailureDiagnostics.php';

// Pasang interceptor stream & inisialisasi koneksi Mock PDO di memori
global $conn;
$conn = new TestMockPDO();
TestFileInterceptor::install();

$projectRoot = dirname(__DIR__, 2);

// Nonaktifkan pengiriman SMTP nyata selama unit test meskipun .env mengaktifkan MAIL_ENABLED=true
putenv('MAIL_ENABLED=false');
$_ENV['MAIL_ENABLED'] = 'false';
$_SERVER['MAIL_ENABLED'] = 'false';

require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/core/Env.php';
require_once $projectRoot . '/core/Loader.php';
require_once $projectRoot . '/core/Auth.php';

// Muat Model & Controller inti aplikasi
require_once $projectRoot . '/models/LoginModel.php';
require_once $projectRoot . '/models/DosenModel.php';
require_once $projectRoot . '/models/MahasiswaModel.php';
require_once $projectRoot . '/models/ProfileModel.php';
require_once $projectRoot . '/models/AdminProdiModel.php';

require_once $projectRoot . '/controllers/Login.php';
require_once $projectRoot . '/controllers/Logout.php';
require_once $projectRoot . '/controllers/Dashboard.php';
require_once $projectRoot . '/controllers/Forbidden.php';
require_once $projectRoot . '/controllers/Profile.php';
require_once $projectRoot . '/controllers/admin/Dosen.php';
require_once $projectRoot . '/controllers/admin/Mahasiswa.php';
require_once $projectRoot . '/controllers/admin/Prodi.php';

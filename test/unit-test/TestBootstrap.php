<?php

declare(strict_types=1);

ob_start();

if (!defined('BASE_URL')) {
    define('BASE_URL', '');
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

// Pasang interceptor stream & inisialisasi koneksi Mock PDO di memori
global $conn;
$conn = new TestMockPDO();
TestFileInterceptor::install();

$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/core/Env.php';
require_once $projectRoot . '/core/Loader.php';
require_once $projectRoot . '/core/Auth.php';

// Muat Model & Controller inti aplikasi
require_once $projectRoot . '/models/LoginModel.php';
require_once $projectRoot . '/models/DosenModel.php';
require_once $projectRoot . '/models/MahasiswaModel.php';
require_once $projectRoot . '/models/ProfileModel.php';
require_once $projectRoot . '/models/ProdiModel.php';

require_once $projectRoot . '/controllers/Login.php';
require_once $projectRoot . '/controllers/Logout.php';
require_once $projectRoot . '/controllers/Dashboard.php';
require_once $projectRoot . '/controllers/Forbidden.php';
require_once $projectRoot . '/controllers/Profile.php';
require_once $projectRoot . '/controllers/Dosen.php';
require_once $projectRoot . '/controllers/Mahasiswa.php';
require_once $projectRoot . '/controllers/admin/Dosen.php';
require_once $projectRoot . '/controllers/admin/Mahasiswa.php';
require_once $projectRoot . '/controllers/admin/Prodi.php';

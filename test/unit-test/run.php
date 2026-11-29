<?php

declare(strict_types=1);

require_once __DIR__ . '/TestBootstrap.php';
require_once __DIR__ . '/case/AuthTest.php';
require_once __DIR__ . '/case/DosenCrudTest.php';
require_once __DIR__ . '/case/MahasiswaBiodataTest.php';
require_once __DIR__ . '/case/DosenProfileTest.php';
require_once __DIR__ . '/case/ProdiCrudTest.php';
require_once __DIR__ . '/case/S3StorageTest.php';
require_once __DIR__ . '/case/MahasiswaCrudTest.php';
require_once __DIR__ . '/case/AuditTrailTest.php';
require_once __DIR__ . '/case/TahunAkademikTest.php';
require_once __DIR__ . '/case/AdminTopikDosenTest.php';
require_once __DIR__ . '/case/RubrikTest.php';
require_once __DIR__ . '/case/MahasiswaPengajuanJudulTest.php';
require_once __DIR__ . '/case/DosenPengajuanJudulTest.php';
require_once __DIR__ . '/case/MahasiswaBimbinganSemproTest.php';
require_once __DIR__ . '/case/MahasiswaBimbinganSkripsiTest.php';
require_once __DIR__ . '/case/DosenTopikDosenTest.php';
require_once __DIR__ . '/case/MahasiswaTopikDosenTest.php';
require_once __DIR__ . '/case/AdminPengajuanJudulTest.php';
require_once __DIR__ . '/case/AdminLokasiTest.php';
require_once __DIR__ . '/case/AdminPenjadwalanTest.php';
require_once __DIR__ . '/case/DosenPenjadwalanTest.php';
require_once __DIR__ . '/case/MahasiswaPenjadwalanTest.php';
require_once __DIR__ . '/case/MahasiswaPendaftaranSemproTest.php';
require_once __DIR__ . '/case/DosenPengajuanSemproTest.php';
require_once __DIR__ . '/case/AdminPendaftaranSemproTest.php';
require_once __DIR__ . '/case/DosenBimbinganTest.php';
require_once __DIR__ . '/case/AdminBimbinganTest.php';
require_once __DIR__ . '/case/RootAndPreviewControllersTest.php';
require_once __DIR__ . '/case/AdminPenilaianSemproTest.php';
require_once __DIR__ . '/case/DosenPenilaianSemproTest.php';
require_once __DIR__ . '/case/RevisiSemproTest.php';
require_once __DIR__ . '/case/PengajuanSkripsiTest.php';
require_once __DIR__ . '/case/MahasiswaPendaftaranSkripsiTest.php';
require_once __DIR__ . '/case/AdminPendaftaranSkripsiTest.php';
require_once __DIR__ . '/case/AdminPenilaianSkripsiTest.php';
require_once __DIR__ . '/case/DosenPenilaianSkripsiTest.php';
require_once __DIR__ . '/case/RevisiSkripsiTest.php';
require_once __DIR__ . '/case/CoreComponentsTest.php';
require_once __DIR__ . '/case/UploadMimeDetectionTest.php';

$allCases = array_merge(
    getAuthTestCases(),
    getDosenCrudTestCases(),
    getMahasiswaBiodataTestCases(),
    getDosenProfileTestCases(),
    getProdiCrudTestCases(),
    getS3StorageTestCases(),
    getMahasiswaCrudTestCases(),
    getAuditTrailTestCases(),
    getTahunAkademikTestCases(),
    getAdminTopikDosenTestCases(),
    getRubrikTestCases(),
    getMahasiswaPengajuanJudulTestCases(),
    getDosenPengajuanJudulTestCases(),
    getMahasiswaBimbinganSemproTestCases(),
    getMahasiswaBimbinganSkripsiTestCases(),
    getDosenTopikDosenTestCases(),
    getMahasiswaTopikDosenTestCases(),
    getAdminPengajuanJudulTestCases(),
    getAdminLokasiTestCases(),
    getAdminPenjadwalanTestCases(),
    getDosenPenjadwalanTestCases(),
    getMahasiswaPenjadwalanTestCases(),
    getMahasiswaPendaftaranSemproTestCases(),
    getDosenPengajuanSemproTestCases(),
    getAdminPendaftaranSemproTestCases(),
    getDosenBimbinganTestCases(),
    getAdminBimbinganTestCases(),
    getRootAndPreviewControllersTestCases(),
    getAdminPenilaianSemproTestCases(),
    getDosenPenilaianSemproTestCases(),
    getRevisiSemproTestCases(),
    getPengajuanSkripsiTestCases(),
    getMahasiswaPendaftaranSkripsiTestCases(),
    getAdminPendaftaranSkripsiTestCases(),
    getAdminPenilaianSkripsiTestCases(),
    getDosenPenilaianSkripsiTestCases(),
    getRevisiSkripsiTestCases(),
    getCoreComponentsTestCases(),
    getUploadMimeDetectionTestCases()
);

// Guard anti-duplikasi ID test case di seluruh suite
$seenIds = [];
foreach ($allCases as $tc) {
    $idKey = strtoupper((string) ($tc['id'] ?? ''));
    if ($idKey === '' || isset($seenIds[$idKey])) {
        fwrite(STDERR, "\n[ERROR] Duplikasi atau ID kosong terdeteksi pada unit test suite: {$idKey}\n\n");
        exit(1);
    }
    $seenIds[$idKey] = true;
}

$groupAliases = [
    'auth'                      => 'auth',
    'login'                     => 'auth',
    'dosen-crud'                => 'dosen-crud',
    'dosen'                     => 'dosen-crud',
    'admin-dosen'               => 'dosen-crud',
    'mahasiswa-biodata'         => 'mahasiswa-biodata',
    'mahasiswa'                 => 'mahasiswa-biodata',
    'biodata'                   => 'mahasiswa-biodata',
    'dosen-profile'             => 'dosen-profile',
    'profile'                   => 'dosen-profile',
    'prodi-crud'                => 'prodi-crud',
    'prodi'                     => 'prodi-crud',
    'admin-prodi'               => 'prodi-crud',
    's3-storage'                => 's3-storage',
    's3'                        => 's3-storage',
    'admin-mahasiswa'           => 'admin-mahasiswa',
    'mahasiswa-crud'            => 'admin-mahasiswa',
    'admin-audit'               => 'admin-audit',
    'audit'                     => 'admin-audit',
    'audit-trail'               => 'admin-audit',
    'admin-tahun-akademik'      => 'admin-tahun-akademik',
    'tahun-akademik'            => 'admin-tahun-akademik',
    'admin-topik-dosen'         => 'admin-topik-dosen',
    'topik-dosen'               => 'admin-topik-dosen',
    'topik'                     => 'admin-topik-dosen',
    'admin-rubrik'              => 'admin-rubrik',
    'rubrik'                    => 'admin-rubrik',
    'mahasiswa-pengajuan-judul' => 'mahasiswa-pengajuan-judul',
    'pengajuan-judul'           => 'mahasiswa-pengajuan-judul',
    'judul'                     => 'mahasiswa-pengajuan-judul',
    'dosen-bimbingan'           => 'dosen-bimbingan',
    'bimbingan'                 => 'dosen-bimbingan',
    'dosen-pengajuan-judul'     => 'dosen-bimbingan',
    'mahasiswa-bimbingan-sempro'=> 'mahasiswa-bimbingan-sempro',
    'bimbingan-sempro'          => 'mahasiswa-bimbingan-sempro',
    'mahasiswa-bimbingan-skripsi'=> 'mahasiswa-bimbingan-skripsi',
    'bimbingan-skripsi'         => 'mahasiswa-bimbingan-skripsi',
    'dosen-topik'               => 'dosen-topik',
    'mahasiswa-topik'           => 'mahasiswa-topik',
    'admin-pengajuan-judul'     => 'admin-pengajuan-judul',
    'admin-judul'               => 'admin-pengajuan-judul',
    'admin-lokasi'              => 'admin-lokasi',
    'lokasi'                    => 'admin-lokasi',
    'admin-penjadwalan'          => 'admin-penjadwalan',
    'dosen-penjadwalan'          => 'dosen-penjadwalan',
    'mahasiswa-penjadwalan'      => 'mahasiswa-penjadwalan',
    'penjadwalan'                => 'admin-penjadwalan',
    'mahasiswa-pendaftaran-sempro' => 'mahasiswa-pendaftaran-sempro',
    'pendaftaran-sempro'         => 'mahasiswa-pendaftaran-sempro',
    'dosen-pengajuan-sempro'     => 'dosen-pengajuan-sempro',
    'pengajuan-sempro'           => 'dosen-pengajuan-sempro',
    'admin-pendaftaran-sempro'   => 'admin-pendaftaran-sempro',
    'dosen-bimbingan-sempro'     => 'dosen-bimbingan-sempro',
    'dosen-bimbingan-skripsi'    => 'dosen-bimbingan-skripsi',
    'admin-bimbingan-sempro'     => 'admin-bimbingan-sempro',
    'admin-bimbingan-skripsi'    => 'admin-bimbingan-skripsi',
    'root-preview-controllers'   => 'root-preview-controllers',
    'root-preview'               => 'root-preview-controllers',
    'admin-penilaian-sempro'     => 'admin-penilaian-sempro',
    'penilaian-sempro-admin'     => 'admin-penilaian-sempro',
    'dosen-penilaian-sempro'     => 'dosen-penilaian-sempro',
    'penilaian-sempro'           => 'dosen-penilaian-sempro',
    'revisi-sempro'                 => 'revisi-sempro',
    'pengajuan-skripsi'             => 'pengajuan-skripsi',
    'dosen-pengajuan-skripsi'       => 'pengajuan-skripsi',
    'mahasiswa-pendaftaran-skripsi' => 'mahasiswa-pendaftaran-skripsi',
    'pendaftaran-skripsi'           => 'mahasiswa-pendaftaran-skripsi',
    'admin-pendaftaran-skripsi'     => 'admin-pendaftaran-skripsi',
    'admin-penilaian-skripsi'       => 'admin-penilaian-skripsi',
    'penilaian-skripsi-admin'       => 'admin-penilaian-skripsi',
    'dosen-penilaian-skripsi'       => 'dosen-penilaian-skripsi',
    'penilaian-skripsi'             => 'dosen-penilaian-skripsi',
    'revisi-skripsi'                => 'revisi-skripsi',
    'core-components'               => 'core-components',
    'core'                          => 'core-components',
    'router'                        => 'core-components',
    'upload-mime-detection'         => 'upload-mime-detection',
    'mime'                          => 'upload-mime-detection',
];

$groupLabels = [
    'auth'                         => '1. Auth (Authentication, Session & RBAC)',
    'dosen-crud'                   => '2. Dosen CRUD (Admin Dosen Management)',
    'mahasiswa-biodata'            => '3. Mahasiswa Biodata View & Edit',
    'dosen-profile'                => '4. Dosen Profile View & Edit',
    'prodi-crud'                   => '5. Prodi CRUD (Admin Program Studi Management)',
    's3-storage'                   => '6. S3 Storage (AWS S3 & Cloudflare R2 Mock Integration)',
    'admin-mahasiswa'              => '7. Admin Mahasiswa CRUD (Mahasiswa Management)',
    'admin-audit'                  => '8. Admin Audit Trail (Jejak Audit & Activity Log)',
    'admin-tahun-akademik'         => '9. Admin Tahun Akademik (Academic Year Management)',
    'admin-topik-dosen'            => '10. Admin Topik Dosen (Thesis Topic Management)',
    'admin-rubrik'                 => '11. Admin Rubrik Penilaian CRUD (Rubric Management)',
    'mahasiswa-pengajuan-judul'    => '12. Mahasiswa Pengajuan Judul (Title Proposal Submission)',
    'dosen-bimbingan'              => '13. Dosen Pengajuan Bimbingan (Advisor Selection & Decision)',
    'mahasiswa-bimbingan-sempro'   => '14. Mahasiswa Bimbingan Sempro (Sempro Guidance Log)',
    'mahasiswa-bimbingan-skripsi'  => '15. Mahasiswa Bimbingan Skripsi (Skripsi Guidance Log)',
    'dosen-topik'                  => '16. Dosen Topik (Lecturer Topic Proposal Management)',
    'mahasiswa-topik'              => '17. Mahasiswa Topik (Student Topic Selection)',
    'admin-pengajuan-judul'        => '18. Admin Pengajuan Judul (Admin Title Submission Verification)',
    'admin-lokasi'                 => '19. Admin Lokasi Sidang (Trial & Seminar Location Management)',
    'admin-penjadwalan'            => '20. Admin Penjadwalan Sidang (Schedule Management)',
    'dosen-penjadwalan'            => '21. Dosen Jadwal Menguji (Examiner Schedule View)',
    'mahasiswa-penjadwalan'        => '22. Mahasiswa Jadwal Sidang (Student Schedule View)',
    'mahasiswa-pendaftaran-sempro' => '23. Mahasiswa Pendaftaran Sempro (Sempro Registration)',
    'dosen-pengajuan-sempro'       => '24. Dosen Pengajuan Sempro (Advisor Sempro Verification)',
    'admin-pendaftaran-sempro'     => '25. Admin Pendaftaran Sempro (Admin Sempro Verification)',
    'dosen-bimbingan-sempro'       => '26. Dosen Bimbingan Sempro (Lecturer Sempro Guidance)',
    'dosen-bimbingan-skripsi'      => '27. Dosen Bimbingan Skripsi (Lecturer Skripsi Guidance)',
    'admin-bimbingan-sempro'       => '28. Admin Bimbingan Sempro (Admin Sempro Guidance Monitoring)',
    'admin-bimbingan-skripsi'      => '29. Admin Bimbingan Skripsi (Admin Skripsi Guidance Monitoring)',
    'root-preview-controllers'     => '30. Root & Preview Controllers (Dashboard, Forbidden, HasilSempro, PenilaianSempro)',
    'admin-penilaian-sempro'       => '31. Admin Penilaian Sempro & Hasil Seminar (Admin Sempro Assessment)',
    'dosen-penilaian-sempro'       => '32. Dosen Penilaian Sempro & Hasil Sempro/Seminar (Examiner Sempro Assessment)',
    'revisi-sempro'                 => '33. Revisi Sempro Multi-Role (Mahasiswa, Dosen, Admin Proposal Revision)',
    'pengajuan-skripsi'             => '34. Pengajuan Skripsi (Dosen Advisor Thesis Approval)',
    'mahasiswa-pendaftaran-skripsi' => '35. Mahasiswa Pendaftaran Skripsi (Student Thesis Defense Registration)',
    'admin-pendaftaran-skripsi'     => '36. Admin Pendaftaran Skripsi (Admin Certificate Verification & CRUD)',
    'admin-penilaian-skripsi'       => '37. Admin Penilaian & Hasil Skripsi (Admin Thesis Defense Assessment)',
    'dosen-penilaian-skripsi'       => '38. Dosen Penilaian & Hasil Skripsi (Examiner & Student Thesis Results)',
    'revisi-skripsi'                => '39. Revisi Skripsi Multi-Role (Mahasiswa, Dosen, Admin Thesis Revision)',
    'core-components'               => '40. Core Components (Router, Env Parser & View Loader)',
    'upload-mime-detection'         => '41. Upload MIME Detection Fallback (Magic Bytes & Extension Guard)',
];

$args           = array_slice($_SERVER['argv'] ?? [], 1);
$selectedGroups = [];
$selectedIds    = [];
$selectedCats   = [];
$filterKeyword  = null;
$listOnly       = false;
$showHelp       = false;

foreach ($args as $arg) {
    if ($arg === '--help' || $arg === '-h') {
        $showHelp = true;
    } elseif ($arg === '--list' || $arg === '-l') {
        $listOnly = true;
    } elseif (str_starts_with($arg, '--group=')) {
        $raw = explode(',', substr($arg, 8));
        foreach ($raw as $g) {
            $g = strtolower(trim($g));
            if ($g !== '') {
                $selectedGroups[] = $groupAliases[$g] ?? $g;
            }
        }
    } elseif (str_starts_with($arg, '--id=') || str_starts_with($arg, '--case=')) {
        $prefixLen = str_starts_with($arg, '--id=') ? 5 : 7;
        $raw       = explode(',', substr($arg, $prefixLen));
        foreach ($raw as $id) {
            $id = strtoupper(trim($id));
            if ($id !== '') {
                $selectedIds[] = $id;
            }
        }
    } elseif (str_starts_with($arg, '--category=')) {
        $raw = explode(',', substr($arg, 11));
        foreach ($raw as $c) {
            $c = strtolower(trim($c));
            if ($c !== '') {
                $selectedCats[] = $c;
            }
        }
    } elseif (str_starts_with($arg, '--filter=')) {
        $filterKeyword = strtolower(trim(substr($arg, 9)));
    }
}

$filteredCases = array_values(array_filter($allCases, function (array $tc) use (
    $selectedGroups,
    $selectedIds,
    $selectedCats,
    $filterKeyword
): bool {
    if (!empty($selectedGroups) && !in_array($tc['group'], $selectedGroups, true)) {
        return false;
    }
    if (!empty($selectedIds) && !in_array(strtoupper($tc['id']), $selectedIds, true)) {
        return false;
    }
    if (!empty($selectedCats) && !in_array(strtolower($tc['category']), $selectedCats, true)) {
        return false;
    }
    if ($filterKeyword !== null && $filterKeyword !== '') {
        $haystack = strtolower($tc['id'] . ' ' . $tc['title'] . ' ' . $tc['target'] . ' ' . $tc['category']);
        if (strpos($haystack, $filterKeyword) === false) {
            return false;
        }
    }
    return true;
}));

// Bersihkan buffer output dari TestBootstrap sebelum mencetak hasil CLI
while (ob_get_level() > 0) {
    ob_end_clean();
}

if ($showHelp) {
    echo "================================================================================\n";
    echo " SPIRIT Academic — Backend Test Runner CLI\n";
    echo "================================================================================\n\n";
    echo "Penggunaan:\n";
    echo "  php test/unit-test/run.php [options]\n\n";
    echo "Opsi:\n";
    echo "  --list, -l                  Menampilkan daftar seluruh test case tanpa eksekusi\n";
    echo "  --group=<nama_grup>         Menjalankan grup/kategori tertentu (lihat daftar --list):\n";
    echo "                              - auth, dosen-crud, mahasiswa-biodata, dosen-profile, prodi-crud,\n";
    echo "                                s3-storage, admin-mahasiswa, admin-audit, admin-tahun-akademik,\n";
    echo "                                admin-topik-dosen, admin-rubrik, mahasiswa-pengajuan-judul,\n";
    echo "                                dosen-bimbingan, mahasiswa-bimbingan-sempro, mahasiswa-bimbingan-skripsi,\n";
    echo "                                dosen-topik, mahasiswa-topik, admin-pengajuan-judul, admin-lokasi,\n";
    echo "                                admin-penjadwalan, dosen-penjadwalan, mahasiswa-penjadwalan,\n";
    echo "                                mahasiswa-pendaftaran-sempro, dosen-pengajuan-sempro,\n";
    echo "                                admin-pendaftaran-sempro, dosen-bimbingan-sempro,\n";
    echo "                                dosen-bimbingan-skripsi, admin-bimbingan-sempro,\n";
    echo "                                admin-bimbingan-skripsi, root-preview-controllers,\n";
    echo "                                admin-penilaian-sempro, dosen-penilaian-sempro, revisi-sempro,\n";
    echo "                                pengajuan-skripsi, mahasiswa-pendaftaran-skripsi, admin-pendaftaran-skripsi,\n";
    echo "                                admin-penilaian-skripsi, dosen-penilaian-skripsi, revisi-skripsi,\n";
    echo "                                core-components, upload-mime-detection\n";
    echo "  --id=<TC_ID>                Menjalankan test case spesifik (contoh: --id=TC-AUTH-001)\n";
    echo "                              Mendukung multi-ID dengan koma (--id=TC-AUTH-001,TC-PRD-014)\n";
    echo "  --category=<kategori>       Filter berdasarkan kategori (Positif, Negatif, Boundary, RBAC)\n";
    echo "  --filter=<keyword>          Filter berdasarkan kata kunci pada ID/Judul/Target\n";
    echo "  --help, -h                  Menampilkan panduan ini\n\n";
    echo "Contoh Eksekusi Grup:\n";
    echo "  php test/unit-test/run.php --group=auth\n";
    echo "  php test/unit-test/case/AuthTest.php\n\n";
    echo "Contoh Eksekusi Individual:\n";
    echo "  php test/unit-test/run.php --id=TC-DSN-008\n";
    echo "  php test/unit-test/case/DosenCrudTest.php --id=TC-DSN-008\n";
    exit(0);
}

if ($listOnly) {
    echo "================================================================================\n";
    echo " DAFTAR TEST CASE BACKEND SPIRIT ACADEMIC (" . count($filteredCases) . " Test Cases)\n";
    echo "================================================================================\n";
    $currentGroup = null;
    foreach ($filteredCases as $tc) {
        if ($tc['group'] !== $currentGroup) {
            $currentGroup = $tc['group'];
            echo "\n[" . ($groupLabels[$currentGroup] ?? $currentGroup) . "]\n";
            echo str_repeat('-', 80) . "\n";
        }
        printf(
            "  %-15s | %-8s | %-3s | %s\n",
            $tc['id'],
            $tc['category'],
            $tc['priority'],
            $tc['title']
        );
    }
    echo "\n";
    exit(0);
}

if (empty($filteredCases)) {
    fwrite(STDERR, "\n[ERROR] Tidak ada test case yang cocok dengan filter yang diberikan.\n\n");
    exit(1);
}

$prevErrorLog = ini_get('error_log');
$tmpErrorLog  = sys_get_temp_dir() . '/spirit_unit_test_error_' . getmypid() . '.log';
@ini_set('error_log', $tmpErrorLog);

ob_start();
$startTime    = microtime(true);
$passedCount  = 0;
$failedCount  = 0;
$failures     = [];
$resultsByGroup = [];

foreach ($filteredCases as $tc) {
    $tcStart = microtime(true);
    $status  = 'PASS';
    $errMsg  = null;

    try {
        ($tc['run'])();
        $passedCount++;
    } catch (Throwable $e) {
        $status = 'FAIL';
        $relFile = str_replace('\\', '/', $e->getFile());
        $errMsg = $e->getMessage() . ' (' . basename($relFile) . ':' . $e->getLine() . ')';
        $failedCount++;
        $failures[] = [
            'tc'    => $tc,
            'error' => $errMsg,
        ];
    }

    $elapsedMs = round((microtime(true) - $tcStart) * 1000, 2);
    $resultsByGroup[$tc['group']][] = [
        'tc'        => $tc,
        'status'    => $status,
        'error'     => $errMsg,
        'elapsedMs' => $elapsedMs,
    ];
}

$totalElapsedMs = round((microtime(true) - $startTime) * 1000, 2);
while (ob_get_level() > 0) {
    ob_end_clean();
}
if (is_string($prevErrorLog)) {
    @ini_set('error_log', $prevErrorLog);
}
@unlink($tmpErrorLog);

echo "================================================================================\n";
echo " SPIRIT Academic — Backend Test Suite Execution\n";
echo "================================================================================\n";

foreach ($resultsByGroup as $groupKey => $items) {
    echo "\n▶ " . ($groupLabels[$groupKey] ?? $groupKey) . " (" . count($items) . " cases)\n";
    echo str_repeat('-', 80) . "\n";
    foreach ($items as $item) {
        $tc    = $item['tc'];
        $badge = $item['status'] === 'PASS' ? '[PASS]' : '[FAIL]';
        printf(
            "  %-6s %-15s [%-8s|%s] %s (%.2f ms)\n",
            $badge,
            $tc['id'],
            $tc['category'],
            $tc['priority'],
            $tc['title'],
            $item['elapsedMs']
        );
        if ($item['status'] === 'FAIL' && $item['error'] !== null) {
            echo "         ↳ Error: " . $item['error'] . "\n";
        }
    }
}

echo "\n================================================================================\n";
printf(
    " RINGKASAN: Total: %d | PASS: %d | FAIL: %d | Waktu: %.2f ms\n",
    count($filteredCases),
    $passedCount,
    $failedCount,
    $totalElapsedMs
);
echo "================================================================================\n";

exit($failedCount > 0 ? 1 : 0);


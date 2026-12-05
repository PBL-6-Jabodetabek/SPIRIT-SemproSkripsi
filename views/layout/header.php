<?php
$currentUser = Auth::user();
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
    $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
}
$requestPath = '/' . trim($requestPath, '/');
$isTopikPage = str_contains($requestPath, '/admin/dosen/topik');
$isDosenTopikPage = str_starts_with($requestPath, '/dosen/topik');
$isDosenPage = str_contains($requestPath, '/admin/dosen') && !$isTopikPage;
$isMahasiswaPage = str_contains($requestPath, '/admin/mahasiswa');
$isPengajuanJudulPage = str_contains($requestPath, '/pengajuan-judul');
$isProdiPage = str_contains($requestPath, '/admin/prodi');
$isRubrikPage = str_contains($requestPath, '/admin/rubrik');
$isTahunAkademikPage = str_contains($requestPath, '/admin/tahun-akademik');
$isJejakAuditPage = str_contains($requestPath, '/admin/jejak-audit');
$isLokasiPage = str_starts_with($requestPath, '/admin/lokasi');
$isAdminVerifikasiPage = str_starts_with($requestPath, '/admin/verifikasi');
$isAdminPendaftaranSemproPage = str_starts_with($requestPath, '/admin/sempro/pendaftaran');
$isAdminHasilSeminarPage = str_starts_with($requestPath, '/admin/sempro/hasil') || str_starts_with($requestPath, '/admin/hasil-seminar');
$isAdminPenjadwalanSemproPage = str_starts_with($requestPath, '/admin/sempro/penjadwalan');
$isAdminPenilaianSemproPage = str_starts_with($requestPath, '/admin/sempro/penilaian');
$isAdminRevisiSemproPage = str_starts_with($requestPath, '/admin/sempro/revisi');
$isAdminRevisiSkripsiPage = str_starts_with($requestPath, '/admin/skripsi/revisi') || str_starts_with($requestPath, '/revisi-skripsi');
$isAdminPendaftaranSkripsiPage = str_starts_with($requestPath, '/admin/skripsi/pendaftaran');
$isAdminPenjadwalanSkripsiPage = str_starts_with($requestPath, '/admin/skripsi/penjadwalan');
$isAdminPenilaianSkripsiPage = str_starts_with($requestPath, '/admin/skripsi/penilaian');
$isAdminHasilSkripsiPage = str_starts_with($requestPath, '/admin/skripsi/hasil') || str_starts_with($requestPath, '/admin/hasil-skripsi');
$isMahasiswaPendaftaranSemproPage = str_starts_with($requestPath, '/mahasiswa/sempro/pendaftaran');
$isMahasiswaPendaftaranSkripsiPage = str_starts_with($requestPath, '/mahasiswa/skripsi/pendaftaran');
$isMahasiswaHasilSkripsiPage = str_starts_with($requestPath, '/mahasiswa/skripsi/hasil') || str_starts_with($requestPath, '/hasil-skripsi');
$isMahasiswaRevisiSemproPage = str_starts_with($requestPath, '/mahasiswa/sempro/revisi');
$isMahasiswaRevisiSkripsiPage = str_starts_with($requestPath, '/mahasiswa/skripsi/revisi');
$isDosenPengajuanSemproPage = str_starts_with($requestPath, '/dosen/sempro/pengajuan');
$isDosenPengajuanSkripsiPage = str_starts_with($requestPath, '/dosen/skripsi/pengajuan');
$isDosenRevisiSemproPage = str_starts_with($requestPath, '/dosen/sempro/revisi');
$isDosenRevisiSkripsiPage = str_starts_with($requestPath, '/dosen/skripsi/revisi');
$isDosenPenjadwalanSemproPage = str_starts_with($requestPath, '/dosen/sempro/penjadwalan');
$isDosenPenjadwalanSkripsiPage = str_starts_with($requestPath, '/dosen/skripsi/penjadwalan');
$isDosenMahasiswaBimbinganPage = str_starts_with($requestPath, '/dosen/mahasiswa-bimbingan');
$isDosenHasilSemproPage = str_starts_with($requestPath, '/dosen/sempro/hasil') || str_starts_with($requestPath, '/dosen/hasil-seminar');
$isDosenHasilSkripsiPage = str_starts_with($requestPath, '/dosen/skripsi/hasil') || str_starts_with($requestPath, '/dosen/hasil-skripsi');
$isDashboardPage = in_array($requestPath, ['/', '/dashboard'], true);
$isProfilePage = (str_contains($requestPath, '/profil') || str_contains($requestPath, '/profile'));

$role       = strtolower((string) ($currentUser['role'] ?? ''));
$roleLabels = [
    'admin'     => 'Administrator',
    'dosen'     => 'Dosen',
    'mahasiswa' => 'Mahasiswa',
];
$roleShortLabels = [
    'admin'     => 'Admin',
    'dosen'     => 'Dosen',
    'mahasiswa' => 'Mahasiswa',
];
$roleLabel  = $roleLabels[$role] ?? 'Pengguna';
$roleShort  = $roleShortLabels[$role] ?? 'Pengguna';

// Judul topbar mengikuti halaman yang sedang dibuka.
$pageTitles = [
    'dashboard'   => 'Dashboard Overview',
    'dosen'       => 'Manajemen Dosen',
    'mahasiswa'   => 'Manajemen Mahasiswa',
    'prodi'       => 'Program Studi',
    'profile'     => 'Profil Pengguna',
    'jejakAudit'  => 'Jejak Audit',
];
$dashboardTitles = [
    'admin'     => 'Dashboard Overview',
    'dosen'     => 'Dashboard Dosen',
    'mahasiswa' => 'Dashboard Mahasiswa',
];
$pageTitles['dashboard'] = $dashboardTitles[$role] ?? 'Dashboard Overview';
$pageTitle = $isAdminVerifikasiPage ? 'Verifikasi Berkas' : ($isDosenPenjadwalanSemproPage ? 'Jadwal Menguji Seminar Proposal' : ($isDosenPenjadwalanSkripsiPage ? 'Jadwal Menguji Sidang Skripsi' : ($isPengajuanJudulPage ? 'Pengajuan Judul' : ($isRubrikPage ? 'Rubrik Penilaian' : ($isJejakAuditPage ? $pageTitles['jejakAudit'] : (($isTopikPage || $isDosenTopikPage) ? 'Topik Dosen' : ($isDosenPage ? $pageTitles['dosen'] : ($isMahasiswaPage ? $pageTitles['mahasiswa'] : ($isProdiPage ? $pageTitles['prodi'] : ($isTahunAkademikPage ? 'Tahun Akademik' : ($isProfilePage ? $pageTitles['profile'] : ($isDashboardPage ? $pageTitles['dashboard'] : 'SPIRIT Academic'))))))))))));

$userName = trim((string) ($currentUser['nama_lengkap'] ?? ''));

if ($userName === '' && isset($profile) && is_array($profile)) {
    $userName = trim((string) ($profile['nama_lengkap'] ?? ''));
}

if ($userName === '') {
    $emailLocal = (string) strstr((string) ($currentUser['email'] ?? ''), '@', true);
    $userName   = trim(ucwords(str_replace(['.', '_', '-'], ' ', $emailLocal)));
}

if ($userName === '') {
    $userName = $roleShort;
}

$nameParts    = preg_split('/\s+/', $userName) ?: [];
$userInitials = strtoupper(
    substr($nameParts[0] ?? '', 0, 1) . substr($nameParts[1] ?? '', 0, 1)
);
if ($userInitials === '') {
    $userInitials = 'PR';
}

$userPhotoUrl = null;
if (isset($profile) && is_array($profile) && !empty($profile['foto_profile_url'])) {
    $userPhotoUrl = $profile['foto_profile_url'];
}
?>
<!doctype html>
<html lang="id" class="h-full">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $title ?? 'SPIRIT Academic - Dashboard Admin' ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/logo.png">

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
          },
          colors: {
            primary: '#6D28D9',
            primaryhover: '#5B21B6',
            secondary: '#F59E0B',
          }
        }
      }
    }
  </script>
<style>
  input[type="date"]::-webkit-calendar-picker-indicator,
  input[type="time"]::-webkit-calendar-picker-indicator {
    display: block;
    opacity: 1;
    cursor: pointer;
  }
</style>
</head>
<body class="h-full m-0 font-sans bg-slate-50 text-slate-800 flex overflow-hidden antialiased">

<div class="flex w-full h-screen overflow-hidden">

  <!-- SIDEBAR (Role: Administrator) -->
  <aside id="sidebar" class="w-72 flex-shrink-0 bg-primaryhover text-white flex flex-col h-screen rounded-r-2xl shadow-lg z-20 transition-all duration-300 hidden md:flex">
    
    <!-- Brand Logo Section -->
    <div class="px-6 py-4 border-b border-white/10 shrink-0">
      <a href="<?= BASE_URL ?>/dashboard" class="flex items-center gap-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-white/30">
        <div class="w-14 h-14 rounded-xl bg-white/10 p-1 flex items-center justify-center shrink-0 overflow-hidden">
          <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Logo SPIRIT Academic" class="w-full h-full object-contain">
        </div>
        <span class="text-sm font-extrabold tracking-wider text-white uppercase">SPIRIT ACADEMIC</span>
      </a>
    </div>

    <!-- Navigation Menu Section -->
    <?php
      $isDashboard = $isDashboardPage;
      $isProfile   = $isProfilePage;

      // Grup menu Admin
      $isAdminMahasiswaOpen = $isMahasiswaPage || str_contains($requestPath, '/admin/sempro/bimbingan') || $isAdminPendaftaranSemproPage || $isAdminHasilSeminarPage || $isAdminPenilaianSemproPage || $isAdminRevisiSemproPage;
      $isAdminDosenOpen     = $isDosenPage || $isTopikPage || str_contains($requestPath, '/admin/skripsi/bimbingan') || $isAdminPendaftaranSkripsiPage || $isAdminPenilaianSkripsiPage || $isAdminHasilSkripsiPage || $isAdminRevisiSkripsiPage;

      // Grup menu Mahasiswa
      $proposalGroup  = ['pengajuan-judul', 'bimbingan-sempro', 'sempro/bimbingan', 'hasil-sempro', 'sempro/pendaftaran'];
      $skripsiGroup   = ['bimbingan-skripsi', 'skripsi/bimbingan', 'hasil-skripsi', 'skripsi/pendaftaran'];
      $isProposalOpen = str_contains($requestPath, '/sempro/bimbingan') || str_contains($requestPath, '/bimbingan-sempro') || str_contains($requestPath, '/hasil-sempro') || $isMahasiswaPendaftaranSemproPage || $isMahasiswaRevisiSemproPage;
      $isSkripsiOpen  = str_contains($requestPath, '/skripsi/bimbingan') || str_contains($requestPath, '/bimbingan-skripsi') || str_contains($requestPath, '/hasil-skripsi') || $isMahasiswaPendaftaranSkripsiPage || $isMahasiswaHasilSkripsiPage || $isMahasiswaRevisiSkripsiPage;

      // Grup menu Dosen
      $bimbinganGroup  = ['dosen/sempro/bimbingan', 'dosen/skripsi/bimbingan', 'dosen/skripsi/pengajuan'];
      $penilaianGroup  = ['penilaian-sempro', 'penilaian-skripsi'];
      $isBimbinganOpen = $isDosenMahasiswaBimbinganPage || str_contains($requestPath, '/dosen/sempro/bimbingan') || str_contains($requestPath, '/dosen/skripsi/bimbingan') || $isDosenPengajuanSemproPage || $isDosenPengajuanSkripsiPage || $isDosenRevisiSemproPage || $isDosenRevisiSkripsiPage;
      $isPenilaianOpen = str_contains($requestPath, '/penilaian-sempro') || str_contains($requestPath, '/penilaian-skripsi');
    ?>
    <nav class="p-3 flex-1 mt-2 overflow-y-auto space-y-0.5 whitespace-nowrap">

      <!-- 1. Dashboard -->
      <a href="<?= BASE_URL ?>/dashboard"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isDashboard ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
          <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
          <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
          <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
        </svg>
        <span>Dashboard</span>
      </a>

      <?php if ($role === 'admin'): ?>
      <!-- ─── SECTION LABEL ─── -->
      <p class="px-4 pt-3 pb-1 text-xs font-semibold text-white/30 uppercase tracking-widest">Manajemen</p>

      <!-- 3. Mahasiswa (Accordion) -->
      <div>
        <button type="button"
                class="menu-toggle w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                       <?= $isAdminMahasiswaOpen ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
          </svg>
          <span>Manajemen Mahasiswa</span>
          <svg class="w-4 h-4 ml-auto shrink-0 transition-transform duration-200 chevron <?= $isAdminMahasiswaOpen ? 'rotate-180' : '' ?>"
               viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <!-- Sub-menu Mahasiswa -->
        <div class="<?= $isAdminMahasiswaOpen ? '' : 'hidden' ?> mt-0.5 pl-4">
          <div class="border-l-2 border-white/20 pl-3 space-y-0.5 py-1">
            <a href="<?= BASE_URL ?>/admin/mahasiswa"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isMahasiswaPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
              Akun Mahasiswa
            </a>
            <a href="<?= BASE_URL ?>/admin/sempro/bimbingan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= str_contains($requestPath, '/admin/sempro/bimbingan') ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
              Bimbingan Proposal
            </a>
            <a href="<?= BASE_URL ?>/admin/sempro/pendaftaran"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminPendaftaranSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18M8 14h3M8 18h7"></path></svg>
              Pendaftaran Sempro
            </a>
            <a href="<?= BASE_URL ?>/admin/sempro/revisi"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminRevisiSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path><path d="M3 3v5h5"></path></svg>
              Revisi Sempro
            </a>
            <a href="<?= BASE_URL ?>/admin/sempro/penilaian"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminPenilaianSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>
              Penilaian Sempro
            </a>
            <a href="<?= BASE_URL ?>/admin/sempro/hasil"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminHasilSeminarPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isAdminHasilSeminarPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>
              Hasil Sempro
            </a>
          </div>
        </div>
      </div>

      <!-- 4. Dosen (Accordion) -->
      <div>
        <button type="button"
                class="menu-toggle w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                       <?= $isAdminDosenOpen ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <polyline points="17 11 19 13 23 9"></polyline>
          </svg>
          <span>Manajemen Dosen</span>
          <svg class="w-4 h-4 ml-auto shrink-0 transition-transform duration-200 chevron <?= $isAdminDosenOpen ? 'rotate-180' : '' ?>"
               viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <!-- Sub-menu Dosen -->
        <div class="<?= $isAdminDosenOpen ? '' : 'hidden' ?> mt-0.5 pl-4">
          <div class="border-l-2 border-white/20 pl-3 space-y-0.5 py-1">
            <a href="<?= BASE_URL ?>/admin/dosen"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>
              Akun Dosen
            </a>
            <a href="<?= BASE_URL ?>/admin/dosen/topik"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isTopikPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"></path><path d="M10 22h4"></path><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"></path></svg>
              Topik Dosen
            </a>
            <a href="<?= BASE_URL ?>/admin/skripsi/bimbingan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= str_contains($requestPath, '/admin/skripsi/bimbingan') ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
              Bimbingan Skripsi
            </a>
            <a href="<?= BASE_URL ?>/admin/skripsi/pendaftaran"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminPendaftaranSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18M8 14h3M8 18h7"></path></svg>
              Pendaftaran Sidang Skripsi
            </a>
            <a href="<?= BASE_URL ?>/admin/skripsi/penilaian"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminPenilaianSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><path d="m9 14 2 2 4-4"></path></svg>
              Penilaian Skripsi
            </a>
            <a href="<?= BASE_URL ?>/admin/skripsi/revisi"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminRevisiSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path><path d="M3 3v5h5"></path></svg>
              Revisi Skripsi
            </a>
            <a href="<?= BASE_URL ?>/admin/skripsi/hasil"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isAdminHasilSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>
              Hasil Skripsi
            </a>
          </div>
        </div>
      </div>

      <!-- 5. Program Studi -->
      <a href="<?= BASE_URL ?>/admin/prodi"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isProdiPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"></path>
          <path d="M8 9v.01M8 12v.01M8 15v.01M8 18v.01M16 12v.01M16 15v.01M16 18v.01"></path>
        </svg>
        <span>Program Studi</span>
      </a>

      <!-- Pengajuan Judul -->
      <a href="<?= BASE_URL ?>/admin/pengajuan-judul"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isPengajuanJudulPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <path d="M14 2v6h6M8 13h8M8 17h8"></path>
        </svg>
        <span>Pengajuan Judul</span>
      </a>

      <!-- Rubrik Penilaian -->
      <a href="<?= BASE_URL ?>/admin/rubrik"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isRubrikPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="4" y="4" width="16" height="17" rx="2"></rect>
          <path d="M8 9h8M8 13h8M8 17h5"></path>
        </svg>
        <span>Rubrik Penilaian</span>
      </a>

      <!-- ─── SECTION LABEL ─── -->
      <p class="px-4 pt-3 pb-1 text-xs font-semibold text-white/30 uppercase tracking-widest">Sistem</p>

      <!-- Tahun Akademik -->
      <a href="<?= BASE_URL ?>/admin/tahun-akademik"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isTahunAkademikPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"></path>
          <path d="M8 7h8M8 11h8M8 15h5"></path>
        </svg>
        <span>Tahun Akademik</span>
      </a>

      <a href="<?= BASE_URL ?>/admin/lokasi"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isLokasiPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
        <span>Manajemen Lokasi</span>
      </a>

      <!-- 5. Verifikasi Berkas -->
      <a href="<?= BASE_URL ?>/admin/verifikasi"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isAdminVerifikasiPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <path d="m9 15 2 2 4-4"></path>
        </svg>
        <span>Verifikasi Berkas</span>
      </a>

      <!-- 6. Penjadwalan Sempro & Skripsi -->
      <a href="<?= BASE_URL ?>/admin/sempro/penjadwalan"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isAdminPenjadwalanSemproPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="17" rx="2"></rect>
          <path d="M16 2v4M8 2v4M3 10h18"></path>
          <circle cx="15.5" cy="16" r="3"></circle>
          <path d="M15.5 14.5V16l1 1"></path>
        </svg>
        <span>Penjadwalan Sempro</span>
      </a>

      <a href="<?= BASE_URL ?>/admin/skripsi/penjadwalan"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isAdminPenjadwalanSkripsiPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="17" rx="2"></rect>
          <path d="M16 2v4M8 2v4M3 10h18"></path>
          <circle cx="15.5" cy="16" r="3"></circle>
          <path d="M15.5 14.5V16l1 1"></path>
        </svg>
        <span>Penjadwalan Skripsi</span>
      </a>

      <!-- 7. Jejak Audit -->
      <a href="<?= BASE_URL ?>/admin/jejak-audit"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isJejakAuditPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        <span>Jejak Audit</span>
      </a>

      <?php endif; ?>

      <?php if ($role === 'dosen'): ?>
      <a href="<?= BASE_URL ?>/dosen/pengajuan-judul" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150 <?= str_contains($requestPath, '/dosen/pengajuan-judul') ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h8"></path></svg>
        <span>Pengajuan Judul</span>
      </a>

      <a href="<?= BASE_URL ?>/dosen/topik"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150 <?= $isDosenTopikPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"></path><path d="M10 22h4"></path><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"></path></svg>
        <span>Topik Dosen Saya</span>
      </a>
      <?php endif; ?>

      <?php if ($role === 'mahasiswa'): ?>
      <a href="<?= BASE_URL ?>/mahasiswa/dosen/topik" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150 <?= str_starts_with($requestPath, '/mahasiswa/dosen/topik') ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>"><svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"></path><path d="M10 22h4"></path><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"></path></svg><span>Topik Dosen</span></a>
      <!-- ─── SECTION LABEL ─── -->
      <p class="px-4 pt-3 pb-1 text-xs font-semibold text-white/30 uppercase tracking-widest">Akademik</p>

      <!-- Pengajuan Judul -->
      <a href="<?= BASE_URL ?>/mahasiswa/pengajuan-judul"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= str_contains($requestPath, '/pengajuan-judul') ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>"
         <?= str_contains($requestPath, '/pengajuan-judul') ? 'aria-current="page"' : '' ?>>
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h8"></path></svg>
        <span>Pengajuan Judul</span>
      </a>

      <!-- Proposal (Accordion) -->
      <div>
        <button type="button"
                class="menu-toggle w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                       <?= $isProposalOpen ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
          </svg>
          <span>Proposal</span>
          <svg class="w-4 h-4 ml-auto shrink-0 transition-transform duration-200 chevron <?= $isProposalOpen ? 'rotate-180' : '' ?>"
               viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <!-- Sub-menu Proposal -->
        <div class="<?= $isProposalOpen ? '' : 'hidden' ?> mt-0.5 pl-4">
          <div class="border-l-2 border-white/20 pl-3 space-y-0.5 py-1">
            <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= (str_contains($requestPath, '/sempro/bimbingan') || str_contains($requestPath, '/bimbingan-sempro')) ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
              Bimbingan Proposal
            </a>
            <a href="<?= BASE_URL ?>/mahasiswa/sempro/pendaftaran"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isMahasiswaPendaftaranSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18M8 14h3M8 18h7"></path></svg>
              Pendaftaran Sempro
            </a>
            <a href="<?= BASE_URL ?>/hasil-sempro"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= str_contains($requestPath, '/hasil-sempro') ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
              Hasil Sempro
            </a>
            <a href="<?= BASE_URL ?>/mahasiswa/sempro/revisi"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isMahasiswaRevisiSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isMahasiswaRevisiSemproPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h5"></path><path d="m16 16 2 2 4-4"></path></svg>
              Revisi Sempro
            </a>
          </div>
        </div>
      </div>

      <!-- Skripsi (Accordion) -->
      <div>
        <button type="button"
                class="menu-toggle w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                       <?= $isSkripsiOpen ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
          </svg>
          <span>Skripsi</span>
          <svg class="w-4 h-4 ml-auto shrink-0 transition-transform duration-200 chevron <?= $isSkripsiOpen ? 'rotate-180' : '' ?>"
               viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <!-- Sub-menu Skripsi -->
        <div class="<?= $isSkripsiOpen ? '' : 'hidden' ?> mt-0.5 pl-4">
          <div class="border-l-2 border-white/20 pl-3 space-y-0.5 py-1">
            <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= (str_contains($requestPath, '/skripsi/bimbingan') || str_contains($requestPath, '/bimbingan-skripsi')) ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
              Bimbingan Skripsi
            </a>
            <a href="<?= BASE_URL ?>/mahasiswa/skripsi/pendaftaran"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isMahasiswaPendaftaranSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isMahasiswaPendaftaranSkripsiPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18M8 14h3M8 18h7"></path></svg>
              Pendaftaran Sidang
            </a>
            <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isMahasiswaHasilSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isMahasiswaHasilSkripsiPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
              Hasil Skripsi
            </a>
            <a href="<?= BASE_URL ?>/mahasiswa/skripsi/revisi"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isMahasiswaRevisiSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isMahasiswaRevisiSkripsiPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h5"></path><path d="m16 16 2 2 4-4"></path></svg>
              Revisi Skripsi
            </a>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($role === 'dosen'): ?>
      <!-- ─── SECTION LABEL ─── -->
      <p class="px-4 pt-3 pb-1 text-xs font-semibold text-white/30 uppercase tracking-widest">Akademik</p>

      <!-- Bimbingan (Accordion) -->
      <div>
        <button type="button"
                class="menu-toggle w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                       <?= $isBimbinganOpen ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <polyline points="17 11 19 13 23 9"></polyline>
          </svg>
          <span>Bimbingan</span>
          <svg class="w-4 h-4 ml-auto shrink-0 transition-transform duration-200 chevron <?= $isBimbinganOpen ? 'rotate-180' : '' ?>"
               viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <!-- Sub-menu Bimbingan -->
        <div class="<?= $isBimbinganOpen ? '' : 'hidden' ?> mt-0.5 pl-4">
          <div class="border-l-2 border-white/20 pl-3 space-y-0.5 py-1">
            <a href="<?= BASE_URL ?>/dosen/mahasiswa-bimbingan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenMahasiswaBimbinganPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isDosenMahasiswaBimbinganPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
              Mahasiswa Bimbingan
            </a>
            <a href="<?= BASE_URL ?>/dosen/sempro/bimbingan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= str_contains($requestPath, '/dosen/sempro/bimbingan') ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
              Bimbingan Proposal
            </a>
            <a href="<?= BASE_URL ?>/dosen/sempro/pengajuan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenPengajuanSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 14l2 2 4-4"></path></svg>
              Pengajuan Maju Sempro
            </a>
            <a href="<?= BASE_URL ?>/dosen/sempro/revisi"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenRevisiSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isDosenRevisiSemproPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h5"></path><path d="m16 16 2 2 4-4"></path></svg>
              Review Revisi Proposal
            </a>
            <a href="<?= BASE_URL ?>/dosen/sempro/hasil"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenHasilSemproPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isDosenHasilSemproPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>
              Hasil Sempro
            </a>
            <a href="<?= BASE_URL ?>/dosen/skripsi/bimbingan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= str_contains($requestPath, '/dosen/skripsi/bimbingan') ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
              Bimbingan Skripsi
            </a>
            <a href="<?= BASE_URL ?>/dosen/skripsi/pengajuan"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenPengajuanSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 14l2 2 4-4"></path></svg>
              Pengajuan Maju Skripsi
            </a>
            <a href="<?= BASE_URL ?>/dosen/skripsi/revisi"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenRevisiSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isDosenRevisiSkripsiPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h5"></path><path d="m16 16 2 2 4-4"></path></svg>
              Review Revisi Skripsi
            </a>
            <a href="<?= BASE_URL ?>/dosen/skripsi/hasil"
               class="flex items-center gap-3 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= $isDosenHasilSkripsiPage ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>"
               <?= $isDosenHasilSkripsiPage ? 'aria-current="page"' : '' ?>>
              <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>
              Hasil Skripsi
            </a>
          </div>
        </div>
      </div>

      <!-- Jadwal Menguji Sempro & Skripsi -->
      <a href="<?= BASE_URL ?>/dosen/sempro/penjadwalan"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isDosenPenjadwalanSemproPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>"
         <?= $isDosenPenjadwalanSemproPage ? 'aria-current="page"' : '' ?>>
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="3" y="4" width="18" height="17" rx="2"></rect>
          <path d="M16 2v4M8 2v4M3 10h18"></path>
          <circle cx="15.5" cy="16" r="3"></circle>
          <path d="M15.5 14.5V16l1 1"></path>
        </svg>
        <span>Jadwal Menguji Sempro</span>
      </a>

      <a href="<?= BASE_URL ?>/dosen/skripsi/penjadwalan"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isDosenPenjadwalanSkripsiPage ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>"
         <?= $isDosenPenjadwalanSkripsiPage ? 'aria-current="page"' : '' ?>>
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="3" y="4" width="18" height="17" rx="2"></rect>
          <path d="M16 2v4M8 2v4M3 10h18"></path>
          <path d="m9 15 2 2 4-4"></path>
        </svg>
        <span>Jadwal Menguji Skripsi</span>
      </a>
      <?php endif; ?>

      <!-- Profil Saya -->
      <a href="<?= BASE_URL ?>/profil"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= $isProfile ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Profil Saya</span>
      </a>

    </nav>

    <!-- Sidebar Bottom: Tombol Logout (Sticky Bottom) -->
    <div class="p-4 border-t border-white/10 shrink-0">
      <form id="formLogout" action="<?= BASE_URL ?>/logout" method="POST" class="w-full">
        <?= Auth::csrfField() ?>
        <button type="button"
                id="btnOpenLogoutModal"
                class="flex items-center justify-center gap-2.5 w-full px-4 py-2.5 rounded-xl border border-red-400 text-red-300
                       hover:bg-red-600 hover:text-white hover:border-red-600 font-semibold text-sm transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-red-400/50">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span>Keluar</span>
        </button>
      </form>
    </div>
  </aside>

  <!-- Modal Konfirmasi Logout -->
  <div id="modalLogoutConfirm" class="fixed inset-0 z-50 hidden overflow-y-auto font-sans" role="dialog" aria-modal="true" aria-labelledby="modal-logout-title">
    <div id="modalLogoutBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
      <div class="relative w-full max-w-sm transform overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 text-left shadow-xl transition-all space-y-5">
        <div class="flex items-start gap-4">
          <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
          </div>
          <div class="min-w-0 flex-1">
            <h3 id="modal-logout-title" class="text-base font-bold text-slate-800">
              Konfirmasi Keluar
            </h3>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">
              Apakah Anda yakin ingin keluar dari sesi aplikasi ini?
            </p>
          </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
          <button type="button" id="btnCancelLogout"
                  class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30">
            Batal
          </button>
          <button type="button" id="btnConfirmLogout"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">
            <span>Ya, Keluar</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Accordion Sidebar Script -->
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var toggles = document.querySelectorAll('.menu-toggle');

      toggles.forEach(function (toggle) {
        toggle.addEventListener('click', function () {
          var submenu = this.nextElementSibling;
          var chevron = this.querySelector('.chevron');
          var isOpen  = submenu && !submenu.classList.contains('hidden');

          // Auto-close semua accordion sibling
          toggles.forEach(function (other) {
            if (other === toggle) return;
            var otherSub     = other.nextElementSibling;
            var otherChevron = other.querySelector('.chevron');
            if (otherSub)     otherSub.classList.add('hidden');
            if (otherChevron) otherChevron.classList.remove('rotate-180');
          });

          // Toggle accordion yang diklik
          if (submenu) {
            submenu.classList.toggle('hidden', isOpen);
          }
          if (chevron) {
            chevron.classList.toggle('rotate-180', !isOpen);
          }
        });
      });

      // Modal Konfirmasi Logout
      var logoutModal = document.getElementById('modalLogoutConfirm');
      var logoutBackdrop = document.getElementById('modalLogoutBackdrop');
      var btnOpenLogout = document.getElementById('btnOpenLogoutModal');
      var btnCancelLogout = document.getElementById('btnCancelLogout');
      var btnConfirmLogout = document.getElementById('btnConfirmLogout');
      var formLogout = document.getElementById('formLogout');

      function closeLogoutModal() {
        if (!logoutModal) return;
        logoutModal.classList.add('hidden');
      }

      if (btnOpenLogout && logoutModal) {
        btnOpenLogout.addEventListener('click', function () {
          logoutModal.classList.remove('hidden');
          if (btnCancelLogout) btnCancelLogout.focus();
        });
      }
      if (btnCancelLogout) btnCancelLogout.addEventListener('click', closeLogoutModal);
      if (logoutBackdrop) logoutBackdrop.addEventListener('click', closeLogoutModal);
      if (btnConfirmLogout && formLogout) {
        btnConfirmLogout.addEventListener('click', function () {
          formLogout.submit();
        });
      }
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && logoutModal && !logoutModal.classList.contains('hidden')) {
          closeLogoutModal();
        }
      });
    });
  </script>

  <!-- MAIN AREA (Topbar + Konten) -->
  <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
    
    <!-- TOPBAR / NAVBAR (Bersih tanpa tombol keluar) -->
    <header class="h-20 bg-white border-b border-slate-200 px-6 lg:px-8 flex items-center justify-between shrink-0 shadow-sm z-10">
      
      <!-- Left: Title & Subtitle -->
      <?php
      global $conn;
      $activeTaText = 'Portal Tugas Akhir';
      if (isset($conn) && $conn instanceof PDO) {
          try {
              $taHdrStmt = $conn->query('SELECT tahun, semester FROM tahun_akademik WHERE is_active = TRUE AND deleted_at IS NULL ORDER BY tahun DESC LIMIT 1');
              $taHdrRow = $taHdrStmt ? $taHdrStmt->fetch(PDO::FETCH_ASSOC) : false;
              if (is_array($taHdrRow) && !empty($taHdrRow['tahun'])) {
                  $activeTaText = 'Tahun Akademik ' . (string) $taHdrRow['tahun'] . ' / ' . ucfirst((string) ($taHdrRow['semester'] ?? ''));
              }
          } catch (Throwable $e) {}
      }
      ?>
      <div class="flex items-center gap-4">
        <h1 class="text-xl font-bold text-slate-800 tracking-tight"><?= htmlspecialchars($pageTitle) ?></h1>
        <span class="text-sm text-slate-400 pl-4 border-l-2 border-slate-200 font-medium hidden sm:inline-block">
          <?= htmlspecialchars($activeTaText, ENT_QUOTES, 'UTF-8') ?>
        </span>
      </div>
      
      <!-- Right: Action & Profile (Bersih Tanpa Tombol Keluar) -->
      <div class="flex items-center gap-4 lg:gap-6">
        
        <!-- Notification Dropdown -->
        <?php
        $notifItems = is_array($notifications ?? null) ? $notifications : [];
        if (empty($notifItems) && isset($conn) && $conn instanceof PDO && !empty($currentUser['id'])) {
            try {
                $uid = (string) $currentUser['id'];
                $taNotifRows = [];
                if ($role === 'admin') {
                    $nStmt = $conn->query("
                        SELECT ta.id, ta.status, ta.sempro_approval_status, ta.sempro_registered_at,
                               ta.skripsi_approval_status, ta.skripsi_registered_at,
                               COALESCE(ta.skripsi_registered_at, ta.sempro_registered_at, ta.updated_at, ta.created_at) AS event_at,
                               m.nama_lengkap AS mhs_nama
                        FROM tugas_akhir ta
                        JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                        WHERE ta.deleted_at IS NULL
                        ORDER BY event_at DESC
                        LIMIT 6
                    ");
                    $taNotifRows = $nStmt ? ($nStmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
                } elseif ($role === 'dosen') {
                    $nStmt = $conn->prepare("
                        SELECT ta.id, ta.status, ta.sempro_approval_status, ta.sempro_registered_at,
                               ta.skripsi_approval_status, ta.skripsi_registered_at,
                               COALESCE(ta.skripsi_registered_at, ta.sempro_registered_at, ta.updated_at, ta.created_at) AS event_at,
                               m.nama_lengkap AS mhs_nama
                        FROM tugas_akhir ta
                        JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                        JOIN dosen d ON d.id = ta.dosen_pembimbing_id AND d.deleted_at IS NULL
                        WHERE ta.deleted_at IS NULL
                          AND d.user_id = ?
                        ORDER BY event_at DESC
                        LIMIT 6
                    ");
                    $nStmt->execute([$uid]);
                    $taNotifRows = $nStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } elseif ($role === 'mahasiswa') {
                    $nStmt = $conn->prepare("
                        SELECT ta.id, ta.status, ta.sempro_approval_status, ta.sempro_registered_at,
                               ta.skripsi_approval_status, ta.skripsi_registered_at,
                               COALESCE(ta.skripsi_registered_at, ta.sempro_registered_at, ta.updated_at, ta.created_at) AS event_at
                        FROM tugas_akhir ta
                        JOIN mahasiswa m ON m.id = ta.mahasiswa_id AND m.deleted_at IS NULL
                        WHERE ta.deleted_at IS NULL
                          AND m.user_id = ?
                        ORDER BY event_at DESC
                        LIMIT 6
                    ");
                    $nStmt->execute([$uid]);
                    $taNotifRows = $nStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                }

                foreach ($taNotifRows as $tRow) {
                    $taStatus = (string) ($tRow['status'] ?? '');
                    $semproApp = (string) ($tRow['sempro_approval_status'] ?? 'belum_diajukan');
                    $skripsiApp = (string) ($tRow['skripsi_approval_status'] ?? 'belum_diajukan');
                    $hasSkripsiEvent = !empty($tRow['skripsi_registered_at'])
                        || $skripsiApp !== 'belum_diajukan'
                        || in_array($taStatus, ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus', 'tidak_lulus'], true);

                    if ($hasSkripsiEvent) {
                        $tipe = 'skripsi';
                        if (!empty($tRow['skripsi_registered_at']) || in_array($taStatus, ['sidang_skripsi', 'revisi_skripsi', 'lulus'], true)) {
                            $aktivitas = match ($taStatus) {
                                'revisi_skripsi' => 'Sidang Skripsi: Lulus dengan Revisi',
                                'lulus'          => 'Tugas Akhir Selesai (Lulus)',
                                default          => 'Pendaftaran Sidang Skripsi',
                            };
                        } elseif ($skripsiApp === 'disetujui') {
                            $aktivitas = 'Pengajuan sidang disetujui pembimbing';
                        } elseif ($skripsiApp === 'ditolak') {
                            $aktivitas = 'Pengajuan sidang ditolak pembimbing';
                        } elseif ($skripsiApp === 'menunggu') {
                            $aktivitas = 'Pengajuan Mau Sidang Skripsi';
                        } else {
                            $aktivitas = 'Tahap Bimbingan Skripsi';
                        }
                    } else {
                        $tipe = 'sempro';
                        if (!empty($tRow['sempro_registered_at']) || in_array($taStatus, ['seminar_proposal', 'revisi_proposal'], true)) {
                            $aktivitas = $taStatus === 'revisi_proposal'
                                ? 'Seminar Proposal: Revisi Proposal'
                                : 'Pendaftaran Seminar Proposal';
                        } elseif ($semproApp === 'disetujui') {
                            $aktivitas = 'Pengajuan seminar disetujui pembimbing';
                        } elseif ($semproApp === 'ditolak') {
                            $aktivitas = 'Pengajuan seminar ditolak pembimbing';
                        } elseif ($semproApp === 'menunggu' || $taStatus === 'pengajuan_seminar') {
                            $aktivitas = 'Pengajuan Mau Seminar Proposal';
                        } else {
                            $aktivitas = $taStatus === 'pengajuan_judul' ? 'Pengajuan Judul Tugas Akhir' : 'Tahap Bimbingan Proposal';
                        }
                    }

                    $notifItems[] = [
                        'id'         => (string) $tRow['id'] . '_' . $tipe . '_' . $taStatus . '_' . $semproApp . '_' . $skripsiApp,
                        'aktivitas'  => $aktivitas,
                        'tipe'       => $tipe,
                        'created_at' => $tRow['event_at'] ?? null,
                        'mhs_nama'   => $tRow['mhs_nama'] ?? null,
                    ];
                }
            } catch (Throwable $e) {
                $notifItems = [];
            }
        }
        $notifCount = count($notifItems);
        $notifTargetUrl = static function (string $tipe, string $r): string {
            if ($r === 'admin') {
                return $tipe === 'skripsi' ? BASE_URL . '/admin/skripsi/pendaftaran' : BASE_URL . '/admin/sempro/pendaftaran';
            }
            if ($r === 'dosen') {
                return $tipe === 'skripsi' ? BASE_URL . '/dosen/skripsi/pengajuan' : BASE_URL . '/dosen/sempro/pengajuan';
            }
            return $tipe === 'skripsi' ? BASE_URL . '/mahasiswa/skripsi/bimbingan' : BASE_URL . '/mahasiswa/sempro/bimbingan';
        };
        ?>
        <div id="notificationWrapper" class="relative">
          <button id="btnNotificationToggle" type="button" aria-label="Notifikasi" aria-haspopup="true" aria-expanded="false"
                  class="relative w-11 h-11 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-colors">
            <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <?php if ($notifCount > 0): ?>
              <span id="notifBadgeDot" class="absolute top-2.5 right-2.5 w-2.5 h-2.5 bg-red-500 rounded-full ring-2 ring-white"></span>
            <?php endif; ?>
          </button>

          <div id="notificationPopover" class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-xl z-50 overflow-hidden font-sans" role="region" aria-label="Daftar Notifikasi">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 bg-slate-50/70">
              <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-slate-800">Notifikasi</h2>
                <?php if ($notifCount > 0): ?>
                  <span id="notifCountPill" class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary"><?= $notifCount ?></span>
                <?php endif; ?>
              </div>
              <?php if ($notifCount > 0): ?>
                <button id="btnMarkAllNotifRead" type="button" class="text-xs font-semibold text-primary hover:text-primaryhover focus:outline-none focus:underline">
                  Tandai dibaca
                </button>
              <?php endif; ?>
            </div>

            <?php if (empty($notifItems)): ?>
              <div class="px-4 py-8 text-center">
                <svg class="mx-auto h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                <p class="mt-2 text-xs font-medium text-slate-500">Belum ada notifikasi terbaru.</p>
              </div>
            <?php else: ?>
              <ul class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                <?php foreach ($notifItems as $nItem): ?>
                  <?php
                  $nTime = !empty($nItem['created_at']) ? date('d M Y, H:i', strtotime((string) $nItem['created_at'])) . ' WIB' : '-';
                  $nUrl = $notifTargetUrl((string) ($nItem['tipe'] ?? ''), $role);
                  ?>
                  <li>
                    <a href="<?= htmlspecialchars($nUrl, ENT_QUOTES, 'UTF-8') ?>"
                       data-notif-id="<?= htmlspecialchars((string) ($nItem['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                       class="flex items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-slate-50 focus:bg-slate-50 focus:outline-none">
                      <span class="notif-item-dot mt-1.5 h-2 w-2 shrink-0 rounded-full bg-primary"></span>
                      <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-slate-800 leading-snug">
                          <?= htmlspecialchars((string) ($nItem['aktivitas'] ?? 'Aktivitas baru'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <?php if (!empty($nItem['mhs_nama'])): ?>
                          <p class="mt-0.5 text-xs text-slate-500 truncate"><?= htmlspecialchars((string) $nItem['mhs_nama'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <p class="mt-1 text-xs text-slate-400"><?= htmlspecialchars($nTime, ENT_QUOTES, 'UTF-8') ?></p>
                      </div>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
          var wrapper = document.getElementById('notificationWrapper');
          var toggleBtn = document.getElementById('btnNotificationToggle');
          var popover = document.getElementById('notificationPopover');
          var dot = document.getElementById('notifBadgeDot');
          var countPill = document.getElementById('notifCountPill');
          var markReadBtn = document.getElementById('btnMarkAllNotifRead');
          var storageKey = 'spirit_notif_read_ids_<?= htmlspecialchars((string) ($currentUser['id'] ?? 'guest'), ENT_QUOTES, 'UTF-8') ?>';

          if (!wrapper || !toggleBtn || !popover) return;

          function getReadIds() {
            try {
              var parsed = JSON.parse(localStorage.getItem(storageKey) || '[]');
              return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
              return [];
            }
          }

          function saveReadIds(ids) {
            localStorage.setItem(storageKey, JSON.stringify(ids));
          }

          function syncNotificationState() {
            var readIds = getReadIds();
            var links = Array.from(popover.querySelectorAll('a[data-notif-id]'));
            var unreadCount = 0;

            links.forEach(function (link) {
              var id = link.dataset.notifId || '';
              var isRead = id !== '' && readIds.indexOf(id) !== -1;
              var itemDot = link.querySelector('.notif-item-dot');
              if (itemDot) itemDot.classList.toggle('opacity-25', isRead);
              if (!isRead) unreadCount++;
            });

            if (dot) dot.classList.toggle('hidden', unreadCount === 0);
            if (countPill) {
              countPill.textContent = String(unreadCount);
              countPill.classList.toggle('hidden', unreadCount === 0);
            }
          }

          syncNotificationState();

          toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = !popover.classList.contains('hidden');
            popover.classList.toggle('hidden', isOpen);
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
          });

          if (markReadBtn) {
            markReadBtn.addEventListener('click', function () {
              var readIds = getReadIds();
              popover.querySelectorAll('a[data-notif-id]').forEach(function (link) {
                var id = link.dataset.notifId || '';
                if (id !== '' && readIds.indexOf(id) === -1) readIds.push(id);
              });
              saveReadIds(readIds);
              syncNotificationState();
            });
          }

          popover.querySelectorAll('a[data-notif-id]').forEach(function (link) {
            link.addEventListener('click', function () {
              var id = link.dataset.notifId || '';
              if (id !== '') {
                var readIds = getReadIds();
                if (readIds.indexOf(id) === -1) {
                  readIds.push(id);
                  saveReadIds(readIds);
                }
              }
              syncNotificationState();
            });
          });

          document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
              popover.classList.add('hidden');
              toggleBtn.setAttribute('aria-expanded', 'false');
            }
          });

          document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !popover.classList.contains('hidden')) {
              popover.classList.add('hidden');
              toggleBtn.setAttribute('aria-expanded', 'false');
              toggleBtn.focus();
            }
          });
        });
        </script>
        
        <!-- Profile Info & Avatar -->
        <div class="flex items-center gap-3.5 text-right pl-3 border-l border-slate-200">
          <div class="hidden sm:block">
            <div class="text-sm font-bold text-slate-800 leading-tight"><?= htmlspecialchars($userName) ?></div>
            <div class="text-xs text-slate-400 font-medium mt-0.5"><?= htmlspecialchars($roleLabel) ?></div>
          </div>
          <div class="w-11 h-11 rounded-full bg-purple-50 text-primary font-bold flex items-center justify-center text-sm border border-purple-200 shrink-0 shadow-sm overflow-hidden">
            <?php if (!empty($userPhotoUrl)): ?>
              <img src="<?= htmlspecialchars($userPhotoUrl) ?>" alt="Avatar" class="w-full h-full object-cover">
            <?php else: ?>
              <?= htmlspecialchars($userInitials) ?>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </header>

    <!-- DYNAMIC VIEW CONTENT WRAPPER (Scrollable Body) -->
    <main class="flex-1 overflow-y-auto p-6 lg:p-8 bg-slate-50">


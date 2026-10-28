<?php
global $page;
$currentUser = Auth::user();
$adminName   = $currentUser['nama_lengkap'] ?? 'Admin TIK';
?>
<!doctype html>
<html lang="id" class="h-full">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $title ?? 'SPIRIT Academic - Dashboard Admin' ?></title>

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
</head>
<body class="h-full m-0 font-sans bg-slate-50 text-slate-800 flex overflow-hidden antialiased">

<div class="flex w-full h-screen overflow-hidden">

  <!-- SIDEBAR (Role: Administrator) -->
  <aside id="sidebar" class="w-64 flex-shrink-0 bg-primaryhover text-white flex flex-col h-screen rounded-r-2xl shadow-lg z-20 transition-all duration-300 hidden md:flex">
    
    <!-- Profile Card Section -->
    <div class="p-6 border-b border-white/10 shrink-0">
      <div class="flex items-center gap-3">
        <!-- Avatar (Kotak Rounded) -->
        <div class="w-11 h-11 rounded-xl bg-secondary flex items-center justify-center font-extrabold text-primary text-base shadow-sm shrink-0">
          AT
        </div>
        <div class="min-w-0">
          <h2 class="text-sm font-bold text-white leading-tight truncate"><?= htmlspecialchars($adminName) ?></h2>
          <p class="text-xs text-white/60 font-medium truncate mt-0.5"><?= htmlspecialchars($currentUser['email'] ?? 'admin@spirit.ac.id') ?></p>
        </div>
      </div>
      
      <!-- Role Badge (Background Transparan/Putih Tipis) -->
      <div class="mt-4">
        <span class="inline-flex items-center bg-white/15 text-white text-xs font-semibold px-2.5 py-1 rounded-md tracking-wide">
          Administrator
        </span>
      </div>
    </div>

    <!-- Navigation Menu Section -->
    <nav class="p-3 space-y-1.5 flex-1 mt-2 overflow-y-auto">
      <!-- 1. Dashboard (Active Menu) -->
      <?php $isDashboard = empty($page) || $page === 'dashboard'; ?>
      <a href="<?= BASE_URL ?>/dashboard" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $isDashboard ? 'bg-white/15 text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10 font-medium' ?> text-sm transition-colors duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
          <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
          <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
          <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
        </svg>
        <span>Dashboard</span>
      </a>

      <!-- 2. Data Mahasiswa -->
      <a href="<?= BASE_URL ?>/admin/mahasiswa" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'mahasiswa' ? 'bg-white/15 text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10 font-medium' ?> text-sm transition-colors duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Data Mahasiswa</span>
      </a>

      <!-- 3. Data Dosen -->
      <a href="<?= BASE_URL ?>/admin/dosen" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'dosen' ? 'bg-white/15 text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10 font-medium' ?> text-sm transition-colors duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
          <circle cx="8.5" cy="7" r="4"></circle>
          <polyline points="17 11 19 13 23 9"></polyline>
        </svg>
        <span>Data Dosen</span>
      </a>

      <!-- 4. Verifikasi Berkas -->
      <a href="<?= BASE_URL ?>/verifikasi" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'verifikasi' ? 'bg-white/15 text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10 font-medium' ?> text-sm transition-colors duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <path d="m9 15 2 2 4-4"></path>
        </svg>
        <span>Verifikasi Berkas</span>
      </a>

      <!-- 5. Penjadwalan -->
      <a href="<?= BASE_URL ?>/penjadwalan" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'penjadwalan' ? 'bg-white/15 text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10 font-medium' ?> text-sm transition-colors duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <span>Penjadwalan</span>
      </a>

      <!-- 6. Audit Trail -->
      <a href="<?= BASE_URL ?>/audit" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'audit' ? 'bg-white/15 text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10 font-medium' ?> text-sm transition-colors duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        <span>Audit Trail</span>
      </a>

      <!-- 7. Profil Saya (Menu Baru) -->
      <a href="<?= BASE_URL ?>/profil" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'profil' ? 'bg-white/15 text-white font-semibold' : 'text-white/75 hover:text-white hover:bg-white/10 font-medium' ?> text-sm transition-colors duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Profil Saya</span>
      </a>
    </nav>

    <!-- Sidebar Bottom: Tombol Logout (Sticky Bottom) -->
    <div class="p-4 border-t border-white/10 mt-auto shrink-0">
      <a href="<?= BASE_URL ?>/logout" class="flex items-center justify-center gap-2.5 w-full px-4 py-2.5 rounded-xl border border-red-400 text-red-300 hover:bg-red-600 hover:text-white hover:border-red-600 font-semibold text-sm transition-all duration-200">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
          <polyline points="16 17 21 12 16 7"></polyline>
          <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
        <span>Keluar</span>
      </a>
    </div>
  </aside>

  <!-- MAIN AREA (Topbar + Konten) -->
  <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
    
    <!-- TOPBAR / NAVBAR (Bersih tanpa tombol keluar) -->
    <header class="h-20 bg-white border-b border-slate-200 px-6 lg:px-8 flex items-center justify-between shrink-0 shadow-sm z-10">
      
      <!-- Left: Title & Subtitle -->
      <div class="flex items-center gap-4">
        <h1 class="text-xl lg:text-2xl font-bold text-slate-800 tracking-tight">Dashboard Admin</h1>
        <span class="text-sm text-slate-400 pl-4 border-l-2 border-slate-200 font-medium hidden sm:inline-block">
          Tahun Akademik 2025/2026
        </span>
      </div>
      
      <!-- Right: Action & Profile (Bersih Tanpa Tombol Keluar) -->
      <div class="flex items-center gap-4 lg:gap-6">
        
        <!-- Notification Button -->
        <button type="button" aria-label="Notifikasi" class="relative w-11 h-11 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
          <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
          </svg>
          <!-- Red Notification Dot -->
          <span class="absolute top-2.5 right-2.5 w-2.5 h-2.5 bg-red-500 rounded-full ring-2 ring-white"></span>
        </button>
        
        <!-- Profile Info & Avatar -->
        <div class="flex items-center gap-3.5 text-right pl-3 border-l border-slate-200">
          <div class="hidden sm:block">
            <div class="text-sm font-bold text-slate-800 leading-tight"><?= htmlspecialchars($adminName) ?></div>
            <div class="text-xs text-slate-400 font-medium mt-0.5">Administrator</div>
          </div>
          <div class="w-11 h-11 rounded-full bg-purple-50 text-primary font-bold flex items-center justify-center text-sm border border-purple-200 shrink-0 shadow-sm">
            AT
          </div>
        </div>

      </div>
    </header>

    <!-- DYNAMIC VIEW CONTENT WRAPPER (Scrollable Body) -->
    <main class="flex-1 overflow-y-auto p-6 lg:p-8 bg-slate-50">
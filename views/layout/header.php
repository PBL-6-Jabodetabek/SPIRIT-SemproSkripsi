<?php
global $page;
$currentUser = Auth::user();
// Fallback name if not set
$adminName = $currentUser['nama_lengkap'] ?? 'Admin TIK';
?>
<!doctype html>
<html lang="id" class="h-full">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= $title ?? 'SPIRIT Academic - Dashboard Admin' ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Tailwind CSS CDN (Pastikan config ini sinkron dengan tailwind.config.js lu) -->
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
            bg: '#F8FAFC',
            surface: '#FFFFFF',
            textmain: '#1F2937',
            textmuted: '#9CA3AF',
          }
        }
      }
    }
  </script>
</head>
<body class="h-full m-0 font-sans bg-bg text-textmain flex overflow-hidden antialiased">

<div class="flex w-full h-screen overflow-hidden">

  <!-- SIDEBAR -->
  <aside id="sidebar" class="w-64 flex-shrink-0 bg-primaryhover text-white flex flex-col h-screen overflow-y-auto rounded-r-2xl shadow-lg z-20 transition-all duration-300 hidden md:flex">
    
    <!-- Profile Section (Lebih Bersih) -->
    <div class="p-6 border-b border-white/10">
      <div class="flex items-center gap-3">
        <!-- Avatar -->
        <div class="w-10 h-10 rounded-lg bg-secondary flex items-center justify-center font-extrabold text-primary text-sm shadow-sm shrink-0">
          AT
        </div>
        <div class="min-w-0">
          <h2 class="text-sm font-bold text-white truncate"><?= htmlspecialchars($adminName) ?></h2>
          <p class="text-[11px] text-white/60 font-medium truncate mt-0.5"><?= htmlspecialchars($currentUser['email'] ?? 'admin@tik.ac.id') ?></p>
        </div>
      </div>
      <!-- Badge Role (Full Width) -->
      <div class="mt-4">
        <span class="inline-block w-full text-center bg-secondary text-white text-[10px] font-bold px-2.5 py-1.5 rounded-md uppercase tracking-wider">
          Administrator Sistem
        </span>
      </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="p-3 space-y-1 flex-1 mt-2">
      <!-- Dashboard -->
      <?php $isDashboard = empty($page) || $page === 'dashboard'; ?>
      <a href="<?= BASE_URL ?>/dashboard" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $isDashboard ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5 font-medium' ?> text-sm transition-all duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
        <span>Dashboard</span>
      </a>

      <!-- Data Mahasiswa -->
      <a href="<?= BASE_URL ?>/mahasiswa" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'mahasiswa' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5 font-medium' ?> text-sm transition-all duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>Data Mahasiswa</span>
      </a>

      <!-- Data Dosen -->
      <a href="<?= BASE_URL ?>/dosen" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'dosen' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5 font-medium' ?> text-sm transition-all duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
        <span>Data Dosen</span>
      </a>

      <!-- Verifikasi Berkas -->
      <a href="<?= BASE_URL ?>/verifikasi" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'verifikasi' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5 font-medium' ?> text-sm transition-all duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
        <span>Verifikasi Berkas</span>
      </a>

      <!-- Penjadwalan -->
      <a href="<?= BASE_URL ?>/penjadwalan" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'penjadwalan' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5 font-medium' ?> text-sm transition-all duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <span>Penjadwalan</span>
      </a>

      <!-- Audit Trail -->
      <a href="<?= BASE_URL ?>/audit" class="flex items-center gap-3 px-4 py-2.5 rounded-lg <?= $page === 'audit' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5 font-medium' ?> text-sm transition-all duration-150">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span>Audit Trail</span>
      </a>
    </nav>
    
    <!-- Bottom Sidebar (Opsional, untuk versi aplikasi) -->
    <div class="p-4 border-t border-white/10 text-center">
      <p class="text-[10px] text-white/40">SPIRIT Academic v1.0</p>
    </div>
  </aside>

  <!-- MAIN AREA -->
  <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
    
    <!-- TOPBAR -->
    <header class="h-[72px] bg-surface border-b border-gray-200 px-4 md:px-8 flex items-center justify-between shrink-0 shadow-sm z-10">
      
      <!-- Left: Hamburger & Title -->
      <div class="flex items-center gap-4">
        <!-- Tombol Hamburger (Untuk Mobile) -->
        <button class="md:hidden text-textmuted hover:text-textmain">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        
        <h1 class="text-lg md:text-xl font-bold text-textmain tracking-tight hidden sm:block">Dashboard Admin</h1>
        <span class="text-sm text-textmuted pl-3 border-l border-gray-200 font-medium hidden lg:inline-block">
          Tahun Akademik 2025/2026
        </span>
      </div>
      
      <!-- Right: Action & Profile -->
      <div class="flex items-center gap-3 md:gap-5">
        <!-- Notification Button -->
        <button type="button" class="relative w-10 h-10 rounded-full flex items-center justify-center text-textmuted hover:text-textmain hover:bg-bg transition-colors">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span class="absolute top-2 right-2.5 w-2 h-2 bg-red-600 rounded-full ring-2 ring-white"></span>
        </button>
        
        <!-- Profile Info -->
        <div class="hidden sm:flex items-center gap-3 text-right">
          <div>
            <div class="text-sm font-bold text-textmain leading-tight"><?= htmlspecialchars($adminName) ?></div>
            <div class="text-[11px] text-textmuted font-medium">Admin</div>
          </div>
          <div class="w-9 h-9 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-xs border border-primary/20 shrink-0">
            AT
          </div>
        </div>

        <!-- Logout Button -->
        <a href="<?= BASE_URL ?>/logout" class="flex items-center gap-2 text-red-600 bg-red-50 hover:bg-red-100 border border-red-200/60 px-3 md:px-4 py-2 rounded-lg text-xs font-semibold transition-all ml-2">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span class="hidden md:inline">Keluar</span>
        </a>
      </div>
    </header>

    <!-- DYNAMIC VIEW CONTENT WRAPPER -->
    <main class="flex-1 overflow-y-auto p-4 md:p-8 bg-bg">
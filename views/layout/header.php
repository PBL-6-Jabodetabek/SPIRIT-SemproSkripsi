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
    <?php
      $mahasiswaGroup  = ['mahasiswa', 'bimbingan-sempro', 'revisi-sempro', 'hasil-sempro'];
      $dosenGroup      = ['dosen', 'bimbingan-skripsi', 'revisi-skripsi', 'hasil-skripsi'];
      $isMahasiswaOpen = in_array($page ?? '', $mahasiswaGroup);
      $isDosenOpen     = in_array($page ?? '', $dosenGroup);
      $isDashboard     = empty($page) || $page === 'dashboard';
    ?>
    <nav class="p-3 flex-1 mt-2 overflow-y-auto space-y-0.5">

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

      <!-- 2. Tahun Akademik -->
      <a href="<?= BASE_URL ?>/tahun-akademik"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= ($page ?? '') === 'tahun-akademik' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
          <line x1="8" y1="14" x2="8" y2="14"></line>
          <line x1="12" y1="14" x2="12" y2="14"></line>
          <line x1="16" y1="14" x2="16" y2="14"></line>
        </svg>
        <span>Tahun Akademik</span>
      </a>

      <!-- ─── SECTION LABEL ─── -->
      <p class="px-4 pt-3 pb-1 text-xs font-semibold text-white/30 uppercase tracking-widest">Manajemen</p>

      <!-- 3. Mahasiswa (Accordion) -->
      <div>
        <button type="button"
                class="menu-toggle w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                       <?= $isMahasiswaOpen ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
          </svg>
          <span>Mahasiswa</span>
          <svg class="w-4 h-4 ml-auto shrink-0 transition-transform duration-200 chevron <?= $isMahasiswaOpen ? 'rotate-180' : '' ?>"
               viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <!-- Sub-menu Mahasiswa -->
        <div class="<?= $isMahasiswaOpen ? '' : 'hidden' ?> mt-0.5 pl-4">
          <div class="border-l-2 border-white/20 pl-3 space-y-0.5 py-1">
            <a href="<?= BASE_URL ?>/admin/mahasiswa"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'mahasiswa' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Akun Mahasiswa
            </a>
            <a href="<?= BASE_URL ?>/bimbingan-sempro"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'bimbingan-sempro' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Bimbingan Sempro
            </a>
            <a href="<?= BASE_URL ?>/revisi-sempro"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'revisi-sempro' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Revisi Sempro
            </a>
            <a href="<?= BASE_URL ?>/hasil-sempro"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'hasil-sempro' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Hasil Sempro
            </a>
          </div>
        </div>
      </div>

      <!-- 4. Dosen (Accordion) -->
      <div>
        <button type="button"
                class="menu-toggle w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                       <?= $isDosenOpen ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
          <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <polyline points="17 11 19 13 23 9"></polyline>
          </svg>
          <span>Dosen</span>
          <svg class="w-4 h-4 ml-auto shrink-0 transition-transform duration-200 chevron <?= $isDosenOpen ? 'rotate-180' : '' ?>"
               viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 12 15 18 9"></polyline>
          </svg>
        </button>
        <!-- Sub-menu Dosen -->
        <div class="<?= $isDosenOpen ? '' : 'hidden' ?> mt-0.5 pl-4">
          <div class="border-l-2 border-white/20 pl-3 space-y-0.5 py-1">
            <a href="<?= BASE_URL ?>/admin/dosen"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'dosen' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Akun Dosen
            </a>
            <a href="<?= BASE_URL ?>/bimbingan-skripsi"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'bimbingan-skripsi' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Bimbingan Skripsi
            </a>
            <a href="<?= BASE_URL ?>/revisi-skripsi"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'revisi-skripsi' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Revisi Skripsi
            </a>
            <a href="<?= BASE_URL ?>/hasil-skripsi"
               class="flex items-center gap-2 py-2 pl-2 pr-2 rounded-md text-sm transition-colors duration-150
                      <?= ($page ?? '') === 'hasil-skripsi' ? 'text-white font-semibold bg-white/10' : 'text-white/60 hover:text-white hover:bg-white/5' ?>">
              Hasil Skripsi
            </a>
          </div>
        </div>
      </div>

      <!-- 5. Program Studi -->
      <a href="<?= BASE_URL ?>/admin/prodi"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= ($page ?? '') === 'prodi' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
          <polyline points="9 22 9 12 15 12 15 22"></polyline>
        </svg>
        <span>Program Studi</span>
      </a>

      <!-- ─── SECTION LABEL ─── -->
      <p class="px-4 pt-3 pb-1 text-xs font-semibold text-white/30 uppercase tracking-widest">Sistem</p>

      <!-- 5. Verifikasi Berkas -->
      <a href="<?= BASE_URL ?>/verifikasi"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= ($page ?? '') === 'verifikasi' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <path d="m9 15 2 2 4-4"></path>
        </svg>
        <span>Verifikasi Berkas</span>
      </a>

      <!-- 6. Penjadwalan -->
      <a href="<?= BASE_URL ?>/penjadwalan"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= ($page ?? '') === 'penjadwalan' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <span>Penjadwalan</span>
      </a>

      <!-- 7. Audit Trail -->
      <a href="<?= BASE_URL ?>/audit"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= ($page ?? '') === 'audit' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        <span>Audit Trail</span>
      </a>

      <!-- 8. Profil -->
      <a href="<?= BASE_URL ?>/profile"
         class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150
                <?= ($page ?? '') === 'profile' ? 'bg-white/15 text-white font-semibold' : 'text-white/70 hover:text-white hover:bg-white/5' ?>">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Profil</span>
      </a>

    </nav>

    <!-- Sidebar Bottom: Tombol Logout (Sticky Bottom) -->
    <div class="p-4 border-t border-white/10 shrink-0">
      <a href="<?= BASE_URL ?>/logout"
         class="flex items-center justify-center gap-2.5 w-full px-4 py-2.5 rounded-xl border border-red-400 text-red-300
                hover:bg-red-600 hover:text-white hover:border-red-600 font-semibold text-sm transition-all duration-200">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
          <polyline points="16 17 21 12 16 7"></polyline>
          <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
        <span>Keluar</span>
      </a>
    </div>
  </aside>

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
    });
  </script>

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
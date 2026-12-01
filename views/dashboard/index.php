<?php require_once __DIR__ . '/../layout/header.php'; ?>

<!-- Dashboard Content Container -->
<div class="space-y-6 max-w-7xl mx-auto">
  
  <!-- Header halaman: judul dan aksi utama -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="text-xl font-bold text-slate-800 tracking-tight">Dashboard Overview</h1>
      <p class="mt-1 text-sm text-slate-500">Selamat datang kembali, <?= htmlspecialchars($user['email'] ?? 'Admin TIK') ?></p>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <a href="<?= BASE_URL ?>/admin/verifikasi" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <path d="m9 15 2 2 4-4"></path>
          </svg>
          <span>Verifikasi Berkas</span>
        </a>

        <a href="<?= BASE_URL ?>/admin/sempro/penjadwalan" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <span>Atur Jadwal</span>
        </a>
    </div>
  </div>

  <!-- Stat Cards (4 Kotak) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    
    <!-- Card 1: Total Mahasiswa -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between gap-3 hover:shadow-md transition-shadow">
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Mahasiswa</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2">128</h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-purple-50 text-primary flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </div>
    </div>

    <!-- Card 2: Dosen Penguji -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between gap-3 hover:shadow-md transition-shadow">
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dosen Penguji</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2">34</h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
          <circle cx="8.5" cy="7" r="4"></circle>
          <polyline points="17 11 19 13 23 9"></polyline>
        </svg>
      </div>
    </div>

    <!-- Card 3: Menunggu Verifikasi -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between gap-3 hover:shadow-md transition-shadow">
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menunggu Verifikasi</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2">14</h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"></path>
        </svg>
      </div>
    </div>

    <!-- Card 4: Jadwal Sidang -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between hover:shadow-md transition-shadow">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jadwal Sidang</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2">8</h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-purple-50 text-primary flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
      </div>
    </div>

  </div>

  <!-- Content Split Grid (Tabel Data + Jadwal Card) -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <!-- Tabel Data (Kiri Bawah, 2 Kolom) -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
      
      <!-- Table Card Header -->
      <div class="p-6 border-b border-slate-200 flex items-center justify-between">
        <div>
          <h3 class="font-bold text-base text-slate-800">Berkas Pendaftaran Terbaru</h3>
          <p class="text-xs text-slate-400 mt-0.5">Daftar mahasiswa yang mengajukan berkas sempro &amp; skripsi.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/verifikasi" class="text-xs font-semibold text-primary hover:text-primaryhover transition-colors">
          Lihat Semua →
        </a>
      </div>

      <!-- Table Container -->
      <div class="overflow-x-auto flex-1">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-200">
            <tr>
              <th class="py-3 px-6">Mahasiswa</th>
              <th class="py-3 px-4">Jenis &amp; Judul</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-6 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <!-- Row 1 -->
            <tr class="hover:bg-slate-50/70 transition-colors">
              <td class="py-4 px-6">
                <div class="font-semibold text-slate-800 text-sm">Muhammad Rizky</div>
                <div class="text-xs text-slate-400 mt-0.5">NIM: 2207411032</div>
              </td>
              <td class="py-4 px-4 max-w-xs">
                <span class="inline-block px-2 py-0.5 rounded text-xs font-bold bg-purple-100 text-primary mb-1">
                  Sempro
                </span>
                <p class="text-xs text-slate-600 truncate font-medium">Rancang Bangun Sistem Smart Attendance Berbasis IoT dan Face Recognition</p>
              </td>
              <td class="py-4 px-4 whitespace-nowrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                  Menunggu
                </span>
              </td>
              <td class="py-4 px-6 text-right whitespace-nowrap">
                <button type="button" class="text-xs font-semibold text-white bg-primary hover:bg-primaryhover px-3.5 py-1.5 rounded-lg shadow-sm transition-colors">
                  Validasi
                </button>
              </td>
            </tr>

            <!-- Row 2 -->
            <tr class="hover:bg-slate-50/70 transition-colors">
              <td class="py-4 px-6">
                <div class="font-semibold text-slate-800 text-sm">Siti Aisyah Rahma</div>
                <div class="text-xs text-slate-400 mt-0.5">NIM: 2207411015</div>
              </td>
              <td class="py-4 px-4 max-w-xs">
                <span class="inline-block px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 mb-1">
                  Skripsi
                </span>
                <p class="text-xs text-slate-600 truncate font-medium">Penerapan Algoritma Naive Bayes Pada Analisis Sentimen Ulasan Kampus</p>
              </td>
              <td class="py-4 px-4 whitespace-nowrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                  Menunggu
                </span>
              </td>
              <td class="py-4 px-6 text-right whitespace-nowrap">
                <button type="button" class="text-xs font-semibold text-white bg-primary hover:bg-primaryhover px-3.5 py-1.5 rounded-lg shadow-sm transition-colors">
                  Validasi
                </button>
              </td>
            </tr>

            <!-- Row 3 -->
            <tr class="hover:bg-slate-50/70 transition-colors">
              <td class="py-4 px-6">
                <div class="font-semibold text-slate-800 text-sm">Fajar Ramadhan</div>
                <div class="text-xs text-slate-400 mt-0.5">NIM: 2207411088</div>
              </td>
              <td class="py-4 px-4 max-w-xs">
                <span class="inline-block px-2 py-0.5 rounded text-xs font-bold bg-purple-100 text-primary mb-1">
                  Sempro
                </span>
                <p class="text-xs text-slate-600 truncate font-medium">Implementasi Microservices Architecture pada Web E-Commerce</p>
              </td>
              <td class="py-4 px-4 whitespace-nowrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                  Disetujui
                </span>
              </td>
              <td class="py-4 px-6 text-right whitespace-nowrap">
                <button type="button" class="text-xs font-semibold text-slate-500 hover:text-slate-800 px-3.5 py-1.5 rounded-lg border border-slate-200 transition-colors">
                  Detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Jadwal Card (Kanan Bawah, 1 Kolom) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
          <h3 class="font-bold text-base text-slate-800">Jadwal Sidang Terdekat</h3>
          <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-purple-50 text-primary">Hari Ini</span>
        </div>

        <div class="mt-5 space-y-4">
          <!-- Item 1 -->
          <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50 flex flex-col gap-1.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-primary">09.00 - 10.30 WIB</span>
              <span class="text-xs font-medium text-slate-400">R. Sidang TIK 1</span>
            </div>
            <div class="text-sm font-semibold text-slate-800">Dinda Ayu Lestari</div>
            <div class="text-xs text-slate-400">Penguji: Bambang Warsuta, M.T.I.</div>
          </div>

          <!-- Item 2 -->
          <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50 flex flex-col gap-1.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-primary">13.00 - 14.30 WIB</span>
              <span class="text-xs font-medium text-slate-400">R. Sidang TIK 2</span>
            </div>
            <div class="text-sm font-semibold text-slate-800">Bima Arya Nugraha</div>
            <div class="text-xs text-slate-400">Penguji: Dr. Eng. Hendra, S.Kom.</div>
          </div>
        </div>
      </div>

      <div class="pt-6 mt-4 border-t border-slate-100">
        <a href="<?= BASE_URL ?>/admin/sempro/penjadwalan" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-xs font-bold text-primary bg-purple-50 hover:bg-purple-100 transition-colors">
          <span>Lihat Kalender Lengkap</span>
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M5 12h14M12 5l7 7-7 7"></path>
          </svg>
        </a>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

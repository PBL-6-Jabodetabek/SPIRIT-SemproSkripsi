<!-- Dashboard Content Container -->
<div class="space-y-8 max-w-7xl mx-auto">
  
  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard</h1>
      <p class="text-sm text-slate-500 mt-1">
        Selamat datang kembali, <?= htmlspecialchars($user['nama_lengkap'] ?? $user['email'] ?? 'Admin') ?>.
      </p>
    </div>

    <!-- Action Buttons -->
    <div class="flex items-center gap-3 shrink-0">
      <a href="<?= BASE_URL ?>/penjadwalan" class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition-colors">
        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <span>Atur Jadwal</span>
      </a>

      <a href="<?= BASE_URL ?>/admin/verifikasi" class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-white bg-primary rounded-lg hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary-light transition-colors shadow-sm">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <path d="m9 15 2 2 4-4"></path>
        </svg>
        <span>Verifikasi Berkas</span>
      </a>
    </div>
  </div>

  <!-- Statistik Cards (3 Kartu Minimalis) -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
    
    <!-- Card 1: Total Mahasiswa -->
    <div class="bg-white rounded-xl p-6 border border-slate-200">
      <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Mahasiswa</span>
      <div class="mt-3">
        <span class="text-3xl font-extrabold text-slate-900 tracking-tight">128</span>
      </div>
    </div>

    <!-- Card 2: Menunggu Verifikasi -->
    <div class="bg-white rounded-xl p-6 border border-slate-200">
      <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Verifikasi</span>
      <div class="mt-3">
        <span class="text-3xl font-extrabold text-slate-900 tracking-tight">14</span>
      </div>
    </div>

    <!-- Card 3: Jadwal Minggu Ini -->
    <div class="bg-white rounded-xl p-6 border border-slate-200">
      <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jadwal Minggu Ini</span>
      <div class="mt-3">
        <span class="text-3xl font-extrabold text-slate-900 tracking-tight">8</span>
      </div>
    </div>

  </div>

  <!-- Grid Layout Bawah (2 Kolom: Kiri 2/3, Kanan 1/3) -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <!-- Kolom Kiri: Tabel Berkas Terbaru (2/3) -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden flex flex-col">
      <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
          <h2 class="text-base font-semibold text-slate-900">Berkas Terbaru</h2>
          <p class="text-xs text-slate-500 mt-0.5">Pengajuan pendaftaran sempro dan skripsi mahasiswa terkini.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/verifikasi" class="text-xs font-medium text-primary hover:text-primaryhover focus:outline-none focus:underline transition-colors">
          Lihat Semua →
        </a>
      </div>

      <div class="overflow-x-auto flex-1">
        <table class="w-full text-left text-sm border-collapse">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase tracking-wider border-b border-slate-200">
            <tr>
              <th scope="col" class="py-3 px-6">Mahasiswa</th>
              <th scope="col" class="py-3 px-4">Tipe &amp; Judul</th>
              <th scope="col" class="py-3 px-4">Status</th>
              <th scope="col" class="py-3 px-6 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <!-- Baris 1 -->
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="py-4 px-6 whitespace-nowrap">
                <div class="font-medium text-slate-900">Muhammad Rizky</div>
                <div class="text-xs text-slate-500">2207411032</div>
              </td>
              <td class="py-4 px-4 max-w-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 mb-1">
                  Sempro
                </span>
                <p class="text-xs text-slate-600 truncate font-normal">Rancang Bangun Sistem Smart Attendance Berbasis IoT dan Face Recognition</p>
              </td>
              <td class="py-4 px-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                  Menunggu
                </span>
              </td>
              <td class="py-4 px-6 text-right whitespace-nowrap">
                <a href="<?= BASE_URL ?>/admin/verifikasi" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-white bg-primary hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary-light rounded-md transition-colors">
                  Validasi
                </a>
              </td>
            </tr>

            <!-- Baris 2 -->
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="py-4 px-6 whitespace-nowrap">
                <div class="font-medium text-slate-900">Siti Aisyah Rahma</div>
                <div class="text-xs text-slate-500">2207411015</div>
              </td>
              <td class="py-4 px-4 max-w-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 mb-1">
                  Skripsi
                </span>
                <p class="text-xs text-slate-600 truncate font-normal">Penerapan Algoritma Naive Bayes Pada Analisis Sentimen Ulasan Kampus</p>
              </td>
              <td class="py-4 px-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                  Menunggu
                </span>
              </td>
              <td class="py-4 px-6 text-right whitespace-nowrap">
                <a href="<?= BASE_URL ?>/admin/verifikasi" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-white bg-primary hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary-light rounded-md transition-colors">
                  Validasi
                </a>
              </td>
            </tr>

            <!-- Baris 3 -->
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="py-4 px-6 whitespace-nowrap">
                <div class="font-medium text-slate-900">Fajar Ramadhan</div>
                <div class="text-xs text-slate-500">2207411088</div>
              </td>
              <td class="py-4 px-4 max-w-xs">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 mb-1">
                  Sempro
                </span>
                <p class="text-xs text-slate-600 truncate font-normal">Implementasi Microservices Architecture pada Web E-Commerce</p>
              </td>
              <td class="py-4 px-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                  Disetujui
                </span>
              </td>
              <td class="py-4 px-6 text-right whitespace-nowrap">
                <a href="<?= BASE_URL ?>/admin/verifikasi" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 rounded-md transition-colors">
                  Detail
                </a>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Kolom Kanan: List Jadwal Terdekat (1/3) -->
    <div class="bg-white rounded-xl border border-slate-200 flex flex-col justify-between">
      <div class="p-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-200">
          <h2 class="text-base font-semibold text-slate-900">Jadwal Terdekat</h2>
          <span class="text-xs font-medium text-slate-500">Minggu Ini</span>
        </div>

        <div class="mt-4 divide-y divide-slate-100">
          <!-- Item 1 -->
          <div class="py-3.5 first:pt-0 last:pb-0">
            <div class="flex items-center justify-between text-xs">
              <span class="font-semibold text-primary">09.00 - 10.30 WIB</span>
              <span class="text-slate-500">R. Sidang 1</span>
            </div>
            <div class="text-sm font-medium text-slate-900 mt-1">Dinda Ayu Lestari</div>
            <div class="text-xs text-slate-500 mt-0.5">Penguji: Bambang Warsuta, M.T.I.</div>
          </div>

          <!-- Item 2 -->
          <div class="py-3.5 first:pt-0 last:pb-0">
            <div class="flex items-center justify-between text-xs">
              <span class="font-semibold text-primary">13.00 - 14.30 WIB</span>
              <span class="text-slate-500">R. Sidang 2</span>
            </div>
            <div class="text-sm font-medium text-slate-900 mt-1">Bima Arya Nugraha</div>
            <div class="text-xs text-slate-500 mt-0.5">Penguji: Dr. Eng. Hendra, S.Kom.</div>
          </div>
        </div>
      </div>

      <div class="p-6 pt-0">
        <a href="<?= BASE_URL ?>/penjadwalan" class="w-full inline-flex items-center justify-center gap-2 py-2 px-4 rounded-lg text-xs font-semibold text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition-colors">
          <span>Lihat Seluruh Jadwal</span>
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M5 12h14M12 5l7 7-7 7"></path>
          </svg>
        </a>
      </div>
    </div>

  </div>

</div>
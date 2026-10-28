<?php require_once __DIR__ . '/../layout/header.php'; ?>

<!-- Dashboard Content Wrapper -->
<div class="space-y-6 max-w-7xl mx-auto">
  
  <!-- Welcome Banner -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#5B21B6] via-[#6D28D9] to-[#7C3AED] text-white p-6 md:p-8 shadow-sm">
    <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold backdrop-blur-sm mb-3">
          <span class="w-2 h-2 rounded-full bg-[#F59E0B] animate-pulse"></span>
          Semester Genap 2025/2026 Aktif
        </div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight">
          Selamat Datang, <?= htmlspecialchars($user['email'] ?? 'Admin TIK') ?>! 👋
        </h2>
        <p class="text-white/80 text-sm mt-1 max-w-xl">
          Sistem Informasi Penilaian Seminar Proposal &amp; Skripsi (SPIRIT Academic). Kelola data, jadwal, dan verifikasi berkas dengan mudah.
        </p>
      </div>

      <!-- Quick Action Buttons -->
      <div class="flex items-center gap-3 shrink-0">
        <a href="<?= BASE_URL ?>/verifikasi" class="inline-flex items-center gap-2 bg-[#F59E0B] hover:bg-[#D97706] text-[#4C1D95] font-bold text-xs md:text-sm px-4 py-2.5 rounded-xl shadow-sm transition duration-150">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
          Verifikasi Berkas
        </a>
        <a href="<?= BASE_URL ?>/penjadwalan" class="inline-flex items-center gap-2 bg-white/20 hover:bg-white/30 text-white font-semibold text-xs md:text-sm px-4 py-2.5 rounded-xl backdrop-blur-sm transition duration-150 border border-white/20">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          Atur Jadwal
        </a>
      </div>
    </div>

    <!-- Decorative background elements -->
    <div class="absolute -right-8 -bottom-8 w-60 h-60 bg-white/5 rounded-full blur-2xl pointer-events-none"></div>
    <div class="absolute right-40 -top-10 w-40 h-40 bg-[#F59E0B]/20 rounded-full blur-xl pointer-events-none"></div>
  </div>

  <!-- Metric / Stat Cards Grid -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    
    <!-- Stat 1: Total Mahasiswa -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start justify-between hover:shadow-md transition duration-150">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-[#9CA3AF]">Mahasiswa Terdaftar</p>
        <h3 class="text-2xl font-extrabold text-[#1F2937] mt-1.5">128</h3>
        <p class="text-xs text-emerald-600 font-medium flex items-center gap-1 mt-1">
          <span>↑ 12%</span>
          <span class="text-[#9CA3AF] font-normal">dari semester lalu</span>
        </p>
      </div>
      <div class="w-12 h-12 rounded-xl bg-purple-50 text-[#6D28D9] flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      </div>
    </div>

    <!-- Stat 2: Total Dosen -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start justify-between hover:shadow-md transition duration-150">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-[#9CA3AF]">Dosen Pembimbing/Penguji</p>
        <h3 class="text-2xl font-extrabold text-[#1F2937] mt-1.5">34</h3>
        <p class="text-xs text-[#9CA3AF] font-medium mt-1">
          <span class="text-purple-600 font-semibold">100%</span> Aktif menguji
        </p>
      </div>
      <div class="w-12 h-12 rounded-xl bg-amber-50 text-[#F59E0B] flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
      </div>
    </div>

    <!-- Stat 3: Berkas Butuh Verifikasi -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start justify-between hover:shadow-md transition duration-150">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-[#9CA3AF]">Menunggu Verifikasi</p>
        <h3 class="text-2xl font-extrabold text-[#F59E0B] mt-1.5">14</h3>
        <p class="text-xs text-amber-600 font-medium flex items-center gap-1 mt-1">
          <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>
          <span>Perlu ditinjau segera</span>
        </p>
      </div>
      <div class="w-12 h-12 rounded-xl bg-orange-50 text-orange-500 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
      </div>
    </div>

    <!-- Stat 4: Sidang Mendatang -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-start justify-between hover:shadow-md transition duration-150">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-[#9CA3AF]">Jadwal Sidang Minggu Ini</p>
        <h3 class="text-2xl font-extrabold text-[#6D28D9] mt-1.5">8</h3>
        <p class="text-xs text-slate-500 font-medium mt-1">
          Sempro: 5 · Skripsi: 3
        </p>
      </div>
      <div class="w-12 h-12 rounded-xl bg-purple-50 text-[#6D28D9] flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      </div>
    </div>

  </div>

  <!-- Content Split Grid (Tables + Side Card) -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <!-- Left 2 Cols: Berkas Terbaru Menunggu Verifikasi -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
      <div class="p-5 md:px-6 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h3 class="font-bold text-base text-[#1F2937]">Berkas Pendaftaran Terbaru</h3>
          <p class="text-xs text-[#9CA3AF]">Daftar proposal sempro &amp; skripsi yang memerlukan validasi admin.</p>
        </div>
        <a href="<?= BASE_URL ?>/verifikasi" class="text-xs font-semibold text-[#6D28D9] hover:text-[#5B21B6] transition">
          Lihat Semua →
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
            <tr>
              <th class="py-3 px-6">Mahasiswa</th>
              <th class="py-3 px-4">Jenis &amp; Judul</th>
              <th class="py-3 px-4">Tanggal Masuk</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-6 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <!-- Row 1 -->
            <tr class="hover:bg-slate-50/70 transition">
              <td class="py-3.5 px-6">
                <div class="font-semibold text-[#1F2937]">Muhammad Rizky</div>
                <div class="text-xs text-[#9CA3AF]">NIM: 2207411032</div>
              </td>
              <td class="py-3.5 px-4 max-w-xs">
                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-[#6D28D9] mb-1">
                  Sempro
                </span>
                <p class="text-xs text-slate-600 truncate">Rancang Bangun Sistem Smart Attendance Berbasis IoT dan Face Recognition</p>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">
                28 Okt 2026, 08:30
              </td>
              <td class="py-3.5 px-4">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-[#F59E0B] border border-amber-200/50">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>
                  Menunggu
                </span>
              </td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <button type="button" class="text-xs font-bold text-white bg-[#6D28D9] hover:bg-[#5B21B6] px-3 py-1.5 rounded-lg shadow-sm transition">
                  Validasi
                </button>
              </td>
            </tr>

            <!-- Row 2 -->
            <tr class="hover:bg-slate-50/70 transition">
              <td class="py-3.5 px-6">
                <div class="font-semibold text-[#1F2937]">Siti Aisyah Rahma</div>
                <div class="text-xs text-[#9CA3AF]">NIM: 2207411015</div>
              </td>
              <td class="py-3.5 px-4 max-w-xs">
                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 mb-1">
                  Skripsi
                </span>
                <p class="text-xs text-slate-600 truncate">Penerapan Algoritma Naive Bayes Pada Analisis Sentimen Ulasan Kampus</p>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">
                27 Okt 2026, 14:15
              </td>
              <td class="py-3.5 px-4">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-[#F59E0B] border border-amber-200/50">
                  <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>
                  Menunggu
                </span>
              </td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <button type="button" class="text-xs font-bold text-white bg-[#6D28D9] hover:bg-[#5B21B6] px-3 py-1.5 rounded-lg shadow-sm transition">
                  Validasi
                </button>
              </td>
            </tr>

            <!-- Row 3 -->
            <tr class="hover:bg-slate-50/70 transition">
              <td class="py-3.5 px-6">
                <div class="font-semibold text-[#1F2937]">Fajar Ramadhan</div>
                <div class="text-xs text-[#9CA3AF]">NIM: 2207411088</div>
              </td>
              <td class="py-3.5 px-4 max-w-xs">
                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-[#6D28D9] mb-1">
                  Sempro
                </span>
                <p class="text-xs text-slate-600 truncate">Implementasi Microservices Architecture pada Web E-Commerce Produk Pertanian</p>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-500 whitespace-nowrap">
                27 Okt 2026, 11:20
              </td>
              <td class="py-3.5 px-4">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/50">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                  Disetujui
                </span>
              </td>
              <td class="py-3.5 px-6 text-right whitespace-nowrap">
                <button type="button" class="text-xs font-semibold text-slate-500 hover:text-[#1F2937] px-3 py-1.5 rounded-lg border border-slate-200 transition">
                  Detail
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Right 1 Col: Jadwal Sidang Terdekat -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 md:p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
          <h3 class="font-bold text-base text-[#1F2937]">Jadwal Sidang Terdekat</h3>
          <span class="text-xs font-bold px-2 py-0.5 rounded bg-purple-50 text-[#6D28D9]">Hari Ini</span>
        </div>

        <div class="mt-4 space-y-3.5">
          <!-- Item 1 -->
          <div class="p-3.5 rounded-xl border border-slate-100 bg-[#F8FAFC] flex flex-col gap-1.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-[#6D28D9]">09.00 - 10.30 WIB</span>
              <span class="text-[11px] font-medium text-slate-500">R. Sidang TIK 1</span>
            </div>
            <div class="text-sm font-semibold text-[#1F2937]">Dinda Ayu Lestari</div>
            <div class="text-xs text-[#9CA3AF]">Penguji: Bambang Warsuta, M.T.I.</div>
          </div>

          <!-- Item 2 -->
          <div class="p-3.5 rounded-xl border border-slate-100 bg-[#F8FAFC] flex flex-col gap-1.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-[#6D28D9]">13.00 - 14.30 WIB</span>
              <span class="text-[11px] font-medium text-slate-500">R. Sidang TIK 2</span>
            </div>
            <div class="text-sm font-semibold text-[#1F2937]">Bima Arya Nugraha</div>
            <div class="text-xs text-[#9CA3AF]">Penguji: Dr. Eng. Hendra, S.Kom.</div>
          </div>
        </div>
      </div>

      <div class="pt-5 mt-4 border-t border-slate-100">
        <a href="<?= BASE_URL ?>/penjadwalan" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-xs font-bold text-[#6D28D9] bg-purple-50 hover:bg-purple-100 transition">
          Lihat Kalender Lengkap
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </a>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

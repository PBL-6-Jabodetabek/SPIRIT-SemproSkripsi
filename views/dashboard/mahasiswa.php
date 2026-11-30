<?php require_once __DIR__ . '/../layout/header.php'; ?>

<!-- Dashboard Content Container -->
<div class="max-w-7xl mx-auto space-y-6">

  <!-- Grid Utama Dashboard (2 Kolom Kiri, 1 Kolom Kanan) -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Kolom Kiri: Stats, Status & Jadwal (Span 2) -->
    <div class="lg:col-span-2 space-y-6">

      <!-- 1. Progress Sempro Card -->
      <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between flex-wrap gap-2">
          <h3 class="text-base font-bold text-slate-800">Progress Sempro</h3>
          <div class="flex items-center gap-2 text-xs text-slate-500 font-medium">
            <span>Tahap Saat Ini:</span>
            <span class="bg-primary text-white px-3 py-1 rounded-md text-xs font-semibold">Sidang Skripsi</span>
          </div>
        </div>
        
        <!-- Progress Bar -->
        <div class="mt-6">
          <div class="w-full bg-slate-100 rounded-full h-7 p-0.5 overflow-hidden shadow-inner">
            <div class="bg-emerald-500 h-full rounded-full flex items-center justify-center text-white text-xs font-bold transition-all duration-500" style="width: 100%;">
              100%
            </div>
          </div>
          <p class="text-xs text-slate-500 mt-4">Progress dihitung berdasarkan penyelesaian seluruh tahap skripsi Anda saat ini.</p>
        </div>
      </div>

      <!-- 2. Status Skripsi Card (Latar Keunguan) -->
      <div class="bg-purple-50 border border-purple-100 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-6">
          <h3 class="text-base font-bold text-slate-800">Status Skripsi</h3>
          <div class="flex items-center gap-2 text-xs text-slate-600 font-medium">
            <span>Tahap Saat Ini:</span>
            <span class="bg-primary text-white px-3 py-1 rounded-md text-xs font-semibold">Sidang Skripsi</span>
          </div>
        </div>

        <div class="space-y-3">
          <!-- Item 1 -->
          <div class="flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl hover:bg-white/40 transition-colors">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
              </span>
              <span class="text-sm font-semibold text-slate-800">Pengajuan Judul</span>
            </div>
            <span class="bg-emerald-100 text-emerald-700 text-xs font-semibold px-3.5 py-1.5 rounded-lg">Disetujui</span>
          </div>

          <!-- Item 2 -->
          <div class="flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl hover:bg-white/40 transition-colors">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
              </span>
              <span class="text-sm font-semibold text-slate-800">Seminar Proposal</span>
            </div>
            <span class="bg-emerald-100 text-emerald-700 text-xs font-semibold px-5 py-1.5 rounded-lg">Lulus</span>
          </div>

          <!-- Item 3 -->
          <div class="flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl hover:bg-white/40 transition-colors">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
              </span>
              <span class="text-sm font-semibold text-slate-800">Pengajuan Judul</span>
            </div>
            <span class="bg-emerald-100 text-emerald-700 text-xs font-semibold px-5 py-1.5 rounded-lg">Lulus</span>
          </div>

          <!-- Item 4 -->
          <div class="flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl hover:bg-white/40 transition-colors">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 rounded-full bg-slate-300/80 text-slate-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"></path></svg>
              </span>
              <span class="text-sm font-semibold text-slate-800">Seminar Proposal</span>
            </div>
            <span class="bg-purple-100 text-purple-700 text-xs font-semibold px-4 py-1.5 rounded-lg">Diajukan</span>
          </div>
        </div>
      </div>

      <!-- 3. Jadwal Mendatang Card -->
      <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
        <div class="flex items-center gap-3 mb-6">
          <div class="w-8 h-8 rounded-lg bg-primary text-white flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
          </div>
          <h3 class="text-base font-bold text-slate-800">Jadwal Mendatang</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Sisi Kiri -->
          <div class="space-y-4">
            <div>
              <p class="text-xs font-medium text-slate-500">Tahap Kegiatan</p>
              <p class="text-base font-bold text-slate-800 mt-0.5">Sidang Skripsi</p>
            </div>
            <div>
              <p class="text-xs font-medium text-slate-500 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"></path><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"></path></svg>Lokasi
              </p>
              <p class="text-sm font-bold text-slate-800 mt-0.5">Ruang Teleconference (AA 302, Gedung AA Lt. 2)</p>
            </div>
          </div>

          <!-- Sisi Kanan -->
          <div class="space-y-4">
            <div>
              <p class="text-xs font-medium text-slate-500 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>Tanggal &amp; Waktu
              </p>
              <p class="text-base font-bold text-slate-800 mt-0.5">18–06–2026, 11:00 WIB</p>
            </div>
            <div>
              <p class="text-xs font-medium text-slate-500">Dosen Penguji</p>
              <ul class="mt-1 space-y-1 pl-4 text-sm font-medium text-slate-700 list-disc marker:text-primary">
                <li>Bambang Warsuta, M.T.I.</li>
                <li>Iklima Ermis, M.Kom., S.Kom.</li>
                <li>Dr. Anita Hidayati, M.Kom., S.Kom.</li>
              </ul>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- Kolom Kanan: Recent Activity Timeline (Span 1) -->
    <div class="lg:col-span-1">
      <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm flex flex-col justify-between">
        <div>
          <div class="items-center pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-800">Recent Activity</h3>
          </div>

          <!-- Vertical Timeline -->
          <div class="relative pl-6 space-y-6 before:absolute before:left-[7px] before:top-2 before:bottom-2 before:w-[2px] before:bg-slate-200">
            
            <div class="relative">
              <span class="absolute -left-[23px] top-1 w-3.5 h-3.5 rounded-full bg-primary ring-4 ring-white"></span>
              <p class="text-[11px] text-slate-400 font-semibold tracking-wide">22:23 | 14 Juni 2026</p>
              <h4 class="text-xs font-bold text-slate-800 mt-0.5">Hasil Seminar Hasil Diterima</h4>
              <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Koordinator Prodi mengirim hasil Seminar Hasil: Diterima</p>
            </div>

            <div class="relative">
              <span class="absolute -left-[23px] top-1 w-3.5 h-3.5 rounded-full bg-primary ring-4 ring-white"></span>
              <p class="text-[11px] text-slate-400 font-semibold tracking-wide">22:23 | 14 Juni 2026</p>
              <h4 class="text-xs font-bold text-slate-800 mt-0.5">Penilaian Seminar Hasil</h4>
              <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Pembahas 2 telah memberikan nilai Seminar Hasil</p>
            </div>

            <div class="relative">
              <span class="absolute -left-[23px] top-1 w-3.5 h-3.5 rounded-full bg-primary ring-4 ring-white"></span>
              <p class="text-[11px] text-slate-400 font-semibold tracking-wide">22:22 | 14 Juni 2026</p>
              <h4 class="text-xs font-bold text-slate-800 mt-0.5">Penilaian Seminar Hasil</h4>
              <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Pembahas 1 telah memberikan nilai Seminar Hasil</p>
            </div>

            <div class="relative">
              <span class="absolute -left-[23px] top-1 w-3.5 h-3.5 rounded-full bg-primary ring-4 ring-white"></span>
              <p class="text-[11px] text-slate-400 font-semibold tracking-wide">22:21 | 14 Juni 2026</p>
              <h4 class="text-xs font-bold text-slate-800 mt-0.5">Penilaian Seminar Hasil</h4>
              <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Dosen telah memberikan nilai Seminar Hasil</p>
            </div>

            <div class="relative">
              <div class="absolute -left-[23px] top-1 w-3.5 h-3.5 rounded-full bg-primary ring-4 ring-white"></div>
              <p class="text-[11px] text-slate-400 font-semibold tracking-wide">22:18 | 14 Juni 2026</p>
              <h4 class="text-xs font-bold text-slate-800 mt-0.5">Koordinator Prodi Menetapkan Jadwal Seminar Hasil</h4>
              <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Koordinator Prodi menetapkan jadwal seminar dan pembahas hasil</p>
            </div>

          </div>
        </div>

        <!-- Footer Link -->
        <div class="pt-6 mt-6 border-t border-slate-100 text-center">
          <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
            <span>Lihat Riwayat Selengkapnya</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
          </a>
        </div>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

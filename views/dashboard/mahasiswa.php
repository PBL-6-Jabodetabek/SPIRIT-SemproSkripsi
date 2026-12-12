<?php
require_once __DIR__ . '/../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$data = is_array($dashboardData ?? null) ? $dashboardData : [];
$progressPercent = max(0, min(100, (int) ($data['progress_percent'] ?? 0)));
$stageLabel = (string) ($data['stage_label'] ?? 'Belum Mengajukan Judul');
$milestones = is_array($data['milestones'] ?? null) ? $data['milestones'] : [];
$upcomingSchedule = is_array($data['upcoming_schedule'] ?? null) ? $data['upcoming_schedule'] : null;
$recentActivities = is_array($data['recent_activities'] ?? null) ? $data['recent_activities'] : [];
?>

<!-- Dashboard Content Container -->
<div class="max-w-7xl mx-auto space-y-6">

  <!-- Grid Utama Dashboard (2 Kolom Kiri, 1 Kolom Kanan) -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Kolom Kiri: Stats, Status & Jadwal (Span 2) -->
    <div class="lg:col-span-2 space-y-6">

      <!-- 1. Progress Tugas Akhir Card -->
      <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between flex-wrap gap-2">
          <h3 class="text-base font-bold text-slate-800">Progress Tugas Akhir</h3>
          <div class="flex items-center gap-2 text-xs text-slate-500 font-medium">
            <span>Tahap Saat Ini:</span>
            <span class="bg-primary text-white px-3 py-1 rounded-md text-xs font-semibold"><?= $escape($stageLabel) ?></span>
          </div>
        </div>

        <!-- Progress Bar -->
        <div class="mt-6">
          <div class="w-full bg-slate-100 rounded-full h-7 p-0.5 overflow-hidden shadow-inner">
            <div class="bg-emerald-500 h-full rounded-full flex items-center justify-center text-white text-xs font-bold transition-all duration-500" style="width: <?= $progressPercent ?>%;">
              <?= $progressPercent ?>%
            </div>
          </div>
          <p class="text-xs text-slate-500 mt-4">Progress dihitung berdasarkan status tahapan tugas akhir Anda saat ini.</p>
        </div>
      </div>

      <!-- 2. Status Tahapan Card (Latar Keunguan) -->
      <div class="bg-purple-50 border border-purple-100 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between flex-wrap gap-2 mb-6">
          <h3 class="text-base font-bold text-slate-800">Status Tahapan Skripsi</h3>
          <div class="flex items-center gap-2 text-xs text-slate-600 font-medium">
            <span>Tahap Saat Ini:</span>
            <span class="bg-primary text-white px-3 py-1 rounded-md text-xs font-semibold"><?= $escape($stageLabel) ?></span>
          </div>
        </div>

        <div class="space-y-3">
          <?php foreach ($milestones as $ms): ?>
            <?php
            $msState = (string) ($ms['state'] ?? 'belum');
            $isDone = $msState === 'selesai';
            $isActive = $msState === 'berjalan';
            ?>
            <div class="flex items-center justify-between gap-3 py-2.5 px-3 rounded-xl hover:bg-white/40 transition-colors">
              <div class="flex items-center gap-3">
                <?php if ($isDone): ?>
                  <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                  </span>
                <?php else: ?>
                  <span class="w-7 h-7 rounded-full bg-slate-300/80 text-slate-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2"></path></svg>
                  </span>
                <?php endif; ?>
                <span class="text-sm font-semibold text-slate-800"><?= $escape($ms['label'] ?? '-') ?></span>
              </div>
              <span class="text-xs font-semibold px-3.5 py-1.5 rounded-lg <?= $isDone ? 'bg-emerald-100 text-emerald-700' : ($isActive ? 'bg-purple-100 text-purple-700' : 'bg-slate-200/80 text-slate-600') ?>">
                <?= $escape($ms['badge'] ?? '-') ?>
              </span>
            </div>
          <?php endforeach; ?>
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

        <?php if ($upcomingSchedule === null): ?>
          <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-500">
            Belum ada jadwal seminar proposal atau sidang skripsi aktif saat ini.
          </div>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Sisi Kiri -->
            <div class="space-y-4">
              <div>
                <p class="text-xs font-medium text-slate-500">Tahap Kegiatan</p>
                <p class="text-base font-bold text-slate-800 mt-0.5"><?= $escape($upcomingSchedule['tahap']) ?></p>
              </div>
              <div>
                <p class="text-xs font-medium text-slate-500 flex items-center gap-1.5">
                  <svg class="w-3.5 h-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"></path><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"></path></svg>Lokasi
                </p>
                <p class="text-sm font-bold text-slate-800 mt-0.5"><?= $escape($upcomingSchedule['lokasi']) ?></p>
              </div>
            </div>

            <!-- Sisi Kanan -->
            <div class="space-y-4">
              <div>
                <p class="text-xs font-medium text-slate-500 flex items-center gap-1.5">
                  <svg class="w-3.5 h-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>Tanggal &amp; Waktu
                </p>
                <p class="text-base font-bold text-slate-800 mt-0.5"><?= $escape($upcomingSchedule['tanggal']) ?></p>
              </div>
              <div>
                <p class="text-xs font-medium text-slate-500">Dosen Penguji</p>
                <?php if (empty($upcomingSchedule['examiners'])): ?>
                  <p class="mt-1 text-xs text-slate-500">Belum ditentukan</p>
                <?php else: ?>
                  <ul class="mt-1 space-y-1 pl-4 text-sm font-medium text-slate-700 list-disc marker:text-primary">
                    <?php foreach ($upcomingSchedule['examiners'] as $exName): ?>
                      <li><?= $escape($exName) ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- Kolom Kanan: Recent Activity Timeline (Span 1) -->
    <div class="lg:col-span-1">
      <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm flex flex-col justify-between">
        <div>
          <div class="items-center pb-4 mb-4 border-b border-slate-100">
            <h3 class="text-base font-bold text-slate-800">Aktivitas Terbaru</h3>
          </div>

          <?php if (empty($recentActivities)): ?>
            <p class="py-6 text-center text-xs text-slate-500">Belum ada riwayat aktivitas tugas akhir.</p>
          <?php else: ?>
            <!-- Vertical Timeline -->
            <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
              <?php foreach ($recentActivities as $act): ?>
                <div class="relative">
                  <span class="absolute -left-6 top-1 w-3.5 h-3.5 rounded-full bg-primary ring-4 ring-white"></span>
                  <p class="text-xs text-slate-400 font-semibold tracking-wide"><?= $escape($act['waktu']) ?></p>
                  <h4 class="text-xs font-bold text-slate-800 mt-0.5"><?= $escape($act['aktivitas']) ?></h4>
                  <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Status: <?= $escape($act['status']) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Footer Link -->
        <div class="pt-6 mt-6 border-t border-slate-100 text-center">
          <a href="<?= BASE_URL ?>/mahasiswa/pengajuan-judul" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
            <span>Lihat Pengajuan &amp; Status</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
          </a>
        </div>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

<?php
require_once __DIR__ . '/../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$data = is_array($dashboardData ?? null) ? $dashboardData : [];
$stats = is_array($data['stats'] ?? null) ? $data['stats'] : [];
$recentLogs = is_array($data['recent_logs'] ?? null) ? $data['recent_logs'] : [];
$upcomingSchedules = is_array($data['upcoming_schedules'] ?? null) ? $data['upcoming_schedules'] : [];
?>

<!-- Dashboard Content Container -->
<div class="space-y-6 max-w-7xl mx-auto">

  <!-- Header halaman: judul dan aksi utama -->
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="text-xl font-bold text-slate-800 tracking-tight">Dashboard Dosen</h1>
      <p class="mt-1 text-sm text-slate-500">Selamat datang kembali, <?= $escape($namaUser ?? 'Nama Dosen') ?></p>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <a href="<?= BASE_URL ?>/dosen/sempro/bimbingan" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <path d="m9 15 2 2 4-4"></path>
          </svg>
          <span>Bimbingan</span>
        </a>

        <a href="<?= BASE_URL ?>/dosen/sempro/penjadwalan" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <span>Jadwal</span>
        </a>
    </div>
  </div>

  <!-- Stat Cards (4 Kotak) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between gap-3 hover:shadow-md transition-shadow">
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Bimbingan Aktif</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2"><?= (int) ($stats['total_bimbingan'] ?? 0) ?></h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-purple-50 text-primary flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>
        </svg>
      </div>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between gap-3 hover:shadow-md transition-shadow">
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Log Menunggu Review</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2"><?= (int) ($stats['log_menunggu_review'] ?? 0) ?></h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"></path>
        </svg>
      </div>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between gap-3 hover:shadow-md transition-shadow">
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jadwal Menguji</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2"><?= (int) ($stats['jadwal_menguji'] ?? 0) ?></h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
      </div>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex items-start justify-between gap-3 hover:shadow-md transition-shadow">
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mahasiswa Lulus</p>
        <h3 class="text-3xl font-extrabold text-slate-800 mt-2"><?= (int) ($stats['mahasiswa_selesai'] ?? 0) ?></h3>
      </div>
      <div class="w-12 h-12 rounded-xl bg-purple-50 text-primary flex items-center justify-center shrink-0">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m5 12 4 4L19 6"></path><circle cx="12" cy="12" r="10"></circle>
        </svg>
      </div>
    </div>
  </div>

  <!-- Content Split Grid (Tabel Data + Jadwal Card) -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
      <div class="p-6 border-b border-slate-200 flex items-center justify-between">
        <div>
          <h3 class="font-bold text-base text-slate-800">Log Bimbingan Terbaru</h3>
          <p class="text-xs text-slate-400 mt-0.5">Daftar aktivitas bimbingan mahasiswa terbaru.</p>
        </div>
        <a href="<?= BASE_URL ?>/dosen/mahasiswa-bimbingan" class="text-xs font-semibold text-primary hover:text-primaryhover transition-colors">Lihat Mahasiswa →</a>
      </div>

      <div class="overflow-x-auto flex-1">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-200">
            <tr><th class="py-3 px-6">Mahasiswa</th><th class="py-3 px-4">Topik Bimbingan</th><th class="py-3 px-4">Status</th><th class="py-3 px-6 text-right">Aksi</th></tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (empty($recentLogs)): ?>
              <tr>
                <td colspan="4" class="py-10 px-6 text-center text-xs text-slate-500">
                  Belum ada log bimbingan mahasiswa.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentLogs as $log): ?>
                <?php
                $st = (string) ($log['status'] ?? 'pending');
                if ($st === 'diterima') {
                    $badgeCls = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    $badgeText = 'Disetujui';
                } elseif ($st === 'ditolak') {
                    $badgeCls = 'bg-red-50 text-red-700 border-red-200';
                    $badgeText = 'Ditolak';
                } else {
                    $badgeCls = 'bg-amber-50 text-amber-700 border-amber-200';
                    $badgeText = 'Menunggu Review';
                }
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                  <td class="py-4 px-6">
                    <div class="font-semibold text-slate-800 text-sm"><?= $escape($log['nama']) ?></div>
                    <div class="text-xs text-slate-400 mt-0.5">NIM: <?= $escape($log['nim']) ?></div>
                  </td>
                  <td class="py-4 px-4 max-w-xs">
                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-600 mb-1 uppercase"><?= $escape($log['tipe']) ?></span>
                    <p class="text-xs text-slate-600 truncate font-medium"><?= $escape($log['tujuan']) ?></p>
                  </td>
                  <td class="py-4 px-4 whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border <?= $badgeCls ?>">
                      <?= $escape($badgeText) ?>
                    </span>
                  </td>
                  <td class="py-4 px-6 text-right whitespace-nowrap">
                    <a href="<?= $escape($log['detail_url']) ?>" class="inline-block text-xs font-semibold px-3.5 py-1.5 rounded-lg transition-colors <?= $st === 'pending' ? 'text-white bg-primary hover:bg-primaryhover shadow-sm' : 'text-slate-600 hover:text-slate-900 border border-slate-200' ?>">
                      <?= $st === 'pending' ? 'Review' : 'Detail' ?>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
          <h3 class="font-bold text-base text-slate-800">Jadwal Menguji Terdekat</h3>
          <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-purple-50 text-primary">Aktif</span>
        </div>
        <div class="mt-5 space-y-4">
          <?php if (empty($upcomingSchedules)): ?>
            <div class="p-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 text-center text-xs text-slate-500">
              Belum ada jadwal menguji terdekat.
            </div>
          <?php else: ?>
            <?php foreach ($upcomingSchedules as $sch): ?>
              <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50 flex flex-col gap-1.5">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-xs font-bold text-primary"><?= $escape($sch['tanggal']) ?> · <?= $escape($sch['waktu']) ?></span>
                  <span class="text-xs font-medium text-slate-500"><?= $escape($sch['tipe']) ?></span>
                </div>
                <div class="text-sm font-semibold text-slate-800"><?= $escape($sch['nama']) ?></div>
                <div class="text-xs text-slate-500"><?= $escape($sch['lokasi']) ?></div>
                <div class="text-xs text-slate-400">Peran: <?= $escape($sch['peran']) ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="pt-6 mt-4 border-t border-slate-100">
        <a href="<?= BASE_URL ?>/dosen/sempro/penjadwalan" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl text-xs font-bold text-primary bg-purple-50 hover:bg-purple-100 transition-colors">
          <span>Lihat Jadwal Menguji</span>
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"></path></svg>
        </a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>

<?php
$title = 'Detail Mahasiswa - SPIRIT Academic';
$page  = 'mahasiswa';
require_once __DIR__ . '/../../layout/header.php';

// Helper: inisial dari nama
$inisial = '';
if (!empty($mahasiswa['nama_lengkap'])) {
    $parts   = explode(' ', trim($mahasiswa['nama_lengkap']));
    $inisial = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}

// Helper: format tanggal
$formatTanggal = function(?string $date): string {
    if (!$date) return '-';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $d = date_create($date);
    return $d ? date('d', $d->getTimestamp()) . ' ' . $bulan[(int)date('n', $d->getTimestamp())] . ' ' . date('Y', $d->getTimestamp()) : '-';
};
?>

<div class="space-y-6 max-w-5xl mx-auto">

  <!-- Top Navigation & Actions -->
  <div class="flex items-center justify-between">
    <a href="<?= BASE_URL ?>/admin/mahasiswa"
       class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-md px-1 py-0.5">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M19 12H5M12 5l-7 7 7 7"></path>
      </svg>
      Kembali ke Daftar Mahasiswa
    </a>
    <div class="flex items-center gap-2">
      <a href="<?= BASE_URL ?>/admin/mahasiswa/edit/<?= $mahasiswa['id'] ?>"
         class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white font-semibold text-sm px-4 py-2 rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/50">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
          <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
        </svg>
        Edit Akun
      </a>
      <form action="<?= BASE_URL ?>/admin/mahasiswa/<?= $mahasiswa['id'] ?>/delete" method="POST" class="inline"
         onsubmit="return confirm('Yakin ingin menghapus akun mahasiswa ini? Tindakan ini tidak dapat diurungkan.')">
        <button type="submit"
                class="inline-flex items-center gap-2 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 font-semibold text-sm px-4 py-2 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-red-300">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="3 6 5 6 21 6"></polyline>
          <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
          <path d="M10 11v6M14 11v6"></path>
          <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
        </svg>
          Hapus Akun
        </button>
      </form>
    </div>
  </div>

  <!-- Profile Card -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 lg:p-8">
    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
      <!-- Avatar -->
      <div class="w-20 h-20 rounded-full bg-primary/10 text-primary font-extrabold text-2xl flex items-center justify-center shrink-0 ring-4 ring-primary/10">
        <?= $inisial ?: '?' ?>
      </div>
      <!-- Info Utama -->
      <div class="flex-1 min-w-0">
        <h2 class="text-xl font-extrabold text-slate-800 leading-tight truncate">
          <?= htmlspecialchars($mahasiswa['nama_lengkap'] ?? '-') ?>
        </h2>
        <p class="text-sm text-slate-400 font-medium mt-1">NIM: <?= htmlspecialchars($mahasiswa['nim'] ?? '-') ?></p>
        <div class="flex flex-wrap items-center gap-2 mt-3">
          <?php if (($mahasiswa['status'] ?? 'aktif') === 'aktif'): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
            </span>
          <?php else: ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
              <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Non-aktif
            </span>
          <?php endif; ?>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-purple-50 text-primary border border-purple-200">
            <?= htmlspecialchars($mahasiswa['nama_prodi'] ?? 'Prodi Tidak Diketahui') ?>
          </span>
        </div>
      </div>
    </div>
  </div>

  <!-- Detail Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Card 1: Informasi Akademik -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
            <path d="M6 12v5c0 2 2 3 6 3s6-1 6-3v-5"></path>
          </svg>
        </div>
        <h3 class="text-sm font-bold text-slate-800">Informasi Akademik</h3>
      </div>
      <div class="divide-y divide-slate-100">
        <?php
        $akademikFields = [
          ['label' => 'NIM',            'value' => $mahasiswa['nim']           ?? '-'],
          ['label' => 'Program Studi',  'value' => $mahasiswa['nama_prodi']    ?? '-'],
          ['label' => 'Kelas',          'value' => $mahasiswa['kelas']         ?? '-'],
          ['label' => 'Angkatan',       'value' => $mahasiswa['angkatan']      ?? '-'],
          ['label' => 'Email Akun',     'value' => $mahasiswa['email']         ?? '-'],
          ['label' => 'Terdaftar Sejak','value' => $formatTanggal($mahasiswa['created_at'] ?? null)],
        ];
        foreach ($akademikFields as $field):
        ?>
        <div class="px-6 py-4 flex items-start justify-between gap-4">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wide shrink-0 w-36">
            <?= $field['label'] ?>
          </span>
          <span class="text-sm font-semibold text-slate-800 text-right">
            <?= htmlspecialchars($field['value']) ?>
          </span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Card 2: Informasi Orang Tua / Wali -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path>
          </svg>
        </div>
        <h3 class="text-sm font-bold text-slate-800">Informasi Orang Tua / Wali</h3>
      </div>
      <div class="divide-y divide-slate-100">
        <?php
        $ortuFields = [
          ['label' => 'Nama Orang Tua / Wali', 'value' => $mahasiswa['nama_ortu']    ?? '-'],
          ['label' => 'No. Telepon',             'value' => $mahasiswa['no_telp_ortu'] ?? '-'],
        ];
        foreach ($ortuFields as $field):
        ?>
        <div class="px-6 py-4 flex items-start justify-between gap-4">
          <span class="text-xs font-semibold text-slate-400 uppercase tracking-wide shrink-0 w-36">
            <?= $field['label'] ?>
          </span>
          <span class="text-sm font-semibold text-slate-800 text-right">
            <?= htmlspecialchars($field['value']) ?>
          </span>
        </div>
        <?php endforeach; ?>
        <!-- Placeholder jika tidak ada data -->
        <?php if (empty($mahasiswa['nama_ortu']) && empty($mahasiswa['no_telp_ortu'])): ?>
        <div class="px-6 py-10 text-center">
          <p class="text-sm text-slate-400">Data orang tua / wali belum diisi.</p>
          <a href="<?= BASE_URL ?>/admin/mahasiswa/edit/<?= $mahasiswa['id'] ?>"
             class="inline-block mt-2 text-xs font-semibold text-primary hover:text-primaryhover transition-colors">
            + Lengkapi Data
          </a>
        </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

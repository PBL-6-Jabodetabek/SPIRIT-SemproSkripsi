<?php
$page = 'bimbingan-sempro';
$title = 'Detail Bimbingan Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$st = (string)($bimbingan['status'] ?? 'pending');
$statusBadges = [
    'pending'   => 'bg-amber-50 text-amber-700 border-amber-200 ring-amber-600/20',
    'diterima'  => 'bg-emerald-50 text-emerald-700 border-emerald-200 ring-emerald-600/20',
    'ditolak'   => 'bg-red-50 text-red-700 border-red-200 ring-red-600/20',
    'dibatalkan'=> 'bg-slate-50 text-slate-700 border-slate-200 ring-slate-600/20',
];
$statusLabels = [
    'pending'   => 'Menunggu Persetujuan',
    'diterima'  => 'Diterima',
    'ditolak'   => 'Ditolak',
    'dibatalkan'=> 'Dibatalkan',
];
$badgeClass = $statusBadges[$st] ?? 'bg-slate-50 text-slate-700 border-slate-200';
$badgeLabel = $statusLabels[$st] ?? ucfirst($st);

$isEditable = ($st !== 'diterima');

if (!function_exists('formatTanggalIndoBimbingan')) {
    function formatTanggalIndoBimbingan(?string $datetime): string {
        if (empty($datetime)) return '-';
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $ts = strtotime($datetime);
        if (!$ts) return htmlspecialchars($datetime);
        $hari  = date('j', $ts);
        $bulan = $bulanIndo[(int)date('n', $ts)] ?? '';
        $tahun = date('Y', $ts);
        $jam   = date('H:i', $ts);
        return "{$hari} {$bulan} {$tahun}, {$jam} WIB";
    }
}

$dosenGelar = trim(($bimbingan['gelar_depan'] ? $bimbingan['gelar_depan'] . ' ' : '') . ($bimbingan['dosen_nama'] ?? '-') . ($bimbingan['gelar_belakang'] ? ', ' . $bimbingan['gelar_belakang'] : ''));
?>

<div class="space-y-6 max-w-5xl mx-auto font-sans">

  <!-- 1. Header & Tombol Aksi -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
      </svg>
      <span>Kembali ke Daftar Bimbingan</span>
    </a>

    <?php if ($isEditable): ?>
      <div class="flex items-center gap-2.5">
        <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $bimbingan['id'] ?>/edit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary hover:bg-primaryhover text-white text-xs font-semibold shadow-sm transition-colors">
          <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
          </svg>
          <span>Edit Bimbingan</span>
        </a>

        <form action="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $bimbingan['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data bimbingan ini?');">
          <?= Auth::csrfField() ?>
          <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-red-200 bg-white hover:bg-red-50 text-red-600 text-xs font-semibold transition-colors">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="3 6 5 6 21 6"></polyline>
              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
              <line x1="10" y1="11" x2="10" y2="17"></line>
              <line x1="14" y1="11" x2="14" y2="17"></line>
            </svg>
            <span>Hapus</span>
          </button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <!-- 2. Card Utama: Status & Detail Bimbingan -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-5">
      <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border <?= $badgeClass ?>">
          <?= htmlspecialchars($badgeLabel) ?>
        </span>
        <h1 class="text-2xl font-bold text-slate-800 tracking-tight mt-2.5">
          Bimbingan Seminar Proposal Ke-<?= htmlspecialchars((string)($bimbingan['tahapan'] ?? '1')) ?>
        </h1>
        <p class="text-xs text-slate-400 mt-1">
          Dilaksanakan pada: <strong class="text-slate-700"><?= formatTanggalIndoBimbingan($bimbingan['tanggal_bimbingan'] ?? null) ?></strong>
        </p>
      </div>

      <?php if (!empty($bimbingan['file_lampiran'])): ?>
        <a href="<?= htmlspecialchars($bimbingan['file_lampiran']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:border-primary hover:text-primary hover:bg-primary/5 transition-colors self-start sm:self-auto shadow-sm">
          <svg class="w-4 h-4 text-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
          </svg>
          <span>Lihat / Unduh Lampiran</span>
        </a>
      <?php endif; ?>
    </div>

    <!-- Konten Bimbingan -->
    <div class="mt-6 space-y-5">
      <div>
        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Topik Bimbingan</h3>
        <p class="text-sm font-medium text-slate-800 mt-1.5 leading-relaxed bg-slate-50 p-4 rounded-xl border border-slate-100 whitespace-pre-line">
          <?= htmlspecialchars($bimbingan['topik_bimbingan'] ?? '-') ?>
        </p>
      </div>

      <div>
        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Catatan Dosen Pembimbing</h3>
        <?php if (!empty($bimbingan['catatan'])): ?>
          <p class="text-sm font-medium text-slate-800 mt-1.5 leading-relaxed bg-amber-50/50 p-4 rounded-xl border border-amber-200/60 whitespace-pre-line">
            <?= htmlspecialchars($bimbingan['catatan']) ?>
          </p>
        <?php else: ?>
          <p class="text-sm text-slate-400 mt-1.5 italic bg-slate-50 p-4 rounded-xl border border-slate-100">
            Belum ada catatan atau revisi dari dosen pembimbing.
          </p>
        <?php endif; ?>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 text-xs text-slate-400 border-t border-slate-100">
        <div>Diajukan pada: <span class="text-slate-600 font-medium"><?= formatTanggalIndoBimbingan($bimbingan['created_at'] ?? null) ?></span></div>
        <div>Terakhir diperbarui: <span class="text-slate-600 font-medium"><?= formatTanggalIndoBimbingan($bimbingan['updated_at'] ?? null) ?></span></div>
      </div>
    </div>
  </div>

  <!-- 3. Grid Kolom: Data Tugas Akhir & Tahun Akademik -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

    <!-- Card Data Tugas Akhir (2 Kolom) -->
    <div class="md:col-span-2 bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4">
      <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
        <h2 class="text-base font-bold text-slate-800">Informasi Tugas Akhir</h2>
        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
          <?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($bimbingan['tugas_akhir_status'] ?? '')))) ?>
        </span>
      </div>

      <div>
        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Judul Penelitian</span>
        <h3 class="text-base font-bold text-slate-800 mt-0.5"><?= htmlspecialchars($bimbingan['tugas_akhir_judul'] ?? '-') ?></h3>
        <?php if (!empty($bimbingan['tugas_akhir_sub_judul'])): ?>
          <p class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($bimbingan['tugas_akhir_sub_judul']) ?></p>
        <?php endif; ?>
      </div>

      <div>
        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dosen Pembimbing</span>
        <p class="text-sm font-semibold text-slate-800 mt-0.5"><?= htmlspecialchars($dosenGelar ?: 'Belum Ditentukan') ?></p>
        <?php if (!empty($bimbingan['dosen_nidn']) || !empty($bimbingan['dosen_nip'])): ?>
          <p class="text-xs text-slate-400 mt-0.5">
            <?= !empty($bimbingan['dosen_nidn']) ? 'NIDN: ' . htmlspecialchars($bimbingan['dosen_nidn']) : '' ?>
            <?= (!empty($bimbingan['dosen_nidn']) && !empty($bimbingan['dosen_nip'])) ? ' • ' : '' ?>
            <?= !empty($bimbingan['dosen_nip']) ? 'NIP: ' . htmlspecialchars($bimbingan['dosen_nip']) : '' ?>
          </p>
        <?php endif; ?>
      </div>

      <?php if (!empty($bimbingan['tugas_akhir_abstrak'])): ?>
        <div>
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Abstrak</span>
          <p class="text-xs text-slate-600 mt-1 leading-relaxed line-clamp-4 whitespace-pre-line">
            <?= htmlspecialchars($bimbingan['tugas_akhir_abstrak']) ?>
          </p>
        </div>
      <?php endif; ?>
    </div>

    <!-- Card Data Tahun Akademik (1 Kolom) -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4 flex flex-col justify-between">
      <div>
        <div class="border-b border-slate-100 pb-3">
          <h2 class="text-base font-bold text-slate-800">Tahun Akademik</h2>
        </div>

        <div class="mt-4 space-y-4">
          <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahun Ajaran</span>
            <div class="text-lg font-bold text-slate-800 mt-0.5">
              <?= htmlspecialchars($bimbingan['tahun_akademik_tahun'] ?? '-') ?>
            </div>
          </div>

          <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Semester</span>
            <div class="text-sm font-bold text-primary mt-0.5">
              <?= htmlspecialchars(ucfirst((string)($bimbingan['tahun_akademik_semester'] ?? '-'))) ?>
            </div>
          </div>

          <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jenis Sidang / Bimbingan</span>
            <div class="text-sm font-semibold text-slate-700 mt-0.5">
              Seminar Proposal (Sempro)
            </div>
          </div>
        </div>
      </div>

      <div class="pt-4 border-t border-slate-100">
        <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan" class="block w-full py-2 rounded-xl text-center text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-slate-100 transition-colors">
          Lihat Semua Log Bimbingan
        </a>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>


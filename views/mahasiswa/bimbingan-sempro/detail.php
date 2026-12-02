<?php
$page = 'bimbingan-sempro';
$title = 'Detail Bimbingan Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$st = (string)($bimbingan['status'] ?? 'pending');
$statusLabels = [
    'pending'   => 'Menunggu Persetujuan',
    'diterima'  => 'Diterima',
];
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

<div class="space-y-6 max-w-6xl mx-auto">

  <!-- Header & Back Button -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan" class="inline-flex items-center gap-2 self-start text-sm font-semibold text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-md px-1 py-0.5">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
      </svg>
      <span>Kembali ke Daftar Bimbingan</span>
    </a>
    <span class="inline-flex items-center gap-2 self-start sm:self-auto px-2.5 py-1 rounded-full text-xs font-semibold border <?= $st === 'diterima' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' ?>">
      <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
      <?= htmlspecialchars($badgeLabel) ?>
    </span>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

    <!-- Kolom Kiri -->
    <div class="lg:col-span-2 space-y-6">

      <!-- Card Profil Mahasiswa -->
      <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
          </div>
          <h2 class="text-sm font-bold text-slate-800">Profil Mahasiswa</h2>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
          <div class="sm:col-span-2">
            <p class="text-xs text-slate-500 font-medium">Nama Mahasiswa</p>
            <p class="mt-1 text-sm text-slate-800 font-semibold"><?= htmlspecialchars((string)($bimbingan['mahasiswa_nama'] ?? (Auth::user()['nama_lengkap'] ?? '-'))) ?></p>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-medium">NIM</p>
            <p class="mt-1 text-sm text-slate-800"><?= htmlspecialchars((string)($bimbingan['nim'] ?? '-')) ?></p>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-medium">Kelas</p>
            <p class="mt-1 text-sm text-slate-800"><?= htmlspecialchars((string)($bimbingan['kelas'] ?? '-')) ?></p>
          </div>
          <div class="sm:col-span-2 pt-5 border-t border-slate-100">
            <p class="text-xs text-slate-500 font-medium">Judul Penelitian</p>
            <p class="mt-1 text-sm text-slate-800 font-medium leading-relaxed"><?= htmlspecialchars((string)($bimbingan['tugas_akhir_judul'] ?? '-')) ?></p>
            <?php if (!empty($bimbingan['tugas_akhir_sub_judul'])): ?>
              <p class="mt-1 text-xs text-slate-500"><?= htmlspecialchars($bimbingan['tugas_akhir_sub_judul']) ?></p>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- Card Detail Bimbingan -->
      <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
          </div>
          <h2 class="text-sm font-bold text-slate-800">Detail Bimbingan</h2>
        </div>
        <div class="p-6 space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pb-5 border-b border-slate-100">
            <div>
              <p class="text-xs text-slate-500 font-medium">Tanggal &amp; Waktu</p>
              <p class="mt-1 text-sm text-slate-800 font-medium"><?= formatTanggalIndoBimbingan($bimbingan['tanggal_bimbingan'] ?? null) ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-500 font-medium">Lokasi Bimbingan</p>
              <p class="mt-1 text-sm text-slate-800 font-medium"><?= htmlspecialchars((string) ($bimbingan['lokasi'] ?? '-')) ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-500 font-medium">Biaya</p>
              <p class="mt-1 text-sm text-slate-800 font-medium">Rp <?= number_format((float) ($bimbingan['biaya'] ?? 0), 2, ',', '.') ?></p>
            </div>
          </div>
          <div class="pb-5 border-b border-slate-100">
            <p class="text-xs text-slate-500 font-medium">Tujuan Bimbingan</p>
            <p class="mt-1 text-sm text-slate-800 leading-relaxed whitespace-pre-line"><?= htmlspecialchars((string) ($bimbingan['tujuan'] ?? '-')) ?></p>
          </div>
          <div class="pb-5 border-b border-slate-100">
            <p class="text-xs text-slate-500 font-medium">Hasil Bimbingan</p>
            <p class="mt-1 text-sm text-slate-800 leading-relaxed whitespace-pre-line"><?= htmlspecialchars((string) ($bimbingan['hasil'] ?? '-')) ?></p>
          </div>
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs text-slate-400">
            <span>Diajukan pada: <span class="text-slate-600 font-medium"><?= formatTanggalIndoBimbingan($bimbingan['created_at'] ?? null) ?></span></span>
            <span>Terakhir diperbarui: <span class="text-slate-600 font-medium"><?= formatTanggalIndoBimbingan($bimbingan['updated_at'] ?? null) ?></span></span>
          </div>
        </div>
      </section>

    </div>

    <!-- Kolom Kanan -->
    <aside class="space-y-6">

      <!-- Card Status Bimbingan -->
      <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
          </div>
          <h2 class="text-sm font-bold text-slate-800">Status Bimbingan</h2>
        </div>
        <div class="p-6 space-y-5">
          <div>
            <p class="text-xs text-slate-500 font-medium">Status Saat Ini</p>
            <span class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border <?= $st === 'diterima' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' ?>">
              <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
              <?= htmlspecialchars($badgeLabel) ?>
            </span>
          </div>
          <div>
            <p class="text-xs text-slate-500 font-medium">Tahapan</p>
            <p class="mt-1 text-sm text-slate-800 font-semibold">Bimbingan Ke-<?= htmlspecialchars((string)($bimbingan['tahapan'] ?? '1')) ?></p>
          </div>
          <div class="pt-5 border-t border-slate-100">
            <p class="text-xs text-slate-500 font-medium">Dosen Pembimbing</p>
            <p class="mt-1 text-sm text-slate-800"><?= htmlspecialchars($dosenGelar ?: 'Belum Ditentukan') ?></p>
            <?php if (!empty($bimbingan['dosen_nidn']) || !empty($bimbingan['dosen_nip'])): ?>
              <p class="mt-0.5 text-xs text-slate-500">
                <?= !empty($bimbingan['dosen_nidn']) ? 'NIDN: ' . htmlspecialchars($bimbingan['dosen_nidn']) : '' ?>
                <?= (!empty($bimbingan['dosen_nidn']) && !empty($bimbingan['dosen_nip'])) ? ' • ' : '' ?>
                <?= !empty($bimbingan['dosen_nip']) ? 'NIP: ' . htmlspecialchars($bimbingan['dosen_nip']) : '' ?>
              </p>
            <?php endif; ?>
          </div>
          <div class="grid grid-cols-2 gap-4 pt-5 border-t border-slate-100">
            <div>
              <p class="text-xs text-slate-500 font-medium">Tahun Ajaran</p>
              <p class="mt-1 text-sm text-slate-800"><?= htmlspecialchars($bimbingan['tahun_akademik_tahun'] ?? '-') ?></p>
            </div>
            <div>
              <p class="text-xs text-slate-500 font-medium">Semester</p>
              <p class="mt-1 text-sm text-slate-800"><?= htmlspecialchars(ucfirst((string)($bimbingan['tahun_akademik_semester'] ?? '-'))) ?></p>
            </div>
            <div class="col-span-2">
              <p class="text-xs text-slate-500 font-medium">Jenis Sidang / Bimbingan</p>
              <p class="mt-1 text-sm text-slate-800">Seminar Proposal (Sempro)</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Card Aksi -->
      <?php if ($isEditable): ?>
        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-800">Aksi</h2>
          </div>
          <div class="p-6 space-y-3">
            <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $bimbingan['id'] ?>/edit"
               class="w-full inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/50 transition-colors">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
              </svg>
              <span>Edit Bimbingan</span>
            </a>

            <?php if (($bimbingan['status'] ?? '') === 'pending'): ?>
              <form action="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $bimbingan['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data bimbingan ini?');">
                <?= Auth::csrfField() ?>
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 bg-white hover:bg-red-50 text-red-600 border border-red-300 text-sm font-semibold px-4 py-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-300 transition-colors">
                  <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    <line x1="10" y1="11" x2="10" y2="17"></line>
                    <line x1="14" y1="11" x2="14" y2="17"></line>
                  </svg>
                  <span>Hapus Bimbingan</span>
                </button>
              </form>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan"
               class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition">
              Lihat Semua Log Bimbingan
            </a>
          </div>
        </section>
      <?php endif; ?>

    </aside>

  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'bimbingan-sempro';
$title = 'Bimbingan Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$statusBadges = [
    'pending'   => 'bg-amber-50 text-amber-700 border-amber-200 ring-amber-600/20',
    'diterima'  => 'bg-emerald-50 text-emerald-700 border-emerald-200 ring-emerald-600/20',
    'ditolak'   => 'bg-red-50 text-red-700 border-red-200 ring-red-600/20',
    'dibatalkan'=> 'bg-slate-50 text-slate-700 border-slate-200 ring-slate-600/20',
];
$statusLabels = [
    'pending'   => 'Menunggu',
    'diterima'  => 'Diterima',
    'ditolak'   => 'Ditolak',
    'dibatalkan'=> 'Dibatalkan',
];
?>

<div class="space-y-6 max-w-7xl mx-auto font-sans">

  <!-- 1. Header Halaman -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-xl font-bold text-slate-800 tracking-tight">Bimbingan Seminar Proposal</h1>
      <p class="text-sm text-slate-500 mt-1">Daftar riwayat dan pengajuan log bimbingan seminar proposal Anda.</p>
    </div>

    <!-- Tombol Tambah Bimbingan -->
    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-xl px-4 py-2.5 shadow-sm transition-colors duration-150 shrink-0">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Ajukan Bimbingan</span>
    </a>
  </div>

  <!-- Flash Notifications -->
  <?php if (!empty($success)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-2.5">
        <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-2.5">
        <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <!-- Ringkasan Informasi Tugas Akhir & Pembimbing -->
  <?php if (!empty($tugasAkhir)): ?>
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="min-w-0">
        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Judul Penelitian</span>
        <h2 class="text-base font-bold text-slate-800 truncate mt-0.5"><?= htmlspecialchars($tugasAkhir['judul'] ?? '-') ?></h2>
        <div class="flex flex-wrap items-center gap-y-1 gap-x-4 text-xs text-slate-500 mt-1">
          <span>Dosen Pembimbing: <strong class="text-slate-700"><?= htmlspecialchars($tugasAkhir['dosen_nama'] ?? 'Belum Ditentukan') ?></strong></span>
          <span class="text-slate-300 hidden sm:inline">&bull;</span>
          <span>Tahun Akademik: <strong class="text-slate-700"><?= htmlspecialchars(($tugasAkhir['tahun_akademik_tahun'] ?? '-') . ' / ' . ucfirst((string) ($tugasAkhir['tahun_akademik_semester'] ?? '-'))) ?></strong></span>
        </div>
      </div>
      <div class="shrink-0 flex items-center gap-2">
        <span class="text-xs text-slate-500 font-medium bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
          Total Bimbingan: <strong class="text-slate-800"><?= count($bimbinganList) ?></strong>
        </span>
      </div>
    </div>
  <?php endif; ?>

  <!-- 2. Tabel Bimbingan (Sesuai Spesifikasi) -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
          <tr>
            <th scope="col" class="py-3.5 px-4 text-center font-semibold w-14">No</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Topik Bimbingan</th>
            <th scope="col" class="py-3.5 px-6 font-semibold whitespace-nowrap">Tanggal Bimbingan</th>
            <th scope="col" class="py-3.5 px-4 text-center font-semibold w-24">Tahapan</th>
            <th scope="col" class="py-3.5 px-6 text-center font-semibold w-32">File Lampiran</th>
            <th scope="col" class="py-3.5 px-6 text-right font-semibold w-48">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (empty($bimbinganList)): ?>
            <tr>
              <td colspan="6" class="py-12 px-6 text-center text-slate-400">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <p class="text-sm font-medium text-slate-600">Belum ada data bimbingan seminar proposal.</p>
                <p class="text-xs text-slate-400 mt-1">Klik tombol "Ajukan Bimbingan" di atas untuk membuat log bimbingan baru.</p>
              </td>
            </tr>
          <?php else: ?>
            <?php $no = 0; foreach ($bimbinganList as $row): $no++; ?>
              <?php
                $tglFormatted = !empty($row['tanggal_bimbingan']) && strtotime((string)$row['tanggal_bimbingan']) !== false
                    ? date('d/m/Y H:i', strtotime((string)$row['tanggal_bimbingan']))
                    : '-';
                $st = (string)($row['status'] ?? 'pending');
                $badgeClass = $statusBadges[$st] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                $badgeLabel = $statusLabels[$st] ?? ucfirst($st);
                $isEditable = ($st !== 'diterima');
              ?>
              <tr class="hover:bg-slate-50/50 transition-colors">
                <!-- No -->
                <td class="py-4 px-4 text-center text-slate-500 font-medium">
                  <?= $no ?>
                </td>

                <!-- Topik Bimbingan -->
                <td class="py-4 px-6">
                  <div class="font-semibold text-slate-800 leading-snug">
                    <?= htmlspecialchars($row['topik_bimbingan'] ?? '-') ?>
                  </div>
                  <div class="mt-1 flex items-center gap-2">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border <?= $badgeClass ?>">
                      <?= htmlspecialchars($badgeLabel) ?>
                    </span>
                    <?php if (!empty($row['catatan'])): ?>
                      <span class="text-xs text-slate-400 truncate max-w-xs" title="<?= htmlspecialchars($row['catatan']) ?>">
                        Catatan: <?= htmlspecialchars($row['catatan']) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </td>

                <!-- Tanggal Bimbingan (format: dd/mm/yyyy hh:ii) -->
                <td class="py-4 px-6 whitespace-nowrap text-slate-700 font-medium">
                  <?= htmlspecialchars($tglFormatted) ?>
                </td>

                <!-- Tahapan -->
                <td class="py-4 px-4 text-center">
                  <span class="inline-flex items-center justify-center h-7 w-7 rounded-lg bg-slate-100 text-xs font-bold text-slate-700">
                    <?= htmlspecialchars((string)($row['tahapan'] ?? '1')) ?>
                  </span>
                </td>

                <!-- File Lampiran -->
                <td class="py-4 px-6 text-center whitespace-nowrap">
                  <?php if (!empty($row['file_lampiran'])): ?>
                    <a href="<?= htmlspecialchars($row['file_lampiran']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:text-primaryhover underline-offset-2 hover:underline">
                      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                      <span>Lihat</span>
                    </a>
                  <?php else: ?>
                    <span class="text-xs text-slate-400">-</span>
                  <?php endif; ?>
                </td>

                <!-- Aksi: Detail, Update, Delete -->
                <td class="py-4 px-6 text-right whitespace-nowrap">
                  <div class="inline-flex items-center justify-end gap-2">
                    <!-- Detail -->
                    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $row['id'] ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors" title="Lihat Detail Bimbingan">
                      Detail
                    </a>

                    <?php if ($isEditable): ?>
                      <!-- Update -->
                      <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $row['id'] ?>/edit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-primary hover:bg-primary/5 hover:border-primary transition-colors" title="Edit Bimbingan">
                        Update
                      </a>

                      <!-- Delete -->
                      <form action="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $row['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus bimbingan ini?');">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors" title="Hapus Bimbingan">
                          Delete
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>


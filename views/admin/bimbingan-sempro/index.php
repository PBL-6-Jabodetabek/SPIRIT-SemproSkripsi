<?php
$currentTipe = str_contains((string) ($basePath ?? ''), 'skripsi') ? 'skripsi' : 'sempro';
$page = 'bimbingan';
$jenisLabel = $currentTipe === 'skripsi' ? 'Skripsi' : 'Proposal';
$title = 'Manajemen Bimbingan ' . $jenisLabel . ' - SPIRIT Academic';
$bimbinganRoute = rtrim((string) ($basePath ?? ($currentTipe === 'skripsi' ? '/admin/skripsi/bimbingan' : '/admin/sempro/bimbingan')), '/');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$filters = is_array($filters ?? null) ? $filters : [];
$rows = is_array($requests ?? null) ? $requests : [];

$statusBadge = static function (string $status): string {
    return match (strtolower($status)) {
        'diterima' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        default    => 'bg-amber-50 text-amber-700 border-amber-200',
    };
};
$statusLabel = static fn (string $status): string => ucfirst(strtolower($status ?: 'pending'));
$formatDate = static function (?string $value): string {
    if (!$value) return '-';
    $ts = strtotime($value);
    return $ts ? date('d M Y', $ts) : '-';
};
$dosenName = static function (array $row): string {
    $gelarDepan = trim((string) ($row['gelar_depan'] ?? ''));
    $nama = trim((string) ($row['dosen_nama'] ?? ''));
    $gelarBelakang = trim((string) ($row['gelar_belakang'] ?? ''));
    return trim(($gelarDepan !== '' ? $gelarDepan . ' ' : '') . ($nama !== '' ? $nama : '-') . ($gelarBelakang !== '' ? ', ' . $gelarBelakang : ''));
};
?>

<div class="space-y-6 max-w-7xl mx-auto">

  <!-- 1. Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
      </div>
      <div>
        <h1 class="text-xl font-bold text-slate-800 tracking-tight">Bimbingan <?= $escape($jenisLabel) ?></h1>
        <p class="text-sm text-slate-500 mt-0.5">Kelola data bimbingan mahasiswa untuk tahap <?= $escape(strtolower($jenisLabel)) ?>.</p>
      </div>
    </div>
    <a href="<?= BASE_URL . $bimbinganRoute ?>/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm transition-colors duration-150 shrink-0 focus:outline-none focus:ring-2 focus:ring-primary/50">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Tambah Bimbingan</span>
    </a>
  </div>

  <!-- 2. Flash Messages -->
  <?php if (!empty($success)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="status">
      <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
      <span><?= $escape($success) ?></span>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="alert">
      <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
      <span><?= $escape($error) ?></span>
    </div>
  <?php endif; ?>

  <!-- 3. Filter Card -->
  <form method="get" action="<?= BASE_URL . $bimbinganRoute ?>" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="lg:col-span-2">
        <label for="filter-nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mahasiswa / Dosen</label>
        <div class="relative">
          <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
          </span>
          <input id="filter-nama" type="search" name="nama" value="<?= $escape($filters['nama'] ?? '') ?>" placeholder="Cari nama mahasiswa, NIM, atau dosen..."
                 class="block w-full pl-10 pr-4 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm">
        </div>
      </div>
      <div>
        <label for="filter-tanggal" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Tanggal</label>
        <input id="filter-tanggal" type="date" name="tanggal" value="<?= $escape($filters['tanggal'] ?? '') ?>"
               class="block w-full px-3 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-700 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm">
      </div>
      <div>
        <label for="filter-tahapan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Tahapan</label>
        <input id="filter-tahapan" type="number" min="1" name="tahapan" value="<?= $escape($filters['tahapan'] ?? '') ?>" placeholder="Semua"
               class="block w-full px-3 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm">
      </div>
    </div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-4 pt-4 border-t border-slate-100">
      <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-semibold text-slate-500 bg-slate-50 px-3 py-2 rounded-lg border border-slate-200">
        Total Data: <b class="text-slate-800"><?= count($rows) ?></b> bimbingan
      </span>
      <div class="flex items-center justify-end gap-2">
        <a href="<?= BASE_URL . $bimbinganRoute ?>" class="inline-flex items-center justify-center px-4 py-2.5 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition">Reset</a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/50 transition-colors">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
          Terapkan Filter
        </button>
      </div>
    </div>
  </form>

  <!-- 4. Table Card -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
          <tr>
            <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Mahasiswa</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Dosen Pembimbing</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Tahap</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Status</th>
            <th scope="col" class="py-3.5 px-6 font-semibold text-right w-40">Aksi</th>
          </tr>
        </thead>
        <tbody id="bimbingan-rows" class="divide-y divide-slate-100">
          <?php if (empty($rows)): ?>
            <tr>
              <td colspan="6" class="py-14 px-6 text-center">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <p class="text-sm font-semibold text-slate-600">Belum ada data bimbingan.</p>
                <p class="text-xs text-slate-400 mt-1">Data bimbingan akan muncul di sini setelah ditambahkan.</p>
              </td>
            </tr>
          <?php else: ?>
          <?php foreach ($rows as $index => $row): ?>
            <?php
              $id = (string) ($row['id'] ?? '');
              $status = (string) ($row['status'] ?? 'pending');
              $search = implode(' ', [
                  (string) ($row['mahasiswa_nama'] ?? ''),
                  (string) ($row['nim'] ?? ''),
                  (string) ($row['dosen_nama'] ?? ''),
                  (string) ($row['lokasi'] ?? ''),
                  (string) ($row['tujuan'] ?? ''),
                  (string) ($row['hasil'] ?? ''),
                  (string) ($row['judul_penelitian'] ?? ''),
              ]);
            ?>
            <tr data-bimbingan-row data-search="<?= $escape($search) ?>" class="hover:bg-slate-50/60 transition-colors">
              <td class="py-4 px-4 text-center text-slate-500 font-medium" data-row-number><?= $index + 1 ?></td>
              <td class="py-4 px-6">
                <div class="font-semibold text-slate-800"><?= $escape($row['mahasiswa_nama'] ?? '-') ?></div>
                <div class="text-xs text-slate-400 mt-0.5">NIM <?= $escape($row['nim'] ?? '-') ?><?= !empty($row['kelas']) ? ' · ' . $escape($row['kelas']) : '' ?></div>
              </td>
              <td class="py-4 px-6">
                <div class="text-slate-700 font-medium"><?= $escape($dosenName($row)) ?></div>
                <div class="text-xs text-slate-400 mt-0.5 truncate max-w-56" title="<?= $escape($row['judul_penelitian'] ?? '') ?>"><?= $escape($row['judul_penelitian'] ?? '-') ?></div>
              </td>
              <td class="py-4 px-6 whitespace-nowrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20">
                  Tahap <?= $escape($row['tahapan'] ?? '-') ?>
                </span>
                <div class="text-xs text-slate-400 mt-1"><?= $escape($formatDate($row['tanggal_bimbingan'] ?? null)) ?></div>
              </td>
              <td class="py-4 px-6 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?= $statusBadge($status) ?>">
                  <?= $escape($statusLabel($status)) ?>
                </span>
              </td>
              <td class="py-4 px-6 text-right whitespace-nowrap">
                <div class="inline-flex items-center justify-end gap-1">
                  <?php if ($id !== ''): ?>
                    <a href="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($id) ?>" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors" title="Lihat Detail">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </a>
                    <a href="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($id) ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors" title="Edit Bimbingan">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    </a>
                    <form action="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($id) ?>/delete" method="POST" class="inline" onsubmit="return confirm('Hapus bimbingan ini?')">
                      <?= Auth::csrfField() ?>
                      <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Bimbingan">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-xs text-slate-400">-</span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr id="empty-row" class="hidden">
            <td colspan="6" class="py-14 px-6 text-center">
              <p class="text-sm font-semibold text-slate-600">Tidak ada data bimbingan yang cocok.</p>
              <p class="text-xs text-slate-400 mt-1">Coba gunakan kata kunci pencarian yang lain.</p>
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="px-6 py-4 border-t border-slate-200 bg-white flex flex-col sm:flex-row items-center justify-between gap-3">
      <p class="text-xs text-slate-500" id="pagination-info">Menampilkan <?= count($rows) ?> data bimbingan <?= $escape(strtolower($jenisLabel)) ?>.</p>
      <span class="text-xs text-slate-400">Terakhir diperbarui: <?= date('d M Y') ?></span>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

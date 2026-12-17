<?php
$title = 'Akun Mahasiswa - SPIRIT Academic';
$page  = 'mahasiswa';
require_once __DIR__ . '/../../layout/header.php';

$statusFilter = (string) ($status ?? 'aktif');
$selectedProdiId = (string) ($prodiId ?? '');
$prodiOptions = is_array($prodiList ?? null) ? $prodiList : [];

$buildPageUrl = function (int $targetPage) use ($search, $perPage, $statusFilter, $selectedProdiId): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) {
        $params['q'] = $search;
    }
    if ($statusFilter !== 'aktif') {
        $params['status'] = $statusFilter;
    }
    if ($selectedProdiId !== '') {
        $params['prodi_id'] = $selectedProdiId;
    }
    if ((int) $perPage !== 10) {
        $params['per_page'] = $perPage;
    }

    return BASE_URL . '/admin/mahasiswa?' . http_build_query($params);
};

$currentPage = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalDataValue = (int) ($totalData ?? 0);
$totalPagesValue = (int) ($totalPages ?? 1);
$startIndex = ($currentPage - 1) * $perPageValue;
?>

<div class="space-y-6 max-w-7xl mx-auto">

  <!-- Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-3">
      <h1 class="text-xl font-bold text-slate-800 tracking-tight">Akun Mahasiswa</h1>
      <span class="text-sm text-slate-400 pl-3.5 border-l border-slate-200 font-medium hidden sm:inline-block">
        <?= htmlspecialchars($activeTaText ?? 'Data Master', ENT_QUOTES, 'UTF-8') ?>
      </span>
    </div>

    <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
      Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> Mahasiswa
    </div>
  </div>

  <!-- Flash Notifications -->
  <?php if (!empty($success) || !empty($successDelete)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-sm">
      <div class="flex items-center gap-2">
        <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($successDelete ?: $success) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium shadow-sm">
      <div class="flex items-center gap-2">
        <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414-1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <!-- Toolbar -->
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <form action="<?= BASE_URL ?>/admin/mahasiswa" method="GET" class="flex w-full min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center">
      <?php if ($perPageValue !== 10): ?>
        <input type="hidden" name="per_page" value="<?= $perPageValue ?>">
      <?php endif; ?>
      <div class="relative w-full min-w-0 sm:flex-1">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
        </div>
        <input
          type="text"
          name="q"
          value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>"
          placeholder="Cari Nama/NIM..."
          aria-label="Cari mahasiswa berdasarkan nama, NIM, email, atau prodi"
          class="block h-10 w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
        >
      </div>

      <div class="w-full sm:w-40 sm:shrink-0">
        <select
          name="status"
          aria-label="Filter status akun"
          onchange="this.form.submit()"
          class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
        >
          <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
          <option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
          <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua Status</option>
        </select>
      </div>

      <div class="w-full sm:w-56 sm:shrink-0">
        <select
          name="prodi_id"
          aria-label="Filter program studi"
          onchange="this.form.submit()"
          class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
        >
          <option value="">Semua Prodi</option>
          <?php foreach ($prodiOptions as $prodiOpt): ?>
            <?php $pId = (string) ($prodiOpt['id'] ?? ''); ?>
            <option value="<?= htmlspecialchars($pId, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedProdiId === $pId ? 'selected' : '' ?>>
              <?= htmlspecialchars((string) ($prodiOpt['nama_prodi'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="flex shrink-0 items-center gap-2">
        <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
        <a href="<?= BASE_URL ?>/admin/mahasiswa" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
      </div>
    </form>

    <a href="<?= BASE_URL ?>/admin/mahasiswa/create" class="inline-flex h-10 items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2 shadow-sm transition-colors duration-150 shrink-0 focus:outline-none focus:ring-2 focus:ring-primary/40">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Tambah Mahasiswa</span>
    </a>
  </div>

  <!-- Table Card -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
          <tr>
            <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Nama Mahasiswa</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">NIM</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Prodi</th>
            <th scope="col" class="py-3.5 px-6 font-semibold text-center">Status</th>
            <th scope="col" class="py-3.5 px-6 font-semibold text-right w-44">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (empty($mahasiswaList)): ?>
            <tr>
              <td colspan="6" class="py-12 px-6 text-center text-slate-400">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                </svg>
                <p class="text-sm font-medium text-slate-600">Tidak ada data mahasiswa yang ditemukan.</p>
                <p class="text-xs text-slate-400 mt-1">Coba gunakan kata kunci pencarian yang lain atau tambahkan mahasiswa baru.</p>
              </td>
            </tr>
          <?php else: ?>
            <?php $no = $startIndex; ?>
            <?php foreach ($mahasiswaList as $mhs): ?>
              <?php $no++; ?>
              <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $no ?></td>
                <td class="py-4 px-6">
                  <div class="font-semibold text-slate-800"><?= htmlspecialchars($mhs['nama_lengkap']) ?></div>
                  <div class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($mhs['email'] ?? '-') ?></div>
                </td>
                <td class="py-4 px-6 text-slate-800 font-medium"><?= htmlspecialchars($mhs['nim'] ?? '-') ?></td>
                <td class="py-4 px-6">
                  <div class="text-slate-700"><?= htmlspecialchars($mhs['nama_prodi'] ?? '-') ?></div>
                </td>
                <td class="py-4 px-6 text-center whitespace-nowrap">
                  <?php if (!empty($mhs['is_active'])): ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 border border-emerald-200">
                      Aktif
                    </span>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                      Tidak Aktif
                    </span>
                  <?php endif; ?>
                </td>
                <td class="py-4 px-6 text-right whitespace-nowrap">
                  <div class="inline-flex items-center justify-end gap-3">
                    <a href="<?= BASE_URL ?>/admin/mahasiswa/<?= $mhs['id'] ?>/detail"
                       class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30"
                       title="Lihat Detail"
                       aria-label="Lihat detail mahasiswa <?= htmlspecialchars((string) ($mhs['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/mahasiswa/<?= $mhs['id'] ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit Akun Mahasiswa" aria-label="Edit akun mahasiswa <?= htmlspecialchars((string) ($mhs['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                      </svg>
                    </a>
                    <form action="<?= BASE_URL ?>/admin/mahasiswa/<?= $mhs['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data mahasiswa ini?');">
                      <?= Auth::csrfField() ?>
                      <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-red-300" title="Hapus Akun Mahasiswa" aria-label="Hapus akun mahasiswa <?= htmlspecialchars((string) ($mhs['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <polyline points="3 6 5 6 21 6"></polyline>
                          <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                          <line x1="10" y1="11" x2="10" y2="17"></line>
                          <line x1="14" y1="11" x2="14" y2="17"></line>
                        </svg>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPagesValue > 1 || $totalDataValue > 0): ?>
      <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
        <p class="text-xs text-slate-500">
          Menampilkan
          <span class="font-semibold text-slate-700"><?= !empty($mahasiswaList) ? $startIndex + 1 : 0 ?></span>
          -
          <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span>
          dari
          <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span>
          data mahasiswa
        </p>

        <?php if ($totalPagesValue > 1): ?>
          <nav class="inline-flex items-center gap-1">
            <?php if ($currentPage > 1): ?>
              <a href="<?= $buildPageUrl($currentPage - 1) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">Sebelumnya</a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">Sebelumnya</span>
            <?php endif; ?>

            <?php
            $startPage = max(1, $currentPage - 2);
            $endPage = min($totalPagesValue, $currentPage + 2);
            ?>

            <?php if ($startPage > 1): ?>
              <a href="<?= $buildPageUrl(1) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">1</a>
              <?php if ($startPage > 2): ?>
                <span class="px-1 text-slate-400 text-xs">&hellip;</span>
              <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
              <?php if ($i === $currentPage): ?>
                <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold shadow-sm"><?= $i ?></span>
              <?php else: ?>
                <a href="<?= $buildPageUrl($i) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"><?= $i ?></a>
              <?php endif; ?>
            <?php endfor; ?>

            <?php if ($endPage < $totalPagesValue): ?>
              <?php if ($endPage < $totalPagesValue - 1): ?>
                <span class="px-1 text-slate-400 text-xs">&hellip;</span>
              <?php endif; ?>
              <a href="<?= $buildPageUrl($totalPagesValue) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $totalPagesValue ?></a>
            <?php endif; ?>

            <?php if ($currentPage < $totalPagesValue): ?>
              <a href="<?= $buildPageUrl($currentPage + 1) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">Selanjutnya</a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">Selanjutnya</span>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

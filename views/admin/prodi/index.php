<?php
$page  = 'prodi';
$title = 'Program Studi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$currentPage     = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue    = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue  = max(0, (int) ($totalData ?? 0));
$startIndex      = ($currentPage - 1) * $perPageValue;

// Helper function untuk generate URL pagination
$buildPageUrl = function (int $targetPage) use ($search, $perPageValue): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) {
        $params['q'] = $search;
    }
    if ($perPageValue !== 10) {
        $params['per_page'] = $perPageValue;
    }
    return BASE_URL . '/admin/prodi?' . http_build_query($params);
};
?>

<div class="space-y-6 max-w-7xl mx-auto">

    <!-- 1. Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Program Studi</h1>
            <span class="text-sm text-slate-400 pl-3.5 border-l border-slate-200 font-medium hidden sm:inline-block">
                <?= htmlspecialchars($activeTaText ?? 'Data Master', ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>

        <!-- Total Data Badge -->
        <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
            Total Data: <span class="font-bold text-slate-800"><?= (int) ($totalData ?? 0) ?></span> Prodi
        </div>
    </div>

    <!-- Flash Notifications -->
    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. Toolbar (Search & Add Button) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <!-- Search Bar -->
        <form action="<?= BASE_URL ?>/admin/prodi" method="GET" class="flex w-full min-w-0 flex-1 items-center gap-2">
            <?php if (!empty($perPage) && (int) $perPage !== 10): ?>
                <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
            <?php endif; ?>
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>
            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search ?? '') ?>"
                placeholder="Cari Kode/Nama Prodi..."
                class="block w-full pl-3.5 pr-3.5 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm">

        <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <a href="<?= BASE_URL ?>/admin/prodi" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
        </form>

        <!-- Tombol + Tambah Prodi -->
        <a href="<?= BASE_URL ?>/admin/prodi/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm transition-colors duration-150 shrink-0">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tambah Prodi</span>
        </a>
    </div>

    <!-- 3. Card Container Tabel -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <!-- Header Tabel -->
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Kode Prodi</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Nama Prodi</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Jenjang</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold text-right w-44">Aksi</th>
                    </tr>
                </thead>

                <!-- Baris Tabel -->
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($prodiList)): ?>
                        <tr>
                            <td colspan="5" class="py-12 px-6 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                                </svg>
                                <p class="text-sm font-medium text-slate-600">Tidak ada data program studi yang ditemukan.</p>
                                <p class="text-xs text-slate-400 mt-1">Coba gunakan kata kunci pencarian yang lain atau tambahkan program studi baru.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = $startIndex; ?>
                        <?php foreach ($prodiList as $p): ?>
                            <?php $no++; ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <!-- No -->
                                <td class="py-4 px-4 text-center text-slate-500 font-medium">
                                    <?= $no ?>
                                </td>

                                <!-- Kode Prodi -->
                                <td class="py-4 px-6">
                                    <span class="font-semibold text-slate-800 font-mono"><?= htmlspecialchars($p['kode_prodi'] ?? '-') ?></span>
                                </td>

                                <!-- Nama Prodi -->
                                <td class="py-4 px-6">
                                    <div class="font-semibold text-slate-800"><?= htmlspecialchars($p['nama_prodi'] ?? '-') ?></div>
                                </td>

                                <!-- Jenjang -->
                                <td class="py-4 px-6 text-slate-700">
                                    <?= htmlspecialchars($p['jenjang'] ?? '-') ?>
                                </td>

                                <!-- Aksi -->
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-3">
                                        <a href="<?= BASE_URL ?>/admin/prodi/<?= $p['id'] ?>/detail"
                                            class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30"
                                            title="Lihat Detail"
                                            aria-label="Lihat detail prodi <?= htmlspecialchars($p['nama_prodi'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>

                                        <!-- Tombol Edit: Icon Pensil -->
                                        <a href="<?= BASE_URL ?>/admin/prodi/<?= $p['id'] ?>/edit"
                                            class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30"
                                            title="Edit Program Studi"
                                            aria-label="Edit prodi <?= htmlspecialchars($p['nama_prodi'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                        </a>

                                        <!-- Tombol Hapus: Icon Tempat Sampah -->
                                        <form action="<?= BASE_URL ?>/admin/prodi/<?= $p['id'] ?>/delete"
                                            method="POST"
                                            class="inline"
                                            data-confirm="Apakah Anda yakin ingin menghapus program studi <?= htmlspecialchars($p['nama_prodi'] ?? '', ENT_QUOTES, 'UTF-8') ?>?">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-red-300" title="Hapus Program Studi" aria-label="Hapus prodi <?= htmlspecialchars($p['nama_prodi'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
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

        <!-- 5. Pagination (Di Bagian Bawah Card Tabel) -->
        <?php if (($totalPages ?? 1) > 1 || !empty($totalData)): ?>
            <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <!-- Informasi Data -->
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold text-slate-700"><?= !empty($prodiList) ? $startIndex + 1 : 0 ?></span> - <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span> dari <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span> data program studi
                </p>

                <!-- Navigasi Halaman -->
                <?php if ($totalPagesValue > 1): ?>
                    <nav class="inline-flex items-center gap-1">
                        <!-- Tombol Previous -->
                        <?php if ($currentPage > 1): ?>
                            <a href="<?= $buildPageUrl($currentPage - 1) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                Sebelumnya
                            </a>
                        <?php else: ?>
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">
                                Sebelumnya
                            </span>
                        <?php endif; ?>

                        <!-- Nomor Halaman -->
                        <?php
                        $startPage = max(1, $currentPage - 2);
                        $endPage   = min($totalPagesValue, $currentPage + 2);
                        ?>

                        <?php if ($startPage > 1): ?>
                            <a href="<?= $buildPageUrl(1) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">1</a>
                            <?php if ($startPage > 2): ?>
                                <span class="px-1 text-slate-400 text-xs">&hellip;</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <?php if ($i === $currentPage): ?>
                                <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold shadow-sm">
                                    <?= $i ?>
                                </span>
                            <?php else: ?>
                                <a href="<?= $buildPageUrl($i) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                    <?= $i ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($endPage < $totalPagesValue): ?>
                            <?php if ($endPage < $totalPagesValue - 1): ?>
                                <span class="px-1 text-slate-400 text-xs">&hellip;</span>
                            <?php endif; ?>
                            <a href="<?= $buildPageUrl($totalPagesValue) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $totalPagesValue ?></a>
                        <?php endif; ?>

                        <!-- Tombol Next -->
                        <?php if ($currentPage < $totalPagesValue): ?>
                            <a href="<?= $buildPageUrl($currentPage + 1) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                Selanjutnya
                            </a>
                        <?php else: ?>
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">
                                Selanjutnya
                            </span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

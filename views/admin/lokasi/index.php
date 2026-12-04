<?php
$page  = 'lokasi';
$title = 'Manajemen Lokasi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$lokasiList      = $lokasiList ?? [];
$currentPage     = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue    = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue  = max(0, (int) ($totalData ?? count($lokasiList)));
$startIndex      = ($currentPage - 1) * $perPageValue;
$url             = BASE_URL . '/admin/lokasi';

$pageUrl = fn (int $number) => $url . '?' . http_build_query(array_filter([
    'page'     => $number,
    'q'        => $search ?? null,
    'per_page' => $perPageValue !== 10 ? $perPageValue : null,
]));
?>

<div class="space-y-6 max-w-7xl mx-auto font-sans">
    <!-- Header halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Manajemen Lokasi</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola lokasi pelaksanaan seminar proposal dan sidang skripsi.</p>
        </div>
        <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
            Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> Lokasi
        </div>
    </div>

    <!-- Flash Notifications -->
    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="status">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="alert">
            <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-.75-11a.75.75 0 011.5 0v4a.75.75 0 01-1.5 0V7zm.75 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Toolbar: Search & Tambah Lokasi -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form action="<?= $url ?>" method="GET" class="flex w-full min-w-0 flex-1 items-center gap-2">
            <?php if ($perPageValue !== 10): ?>
                <input type="hidden" name="per_page" value="<?= $perPageValue ?>">
            <?php endif; ?>

            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>

            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search ?? '') ?>"
                placeholder="Cari gedung atau ruangan..."
                class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">


        <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <a href="<?= $url ?>" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
        </form>

        <a href="<?= $url ?>/create" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tambah Lokasi</span>
        </a>
    </div>

    <!-- Card tabel -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Gedung</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Ruangan</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Jenis Pelaksanaan</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Link / Tautan</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold text-right w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($lokasiList)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-600">Tidak ada data lokasi.</p>
                                <p class="mt-1 text-xs text-slate-400">Coba ubah kata kunci pencarian atau tambahkan lokasi baru.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lokasiList as $index => $lokasi): ?>
                            <?php
                            $jenis = strtolower((string)($lokasi['jenis_pelaksanaan'] ?? ''));
                            $isDaring = ($jenis === 'daring' || ($lokasi['tipe'] ?? '') === 'Online');
                            $linkVal = $lokasi['link'] ?? ($lokasi['keterangan'] ?? null);
                            $gedungVal = $lokasi['gedung'] ?? ($lokasi['nama'] ?? '-');
                            $ruanganVal = $lokasi['ruangan'] ?? '-';
                            ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $startIndex + $index + 1 ?></td>
                                <td class="py-4 px-6 font-semibold text-slate-800"><?= htmlspecialchars((string)$gedungVal) ?></td>
                                <td class="py-4 px-6 text-slate-700"><?= htmlspecialchars((string)$ruanganVal) ?></td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $isDaring ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                        <span class="w-1.5 h-1.5 rounded-full <?= $isDaring ? 'bg-blue-500' : 'bg-emerald-500' ?>" aria-hidden="true"></span>
                                        <?= $isDaring ? 'Daring' : 'Luring' ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-slate-600">
                                    <?php
                                    $linkScheme = strtolower((string) parse_url((string) $linkVal, PHP_URL_SCHEME));
                                    $isSafeLink = !empty($linkVal) && in_array($linkScheme, ['http', 'https'], true);
                                    ?>
                                    <?php if ($isSafeLink): ?>
                                        <a href="<?= htmlspecialchars((string)$linkVal, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-medium text-primary underline decoration-primary/40 underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-sm">
                                            Buka tautan rapat <span aria-hidden="true">↗</span>
                                        </a>
                                    <?php elseif (!empty($linkVal)): ?>
                                        <span class="text-xs text-red-600 font-medium">Tautan tidak valid</span>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-3">
                                        <a href="<?= $url ?>/<?= (int)$lokasi['id'] ?>/detail" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30" title="Lihat Detail" aria-label="Lihat detail lokasi">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </a>
                                        <a href="<?= $url ?>/<?= (int)$lokasi['id'] ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit Lokasi" aria-label="Edit lokasi">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                        </a>
                                        <form action="<?= $url ?>/<?= (int)$lokasi['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus lokasi ini?')" class="inline">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-red-300" title="Hapus Lokasi" aria-label="Hapus lokasi">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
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
        <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs text-slate-500">
                Menampilkan <span class="font-semibold text-slate-700"><?= !empty($lokasiList) ? $startIndex + 1 : 0 ?></span>
                - <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span>
                dari <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span> data lokasi
            </p>

            <?php if ($totalPagesValue > 1): ?>
                <nav class="inline-flex items-center gap-1" aria-label="Pagination">
                    <?php
                    $previousPage = max(1, $currentPage - 1);
                    $nextPage     = min($totalPagesValue, $currentPage + 1);
                    ?>
                    <a href="<?= htmlspecialchars($pageUrl($previousPage)) ?>"
                       class="flex h-8 items-center justify-center rounded-lg border border-slate-300 px-2 text-xs text-slate-600 transition hover:bg-slate-50 <?= $currentPage === 1 ? 'pointer-events-none opacity-40' : '' ?>"
                       aria-label="Halaman sebelumnya">
                        Sebelumnya
                    </a>
                    <?php for ($i = 1; $i <= $totalPagesValue; $i++): ?>
                        <?= $i === $currentPage
                            ? '<span aria-current="page" class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-xs font-bold text-white">' . $i . '</span>'
                            : '<a class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 text-xs text-slate-600 transition hover:bg-slate-50" href="' . htmlspecialchars($pageUrl($i)) . '">' . $i . '</a>' ?>
                    <?php endfor; ?>
                    <a href="<?= htmlspecialchars($pageUrl($nextPage)) ?>"
                       class="flex h-8 items-center justify-center rounded-lg border border-slate-300 px-2 text-xs text-slate-600 transition hover:bg-slate-50 <?= $currentPage === $totalPagesValue ? 'pointer-events-none opacity-40' : '' ?>"
                       aria-label="Halaman berikutnya">
                        Selanjutnya
                    </a>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

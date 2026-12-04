<?php
$page = 'topik';
$title = 'Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$currentPage = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue = max(0, (int) ($totalData ?? 0));
$startIndex = ($currentPage - 1) * $perPageValue;
$baseUrl = BASE_URL . '/admin/dosen/topik';
$searchValue = (string) ($search ?? '');
$dosenIdValue = (string) ($dosenId ?? '');
$tahunAkademikIdValue = (string) ($tahunAkademikId ?? '');
$topikList = is_array($topikList ?? null) ? $topikList : [];
$buildPageUrl = static function (int $targetPage) use ($searchValue, $dosenIdValue, $tahunAkademikIdValue, $perPageValue, $baseUrl): string {
    $params = ['page' => $targetPage];
    if ($searchValue !== '') $params['q'] = $searchValue;
    if ($dosenIdValue !== '') $params['dosen_id'] = $dosenIdValue;
    if ($tahunAkademikIdValue !== '') $params['tahun_akademik_id'] = $tahunAkademikIdValue;
    if ($perPageValue !== 10) $params['per_page'] = $perPageValue;
    return $baseUrl . '?' . http_build_query($params);
};
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-bold tracking-tight text-slate-800">Topik Dosen</h1>
            <span class="hidden border-l border-slate-200 pl-3.5 text-sm font-medium text-slate-400 sm:inline-block">Kelola topik penelitian</span>
        </div>
        <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 shadow-sm sm:self-auto">
            Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> Topik
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div role="status" class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <span><?= htmlspecialchars((string) $success) ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div role="alert" class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
            <span><?= htmlspecialchars((string) $error) ?></span>
        </div>
    <?php endif; ?>

    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-start sm:justify-between">
        <form action="<?= $baseUrl ?>" method="GET" class="grid w-full flex-1 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <label class="relative block lg:col-span-2">
                <span class="sr-only">Cari judul atau dosen</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" name="q" value="<?= htmlspecialchars($searchValue) ?>" placeholder="Cari judul atau nama dosen..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <select name="dosen_id" aria-label="Filter dosen" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <option value="">Semua Dosen</option>
                <?php foreach ($dosenList ?? [] as $dosen): ?>
                    <?php $lecturerName = trim((!empty($dosen['gelar_depan']) ? $dosen['gelar_depan'] . ' ' : '') . ($dosen['nama_lengkap'] ?? '') . (!empty($dosen['gelar_belakang']) ? ', ' . $dosen['gelar_belakang'] : '')); ?>
                    <option value="<?= htmlspecialchars((string) $dosen['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $dosenIdValue === (string) $dosen['id'] ? 'selected' : '' ?>><?= htmlspecialchars($lecturerName) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="tahun_akademik_id" aria-label="Filter tahun akademik" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <option value="">Semua Tahun Akademik</option>
                <?php foreach ($tahunAkademikList ?? [] as $academicYear): ?>
                    <?php $yearLabel = (string) $academicYear['tahun'] . '/' . ((int) $academicYear['tahun'] + 1) . ' · ' . ucfirst((string) $academicYear['semester']); ?>
                    <option value="<?= htmlspecialchars((string) $academicYear['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $tahunAkademikIdValue === (string) $academicYear['id'] ? 'selected' : '' ?>><?= htmlspecialchars($yearLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover sm:flex-none">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    Cari
                </button>
                <a href="<?= $baseUrl ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">Reset</a>
                <?php if ($perPageValue !== 10): ?><input type="hidden" name="per_page" value="<?= $perPageValue ?>"><?php endif; ?>
            </div>
        </form>
        <a href="<?= $baseUrl ?>/create" class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover sm:self-auto">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Topik
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar topik dosen">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Judul Topik</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Dosen</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Tahun Akademik</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Kuota</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!$topikList): ?>
                        <tr><td colspan="6" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-slate-600">Tidak ada topik dosen yang ditemukan.</p>
                            <p class="mt-1 text-xs text-slate-400">Ubah filter pencarian atau tambahkan topik dosen baru.</p>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($topikList as $index => $topik): ?>
                            <?php
                            $lecturerName = trim((!empty($topik['gelar_depan']) ? $topik['gelar_depan'] . ' ' : '') . ($topik['nama_lengkap'] ?? '') . (!empty($topik['gelar_belakang']) ? ', ' . $topik['gelar_belakang'] : ''));
                            $academicYearLabel = (string) ($topik['tahun_akademik'] ?? '-') . '/' . (isset($topik['tahun_akademik']) ? ((int) $topik['tahun_akademik'] + 1) : '-') . ' · ' . ucfirst((string) ($topik['semester_akademik'] ?? '-'));
                            $topicUrl = $baseUrl . '/' . rawurlencode((string) $topik['id']);
                            ?>
                            <tr class="transition-colors hover:bg-slate-50/50">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $startIndex + $index + 1 ?></td>
                                <td class="px-6 py-4"><p class="font-semibold text-slate-800"><?= htmlspecialchars((string) ($topik['judul'] ?? '-')) ?></p><p class="mt-1 line-clamp-1 text-xs text-slate-500"><?= htmlspecialchars((string) ($topik['uraian'] ?? '')) ?></p></td>
                                <td class="px-6 py-4"><p class="font-medium text-slate-700"><?= htmlspecialchars($lecturerName !== '' ? $lecturerName : '-') ?></p><?php if (!empty($topik['nama_prodi'])): ?><p class="mt-1 text-xs text-slate-400"><?= htmlspecialchars((string) $topik['nama_prodi']) ?></p><?php endif; ?></td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-700"><?= htmlspecialchars($academicYearLabel) ?></td>
                                <td class="whitespace-nowrap px-6 py-4"><p class="font-medium text-slate-700"><?= (int) ($topik['kuota_min'] ?? 0) ?>–<?= (int) ($topik['kuota_max'] ?? 0) ?></p><p class="mt-1 text-xs text-slate-400">Terisi <?= (int) ($topik['kuota_terisi'] ?? 0) ?></p></td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-3">
                                        <a href="<?= $topicUrl ?>/detail" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary" title="Lihat Detail" aria-label="Lihat detail topik"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/></svg></a>
                                        <a href="<?= $topicUrl ?>/edit" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary" title="Edit Topik" aria-label="Edit topik"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></a>
                                        <form action="<?= $topicUrl ?>/delete" method="POST" class="inline" data-confirm="Hapus topik <?= htmlspecialchars((string) ($topik['judul'] ?? ''), ENT_QUOTES, 'UTF-8') ?>?">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600" title="Hapus Topik" aria-label="Hapus topik"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPagesValue > 1 || $totalDataValue > 0): ?>
            <div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 bg-white px-6 py-4 sm:flex-row">
                <p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700"><?= $topikList ? $startIndex + 1 : 0 ?></span> - <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span> dari <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span> data topik</p>
                <?php if ($totalPagesValue > 1): ?>
                    <nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
                        <?php if ($currentPage > 1): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage - 1), ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50">Sebelumnya</a><?php else: ?><span class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-300">Sebelumnya</span><?php endif; ?>
                        <?php $startPage = max(1, $currentPage - 2); $endPage = min($totalPagesValue, $currentPage + 2); ?>
                        <?php if ($startPage > 1): ?><a href="<?= htmlspecialchars($buildPageUrl(1), ENT_QUOTES, 'UTF-8') ?>" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">1</a><?php if ($startPage > 2): ?><span class="px-1 text-xs text-slate-400">&hellip;</span><?php endif; ?><?php endif; ?>
                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <?php if ($i === $currentPage): ?><span aria-current="page" class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-xs font-bold text-white shadow-sm"><?= $i ?></span><?php else: ?><a href="<?= htmlspecialchars($buildPageUrl($i), ENT_QUOTES, 'UTF-8') ?>" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"><?= $i ?></a><?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($endPage < $totalPagesValue): ?><?php if ($endPage < $totalPagesValue - 1): ?><span class="px-1 text-xs text-slate-400">&hellip;</span><?php endif; ?><a href="<?= htmlspecialchars($buildPageUrl($totalPagesValue), ENT_QUOTES, 'UTF-8') ?>" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $totalPagesValue ?></a><?php endif; ?>
                        <?php if ($currentPage < $totalPagesValue): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage + 1), ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50">Selanjutnya</a><?php else: ?><span class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-300">Selanjutnya</span><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

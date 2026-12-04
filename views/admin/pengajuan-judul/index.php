<?php
$page = 'pengajuan-judul';
$title = 'Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$pengajuanList = $pengajuanList ?? [];
$search = (string) ($search ?? '');
$currentPage = max(1, (int) ($currentPage ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue = max(0, (int) ($totalData ?? 0));
$startIndex = ($currentPage - 1) * $perPageValue;
$buildPageUrl = static function (int $targetPage) use ($search, $perPageValue): string {
    $params = ['page' => $targetPage];
    if ($search !== '') $params['q'] = $search;
    if ($perPageValue !== 10) $params['per_page'] = $perPageValue;
    return BASE_URL . '/admin/pengajuan-judul?' . http_build_query($params);
};
$statusLabels = [
    'pengajuan_judul' => 'Menunggu',
    'bimbingan_proposal' => 'Bimbingan Proposal',
    'seminar_proposal' => 'Seminar Proposal',
    'revisi_proposal' => 'Revisi Proposal',
    'bimbingan_skripsi' => 'Bimbingan Skripsi',
    'sidang_skripsi' => 'Sidang Skripsi',
    'revisi_skripsi' => 'Revisi Skripsi',
    'lulus' => 'Lulus',
    'tidak_lulus' => 'Tidak Lulus',
];
$statusClasses = [
    'pengajuan_judul' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'lulus' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'tidak_lulus' => 'bg-red-50 text-red-700 ring-red-600/20',
];
?>

<div class="space-y-6 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Pengajuan Judul</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola pengajuan judul tugas akhir mahasiswa.</p>
        </div>
        <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
            Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> Pengajuan
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm" role="status">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center justify-between shadow-sm" role="alert">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form action="<?= BASE_URL ?>/admin/pengajuan-judul" method="GET" class="flex w-full min-w-0 flex-1 items-center gap-2">
            <?php if ($perPageValue !== 10): ?><input type="hidden" name="per_page" value="<?= $perPageValue ?>"><?php endif; ?>
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </div>
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari judul, mahasiswa, NIM, atau topik..." class="block w-full pl-10 pr-9 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm">

        <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <a href="<?= BASE_URL ?>/admin/pengajuan-judul" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
        </form>
        <a href="<?= BASE_URL ?>/admin/pengajuan-judul/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm transition-colors shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Tambah Pengajuan</span>
        </a>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-3.5 px-4 text-center w-14">No</th>
                        <th scope="col" class="py-3.5 px-5">Judul</th>
                        <th scope="col" class="py-3.5 px-5">Mahasiswa</th>
                        <th scope="col" class="py-3.5 px-5">Topik Dosen</th>
                        <th scope="col" class="py-3.5 px-5">Jenis</th>
                        <th scope="col" class="py-3.5 px-5">Status</th>
                        <th scope="col" class="py-3.5 px-5">Tahun Akademik</th>
                        <th scope="col" class="py-3.5 px-5 text-right w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($pengajuanList)): ?>
                        <tr><td colspan="8" class="py-12 px-6 text-center">
                            <p class="text-sm font-medium text-slate-600">Belum ada pengajuan judul.</p>
                            <p class="text-xs text-slate-400 mt-1">Silakan tambahkan pengajuan baru atau ubah kata kunci pencarian.</p>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($pengajuanList as $index => $item): ?>
                            <?php
                            $id = rawurlencode((string) ($item['id'] ?? ''));
                            $status = (string) ($item['status'] ?? '');
                            $statusLabel = $statusLabels[$status] ?? ucwords(str_replace('_', ' ', $status ?: 'Belum ditentukan'));
                            $statusClass = $statusClasses[$status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/10';
                            $members = !empty($item['anggota_kelompok']) && is_array($item['anggota_kelompok'])
                                ? $item['anggota_kelompok']
                                : [[
                                    'mahasiswa_nama' => $item['mahasiswa_nama'] ?? 'Mahasiswa tidak tersedia',
                                    'nim' => $item['nim'] ?? '-',
                                ]];
                            $isGroup = !empty($item['kelompok_id']) && count($members) > 1;
                            ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $startIndex + $index + 1 ?></td>
                                <td class="py-4 px-5"><div class="font-semibold text-slate-800 min-w-52"><?= htmlspecialchars($item['judul'] ?? '-') ?></div></td>
                                <td class="py-4 px-5">
                                    <div class="space-y-2">
                                        <?php foreach ($members as $member): ?>
                                            <div>
                                                <div class="font-medium text-slate-700"><?= htmlspecialchars($member['mahasiswa_nama'] ?? 'Mahasiswa tidak tersedia') ?></div>
                                                <div class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($member['nim'] ?? '-') ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                        <?php if ($isGroup): ?><span class="inline-flex rounded-md bg-violet-50 px-2 py-1 text-xs font-semibold text-violet-700">Kelompok · <?= count($members) ?> mahasiswa</span><?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-4 px-5 text-slate-600"><span class="line-clamp-2 min-w-40"><?= htmlspecialchars($item['topik_dosen_judul'] ?? 'Topik tidak tersedia') ?></span></td>
                                <td class="py-4 px-5 text-slate-600 whitespace-nowrap"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($item['type'] ?? '-')))) ?></td>
                                <td class="py-4 px-5"><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                                <td class="py-4 px-5 text-slate-600 whitespace-nowrap"><?= htmlspecialchars(isset($item['tahun']) ? $item['tahun'] . ' / ' . ucfirst((string) ($item['semester'] ?? '-')) : '-') ?></td>
                                <td class="py-4 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="<?= BASE_URL ?>/admin/pengajuan-judul/<?= $id ?>" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors" title="Lihat Detail" aria-label="Lihat Detail">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </a>
                                        <?php if (!$isGroup): ?>
                                            <a href="<?= BASE_URL ?>/admin/pengajuan-judul/<?= $id ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors" title="Edit Pengajuan" aria-label="Edit Pengajuan">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            </a>
                                            <form action="<?= BASE_URL ?>/admin/pengajuan-judul/<?= $id ?>/delete" method="POST" class="inline" data-confirm="Yakin ingin menghapus pengajuan ini?">
                                                <?= Auth::csrfField() ?>
                                                <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Pengajuan" aria-label="Hapus Pengajuan">
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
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

        <?php if ($totalPagesValue > 1 || $totalDataValue > 0): ?>
            <div class="px-6 py-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700"><?= $totalDataValue ? $startIndex + 1 : 0 ?></span> - <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span> dari <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span> pengajuan</p>
                <?php if ($totalPagesValue > 1): ?>
                    <nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
                        <?php if ($currentPage > 1): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">Sebelumnya</a><?php else: ?><span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300">Sebelumnya</span><?php endif; ?>
                        <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPagesValue, $currentPage + 2); $i++): ?>
                            <?php if ($i === $currentPage): ?><span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold"><?= $i ?></span><?php else: ?><a href="<?= htmlspecialchars($buildPageUrl($i)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $i ?></a><?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($currentPage < $totalPagesValue): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">Selanjutnya</a><?php else: ?><span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300">Selanjutnya</span><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

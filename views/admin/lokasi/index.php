<?php
$page  = 'lokasi';
$title = 'Manajemen Lokasi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$lokasiList = $lokasiList ?? [];
?>

<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Manajemen Lokasi</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola lokasi seminar dan sidang.</p>
        </div>
        <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
            Total Data: <span class="font-bold text-slate-800"><?= count($lokasiList) ?></span> Lokasi
        </div>
    </div>

    <!-- Toolbar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <p class="text-sm text-slate-500">Daftar lokasi yang tersedia untuk pelaksanaan seminar dan sidang.</p>
        <a href="<?= BASE_URL ?>/admin/lokasi/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50 shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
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
                        <th scope="col" class="py-3.5 px-6 font-semibold">Nama Lokasi</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Tipe</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold text-right w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lokasiList as $index => $lokasi): ?>
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $index + 1 ?></td>
                            <td class="py-4 px-6"><span class="font-semibold text-slate-800"><?= htmlspecialchars($lokasi['nama']) ?></span></td>
                            <td class="py-4 px-6">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                    <span class="w-2 h-2 rounded-full <?= $lokasi['tipe'] === 'Online' ? 'bg-blue-500' : 'bg-emerald-500' ?>" aria-hidden="true"></span>
                                    <?= htmlspecialchars($lokasi['tipe']) ?>
                                </span>
                                <?php if ($lokasi['tipe'] === 'Online' && !empty($lokasi['keterangan'])): ?>
                                    <a href="<?= htmlspecialchars($lokasi['keterangan'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="mt-1 block text-xs font-medium text-primary underline decoration-primary/40 underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-sm" aria-label="Buka link <?= htmlspecialchars($lokasi['nama']) ?> di tab baru">
                                        Buka link rapat <span aria-hidden="true">↗</span>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <a href="<?= BASE_URL ?>/admin/lokasi/<?= $lokasi['id'] ?>/detail" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30" title="Lihat Detail" aria-label="Lihat <?= htmlspecialchars($lokasi['nama']) ?>">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/lokasi/<?= $lokasi['id'] ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit Lokasi" aria-label="Edit <?= htmlspecialchars($lokasi['nama']) ?>">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    </a>
                                    <button type="button" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-red-300" title="Hapus Lokasi" aria-label="Hapus <?= htmlspecialchars($lokasi['nama']) ?>">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <!-- Pagination statis untuk konsistensi tampilan referensi -->
        <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700">1 - <?= count($lokasiList) ?></span> dari <span class="font-semibold text-slate-700"><?= count($lokasiList) ?></span> data lokasi</p>
            <nav class="inline-flex items-center gap-1" aria-label="Pagination">
                <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed" aria-disabled="true">Sebelumnya</span>
                <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold shadow-sm" aria-current="page">1</span>
                <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed" aria-disabled="true">Selanjutnya</span>
            </nav>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

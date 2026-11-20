<?php
$page = 'revisi-sempro';
$title = 'Manajemen Revisi Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$list = is_array($revisiList ?? null) ? $revisiList : [];
$filters = is_array($filters ?? null) ? $filters : [];
$searchVal = (string) ($filters['search'] ?? '');
$statusVal = (string) ($filters['status'] ?? '');
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <p><?= $escape($success) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <p><?= $escape($error) ?></p>
        </div>
    <?php endif; ?>

    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Manajemen Mahasiswa</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Manajemen Revisi Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola dan pantau seluruh data revisi proposal mahasiswa dan verifikasi dosen pembimbing.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/admin/sempro/revisi/create" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primaryhover">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah Data Revisi</span>
            </a>
        </div>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="admin-revisi-heading">
        <!-- Filter Form -->
        <div class="border-b border-slate-100 p-4 sm:px-6">
            <form method="GET" action="<?= BASE_URL ?>/admin/sempro/revisi" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative w-full sm:max-w-xs">
                        <input type="text" name="search" value="<?= $escape($searchVal) ?>" placeholder="Cari mahasiswa, NIM, judul, dosen..." class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                    <div>
                        <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-auto">
                            <option value="">Semua Status</option>
                            <option value="menunggu" <?= $statusVal === 'menunggu' ? 'selected' : '' ?>>Menunggu Review</option>
                            <option value="ditolak" <?= $statusVal === 'ditolak' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                            <option value="disetujui" <?= $statusVal === 'disetujui' ? 'selected' : '' ?>>Diterima</option>
                        </select>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primaryhover">
                        Filter
                    </button>
                    <?php if ($searchVal !== '' || $statusVal !== ''): ?>
                        <a href="<?= BASE_URL ?>/admin/sempro/revisi" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Mahasiswa</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul Proposal</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Dosen Pembimbing</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Tanggal Diajukan</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($list)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">
                                Tidak ada data revisi proposal yang ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($list as $index => $row): ?>
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($row['nama_mahasiswa']) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= $escape($row['nim']) ?> · <?= $escape($row['nama_prodi'] ?? '-') ?></p>
                                </td>
                                <td class="max-w-xs px-5 py-4">
                                    <p class="line-clamp-2 font-medium leading-relaxed text-slate-700"><?= $escape($row['judul_proposal']) ?></p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-800"><?= $escape($row['dosen_lengkap']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $escape($row['tanggal_format']) ?></td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $row['status_badge'] ?>">
                                        <?= $escape($row['status_label']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= BASE_URL ?>/admin/sempro/revisi/<?= $escape($row['revisi_id']) ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50" title="Detail">
                                            Detail
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/sempro/revisi/<?= $escape($row['revisi_id']) ?>/edit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-primary shadow-sm hover:bg-primary/5" title="Edit">
                                            Edit
                                        </a>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/sempro/revisi/<?= $escape($row['revisi_id']) ?>/delete" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data revisi proposal ini?');">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm hover:bg-red-100" title="Hapus">
                                                Hapus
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
        <footer class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500 sm:px-6">
            Menampilkan <strong><?= count($list) ?></strong> data revisi seminar proposal
        </footer>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

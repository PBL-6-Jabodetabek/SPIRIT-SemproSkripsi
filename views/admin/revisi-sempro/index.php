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

<div class="mx-auto max-w-7xl space-y-6 font-sans">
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

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <form method="GET" action="<?= BASE_URL ?>/admin/sempro/revisi" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative w-full sm:flex-1">
                        <input type="text" name="search" value="<?= $escape($searchVal) ?>" placeholder="Cari mahasiswa, NIM, judul, dosen..." class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                    <div class="w-full sm:w-56 sm:shrink-0">
                        <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-700 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option value="">Semua Status</option>
                            <option value="menunggu" <?= $statusVal === 'menunggu' ? 'selected' : '' ?>>Menunggu Review</option>
                            <option value="ditolak" <?= $statusVal === 'ditolak' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                            <option value="disetujui" <?= $statusVal === 'disetujui' ? 'selected' : '' ?>>Diterima</option>
                        </select>
                    </div>
                    <div class="flex w-full gap-2 sm:w-auto sm:shrink-0">
                        <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16l-6.5 7.6v5.2l-3 1.8v-7L4 4z"></path></svg><span>Cari</span></button>
                        <a href="<?= BASE_URL ?>/admin/sempro/revisi" class="inline-flex flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 sm:flex-none">
                                Reset
                            </a>
                    </div>
                </div>
            </form>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar revisi seminar proposal">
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
                                        <a href="<?= BASE_URL ?>/admin/sempro/revisi/<?= $escape($row['revisi_id']) ?>" class="inline-flex items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300" title="Detail">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <span>Detail</span>
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/sempro/revisi/<?= $escape($row['revisi_id']) ?>/edit" class="inline-flex items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-primary shadow-sm transition hover:bg-primary/5 focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            <span>Edit</span>
                                        </a>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/sempro/revisi/<?= $escape($row['revisi_id']) ?>/delete" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data revisi proposal ini?');">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="inline-flex items-center justify-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-200" title="Hapus">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                <span>Hapus</span>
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
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

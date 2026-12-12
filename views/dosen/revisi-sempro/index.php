<?php
$page = 'revisi-sempro';
$title = 'Daftar Revisi Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$list = is_array($revisiList ?? null) ? $revisiList : [];
$filters = is_array($filters ?? null) ? $filters : [];
$searchVal = (string) ($filters['search'] ?? '');
$statusVal = (string) ($filters['status'] ?? '');

$countWaiting = 0;
$countAccepted = 0;
$countRejected = 0;
foreach ($list as $item) {
    if ($item['status_code'] === 'disetujui') {
        $countAccepted++;
    } elseif ($item['status_code'] === 'ditolak') {
        $countRejected++;
    } else {
        $countWaiting++;
    }
}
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
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Seminar Proposal</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Daftar Revisi Mahasiswa Bimbingan</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau draft revisi proposal mahasiswa bimbingan Anda, berikan persetujuan atau catatan perbaikan.</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-sm">
                <span>Total:</span> <strong class="text-slate-800"><?= count($list) ?></strong>
            </span>
            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-medium text-amber-800">
                <span>Menunggu:</span> <strong><?= $countWaiting ?></strong>
            </span>
            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-medium text-emerald-800">
                <span>Diterima:</span> <strong><?= $countAccepted ?></strong>
            </span>
        </div>
    </header>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <form method="GET" action="<?= BASE_URL ?>/dosen/sempro/revisi" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative w-full sm:flex-1">
                        <input type="text" name="search" value="<?= $escape($searchVal) ?>" placeholder="Cari nama, NIM, atau judul..." class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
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
                        <a href="<?= BASE_URL ?>/dosen/sempro/revisi" class="inline-flex flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 sm:flex-none">
                                Reset
                            </a>
                    </div>
                </div>
            </form>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar revisi proposal mahasiswa bimbingan">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Nama Mahasiswa</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul Proposal</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Tanggal Diajukan</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($list)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                Belum ada pengajuan revisi proposal mahasiswa yang ditemukan.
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
                                <td class="max-w-md px-5 py-4">
                                    <p class="line-clamp-2 font-medium leading-relaxed text-slate-700"><?= $escape($row['judul_proposal']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $escape($row['tanggal_format']) ?></td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $row['status_badge'] ?>">
                                        <?= $escape($row['status_label']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="<?= BASE_URL ?>/dosen/sempro/revisi/<?= $escape($row['revisi_id']) ?>" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                                        <span>Review</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500 sm:px-6">
            Menampilkan <strong><?= count($list) ?></strong> data pengajuan revisi proposal
        </footer>
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

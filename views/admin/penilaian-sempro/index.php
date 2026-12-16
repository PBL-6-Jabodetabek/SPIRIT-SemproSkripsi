<?php
$page = 'penilaian-sempro-admin';
$title = 'Penilaian Seminar Proposal - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/sempro/penilaian'), '/');
require_once __DIR__ . '/../../layout/header.php';

$items = is_array($items ?? null) ? $items : [];
$summary = is_array($summary ?? null) ? $summary : [
    'total'   => count($items),
    'selesai' => 0,
    'draft'   => 0,
    'belum'   => 0,
];

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$exportParams = array_filter([
    'q'      => trim((string) ($search ?? '')),
    'status' => trim((string) ($selectedStatus ?? '')),
], static fn (string $v): bool => $v !== '');
$exportQuery = $exportParams !== [] ? http_build_query($exportParams) : '';
$statusStyles = [
    'selesai' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'draft'   => 'border-amber-200 bg-amber-50 text-amber-800',
    'belum'   => 'border-slate-200 bg-slate-100 text-slate-600',
];
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="status">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penilaian Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola data penilaian seminar proposal mahasiswa. Klik tombol <strong>Detail</strong> untuk melihat rincian nilai dan hasil kelulusan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm">
                Total jadwal: <span class="font-bold text-slate-800"><?= (int) ($summary['total'] ?? count($items)) ?></span>
            </div>
            <a href="<?= BASE_URL . $baseRoute ?>/export<?= $exportQuery !== '' ? '?' . $escape($exportQuery) : '' ?>" class="inline-flex items-center justify-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition-colors hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/40">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                <span>Export Excel</span>
            </a>
            <a href="<?= BASE_URL . $baseRoute ?>/create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Penilaian
            </a>
        </div>
    </header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Selesai Dinilai</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['selesai'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Sesi telah ditutup; klik Detail untuk melihat hasil</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sedang Dinilai / Draft</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['draft'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Sesi aktif atau memiliki draft nilai tersimpan</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Belum Dinilai</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['belum'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Jadwal sempro yang belum memiliki penilaian</p>
        </section>
    </div>

    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-start sm:justify-between">
        <form method="GET" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa, NIM, judul, atau ketua penguji</span>
                <input id="q" name="q" type="search" value="<?= $escape($search ?? '') ?>" placeholder="Cari mahasiswa, NIM, judul proposal, atau ketua penguji..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-4 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <select id="status" name="status" aria-label="Filter status penilaian" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-56 sm:shrink-0">
                <option value="">Semua Status</option>
                <option value="selesai" <?= ($selectedStatus ?? '') === 'selesai' ? 'selected' : '' ?>>Selesai Dinilai</option>
                <option value="draft" <?= ($selectedStatus ?? '') === 'draft' ? 'selected' : '' ?>>Sedang Dinilai / Draft</option>
                <option value="belum" <?= ($selectedStatus ?? '') === 'belum' ? 'selected' : '' ?>>Belum Dinilai</option>
            </select>
            <div class="flex justify-end gap-2 sm:shrink-0">
                <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16l-6.5 7.6v5.2l-3 1.8v-7L4 4z"></path></svg><span>Cari</span></button>
                <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar penilaian seminar proposal">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Jadwal</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Mahasiswa / Kelompok</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul Proposal</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Ketua Penguji</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status Penilaian</th>
                        <th scope="col" class="w-60 px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">
                                Belum ada jadwal seminar proposal yang sesuai dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $index => $item): ?>
                            <?php
                            $itemId = (string) ($item['id'] ?? '');
                            $assessmentKey = (string) ($item['assessment_key'] ?? 'belum');
                            $badgeClass = $statusStyles[$assessmentKey] ?? $statusStyles['belum'];
                            $members = is_array($item['members'] ?? null) ? $item['members'] : [];
                            ?>
                            <tr class="align-top transition-colors hover:bg-slate-50/70">
                                <td class="px-4 py-4 text-center font-semibold text-slate-500"><?= $index + 1 ?></td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($item['tanggal'] ?? '-') ?></p>
                                    <p class="mt-0.5 text-xs tabular-nums text-slate-500"><?= $escape($item['waktu_mulai'] ?? '-') ?>–<?= $escape($item['waktu_selesai'] ?? '-') ?> WIB</p>
                                    <p class="mt-1 text-xs text-slate-400"><?= $escape($item['tahun_akademik'] ?? '-') ?></p>
                                </td>
                                <td class="px-5 py-4">
                                    <?php if (!empty($item['is_group'])): ?>
                                        <span class="mb-1.5 inline-flex rounded border border-primary/20 bg-primary/5 px-2 py-0.5 text-xs font-semibold text-primary">Kelompok (<?= count($members) ?>)</span>
                                    <?php endif; ?>
                                    <ul class="space-y-1">
                                        <?php foreach ($members as $member): ?>
                                            <li>
                                                <p class="font-semibold text-slate-800"><?= $escape($member['nama'] ?? '-') ?></p>
                                                <p class="text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?></p>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium leading-relaxed text-slate-800"><?= $escape($item['judul'] ?? '-') ?></p>
                                </td>
                                <td class="px-5 py-4 text-slate-700">
                                    <?= $escape($item['ketua_penguji'] ?? '-') ?>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $badgeClass ?>">
                                        <?= $escape($item['assessment_label'] ?? 'Belum Dinilai') ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($itemId) ?>" class="inline-flex items-center justify-center gap-1 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <span>Detail</span>
                                        </a>
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($itemId) ?>/edit" class="inline-flex items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            <span><?= !empty($item['has_assessment_data']) ? 'Edit' : 'Nilai' ?></span>
                                        </a>
                                        <?php if (!empty($item['can_delete'])): ?>
                                            <form method="POST" action="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($itemId) ?>/delete" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data penilaian seminar proposal ini? Tindakan ini tidak dapat dibatalkan.">
                                                <?= Auth::csrfField() ?>
                                                <button type="submit" class="inline-flex items-center justify-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                    <span>Hapus</span>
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
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

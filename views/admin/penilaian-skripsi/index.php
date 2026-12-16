<?php
$page = 'penilaian-skripsi-admin';
$title = 'Penilaian Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/penilaian'), '/');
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
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penilaian Sidang Skripsi</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola data penilaian sidang skripsi mahasiswa. Klik tombol <strong>Detail</strong> untuk melihat rincian nilai dan hasil kelulusan.</p>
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
            <p class="mt-1 text-xs text-slate-500">Jadwal skripsi yang belum memiliki penilaian</p>
        </section>
    </div>

    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-start sm:justify-between">
        <form method="GET" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa, NIM, judul skripsi, atau ketua penguji</span>
                <input id="q" name="q" type="search" value="<?= $escape($search ?? '') ?>" placeholder="Cari mahasiswa, NIM, judul skripsi, atau ketua penguji..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-4 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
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

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar penilaian sidang skripsi">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Jadwal</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Mahasiswa</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul Skripsi</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Ketua Penguji</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status Penilaian</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">
                                Tidak ada jadwal sidang skripsi yang ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $idx => $item): ?>
                            <?php
                            $badgeStyle = $statusStyles[$item['assessment_key']] ?? $statusStyles['belum'];
                            $membersText = implode(', ', array_map(static fn (array $m): string => $m['nama'], $item['members'] ?? []));
                            ?>
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-4 py-4 text-center text-slate-500"><?= $idx + 1 ?></td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    <p class="font-semibold text-slate-800"><?= $escape($item['tanggal']) ?></p>
                                    <p class="text-xs text-slate-500"><?= $escape($item['waktu_mulai']) ?>–<?= $escape($item['waktu_selesai']) ?> WIB</p>
                                    <p class="text-xs text-slate-400"><?= $escape($item['lokasi']) ?></p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($membersText) ?></p>
                                    <p class="text-xs text-slate-500"><?= count($item['members']) ?> mahasiswa · <?= $escape($item['tahun_akademik']) ?></p>
                                </td>
                                <td class="max-w-md px-5 py-4 font-medium text-slate-700">
                                    <?= $escape($item['judul']) ?>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                    <?= $escape($item['chair_name']) ?>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $badgeStyle ?>">
                                        <?= $escape($item['assessment_label']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($item['jadwal_id']) ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            Detail
                                        </a>
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($item['jadwal_id']) ?>/edit" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:border-primary hover:text-primary">
                                            <?= $item['has_assessment'] ? 'Edit' : 'Input' ?>
                                        </a>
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

<?php
$page = 'pendaftaran-sempro';
$title = 'Pendaftaran Seminar Proposal - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/sempro/pendaftaran'), '/');
require_once __DIR__ . '/../../layout/header.php';

$registrations = is_array($registrations ?? null) ? $registrations : [];
$summary = is_array($summary ?? null) ? $summary : [
    'total'               => count($registrations),
    'Siap Dijadwalkan'    => count(array_filter($registrations, static fn ($item) => ($item['status'] ?? '') === 'Siap Dijadwalkan')),
    'Belum Daftar Sempro' => count(array_filter($registrations, static fn ($item) => ($item['status'] ?? '') === 'Belum Daftar Sempro')),
    'Menunggu Verifikasi' => count(array_filter($registrations, static fn ($item) => ($item['status'] ?? '') === 'Menunggu Verifikasi')),
    'Jadwal Ditentukan'   => count(array_filter($registrations, static fn ($item) => ($item['status'] ?? '') === 'Jadwal Ditentukan')),
];

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$statusStyles = [
    'Siap Dijadwalkan'    => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'Belum Daftar Sempro' => 'border-sky-200 bg-sky-50 text-sky-800',
    'Menunggu Verifikasi' => 'border-amber-200 bg-amber-50 text-amber-800',
    'Jadwal Ditentukan'   => 'border-primary/20 bg-primary/10 text-primary',
];
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Flash Alerts -->
    <?php if (!empty($success)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau pengajuan yang telah disetujui pembimbing dan kelola pendaftaran sempro mahasiswa.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm">
                Total pendaftaran: <span class="font-bold text-slate-800"><?= (int) ($summary['total'] ?? count($registrations)) ?></span>
            </div>
            <a href="<?= BASE_URL . $baseRoute ?>/create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Pendaftaran
            </a>
        </div>
    </header>

    <!-- Ringkasan status -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Siap Dijadwalkan</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Siap Dijadwalkan'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Mahasiswa sudah klik Daftar Sempro</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Belum Daftar Sempro</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Belum Daftar Sempro'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Syarat terpenuhi, menunggu mahasiswa klik Daftar</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Verifikasi</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Menunggu Verifikasi'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Belum dapat diproses untuk penjadwalan</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jadwal Ditentukan</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Jadwal Ditentukan'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Seminar sudah memiliki jadwal</p>
        </section>
    </div>

    <!-- Filter dan pencarian -->
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-start sm:justify-between">
        <form method="get" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa atau judul proposal</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input id="q" name="q" type="search" value="<?= $escape($search ?? '') ?>" placeholder="Cari mahasiswa, NIM, pembimbing, atau judul..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <select id="status" name="status" aria-label="Filter status proses" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-56 sm:shrink-0">
                <option value="">Semua Status</option>
                <?php foreach (array_keys($statusStyles) as $statusOption): ?>
                    <option value="<?= $escape($statusOption) ?>" <?= ($selectedStatus ?? '') === $statusOption ? 'selected' : '' ?>><?= $escape($statusOption) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="flex justify-end gap-2 sm:shrink-0">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 sm:flex-none">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    Cari
                </button>
                <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel pendaftaran -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar pendaftaran seminar proposal">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Mahasiswa / Kelompok</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul Proposal</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Pembimbing</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Verifikasi</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="w-56 px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($registrations)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <svg class="mx-auto mb-3 h-12 w-12 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path></svg>
                                <p class="text-sm font-semibold text-slate-600">Belum ada pendaftaran seminar proposal.</p>
                                <p class="mt-1 text-xs text-slate-400">Pendaftaran yang diajukan mahasiswa atau ditambahkan admin akan muncul di sini.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registrations as $index => $item): ?>
                            <?php
                            $id = (string) ($item['id'] ?? '');
                            $status = (string) ($item['status'] ?? 'Menunggu Verifikasi');
                            $hasActiveJadwal = !empty($item['has_active_jadwal']);
                            $canDelete = !$hasActiveJadwal && !in_array((string) ($item['status_ta'] ?? ''), ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true);
                            ?>
                            <tr class="transition-colors hover:bg-slate-50/50">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($item['nama'] ?? '-') ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($item['nim'] ?? '-') ?></p>
                                    <?php if (!empty($item['anggota'])): ?>
                                        <p class="mt-1 text-xs text-slate-500">+ <?= $escape($item['anggota']) ?> anggota kelompok</p>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="max-w-sm font-medium leading-relaxed text-slate-700"><?= $escape($item['judul'] ?? '-') ?></p>
                                    <p class="mt-1 text-xs text-slate-500">Tahun Akademik <?= $escape($item['tahun_akademik'] ?? '-') ?></p>
                                </td>
                                <td class="px-5 py-4 text-slate-600"><?= $escape($item['pembimbing'] ?? '-') ?></td>
                                <td class="px-5 py-4">
                                    <p class="text-xs font-medium text-slate-700">Bimbingan: <?= $escape($item['bimbingan'] ?? '-') ?></p>
                                    <p class="mt-1 text-xs text-slate-500">Pembimbing: <?= $escape($item['persetujuan'] ?? '-') ?></p>
                                    <p class="mt-1 text-xs <?= !empty($item['draft_tersedia']) && !empty($item['draft_terbaru']) ? 'text-emerald-700' : 'text-amber-700' ?>">
                                        Draft: <?= !empty($item['draft_tersedia']) ? (!empty($item['draft_terbaru']) ? 'Tersedia (terbaru)' : 'Perlu pembaruan') : 'Belum ada' ?>
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold <?= $statusStyles[$status] ?? 'border-slate-200 bg-slate-50 text-slate-700' ?>">
                                        <?= $escape($status) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                                            Detail
                                        </a>
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/edit" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                                            Edit
                                        </a>
                                        <?php if ($status === 'Siap Dijadwalkan'): ?>
                                            <a href="<?= BASE_URL ?>/admin/sempro/penjadwalan" class="inline-flex items-center justify-center rounded-lg bg-primary px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover">
                                                Atur Jadwal
                                            </a>
                                        <?php elseif ($status === 'Jadwal Ditentukan'): ?>
                                            <a href="<?= BASE_URL ?>/admin/sempro/penjadwalan" class="inline-flex items-center justify-center rounded-lg border border-primary/30 bg-primary/10 px-2.5 py-1.5 text-xs font-semibold text-primary transition-colors hover:bg-primary/20">
                                                Lihat Jadwal
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/delete" method="POST" class="inline">
                                                <?= Auth::csrfField() ?>
                                                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white p-1.5 text-red-600 transition-colors hover:bg-red-50" title="Batalkan Pendaftaran" aria-label="Batalkan Pendaftaran">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="3 6 5 6 21 6"></polyline>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                        <line x1="10" y1="11" x2="10" y2="17"></line>
                                                        <line x1="14" y1="11" x2="14" y2="17"></line>
                                                    </svg>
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
        <div class="border-t border-slate-200 px-6 py-4">
            <p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700"><?= count($registrations) ?></span> data pendaftaran Sempro.</p>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>


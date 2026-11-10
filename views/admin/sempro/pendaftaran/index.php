<?php
$page = 'pendaftaran-sempro';
$title = 'Pendaftaran Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../../layout/header.php';
$registrations = $registrations ?? [];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$statusStyles = [
    'Siap Dijadwalkan' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'Menunggu Verifikasi' => 'border-amber-200 bg-amber-50 text-amber-800',
    'Jadwal Ditentukan' => 'border-primary/20 bg-primary/10 text-primary',
];
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Header -->
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau pengajuan yang telah disetujui pembimbing dan kelola kesiapan penjadwalan.</p>
        </div>
        <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm sm:self-auto">Total pendaftaran: <span class="font-bold text-slate-800"><?= count($registrations) ?></span></div>
    </header>

    <!-- Ringkasan status -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Siap Dijadwalkan</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= count(array_filter($registrations, static fn ($item) => ($item['status'] ?? '') === 'Siap Dijadwalkan')) ?></p>
            <p class="mt-1 text-xs text-slate-500">Verifikasi sistem dan persetujuan pembimbing lengkap</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Verifikasi</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= count(array_filter($registrations, static fn ($item) => ($item['status'] ?? '') === 'Menunggu Verifikasi')) ?></p>
            <p class="mt-1 text-xs text-slate-500">Belum dapat diproses untuk penjadwalan</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jadwal Ditentukan</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= count(array_filter($registrations, static fn ($item) => ($item['status'] ?? '') === 'Jadwal Ditentukan')) ?></p>
            <p class="mt-1 text-xs text-slate-500">Seminar sudah memiliki jadwal</p>
        </section>
    </div>

    <!-- Filter dan pencarian -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <form method="get" action="<?= BASE_URL ?>/admin/sempro/pendaftaran" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa atau judul proposal</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input id="q" name="q" type="search" value="<?= $escape($search ?? '') ?>" placeholder="Cari mahasiswa, NIM, atau judul..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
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
                <a href="<?= BASE_URL ?>/admin/sempro/pendaftaran" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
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
                        <th scope="col" class="w-36 px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($registrations)): ?>
                        <tr><td colspan="7" class="px-6 py-14 text-center">
                            <svg class="mx-auto mb-3 h-12 w-12 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path></svg>
                            <p class="text-sm font-semibold text-slate-600">Belum ada pendaftaran seminar proposal.</p>
                            <p class="mt-1 text-xs text-slate-400">Pendaftaran yang lolos persetujuan dan verifikasi akan muncul di sini.</p>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($registrations as $index => $item): ?>
                            <?php $status = (string) ($item['status'] ?? 'Menunggu Verifikasi'); ?>
                            <tr class="transition-colors hover:bg-slate-50/50">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                <td class="px-5 py-4"><p class="font-semibold text-slate-800"><?= $escape($item['nama'] ?? '-') ?></p><p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($item['nim'] ?? '-') ?></p><?php if (!empty($item['anggota'])): ?><p class="mt-1 text-xs text-slate-500">+ <?= $escape($item['anggota']) ?> anggota kelompok</p><?php endif; ?></td>
                                <td class="px-5 py-4"><p class="max-w-sm font-medium leading-relaxed text-slate-700"><?= $escape($item['judul'] ?? '-') ?></p><p class="mt-1 text-xs text-slate-500">Tahun Akademik <?= $escape($item['tahun_akademik'] ?? '-') ?></p></td>
                                <td class="px-5 py-4 text-slate-600"><?= $escape($item['pembimbing'] ?? '-') ?></td>
                                <td class="px-5 py-4"><p class="text-xs font-medium text-slate-700">Bimbingan: <?= $escape($item['bimbingan'] ?? '-') ?></p><p class="mt-1 text-xs text-slate-500">Pembimbing: <?= $escape($item['persetujuan'] ?? '-') ?></p></td>
                                <td class="px-5 py-4"><span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold <?= $statusStyles[$status] ?? 'border-slate-200 bg-slate-50 text-slate-700' ?>"><?= $escape($status) ?></span></td>
                                <td class="px-5 py-4 text-right"><a href="#" class="inline-flex items-center justify-center rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $status === 'Siap Dijadwalkan' ? 'bg-primary text-white shadow-sm hover:bg-primaryhover' : 'cursor-not-allowed border border-slate-200 bg-slate-50 text-slate-400' ?>" <?= $status === 'Siap Dijadwalkan' ? '' : 'aria-disabled="true"' ?>><?= $status === 'Jadwal Ditentukan' ? 'Lihat Jadwal' : ($status === 'Siap Dijadwalkan' ? 'Atur Jadwal' : 'Belum Siap') ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-6 py-4"><p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700"><?= count($registrations) ?></span> data pendaftaran Sempro.</p></div>
    </section>
</div>

<?php require_once __DIR__ . '/../../../layout/footer.php'; ?>

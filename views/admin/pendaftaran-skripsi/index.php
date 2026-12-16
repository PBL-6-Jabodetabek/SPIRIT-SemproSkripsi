<?php
$page = 'pendaftaran-skripsi';
$title = 'Pendaftaran Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/pendaftaran'), '/');
require_once __DIR__ . '/../../layout/header.php';

$registrations = is_array($registrations ?? null) ? $registrations : [];
$summary = is_array($summary ?? null) ? $summary : [
    'total'                           => count($registrations),
    'Siap Dijadwalkan'                => 0,
    'Belum Daftar Sidang'             => 0,
    'Menunggu Verifikasi Sertifikat'  => 0,
    'Menunggu Persetujuan Pembimbing' => 0,
    'Jadwal Ditentukan'               => 0,
];

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$statusStyles = [
    'Siap Dijadwalkan'                => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'Belum Daftar Sidang'             => 'border-sky-200 bg-sky-50 text-sky-800',
    'Menunggu Verifikasi Sertifikat'  => 'border-amber-200 bg-amber-50 text-amber-800',
    'Menunggu Persetujuan Pembimbing' => 'border-blue-200 bg-blue-50 text-blue-800',
    'Jadwal Ditentukan'               => 'border-purple-200 bg-purple-50 text-purple-700',
    'Menunggu Verifikasi'             => 'border-slate-200 bg-slate-50 text-slate-700',
];
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Flash Notifications -->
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

    <!-- Header Halaman -->
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Sidang Skripsi</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau persetujuan pembimbing dan kelola antrean pendaftaran sidang skripsi.</p>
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

    <!-- Ringkasan Status -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Siap Dijadwalkan</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Siap Dijadwalkan'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Sertifikat valid & disetujui pembimbing</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Validasi Sertifikat</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Menunggu Verifikasi Sertifikat'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Admin perlu memeriksa sertifikat</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Pembimbing</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Menunggu Persetujuan Pembimbing'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Menunggu persetujuan dosen</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jadwal Ditentukan</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['Jadwal Ditentukan'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Sidang sudah terjadwal aktif</p>
        </section>
    </div>

    <!-- Filter dan Pencarian -->
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-start sm:justify-between">
        <form method="get" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa atau judul skripsi</span>
                <input id="q" name="q" type="search" value="<?= $escape($search ?? '') ?>" placeholder="Cari mahasiswa, NIM, pembimbing, atau judul skripsi..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <select id="status" name="status" aria-label="Filter status pendaftaran" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-60 sm:shrink-0">
                <option value="">Semua Status</option>
                <?php foreach (array_keys($statusStyles) as $statusOption): ?>
                    <option value="<?= $escape($statusOption) ?>" <?= ($selectedStatus ?? '') === $statusOption ? 'selected' : '' ?>><?= $escape($statusOption) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="flex justify-end gap-2 sm:shrink-0">
                <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16l-6.5 7.6v5.2l-3 1.8v-7L4 4z"></path></svg><span>Cari</span></button>
                <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Pendaftaran Sidang Skripsi -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Mahasiswa</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5 font-semibold">Judul Skripsi</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5 font-semibold">Dosen Pembimbing</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5 font-semibold">Sertifikat</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($registrations)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <svg class="mx-auto h-10 w-10 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                <p class="mt-2 text-sm font-medium">Belum ada data pendaftaran sidang skripsi yang sesuai.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registrations as $reg): ?>
                            <?php
                            $taId = (string) $reg['id'];
                            $status = (string) ($reg['status'] ?? 'Menunggu Verifikasi');
                            $badgeClass = $statusStyles[$status] ?? 'border-slate-200 bg-slate-50 text-slate-700';
                            $sertifikatCount = (int) ($reg['sertifikat_count'] ?? 0);
                            $certLabel = (string) ($reg['sertifikat_status_label'] ?? '-');
                            ?>
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="min-w-44 px-5 py-4 align-top">
                                    <div class="font-semibold text-slate-800"><?= $escape($reg['nama'] ?? '-') ?></div>
                                    <div class="mt-0.5 text-xs tabular-nums text-slate-500">NIM <?= $escape($reg['nim'] ?? '-') ?></div>
                                </td>
                                <td class="min-w-56 max-w-xs px-4 py-4 align-top">
                                    <p class="line-clamp-2 font-medium leading-snug text-slate-800" title="<?= $escape($reg['judul'] ?? '-') ?>">
                                        <?= $escape($reg['judul'] ?? '-') ?>
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">Tahun: <?= $escape($reg['tahun_akademik'] ?? '-') ?></p>
                                </td>
                                <td class="min-w-44 px-4 py-4 align-top">
                                    <div class="text-sm font-medium text-slate-700"><?= $escape($reg['pembimbing_nama_lengkap'] ?? '-') ?></div>
                                    <div class="mt-0.5 text-xs text-slate-500">Status: <?= $escape($reg['status_pembimbing'] ?? '-') ?></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 align-top">
                                    <div class="text-xs font-semibold text-slate-800"><?= $sertifikatCount ?> Berkas</div>
                                    <div class="mt-0.5 text-xs text-slate-500"><?= $escape($certLabel) ?></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 align-top">
                                    <span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold <?= $badgeClass ?>">
                                        <?= $escape($status) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right align-top">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($taId) ?>" class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-primary shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30" title="Detail Pendaftaran">
                                            Detail
                                        </a>
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($taId) ?>/edit" class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300" title="Edit Pendaftaran">
                                            Edit
                                        </a>
                                        <?php if ($status === 'Siap Dijadwalkan'): ?>
                                            <a href="<?= BASE_URL ?>/admin/skripsi/penjadwalan" class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg bg-primary px-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                                                Atur Jadwal
                                            </a>
                                        <?php elseif ($status === 'Jadwal Ditentukan'): ?>
                                            <a href="<?= BASE_URL ?>/admin/skripsi/penjadwalan" class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg border border-primary/30 bg-primary/10 px-2.5 text-xs font-semibold text-primary transition-colors hover:bg-primary/20 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                                Lihat Jadwal
                                            </a>
                                        <?php endif; ?>
                                        <?php if (empty($reg['has_active_jadwal'])): ?>
                                            <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($taId) ?>/delete" method="POST" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data pendaftaran sidang skripsi ini? Tindakan ini tidak dapat dibatalkan.">
                                                <?= Auth::csrfField() ?>
                                                <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300" title="Batalkan Pendaftaran" aria-label="Batalkan Pendaftaran">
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
        <div class="border-t border-slate-200 px-5 py-3.5">
            <p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700"><?= count($registrations) ?></span> data pendaftaran Sidang Skripsi.</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

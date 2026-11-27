<?php
$page = 'pengajuan-skripsi';
$title = 'Pengajuan Maju Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/dosen/skripsi/pengajuan'), '/');
require_once __DIR__ . '/../../layout/header.php';

$requests = is_array($requests ?? null) ? $requests : [];
$filters = is_array($filters ?? null) ? $filters : ['nama' => '', 'status' => ''];
$namaFilter = (string) ($filters['nama'] ?? '');
$statusFilter = (string) ($filters['status'] ?? '');

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatDate = static function (?string $date): string {
    if ($date === null || trim($date) === '') {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y, H:i', $ts) . ' WIB' : '-';
};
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
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pengajuan Maju Sidang Skripsi</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau kelayakan bimbingan dan sertifikat mahasiswa bimbingan sebelum menyetujui pendaftaran sidang skripsi.</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm">
            Total mahasiswa: <span class="font-bold text-slate-800"><?= count($requests) ?></span>
        </div>
    </header>

    <!-- Filter dan Pencarian -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <form method="get" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa atau judul</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input id="nama" name="nama" type="search" value="<?= $escape($namaFilter) ?>" placeholder="Cari nama mahasiswa, NIM, atau judul skripsi..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <select id="status" name="status" aria-label="Filter status persetujuan" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-56 sm:shrink-0">
                <option value="">Semua Status</option>
                <option value="menunggu" <?= $statusFilter === 'menunggu' ? 'selected' : '' ?>>Menunggu Persetujuan</option>
                <option value="disetujui" <?= $statusFilter === 'disetujui' ? 'selected' : '' ?>>Disetujui Pembimbing</option>
                <option value="ditolak" <?= $statusFilter === 'ditolak' ? 'selected' : '' ?>>Ditolak Pembimbing</option>
                <option value="belum_diajukan" <?= $statusFilter === 'belum_diajukan' ? 'selected' : '' ?>>Belum Mengajukan</option>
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

    <!-- Tabel Daftar Pengajuan Mahasiswa Bimbingan -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-6 py-4">Mahasiswa</th>
                        <th scope="col" class="px-6 py-4">Judul Skripsi</th>
                        <th scope="col" class="px-6 py-4">Bimbingan Skripsi</th>
                        <th scope="col" class="px-6 py-4">Sertifikat</th>
                        <th scope="col" class="px-6 py-4">Status Pengajuan</th>
                        <th scope="col" class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <svg class="mx-auto h-10 w-10 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                <p class="mt-2 text-sm font-medium">Tidak ada data pengajuan sidang skripsi yang sesuai.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $item): ?>
                            <?php
                            $taId = (string) $item['id'];
                            $bimbinganCount = (int) ($item['bimbingan_count'] ?? 0);
                            $minBimbingan = (int) ($item['min_bimbingan'] ?? 10);
                            $bimbinganCukup = !empty($item['bimbingan_cukup']);
                            $sertifikatCount = (int) ($item['sertifikat_count'] ?? 0);
                            $badgeClass = (string) ($item['status_badge_class'] ?? 'border-slate-200 bg-slate-50 text-slate-700');
                            $statusLabel = (string) ($item['status_label'] ?? 'Belum Mengajukan');
                            ?>
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-800"><?= $escape($item['nama'] ?? '-') ?></div>
                                    <div class="text-xs text-slate-500">NIM <?= $escape($item['nim'] ?? '-') ?> · <?= $escape($item['kelas'] ?? '-') ?></div>
                                </td>
                                <td class="px-6 py-4 max-w-xs">
                                    <p class="truncate font-medium text-slate-800" title="<?= $escape($item['judul'] ?? '-') ?>">
                                        <?= $escape($item['judul'] ?? '-') ?>
                                    </p>
                                    <p class="text-xs text-slate-400">Topik: <?= $escape($item['topik_judul'] ?? '-') ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $bimbinganCukup ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                                        <?= $bimbinganCount ?> / <?= $minBimbingan ?> kali
                                    </div>
                                    <div class="mt-0.5 text-2xs text-slate-400"><?= $bimbinganCukup ? 'Syarat Terpenuhi' : 'Belum Memenuhi' ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-800 text-xs">
                                        <?= $sertifikatCount ?> Berkas
                                    </div>
                                    <div class="text-2xs text-slate-500">
                                        <?= $escape($item['sertifikat_status_label'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $badgeClass ?>">
                                        <?= $escape($statusLabel) ?>
                                    </span>
                                    <?php if (!empty($item['submitted_at'])): ?>
                                        <p class="mt-1 text-2xs text-slate-400">Diajukan: <?= $formatDate((string) $item['submitted_at']) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($taId) ?>" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-primary shadow-xs transition-colors hover:bg-primary hover:text-white focus:outline-none focus:ring-2 focus:ring-primary/40">
                                        <span>Tinjau</span>
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

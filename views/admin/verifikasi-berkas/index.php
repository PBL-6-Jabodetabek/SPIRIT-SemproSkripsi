<?php
$page = 'verifikasi-berkas';
$title = 'Verifikasi Berkas Sertifikat - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/verifikasi'), '/');
require_once __DIR__ . '/../../layout/header.php';

$mahasiswaList = is_array($mahasiswaList ?? null) ? $mahasiswaList : [];
$summary = is_array($summary ?? null) ? $summary : [
    'total'       => 0,
    'valid'       => 0,
    'menunggu'    => 0,
    'tidak_valid' => 0,
];
$search = (string) ($search ?? '');
$selectedStatus = (string) ($selectedStatus ?? '');
$selectedAkunStatus = (string) ($selectedAkunStatus ?? 'aktif');
$selectedProdiId = (string) ($selectedProdiId ?? '');
$prodiOptions = is_array($prodiList ?? null) ? $prodiList : [];
$currentPage = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalDataValue = (int) ($totalData ?? 0);
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$startIndex = ($currentPage - 1) * $perPageValue;

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

$buildPageUrl = static function (int $targetPage) use ($baseRoute, $search, $selectedStatus, $selectedAkunStatus, $selectedProdiId, $perPageValue): string {
    $params = ['page' => $targetPage];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($selectedStatus !== '') {
        $params['status'] = $selectedStatus;
    }
    if ($selectedAkunStatus !== 'aktif') {
        $params['akun_status'] = $selectedAkunStatus;
    }
    if ($selectedProdiId !== '') {
        $params['prodi_id'] = $selectedProdiId;
    }
    if ($perPageValue !== 10) {
        $params['per_page'] = $perPageValue;
    }
    return BASE_URL . $baseRoute . '?' . http_build_query($params);
};

$statusOptions = [
    'menunggu'    => 'Menunggu Validasi',
    'valid'       => 'Valid (Diterima)',
    'tidak_valid' => 'Ditolak',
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
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Verifikasi Berkas Sertifikat Mahasiswa</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar mahasiswa yang sudah mengunggah berkas sertifikat. Kelola berkas dan lakukan validasi terima atau tolak.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm">
                Total: <span class="font-bold text-slate-800"><?= (int) ($summary['total'] ?? $totalDataValue) ?></span> Mahasiswa
            </div>
            <a href="<?= BASE_URL . $baseRoute ?>/create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Tambah</span>
            </a>
        </div>
    </header>

    <!-- Ringkasan Status -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Bersertifikat</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= (int) ($summary['total'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Mahasiswa telah mengunggah sertifikat</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Validasi</p>
            <p class="mt-2 text-2xl font-bold text-amber-700"><?= (int) ($summary['menunggu'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Perlu verifikasi admin</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Valid (Diterima)</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700"><?= (int) ($summary['valid'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Minimal 1 sertifikat valid</p>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ditolak</p>
            <p class="mt-2 text-2xl font-bold text-red-700"><?= (int) ($summary['tidak_valid'] ?? 0) ?></p>
            <p class="mt-1 text-xs text-slate-500">Seluruh sertifikat tidak valid</p>
        </section>
    </div>

    <!-- Filter dan Pencarian -->
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="get" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-2 sm:flex-row sm:items-center">
            <?php if ($perPageValue !== 10): ?>
                <input type="hidden" name="per_page" value="<?= $perPageValue ?>">
            <?php endif; ?>
            <div class="relative w-full min-w-0 sm:flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </div>
                <input id="q" name="q" type="search" value="<?= $escape($search) ?>" placeholder="Cari nama mahasiswa, NIM, email, atau prodi..." aria-label="Cari nama mahasiswa, NIM, email, atau prodi" class="block h-10 w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3.5 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </div>
            <div class="w-full sm:w-44 sm:shrink-0">
                <select id="status" name="status" aria-label="Filter status verifikasi" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua Status</option>
                    <?php foreach ($statusOptions as $key => $label): ?>
                        <option value="<?= $escape($key) ?>" <?= $selectedStatus === $key ? 'selected' : '' ?>><?= $escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="w-full sm:w-36 sm:shrink-0">
                <select id="akun_status" name="akun_status" aria-label="Filter status akun" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="aktif" <?= $selectedAkunStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $selectedAkunStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    <option value="semua" <?= $selectedAkunStatus === 'semua' ? 'selected' : '' ?>>Semua Akun</option>
                </select>
            </div>
            <div class="w-full sm:w-48 sm:shrink-0">
                <select id="prodi_id" name="prodi_id" aria-label="Filter program studi" onchange="this.form.submit()" class="block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua Prodi</option>
                    <?php foreach ($prodiOptions as $prodiOpt): ?>
                        <?php $pId = (string) ($prodiOpt['id'] ?? ''); ?>
                        <option value="<?= $escape($pId) ?>" <?= $selectedProdiId === $pId ? 'selected' : '' ?>><?= $escape($prodiOpt['nama_prodi'] ?? '-') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex shrink-0 items-center justify-end gap-2">
                <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
                <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Mahasiswa Bersertifikat -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-4 text-center">No</th>
                        <th scope="col" class="px-6 py-4">Mahasiswa</th>
                        <th scope="col" class="px-6 py-4">NIM / Prodi</th>
                        <th scope="col" class="px-6 py-4">Jumlah Sertifikat</th>
                        <th scope="col" class="px-6 py-4">Status Verifikasi</th>
                        <th scope="col" class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($mahasiswaList)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <svg class="mx-auto h-10 w-10 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="m9 15 2 2 4-4"></path></svg>
                                <p class="mt-2 text-sm font-medium text-slate-600">Belum ada mahasiswa yang mengisi sertifikat.</p>
                                <p class="mt-1 text-xs text-slate-400">Klik tombol "Tambah" untuk menambahkan sertifikat mahasiswa secara manual.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mahasiswaList as $index => $mhs): ?>
                            <?php
                            $mhsId = (string) ($mhs['id'] ?? '');
                            $certSummary = is_array($mhs['sertifikat_summary'] ?? null) ? $mhs['sertifikat_summary'] : [];
                            $certCount = (int) ($mhs['sertifikat_count'] ?? 0);
                            $statusLabel = (string) ($certSummary['status_label'] ?? 'Menunggu Validasi');
                            $statusBadge = (string) ($certSummary['status_badge_class'] ?? 'border-amber-200 bg-amber-50 text-amber-800');
                            ?>
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $startIndex + $index + 1 ?></td>
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-800"><?= $escape($mhs['nama_lengkap'] ?? '-') ?></div>
                                    <div class="text-xs text-slate-400 mt-0.5"><?= $escape($mhs['email'] ?? '-') ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-800"><?= $escape($mhs['nim'] ?? '-') ?></div>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        <?= $escape($mhs['nama_prodi'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-800"><?= $certCount ?> Berkas</div>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        <?= (int) ($certSummary['valid_count'] ?? 0) ?> valid ·
                                        <?= (int) ($certSummary['pending_count'] ?? 0) ?> menunggu ·
                                        <?= (int) ($certSummary['rejected_count'] ?? 0) ?> ditolak
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $statusBadge ?>">
                                        <?= $escape($statusLabel) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($mhsId) ?>" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-primary shadow-2xs transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30" title="Detail & Verifikasi Sertifikat">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <span>Detail</span>
                                        </a>
                                        <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($mhsId) ?>/edit" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300" title="Edit Sertifikat">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            <span>Edit</span>
                                        </a>
                                        <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($mhsId) ?>/delete" method="POST" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data verifikasi berkas mahasiswa ini? Tindakan ini tidak dapat dibatalkan.">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 shadow-2xs transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200" title="Hapus Semua Sertifikat">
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

        <!-- Pagination -->
        <?php if ($totalPagesValue > 1 || $totalDataValue > 0): ?>
            <div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 bg-white px-6 py-4 sm:flex-row">
                <p class="text-xs text-slate-500">
                    Menampilkan
                    <span class="font-semibold text-slate-700"><?= !empty($mahasiswaList) ? $startIndex + 1 : 0 ?></span>
                    -
                    <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span>
                    dari
                    <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span>
                    mahasiswa
                </p>
                <?php if ($totalPagesValue > 1): ?>
                    <nav class="inline-flex items-center gap-1" aria-label="Pagination">
                        <?php if ($currentPage > 1): ?>
                            <a href="<?= $escape($buildPageUrl($currentPage - 1)) ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Sebelumnya</a>
                        <?php else: ?>
                            <span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-300">Sebelumnya</span>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $totalPagesValue; $p++): ?>
                            <a href="<?= $escape($buildPageUrl($p)) ?>" class="flex h-8 w-8 items-center justify-center rounded-lg border text-xs font-semibold <?= $p === $currentPage ? 'border-primary bg-primary text-white shadow-sm' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($currentPage < $totalPagesValue): ?>
                            <a href="<?= $escape($buildPageUrl($currentPage + 1)) ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Selanjutnya</a>
                        <?php else: ?>
                            <span class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-300">Selanjutnya</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'pendaftaran-skripsi';
$registration = is_array($registration ?? null) ? $registration : [];
$id = (string) ($registration['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/pendaftaran'), '/');
$title = 'Detail Pendaftaran Sidang Skripsi - ' . htmlspecialchars((string) ($registration['nama'] ?? '-'), ENT_QUOTES, 'UTF-8');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatDate = static function (?string $value): string {
    if ($value === null || trim($value) === '') {
        return '-';
    }
    $ts = strtotime($value);
    return $ts ? date('d M Y, H:i', $ts) . ' WIB' : '-';
};

$status = (string) ($registration['status'] ?? 'Menunggu Verifikasi');
$statusStyles = [
    'Siap Dijadwalkan'                => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'Belum Daftar Sidang'             => 'border-sky-200 bg-sky-50 text-sky-800',
    'Menunggu Verifikasi Sertifikat'  => 'border-amber-200 bg-amber-50 text-amber-800',
    'Menunggu Persetujuan Pembimbing' => 'border-blue-200 bg-blue-50 text-blue-800',
    'Jadwal Ditentukan'               => 'border-purple-200 bg-purple-50 text-purple-700',
    'Menunggu Verifikasi'             => 'border-slate-200 bg-slate-50 text-slate-700',
];
$statusBadge = $statusStyles[$status] ?? 'border-slate-200 bg-slate-50 text-slate-700';

$hasActiveJadwal = !empty($registration['has_active_jadwal']);
$canDelete = !$hasActiveJadwal && !in_array((string) ($registration['status_ta'] ?? ''), ['revisi_skripsi', 'lulus'], true);
$bimbinganList = is_array($registration['bimbingan_list'] ?? null) ? $registration['bimbingan_list'] : [];
$logs = is_array($registration['logs'] ?? null) ? $registration['logs'] : [];
$dedupedLogs = [];
$seenLogKeys = [];
foreach ($logs as $log) {
    $key = implode('|', [
        (string) ($log['aktivitas'] ?? ''),
        (string) ($log['keterangan'] ?? ''),
        (string) ($log['created_at'] ?? ''),
        (string) ($log['user_name'] ?? ''),
        (string) ($log['user_role'] ?? ''),
    ]);
    if (isset($seenLogKeys[$key])) {
        continue;
    }
    $seenLogKeys[$key] = true;
    $dedupedLogs[] = $log;
}
$logs = $dedupedLogs;
$jadwal = is_array($registration['jadwal'] ?? null) ? $registration['jadwal'] : null;
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Navigasi & Aksi -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Daftar Pendaftaran</span>
        </a>

        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/edit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                <span>Edit Pendaftaran</span>
            </a>

            <?php if ($canDelete): ?>
                <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/delete" method="POST" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data pendaftaran sidang skripsi ini? Tindakan ini tidak dapat dibatalkan.">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-300 bg-white px-4 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                        <span>Batalkan Pendaftaran</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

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

    <!-- Identitas Mahasiswa -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa Pendaftar</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($registration['nama'] ?? '-') ?></h1>
                <p class="mt-1 text-sm text-slate-500">
                    NIM <?= $escape($registration['nim'] ?? '-') ?> · <?= $escape($registration['nama_prodi'] ?? '-') ?>
                    · Tahun Akademik <?= $escape($registration['tahun_akademik'] ?? '-') ?>
                </p>
            </div>
            <span class="inline-flex shrink-0 self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $statusBadge ?>">
                <?= $escape($status) ?>
            </span>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <!-- Informasi Skripsi -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-800">Informasi Skripsi</h2>
            </div>
            <dl class="space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Judul Skripsi</dt>
                    <dd class="mt-1 text-sm font-bold leading-relaxed text-slate-800"><?= $escape($registration['judul'] ?? '-') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dosen Pembimbing</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($registration['pembimbing_nama_lengkap'] ?? '-') ?></dd>
                    <dd class="text-xs text-slate-500">Status Pembimbing: <?= $escape($registration['status_pembimbing'] ?? '-') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahun Akademik</dt>
                    <dd class="mt-1 text-sm text-slate-800"><?= $escape($registration['tahun_akademik'] ?? '-') ?></dd>
                </div>
                <?php if (!empty($registration['abstrak'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Abstrak</dt>
                        <dd class="mt-1 max-h-40 overflow-y-auto text-xs leading-relaxed text-slate-600 bg-slate-50 p-3 rounded-lg border border-slate-100 whitespace-pre-line"><?= $escape($registration['abstrak']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>

        <!-- Informasi Bimbingan & Jadwal Sidang -->
        <section class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4 border-b border-slate-100 pb-3">
                    <h2 class="text-base font-bold text-slate-800">Progres Bimbingan Skripsi</h2>
                </div>
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-2xl font-bold text-slate-800"><?= (int) ($registration['bimbingan_count'] ?? 0) ?> <span class="text-sm font-normal text-slate-500">/ <?= (int) ($registration['min_bimbingan'] ?? 10) ?> kali</span></p>
                        <p class="mt-1 text-xs text-slate-500">Bimbingan skripsi yang telah di-ACC pembimbing</p>
                    </div>
                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= !empty($registration['bimbingan_cukup']) ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700' ?>">
                        <?= !empty($registration['bimbingan_cukup']) ? 'Memenuhi Syarat' : 'Belum Memenuhi' ?>
                    </span>
                </div>
            </div>

            <?php if ($jadwal !== null): ?>
                <div class="rounded-2xl border border-purple-200 bg-purple-50/50 p-6 shadow-sm">
                    <div class="mb-3 border-b border-purple-100 pb-2 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-purple-900">Jadwal Sidang Skripsi</h2>
                        <span class="inline-flex rounded-md bg-purple-100 px-2 py-0.5 text-xs font-bold text-purple-700">Terjadwal</span>
                    </div>
                    <div class="space-y-2 text-xs text-slate-700">
                        <p><span class="font-semibold">Tanggal:</span> <?= $formatDate((string) ($jadwal['tanggal'] ?? '')) ?></p>
                        <p><span class="font-semibold">Waktu:</span> <?= $escape($jadwal['waktu_mulai'] ?? '-') ?> – <?= $escape($jadwal['waktu_selesai'] ?? '-') ?> WIB</p>
                        <p><span class="font-semibold">Lokasi:</span> <?= $escape($jadwal['gedung'] ?? '-') ?> - <?= $escape($jadwal['ruangan'] ?? '-') ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Riwayat Log Aktivitas Skripsi -->
    <?php if (!empty($logs)): ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-800">Riwayat Log Skripsi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="border-b border-slate-200 bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Waktu</th>
                            <th scope="col" class="px-4 py-3">Aktivitas</th>
                            <th scope="col" class="px-4 py-3">Keterangan</th>
                            <th scope="col" class="px-4 py-3">Pelaku</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-2.5 whitespace-nowrap text-slate-400"><?= $formatDate($log['created_at'] ?? null) ?></td>
                                <td class="px-4 py-2.5 font-bold text-slate-800"><?= $escape($log['aktivitas'] ?? '-') ?></td>
                                <td class="px-4 py-2.5 text-slate-600"><?= $escape($log['keterangan'] ?? '-') ?></td>
                                <td class="px-4 py-2.5 text-slate-500"><?= $escape($log['user_name'] ?? '-') ?> (<?= $escape($log['user_role'] ?? '-') ?>)</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

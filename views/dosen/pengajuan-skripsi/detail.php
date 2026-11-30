<?php
$page = 'pengajuan-skripsi';
$request = is_array($request ?? null) ? $request : [];
$id = (string) ($request['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/dosen/skripsi/pengajuan'), '/');
$title = 'Detail Pengajuan Sidang Skripsi - ' . htmlspecialchars((string) ($request['nama'] ?? '-'), ENT_QUOTES, 'UTF-8');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatDate = static function (?string $date): string {
    if ($date === null || trim($date) === '') {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y, H:i', $ts) . ' WIB' : '-';
};

$statusLabel = (string) ($request['status_label'] ?? 'Belum Mengajukan');
$statusBadge = (string) ($request['status_badge_class'] ?? 'border-slate-200 bg-slate-50 text-slate-700');
$canApprove = !empty($request['can_approve']);
$canReject = !empty($request['can_reject']);
$bimbinganList = is_array($request['bimbingan_list'] ?? null) ? $request['bimbingan_list'] : [];
$bimbinganCount = (int) ($request['bimbingan_count'] ?? 0);
$minBimbingan = (int) ($request['min_bimbingan'] ?? 10);
$bimbinganCukup = !empty($request['bimbingan_cukup']);

$certList = is_array($request['sertifikat_list'] ?? null) ? $request['sertifikat_list'] : [];
$certSummary = is_array($request['sertifikat_summary'] ?? null) ? $request['sertifikat_summary'] : [
    'total'          => count($certList),
    'has_minimum'    => count($certList) >= 1,
    'valid_count'    => 0,
    'rejected_count' => 0,
    'pending_count'  => count($certList),
    'status_label'   => 'Menunggu Validasi Admin',
];

$logs = is_array($request['logs'] ?? null) ? $request['logs'] : [];
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Navigasi Kembali -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Daftar Pengajuan</span>
        </a>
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
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa Bimbingan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($request['nama'] ?? '-') ?></h1>
                <p class="mt-1 text-sm text-slate-500">
                    NIM <?= $escape($request['nim'] ?? '-') ?> · <?= $escape($request['nama_prodi'] ?? '-') ?> (<?= $escape($request['kelas'] ?? '-') ?>)
                    · No Telp: <?= $escape($request['no_telp'] ?? '-') ?>
                </p>
            </div>
            <span class="inline-flex shrink-0 self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $statusBadge ?>">
                <?= $escape($statusLabel) ?>
            </span>
        </div>
    </section>

    <!-- Topik & Judul Skripsi -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 border-b border-slate-100 pb-3">
            <h2 class="text-base font-bold text-slate-800">Judul & Abstrak Skripsi</h2>
        </div>
        <dl class="space-y-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Judul Skripsi</dt>
                <dd class="mt-1 text-base font-bold leading-relaxed text-slate-800"><?= $escape($request['judul'] ?? '-') ?></dd>
            </div>
            <?php if (!empty($request['sub_judul'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sub Judul</dt>
                    <dd class="mt-1 text-sm text-slate-700"><?= $escape($request['sub_judul']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($request['abstrak'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Abstrak</dt>
                    <dd class="mt-1 text-sm leading-relaxed text-slate-600 bg-slate-50 p-4 rounded-xl border border-slate-100 whitespace-pre-line"><?= $escape($request['abstrak']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <!-- Pengecekan Sertifikat Mahasiswa -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-slate-800">Pengecekan Sertifikat Mahasiswa</h2>
                <p class="text-xs text-slate-500">Persyaratan minimum 1 sertifikat akademik/kompetensi yang diunggah mahasiswa.</p>
            </div>
            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $certSummary['has_minimum'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700' ?>">
                <?= $certSummary['has_minimum'] ? 'Persyaratan Jumlah Terpenuhi (' . count($certList) . ' berkas)' : 'Belum Ada Sertifikat' ?>
            </span>
        </div>

        <?php if (!empty($certList)): ?>
            <div class="space-y-3">
                <?php foreach ($certList as $cert): ?>
                    <?php
                    $cStatus = $cert['status'] ?? 'menunggu';
                    $cBadge = match ($cStatus) {
                        'valid'       => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                        'tidak_valid' => 'border-red-200 bg-red-50 text-red-700',
                        default       => 'border-amber-200 bg-amber-50 text-amber-800',
                    };
                    $cLabel = match ($cStatus) {
                        'valid'       => 'Valid (Diterima Admin)',
                        'tidak_valid' => 'Tidak Valid (Ditolak Admin)',
                        default       => 'Menunggu Validasi Admin',
                    };
                    ?>
                    <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-sm text-slate-800 truncate" title="<?= $escape($cert['name'] ?? 'Sertifikat') ?>">
                                <?= $escape($cert['name'] ?? 'Sertifikat') ?>
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Diunggah: <?= $formatDate($cert['uploaded_at'] ?? null) ?>
                            </p>
                            <?php if (!empty($cert['catatan'])): ?>
                                <p class="mt-1 text-xs text-red-600 bg-red-50 p-2 rounded-lg border border-red-100">
                                    Catatan Admin: <?= $escape($cert['catatan']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2 self-start sm:self-center">
                            <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $cBadge ?>">
                                <?= $cLabel ?>
                            </span>
                            <?php if (!empty($cert['url'])): ?>
                                <a href="<?= $escape($cert['url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-primary shadow-2xs hover:bg-slate-50">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    Buka File
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-slate-400 py-3 text-center">Mahasiswa belum mengunggah sertifikat apa pun.</p>
        <?php endif; ?>
    </section>

    <!-- Riwayat Bimbingan Skripsi -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-slate-800">Riwayat Bimbingan Skripsi</h2>
                <p class="text-xs text-slate-500">Total bimbingan yang telah diterima: <span class="font-bold text-slate-800"><?= $bimbinganCount ?> / <?= $minBimbingan ?> kali</span></p>
            </div>
            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $bimbinganCukup ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700' ?>">
                <?= $bimbinganCukup ? 'Syarat Bimbingan Terpenuhi' : 'Belum Memenuhi Syarat Minimum' ?>
            </span>
        </div>

        <?php if (!empty($bimbinganList)): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="border-b border-slate-200 bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Sesi</th>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Bab / Tahapan</th>
                            <th scope="col" class="px-4 py-3">Catatan / Pembahasan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($bimbinganList as $bim): ?>
                            <?php
                            $isAcc = ($bim['status'] ?? '') === 'diterima';
                            $bimBadge = $isAcc ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200';
                            ?>
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3 font-bold text-slate-800">#<?= (int) ($bim['tahapan'] ?? 1) ?></td>
                                <td class="px-4 py-3"><?= $formatDate($bim['tanggal_bimbingan'] ?? $bim['tanggal'] ?? null) ?></td>
                                <td class="px-4 py-3 font-medium text-slate-800"><?= $escape($bim['topik_bimbingan'] ?? $bim['bab'] ?? '-') ?></td>
                                <td class="px-4 py-3 max-w-xs truncate" title="<?= $escape($bim['catatan'] ?? '-') ?>"><?= $escape($bim['catatan'] ?? '-') ?></td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-md border px-2 py-0.5 text-2xs font-semibold <?= $bimBadge ?>">
                                        <?= ucfirst((string) ($bim['status'] ?? '-')) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-sm text-slate-400 py-3 text-center">Belum ada riwayat bimbingan skripsi tercatat.</p>
        <?php endif; ?>
    </section>

    <!-- Keputusan Dosen Pembimbing -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 border-b border-slate-100 pb-3">
            <h2 class="text-base font-bold text-slate-800">Keputusan Dosen Pembimbing</h2>
            <p class="text-xs text-slate-500">Tentukan persetujuan bagi mahasiswa untuk maju ke sidang skripsi.</p>
        </div>

        <?php if ($canApprove || $canReject): ?>
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Form Setujui -->
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5">
                    <h3 class="text-sm font-bold text-emerald-900">Setujui Pengajuan Sidang Skripsi</h3>
                    <p class="mt-1 text-xs text-emerald-700">Mahasiswa telah memenuhi bimbingan dan sertifikat. Mahasiswa akan diizinkan untuk mendaftar sidang skripsi.</p>
                    <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/setujui" method="POST" class="mt-4 space-y-3">
                        <?= Auth::csrfField() ?>
                        <div>
                            <label for="catatan-approve" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Persetujuan (Opsional)</label>
                            <input id="catatan-approve" name="catatan" type="text" placeholder="Catatan pesan untuk mahasiswa..." class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                        </div>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Setujui Pengajuan Sidang
                        </button>
                    </form>
                </div>

                <!-- Form Tolak -->
                <div class="rounded-xl border border-red-200 bg-red-50/40 p-5">
                    <h3 class="text-sm font-bold text-red-900">Tolak Pengajuan Sidang Skripsi</h3>
                    <p class="mt-1 text-xs text-red-700">Pengajuan akan ditolak dan mahasiswa harus berkonsultasi kembali pada bimbingan sebelum mengajukan ulang.</p>
                    <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/tolak" method="POST" class="mt-4 space-y-3">
                        <?= Auth::csrfField() ?>
                        <div>
                            <label for="catatan-reject" class="block text-xs font-semibold text-slate-700 mb-1">Alasan Penolakan <span class="text-red-500">*</span></label>
                            <input id="catatan-reject" name="catatan" type="text" required placeholder="Tuliskan alasan / hal yang harus diperbaiki..." class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-200">
                        </div>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            Tolak Pengajuan
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Persetujuan Pembimbing</p>
                <p class="mt-1 text-sm font-bold text-slate-800"><?= $escape($statusLabel) ?></p>
                <p class="mt-1 text-xs text-slate-500">Pengajuan ini saat ini tidak membutuhkan keputusan lebih lanjut.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Log Aktivitas Skripsi -->
    <?php if (!empty($logs)): ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-800">Riwayat Log Skripsi</h2>
            </div>
            <div class="flow-root">
                <ul class="-mb-6 divide-y divide-slate-100">
                    <?php foreach ($logs as $log): ?>
                        <li class="py-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800"><?= $escape($log['aktivitas'] ?? '-') ?></span>
                                <span class="text-slate-400"><?= $formatDate($log['created_at'] ?? null) ?></span>
                            </div>
                            <?php if (!empty($log['keterangan'])): ?>
                                <p class="mt-1 text-slate-600"><?= $escape($log['keterangan']) ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

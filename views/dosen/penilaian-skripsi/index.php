<?php
$page = 'penilaian-skripsi';
$title = 'Form Penilaian Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$formatNumber = static function ($value): string {
    $num = (float) $value;
    if (abs($num - round($num)) < 0.0001) {
        return (string) (int) round($num);
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
};

$session = is_array($session ?? null) ? $session : [];
$members = is_array($session['members'] ?? null) ? $session['members'] : [];
$examiners = is_array($session['examiners'] ?? null) ? $session['examiners'] : [];
$components = is_array($components ?? null) ? $components : [];
$isChair = (bool) ($isChair ?? false);
$examinerRoleLabel = (string) ($examinerRoleLabel ?? ($isChair ? 'Ketua Penguji' : 'Anggota Penguji'));
$isStarted = (bool) ($isStarted ?? false);
$isClosed = (bool) ($isClosed ?? false);
$canStart = (bool) ($canStart ?? false);
$viewDelaySeconds = max(0, (int) ($viewDelaySeconds ?? 10));
$delayPending = (bool) ($delayPending ?? false);
$delayRemainingSeconds = max(0, (int) ($delayRemainingSeconds ?? 0));
$baseActionUrl = (string) ($baseActionUrl ?? (BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode((string) ($session['id'] ?? '')) . '/nilai'));

$canEdit = $isChair && $isStarted && !$isClosed && !empty($components);
$maxScore = (float) ($session['max_score'] ?? 0);
$minimumScore = (float) ($session['minimum_score'] ?? 0);
$minimumConfigured = (bool) ($session['minimum_configured'] ?? true);

$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500';
$statusLabel = $isClosed ? 'Sesi Ditutup' : ($isStarted ? 'Sesi Sedang Berjalan' : 'Sesi Belum Dimulai');
$statusClass = $isClosed
    ? 'border-slate-300 bg-slate-100 text-slate-700'
    : ($isStarted ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800');
$startLabel = $escape(trim((string) ($session['date'] ?? '') . ' ' . (string) ($session['start'] ?? '')));
$sessionLink = trim((string) ($session['link'] ?? ''));
$sessionLinkScheme = strtolower((string) parse_url($sessionLink, PHP_URL_SCHEME));
$validSessionLink = filter_var($sessionLink, FILTER_VALIDATE_URL) && in_array($sessionLinkScheme, ['http', 'https'], true);
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <a href="<?= BASE_URL ?>/dosen/skripsi/penjadwalan" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
        Kembali ke Jadwal Menguji Skripsi
    </a>

    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($components)): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            Rubrik penilaian Sidang Skripsi belum memiliki komponen penilaian. Hubungi admin untuk melengkapi rubrik terlebih dahulu.
        </div>
    <?php elseif (!$minimumConfigured): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
            Nilai minimum kelulusan Sidang Skripsi belum diatur pada Tahun Akademik. Sistem menggunakan batas default <?= $escape($formatNumber($minimumScore)) ?> dari <?= $escape($formatNumber($maxScore)) ?>.
        </div>
    <?php endif; ?>

    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sidang Skripsi · Tahun Akademik <?= $escape($session['academic_year'] ?? '-') ?></p>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penilaian Sidang Skripsi</h1>
                <p class="mt-1 text-sm font-semibold text-slate-700"><?= $escape($session['title'] ?? '-') ?></p>
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                    <span>Pembimbing: <strong class="font-semibold text-slate-700"><?= $escape($session['pembimbing'] ?? '-') ?></strong></span>
                    <span><?= count($members) ?> mahasiswa</span>
                    <?php if (!empty($session['rubrik_nama'])): ?>
                        <span>Rubrik: <strong class="font-semibold text-slate-700"><?= $escape($session['rubrik_nama']) ?></strong></span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($examiners)): ?>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <?php foreach ($examiners as $examiner): ?>
                            <span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium <?= !empty($examiner['is_chair']) ? 'border-primary/30 bg-primary/5 text-primary' : 'border-slate-200 bg-slate-50 text-slate-600' ?>">
                                <strong><?= $escape($examiner['peran'] ?? 'Penguji') ?>:</strong>
                                <?= $escape($examiner['nama'] ?? '-') ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center xl:flex-col xl:items-end">
                <span class="inline-flex items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $statusClass ?>" role="status"><?= $escape($statusLabel) ?></span>
                <div class="text-sm text-slate-600 sm:text-right">
                    <p class="font-semibold text-slate-800"><?= $escape($session['date'] ?? '-') ?></p>
                    <p class="text-xs text-slate-500"><?= $escape($session['start'] ?? '-') ?>–<?= $escape($session['end'] ?? '-') ?> WIB</p>
                    <p class="mt-1 text-xs text-slate-500">Lokasi: <?= $escape($session['room'] ?? '-') ?></p>
                </div>
                <?php if ($validSessionLink): ?>
                    <a href="<?= $escape($sessionLink) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 transition-colors hover:bg-blue-100">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg>
                        Tautan Sesi
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($canStart): ?>
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-emerald-900">Waktu pelaksanaan sidang telah tercapai.</p>
                        <p class="text-xs text-emerald-700">Sebagai Ketua Penguji, silakan mulai sesi untuk mengaktifkan pengisian nilai dan catatan revisi.</p>
                    </div>
                    <form method="POST" action="<?= $escape($baseActionUrl . '/mulai') ?>">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/40">
                            Mulai Sesi Sidang Skripsi
                        </button>
                    </form>
                </div>
            </div>
        <?php elseif ($isChair && !$isStarted && !$isClosed && !$timeReached): ?>
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900" role="status">
                Sesi belum dapat dimulai. Tombol mulai sesi akan aktif saat mencapai waktu mulai (<strong><?= $startLabel ?> WIB</strong>).
            </div>
        <?php elseif (!$isChair && !$isStarted && !$isClosed): ?>
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600" role="status">
                Menunggu Ketua Penguji memulai sesi sidang skripsi.
            </div>
        <?php endif; ?>
    </header>

    <?php if ($isChair && !$isClosed): ?>
        <form method="POST" action="<?= $escape($baseActionUrl . '/simpan') ?>" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <?= Auth::csrfField() ?>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <?php endif; ?>

        <div class="space-y-6 lg:col-span-2">
            <?php foreach ($members as $memberIndex => $member): ?>
                <?php
                $memberTaId = (string) ($member['tugas_akhir_id'] ?? '');
                $memberScores = is_array($member['scores'] ?? null) ? $member['scores'] : [];
                $hiddenComponents = is_array($member['hidden_score_components'] ?? null) ? $member['hidden_score_components'] : [];
                $priorGuidance = (int) ($member['bimbingan_sebelum'] ?? 0);
                $targetGuidance = (int) ($member['min_bimbingan_baru'] ?? ($priorGuidance + 1));
                ?>
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="member-heading-<?= $memberIndex ?>">
                    <header class="border-b border-slate-100 bg-slate-50/70 p-5 sm:p-6">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 id="member-heading-<?= $memberIndex ?>" class="text-base font-bold text-slate-800"><?= $escape($member['name'] ?? '-') ?></h2>
                                <p class="text-xs text-slate-500">
                                    NIM <?= $escape($member['nim'] ?? '-') ?> · Kelas <?= $escape($member['class'] ?? '-') ?> · Prodi <?= $escape($member['prodi'] ?? '-') ?>
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600">
                                Bimbingan Skripsi Selesai: <strong class="ml-1 text-slate-800"><?= $priorGuidance ?> kali</strong>
                            </span>
                        </div>
                    </header>

                    <div class="p-5 sm:p-6 space-y-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Komponen Penilaian Skripsi</h3>
                        <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                            <?php foreach ($components as $compIndex => $comp): ?>
                                <?php
                                $compId = (string) $comp['id'];
                                $compMax = (float) $comp['max_nilai'];
                                $val = $memberScores[$compId] ?? '';
                                $isHiddenByDelay = in_array($compId, $hiddenComponents, true);
                                ?>
                                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-slate-800"><?= $compIndex + 1 ?>. <?= $escape($comp['nama'] ?? '-') ?></p>
                                        <p class="text-xs text-slate-500">Batas nilai: 0–<?= $compMax ?> (Bobot: <?= $escape($comp['bobot'] ?? '-') ?>%)</p>
                                    </div>
                                    <div class="w-full sm:w-44">
                                        <label for="score-<?= $memberIndex ?>-<?= $escape($compId) ?>" class="sr-only">Nilai <?= $escape($comp['nama'] ?? '') ?></label>
                                        <?php if ($isHiddenByDelay): ?>
                                            <div class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-center text-xs font-medium text-blue-700">
                                                Sinkronisasi (±<?= $delayRemainingSeconds ?>s)
                                            </div>
                                        <?php else: ?>
                                            <input
                                                id="score-<?= $memberIndex ?>-<?= $escape($compId) ?>"
                                                name="scores[<?= $escape($memberTaId) ?>][<?= $escape($compId) ?>]"
                                                type="number"
                                                min="0"
                                                max="<?= $compMax ?>"
                                                step="0.01"
                                                inputmode="decimal"
                                                placeholder="0–<?= $compMax ?>"
                                                value="<?= $escape($val) ?>"
                                                <?= $canEdit ? '' : 'disabled' ?>
                                                class="<?= $inputClass ?>"
                                            >
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="pt-2">
                            <label for="revision-<?= $memberIndex ?>" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan Revisi Sidang Skripsi</label>
                            <?php if (!empty($member['revision_hidden_by_delay'])): ?>
                                <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-center text-xs font-medium text-blue-700">
                                    Catatan revisi sedang dalam jeda sinkronisasi (±<?= $delayRemainingSeconds ?> detik).
                                </div>
                            <?php else: ?>
                                <textarea
                                    id="revision-<?= $memberIndex ?>"
                                    name="revision[<?= $escape($memberTaId) ?>]"
                                    rows="3"
                                    placeholder="Tuliskan catatan revisi sidang skripsi..."
                                    <?= $canEdit ? '' : 'disabled' ?>
                                    class="<?= $inputClass ?> resize-y"
                                ><?= $escape($member['revision'] ?? '') ?></textarea>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <aside class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                <header>
                    <h2 class="text-sm font-bold text-slate-800">Ringkasan Kelulusan Sidang</h2>
                    <p class="text-xs text-slate-500">Nilai minimum kelulusan: <strong><?= $escape($formatNumber($minimumScore)) ?> dari <?= $escape($formatNumber($maxScore)) ?></strong></p>
                </header>

                <div class="space-y-3">
                    <?php foreach ($members as $member): ?>
                        <?php
                        $filled = (int) ($member['filled_count'] ?? 0);
                        $compCount = (int) ($member['component_count'] ?? count($components));
                        $total = (float) ($member['total_score'] ?? 0);
                        $statusHasil = $member['status_hasil'] ?? null;
                        $priorGuidance = (int) ($member['bimbingan_sebelum'] ?? 0);
                        $targetGuidance = (int) ($member['min_bimbingan_baru'] ?? ($priorGuidance + 1));
                        ?>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-800"><?= $escape($member['name'] ?? '-') ?></p>
                                    <p class="text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?></p>
                                </div>
                                <p class="shrink-0 text-base font-bold tabular-nums text-slate-800">
                                    <?= $escape($formatNumber($total)) ?><span class="text-xs font-semibold text-slate-400"> / <?= $escape($formatNumber($maxScore)) ?></span>
                                </p>
                            </div>
                            <p class="mt-2 text-xs text-slate-500"><?= $filled ?> dari <?= $compCount ?> komponen tersimpan.</p>

                            <?php if ($isClosed && $statusHasil !== null): ?>
                                <?php if ($statusHasil === 'Diterima'): ?>
                                    <p class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800">
                                        Diterima · Lanjut ke Revisi Skripsi
                                    </p>
                                <?php else: ?>
                                    <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-800">
                                        Tidak Diterima · Kembali ke Bimbingan Skripsi (+1 bimbingan baru)
                                    </p>
                                <?php endif; ?>
                            <?php elseif (!empty($member['all_filled']) && !$delayPending): ?>
                                <p class="mt-2 text-xs font-semibold <?= !empty($member['meets_minimum']) ? 'text-emerald-700' : 'text-red-700' ?>">
                                    Pratinjau: <?= !empty($member['meets_minimum']) ? 'Memenuhi nilai minimum (Diterima)' : 'Di bawah nilai minimum (Tidak Diterima)' ?>
                                </p>
                            <?php elseif ($delayPending && !$isChair): ?>
                                <p class="mt-2 text-xs font-medium text-blue-700">Menunggu jeda sinkronisasi nilai (±<?= $delayRemainingSeconds ?> detik).</p>
                            <?php else: ?>
                                <p class="mt-2 text-xs text-slate-500">Status kelulusan ditentukan otomatis saat sesi ditutup.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs leading-relaxed text-slate-600" role="status">
                    <?php if ($isClosed): ?>
                        Sesi telah ditutup oleh Ketua Penguji. Hasil akhir sidang telah dikirimkan kepada mahasiswa.
                    <?php elseif ($isStarted): ?>
                        Sesi sedang berjalan. Simpan draft agar nilai tersimpan, lalu tutup sesi untuk mempublikasikan hasil.
                    <?php else: ?>
                        Sesi penilaian hanya dapat dimulai oleh Ketua Penguji setelah mencapai waktu mulai (<?= $startLabel ?> WIB).
                    <?php endif; ?>
                </div>

                <?php if ($isChair && !$isClosed): ?>
                    <div class="space-y-2.5">
                        <button
                            type="submit"
                            formaction="<?= $escape($baseActionUrl . '/simpan') ?>"
                            <?= $canEdit ? '' : 'disabled' ?>
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        >
                            Simpan Draft Penilaian
                        </button>
                        <button
                            type="submit"
                            formaction="<?= $escape($baseActionUrl . '/tutup') ?>"
                            <?= $canEdit ? '' : 'disabled' ?>
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
                            Tutup Sesi &amp; Kirim Hasil
                        </button>
                    </div>
                <?php endif; ?>
            </section>
        </aside>

    <?php if ($isChair && !$isClosed): ?>
        </form>
    <?php else: ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

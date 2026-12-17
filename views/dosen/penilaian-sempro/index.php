<?php
$page = 'penilaian-sempro';
$title = 'Form Penilaian Seminar Proposal - SPIRIT Academic';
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
$viewDelaySeconds = max(0, (int) ($viewDelaySeconds ?? 0));
$delayPending = (bool) ($delayPending ?? false);
$delayRemainingSeconds = max(0, (int) ($delayRemainingSeconds ?? 0));
$baseActionUrl = (string) ($baseActionUrl ?? (BASE_URL . '/dosen/sempro/penjadwalan/' . rawurlencode((string) ($session['id'] ?? '')) . '/nilai'));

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

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php
    $backHref = BASE_URL . '/dosen/sempro/penjadwalan';
    $backLabel = 'Kembali ke Jadwal Menguji';
    require __DIR__ . '/../../components/back-button.php';
    ?>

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
            Rubrik penilaian Seminar Proposal belum memiliki komponen penilaian. Hubungi admin untuk melengkapi rubrik terlebih dahulu.
        </div>
    <?php elseif (!$minimumConfigured): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
            Nilai minimum kelulusan Seminar Proposal belum diatur pada Tahun Akademik. Sistem menggunakan batas default <?= $escape($formatNumber($minimumScore)) ?> dari <?= $escape($formatNumber($maxScore)) ?>.
        </div>
    <?php endif; ?>

    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Seminar Proposal · Tahun Akademik <?= $escape($session['academic_year'] ?? '-') ?></p>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penilaian Seminar Proposal</h1>
                <p class="mt-1 text-sm font-semibold text-slate-700"><?= $escape($session['title'] ?? '-') ?></p>
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                    <span>Pembimbing: <strong class="font-semibold text-slate-700"><?= $escape($session['pembimbing'] ?? '-') ?></strong></span>
                    <span><?= count($members) ?> mahasiswa <?= count($members) > 1 ? 'dalam sesi kelompok' : '(individu)' ?></span>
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
                <span id="sessionStatusBadge" class="inline-flex items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $statusClass ?>" role="status"><?= $escape($statusLabel) ?></span>
                <div class="text-sm text-slate-600 sm:text-right">
                    <p><span class="font-semibold text-slate-700">Jadwal:</span> <?= $escape($session['date'] ?? '-') ?> · <?= $escape($session['start'] ?? '-') ?>–<?= $escape($session['end'] ?? '-') ?> WIB</p>
                    <p>
                        <span class="font-semibold text-slate-700">Lokasi:</span>
                        <?php if (($session['jenis_pelaksanaan'] ?? '') === 'daring' && $validSessionLink): ?>
                            <a href="<?= $escape($sessionLink) ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary underline underline-offset-2 hover:text-primaryhover"><?= $escape($sessionLink) ?></a>
                        <?php else: ?>
                            <?= $escape($session['room'] ?? '-') ?>
                        <?php endif; ?>
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Peran Anda: <strong class="font-semibold text-slate-700"><?= $escape($examinerRoleLabel) ?></strong></p>
                </div>

                <?php if ($isChair && !$isStarted && !$isClosed): ?>
                    <form method="POST" action="<?= $escape($baseActionUrl . '/mulai') ?>">
                        <?= Auth::csrfField() ?>
                        <button type="submit" <?= $canStart ? '' : 'disabled' ?> class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>
                            Mulai Sesi Penilaian
                        </button>
                    </form>
                    <?php if (!$canStart): ?>
                        <p class="text-xs text-slate-500">Sesi baru dapat dimulai pada <?= $startLabel ?> WIB.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if (!$isChair): ?>
        <div class="flex flex-col gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 sm:flex-row sm:items-center sm:justify-between" role="status">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                <div>
                    <p class="font-semibold">Mode Pengamatan (Anggota Penguji)</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-blue-800">
                        Hanya Ketua Penguji yang dapat memulai sesi, mengisi nilai, menulis catatan revisi, serta menutup sesi.
                        <span id="semproDelayNote">
                            <?php if ($viewDelaySeconds > 0 && $delayPending): ?>
                                Pembaruan nilai dari Ketua Penguji sedang menunggu jeda sinkronisasi sistem (±<?= $delayRemainingSeconds ?> detik).
                            <?php elseif ($viewDelaySeconds > 0): ?>
                                Penilaian yang disimpan Ketua Penguji akan tampil di sini dengan jeda sinkronisasi sistem <?= $viewDelaySeconds ?> detik.
                            <?php else: ?>
                                Klik Segarkan Data untuk melihat pembaruan nilai dan catatan revisi terbaru yang disimpan Ketua Penguji tanpa memuat ulang halaman.
                            <?php endif; ?>
                        </span>
                    </p>
                    <p id="semproRefreshMeta" class="mt-1 text-xs font-medium text-blue-700" aria-live="polite">Terakhir diperbarui: <?= $escape(date('H:i:s')) ?></p>
                </div>
            </div>
            <button
                type="button"
                id="btnRefreshSemproStatus"
                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-blue-300 bg-white px-3 py-2 text-xs font-semibold text-blue-800 transition-colors hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
            >
                <svg id="iconRefreshSempro" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                    <path d="M3 3v5h5"></path>
                    <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"></path>
                    <path d="M16 16h5v5"></path>
                </svg>
                <span id="labelRefreshSempro">Segarkan Data</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (count($members) > 1): ?>
        <nav class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Navigasi mahasiswa yang dinilai">
            <div class="mb-3">
                <h2 class="text-sm font-bold text-slate-800">Penilaian Per Mahasiswa</h2>
                <p class="mt-1 text-xs text-slate-500">Seminar dilakukan berkelompok, tetapi nilai, catatan revisi, dan status kelulusan dinilai terpisah untuk setiap mahasiswa pada halaman ini.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($members as $index => $member): ?>
                    <?php $navMemberTaId = (string) ($member['tugas_akhir_id'] ?? $index); ?>
                    <a href="#member-panel-<?= $index ?>" class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-2 text-left text-sm font-semibold text-slate-700 transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary">
                        <span><?= $escape($member['name'] ?? '-') ?></span>
                        <span class="mt-0.5 block text-xs font-normal text-slate-500">
                            NIM <?= $escape($member['nim'] ?? '-') ?>
                            <span data-member-nav-status="<?= $escape($navMemberTaId) ?>"><?php if (!empty($member['status_hasil'])): ?> · <strong><?= $escape($member['status_hasil']) ?></strong><?php endif; ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>

    <?php if ($isChair && !$isClosed): ?>
        <form method="POST" action="<?= $escape($baseActionUrl . '/tutup') ?>" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            <?= Auth::csrfField() ?>
    <?php else: ?>
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
    <?php endif; ?>

        <section class="space-y-8 lg:col-span-2" aria-label="Form penilaian setiap mahasiswa">
            <?php foreach ($members as $memberIndex => $member): ?>
                <?php
                $memberTaId = (string) ($member['tugas_akhir_id'] ?? $memberIndex);
                $memberScores = is_array($member['scores'] ?? null) ? $member['scores'] : [];
                $hiddenComponents = is_array($member['hidden_score_components'] ?? null) ? $member['hidden_score_components'] : [];
                $memberStatus = $member['status_hasil'] ?? null;
                $memberAccepted = $memberStatus === 'Diterima';
                ?>
                <div id="member-panel-<?= $memberIndex ?>" class="space-y-4">
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-label="Informasi mahasiswa">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    Mahasiswa<?= count($members) > 1 ? ' · ' . ($memberIndex + 1) . ' dari ' . count($members) : '' ?>
                                </p>
                                <h2 class="mt-1 text-lg font-bold text-slate-800"><?= $escape($member['name'] ?? '-') ?></h2>
                                <p class="mt-1 text-sm text-slate-500">
                                    NIM <?= $escape($member['nim'] ?? '-') ?>
                                    <span class="px-1">·</span>
                                    <?= $escape($member['class'] ?? '-') ?>
                                    <span class="px-1">·</span>
                                    <?= $escape($member['prodi'] ?? '-') ?>
                                </p>
                            </div>
                            <div class="flex flex-col items-start gap-2 sm:items-end">
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                                    Bimbingan sebelum seminar: <strong class="text-slate-800"><?= (int) ($member['bimbingan_sebelum'] ?? 0) ?> kali</strong>
                                </div>
                                <span
                                    data-member-header-status="<?= $escape($memberTaId) ?>"
                                    class="<?= $memberStatus !== null ? 'inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold ' . ($memberAccepted ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800') : 'hidden' ?>"
                                >
                                    <?php if ($memberStatus !== null): ?>
                                        <?= $escape($memberStatus) ?> (<?= $escape($formatNumber($member['total_score'] ?? 0)) ?> / <?= $escape($formatNumber($maxScore)) ?>)
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="rubric-heading-<?= $memberIndex ?>">
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <h3 id="rubric-heading-<?= $memberIndex ?>" class="text-base font-bold text-slate-800">Form Penilaian &amp; Rubrik</h3>
                            <p class="mt-1 text-sm text-slate-500">
                                Rumus: <strong>Nilai = Skor &times; Bobot</strong>; <strong>Total Nilai = <?= implode(' + ', array_map(static fn ($i): string => 'N' . ($i + 1), array_keys($components))) ?></strong> (Total Bobot <?= $escape($formatNumber(array_sum(array_map(static fn($c) => (float) ($c['bobot'] ?? 0), $components)))) ?>, Maksimum <?= $escape($formatNumber($maxScore)) ?>).
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Panduan Skor: <strong>1</strong> = Terendah &middot; <strong>5</strong> = Tertinggi.
                            </p>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <?php foreach ($components as $componentIndex => $component): ?>
                                <?php
                                $componentId = (string) ($component['id'] ?? $componentIndex);
                                $componentBobot = (float) ($component['effective_bobot'] ?? ($component['bobot'] ?? 0));
                                $isHiddenByDelay = !empty($hiddenComponents[$componentId]);
                                $scoreVal = $isHiddenByDelay ? '' : (string) ($memberScores[$componentId] ?? '');
                                $selectedScale = $scoreVal !== '' ? (int) round((float) $scoreVal) : 0;
                                $selectedNilai = ($selectedScale >= 1 && $selectedScale <= 5) ? round($selectedScale * $componentBobot, 2) : null;
                                ?>
                                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-600">N<?= $componentIndex + 1 ?></span>
                                            <h4 class="text-sm font-semibold text-slate-800"><?= $escape($component['nama'] ?? $component['name'] ?? '-') ?></h4>
                                        </div>
                                        <p class="mt-1 pl-9 text-xs text-slate-500">Bobot: <?= $escape($formatNumber($componentBobot)) ?> · Skala Skor 1–5 (Maks: <?= $escape($formatNumber(5 * $componentBobot)) ?>)</p>
                                    </div>
                                    <div class="w-full sm:w-auto sm:shrink-0">
                                        <div class="mb-1.5 flex items-center justify-between gap-3 text-xs">
                                            <span class="font-semibold text-slate-600">Skor (1–5)</span>
                                            <span class="font-bold tabular-nums text-primary" data-component-nilai="<?= $escape($memberTaId) ?>:<?= $escape($componentId) ?>">
                                                Nilai: <?= $selectedNilai !== null ? $escape($formatNumber($selectedNilai)) : '—' ?>
                                            </span>
                                        </div>
                                        <input
                                            type="hidden"
                                            id="score-<?= $memberIndex ?>-<?= $escape($componentId) ?>"
                                            name="scores[<?= $escape($memberTaId) ?>][<?= $escape($componentId) ?>]"
                                            value="<?= $selectedScale >= 1 && $selectedScale <= 5 ? $selectedScale : '' ?>"
                                            data-score-input
                                            data-member-ta="<?= $escape($memberTaId) ?>"
                                            data-component-id="<?= $escape($componentId) ?>"
                                            data-bobot="<?= $escape((string) $componentBobot) ?>"
                                        >
                                        <div class="flex items-center gap-1.5" role="group" aria-label="Skor <?= $escape($component['nama'] ?? $component['name'] ?? '') ?>">
                                            <?php for ($scale = 1; $scale <= 5; $scale++): ?>
                                                <?php $isActive = $selectedScale === $scale; ?>
                                                <button
                                                    type="button"
                                                    data-score-btn="<?= $scale ?>"
                                                    title="Skor <?= $scale ?> (Nilai: <?= $escape($formatNumber($scale * $componentBobot)) ?>)"
                                                    <?= $canEdit ? '' : 'disabled' ?>
                                                    class="inline-flex h-10 w-10 items-center justify-center rounded-lg border text-sm font-bold transition focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed disabled:opacity-50 <?= $isActive ? 'border-primary bg-primary text-white shadow-sm' : 'border-slate-300 bg-white text-slate-700 hover:border-primary/50 hover:bg-primary/5' ?>"
                                                >
                                                    <?= $scale ?>
                                                </button>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-heading-<?= $memberIndex ?>">
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 id="revision-heading-<?= $memberIndex ?>" class="text-base font-bold text-slate-800">Catatan Revisi</h3>
                                    <p class="mt-1 text-sm text-slate-500">Catatan disimpan terpisah untuk mahasiswa <?= $escape($member['name'] ?? '-') ?>.</p>
                                </div>
                                <span class="inline-flex self-start rounded-lg border border-primary/20 bg-primary/5 px-2.5 py-1 text-xs font-semibold text-primary">Khusus Ketua Penguji</span>
                            </div>
                        </div>
                        <div class="p-5 sm:p-6">
                            <label for="revision-<?= $memberIndex ?>" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Arahan revisi</label>
                            <textarea
                                id="revision-<?= $memberIndex ?>"
                                name="revision[<?= $escape($memberTaId) ?>]"
                                data-member-revision="<?= $escape($memberTaId) ?>"
                                rows="4"
                                placeholder="<?= !empty($member['revision_hidden_by_delay']) ? 'Catatan revisi sedang menunggu jeda sinkronisasi...' : 'Tuliskan catatan revisi untuk mahasiswa ini...' ?>"
                                class="<?= $inputClass ?> resize-y"
                                <?= $canEdit ? '' : 'disabled' ?>
                            ><?= !empty($member['revision_hidden_by_delay']) ? '' : $escape($member['revision'] ?? '') ?></textarea>
                            <p class="mt-2 text-xs text-slate-500">
                                <?= $isChair ? ($isClosed ? 'Sesi sudah ditutup; catatan revisi telah dikirim ke mahasiswa.' : ($isStarted ? 'Dapat diisi dan disimpan oleh Ketua Penguji sebelum sesi ditutup.' : 'Mulai sesi terlebih dahulu untuk mengisi catatan revisi.')) : 'Hanya dapat diisi oleh Ketua Penguji.' ?>
                            </p>
                        </div>
                    </section>
                </div>
            <?php endforeach; ?>
        </section>

        <aside class="lg:sticky lg:top-6" aria-labelledby="summary-heading">
            <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 id="summary-heading" class="text-base font-bold text-slate-800">Ringkasan Penilaian</h2>
                    <p class="mt-1 text-xs text-slate-500">Ringkasan nilai per mahasiswa.</p>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <p class="text-sm leading-relaxed text-blue-900">
                        Total Nilai &ge; <strong><?= $escape($formatNumber($minimumScore)) ?></strong> (Diterima) ; Nilai Total &lt; <strong><?= $escape($formatNumber($minimumScore)) ?></strong> (Ditolak). Maksimum <?= $escape($formatNumber($maxScore)) ?>.
                    </p>
                </div>

                <div class="space-y-3">
                    <?php foreach ($members as $member): ?>
                        <?php
                        $summaryTaId = (string) ($member['tugas_akhir_id'] ?? '');
                        $filled = (int) ($member['filled_count'] ?? 0);
                        $compCount = (int) ($member['component_count'] ?? count($components));
                        $total = (float) ($member['total_score'] ?? 0);
                        $statusHasil = $member['status_hasil'] ?? null;
                        $priorGuidance = (int) ($member['bimbingan_sebelum'] ?? 0);
                        $targetGuidance = (int) ($member['min_bimbingan_baru'] ?? ($priorGuidance + 1));
                        ?>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4" data-summary-card="<?= $escape($summaryTaId) ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-800"><?= $escape($member['name'] ?? '-') ?></p>
                                    <p class="text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?></p>
                                </div>
                                <p class="shrink-0 text-base font-bold tabular-nums text-slate-800">
                                    <span data-summary-total="<?= $escape($summaryTaId) ?>"><?= $escape($formatNumber($total)) ?></span><span class="text-xs font-semibold text-slate-400"> / <?= $escape($formatNumber($maxScore)) ?></span>
                                </p>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">
                                <span data-summary-filled="<?= $escape($summaryTaId) ?>"><?= $filled ?> dari <?= $compCount ?> komponen tersimpan.</span>
                                <?php if ($isChair && !$isClosed): ?>
                                    <span data-summary-dirty="<?= $escape($summaryTaId) ?>" class="ml-1 hidden font-semibold text-amber-700">(belum disimpan)</span>
                                <?php endif; ?>
                            </p>

                            <div data-summary-status="<?= $escape($summaryTaId) ?>">
                                <?php if ($isClosed && $statusHasil !== null): ?>
                                    <?php if ($statusHasil === 'Diterima'): ?>
                                        <p class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800">
                                            Diterima · Lanjut ke Revisi Proposal
                                        </p>
                                    <?php else: ?>
                                        <p class="mt-2 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-800">
                                            Tidak Diterima · Kembali ke Bimbingan Proposal (target <?= $targetGuidance ?> kali total; riwayat <?= $priorGuidance ?> kali tetap dihitung, cukup +1 bimbingan)
                                        </p>
                                    <?php endif; ?>
                                <?php elseif (!empty($member['all_filled']) && !$delayPending): ?>
                                    <p class="mt-2 text-xs font-semibold <?= !empty($member['meets_minimum']) ? 'text-emerald-700' : 'text-red-700' ?>">
                                        Pratinjau: <?= !empty($member['meets_minimum']) ? 'Total Nilai ≥ ' . $escape($formatNumber($minimumScore)) . ' (Diterima)' : 'Nilai Total < ' . $escape($formatNumber($minimumScore)) . ' (Ditolak)' ?>
                                    </p>
                                <?php elseif ($delayPending && !$isChair): ?>
                                    <p class="mt-2 text-xs font-medium text-blue-700">Menunggu jeda sinkronisasi nilai (±<?= $delayRemainingSeconds ?> detik).</p>
                                <?php else: ?>
                                    <p class="mt-2 text-xs text-slate-500">Status kelulusan ditentukan otomatis saat sesi ditutup.</p>
                                <?php endif; ?>
                            </div>

                            <?php if ($isClosed): ?>
                                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3">
                                    <a href="<?= $escape($baseActionUrl . '/berita-acara/' . rawurlencode($summaryTaId)) ?>" target="_blank" rel="noopener"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <span>Lihat Berita Acara</span>
                                    </a>
                                    <a href="<?= $escape($baseActionUrl . '/berita-acara/' . rawurlencode($summaryTaId) . '?download=1') ?>"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="7 10 12 15 17 10"></polyline>
                                            <line x1="12" y1="15" x2="12" y2="3"></line>
                                        </svg>
                                        <span>Unduh Berita Acara</span>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="sessionStatusNote" class="rounded-xl border border-slate-200 bg-white p-4 text-xs leading-relaxed text-slate-600" role="status">
                    <?php if ($isClosed): ?>
                        Sesi telah ditutup oleh Ketua Penguji. Hasil akhir sudah dikirimkan kepada mahasiswa.
                    <?php elseif ($isStarted): ?>
                        Sesi sedang berjalan. Simpan draft agar perkembangan nilai tersimpan, lalu tutup sesi untuk mengirimkan hasil akhir ke mahasiswa.
                    <?php else: ?>
                        Sesi penilaian hanya dapat dimulai oleh Ketua Penguji setelah menyentuh waktu mulai jadwal (<?= $startLabel ?> WIB).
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
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
<script>
(function () {
    const statusEndpointUrl = <?= json_encode($baseActionUrl . '/status', JSON_UNESCAPED_SLASHES) ?>;
    const isChairRole = <?= $isChair ? 'true' : 'false' ?>;
    const canEditScores = <?= $canEdit ? 'true' : 'false' ?>;
    const minScore = <?= json_encode($minimumScore) ?>;
    const maxScoreVal = <?= json_encode($maxScore) ?>;
    const startLabelText = <?= json_encode(trim((string) ($session['date'] ?? '') . ' ' . (string) ($session['start'] ?? ''))) ?>;

    function formatScoreNumber(val) {
        const num = parseFloat(val);
        if (isNaN(num)) return '0';
        if (Math.abs(num - Math.round(num)) < 0.0001) {
            return String(Math.round(num));
        }
        return num.toFixed(2).replace(/\.?0+$/, '');
    }

    function applyButtonGroupState(group, selectedVal) {
        if (!group) return;
        const normalized = selectedVal ? String(selectedVal) : '';
        group.querySelectorAll('[data-score-btn]').forEach(function (b) {
            const active = normalized !== '' && b.getAttribute('data-score-btn') === normalized;
            b.classList.toggle('border-primary', active);
            b.classList.toggle('bg-primary', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('shadow-sm', active);
            b.classList.toggle('border-slate-300', !active);
            b.classList.toggle('bg-white', !active);
            b.classList.toggle('text-slate-700', !active);
            b.classList.toggle('hover:border-primary/50', !active);
            b.classList.toggle('hover:bg-primary/5', !active);
        });
    }

    function setSummaryStatusText(container, className, text) {
        if (!container) return;
        while (container.firstChild) {
            container.removeChild(container.firstChild);
        }
        const p = document.createElement('p');
        p.className = className;
        p.textContent = text;
        container.appendChild(p);
    }

    function recalculateMember(taId, markDirty) {
        if (!taId) return;
        const inputs = document.querySelectorAll('[data-score-input][data-member-ta="' + taId + '"]');
        let total = 0;
        let filled = 0;
        const compCount = inputs.length;

        inputs.forEach(function (input) {
            const compId = input.getAttribute('data-component-id') || '';
            const bobot = parseFloat(input.getAttribute('data-bobot') || '0');
            const scale = parseFloat(input.value || '');
            const nilaiEl = document.querySelector('[data-component-nilai="' + taId + ':' + compId + '"]');

            if (!isNaN(scale) && scale >= 1 && scale <= 5) {
                const weighted = Math.round(scale * (isNaN(bobot) ? 0 : bobot) * 100) / 100;
                total += weighted;
                filled++;
                if (nilaiEl) {
                    nilaiEl.textContent = 'Nilai: ' + formatScoreNumber(weighted);
                }
            } else if (nilaiEl) {
                nilaiEl.textContent = 'Nilai: —';
            }
        });

        total = Math.round(total * 100) / 100;

        const totalEl = document.querySelector('[data-summary-total="' + taId + '"]');
        if (totalEl) {
            totalEl.textContent = formatScoreNumber(total);
        }

        const filledEl = document.querySelector('[data-summary-filled="' + taId + '"]');
        if (filledEl) {
            filledEl.textContent = filled + ' dari ' + compCount + ' komponen ' + (markDirty ? 'terisi.' : 'tersimpan.');
        }

        if (markDirty) {
            const dirtyEl = document.querySelector('[data-summary-dirty="' + taId + '"]');
            if (dirtyEl) {
                dirtyEl.classList.remove('hidden');
            }
        }

        const statusContainer = document.querySelector('[data-summary-status="' + taId + '"]');
        if (statusContainer) {
            if (compCount > 0 && filled === compCount) {
                const meetsMin = total >= Number(minScore);
                setSummaryStatusText(
                    statusContainer,
                    'mt-2 text-xs font-semibold ' + (meetsMin ? 'text-emerald-700' : 'text-red-700'),
                    meetsMin
                        ? 'Pratinjau: Total Nilai ≥ ' + formatScoreNumber(minScore) + ' (Diterima)'
                        : 'Pratinjau: Nilai Total < ' + formatScoreNumber(minScore) + ' (Ditolak)'
                );
            } else {
                setSummaryStatusText(
                    statusContainer,
                    'mt-2 text-xs text-slate-500',
                    'Status kelulusan ditentukan otomatis saat sesi ditutup.'
                );
            }
        }
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-score-btn]');
        if (!btn || btn.disabled) return;
        const group = btn.closest('[role="group"]');
        const wrap = group ? group.parentElement : null;
        const input = wrap ? wrap.querySelector('[data-score-input]') : null;
        if (!input) return;

        const val = btn.getAttribute('data-score-btn') || '';
        input.value = val;
        applyButtonGroupState(group, val);
        recalculateMember(input.getAttribute('data-member-ta') || '', true);
    });

    if (canEditScores) {
        const seenTaIds = new Set();
        document.querySelectorAll('[data-score-input][data-member-ta]').forEach(function (input) {
            const taId = input.getAttribute('data-member-ta') || '';
            if (taId && !seenTaIds.has(taId)) {
                seenTaIds.add(taId);
                recalculateMember(taId, false);
            }
        });
    }

    const btnRefresh = document.getElementById('btnRefreshSemproStatus');
    const iconRefresh = document.getElementById('iconRefreshSempro');
    const labelRefresh = document.getElementById('labelRefreshSempro');
    const refreshMeta = document.getElementById('semproRefreshMeta');
    const delayNote = document.getElementById('semproDelayNote');
    const sessionStatusBadge = document.getElementById('sessionStatusBadge');
    const sessionStatusNote = document.getElementById('sessionStatusNote');

    if (btnRefresh) {
        btnRefresh.addEventListener('click', async function () {
            btnRefresh.disabled = true;
            if (iconRefresh) iconRefresh.classList.add('animate-spin');
            if (labelRefresh) labelRefresh.textContent = 'Menyegarkan...';

            try {
                const response = await fetch(statusEndpointUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store'
                });
                const data = await response.json();
                if (!response.ok || !data || !data.ok) {
                    throw new Error((data && data.message) ? data.message : 'Gagal menyegarkan data penilaian.');
                }

                const isClosedState = Boolean(data.is_closed);
                const isStartedState = Boolean(data.is_started);
                const delayPendingState = Boolean(data.delay_pending);
                const delayRemaining = Number(data.delay_remaining_seconds || 0);
                const viewDelay = Number(data.view_delay_seconds || 0);
                const activeMinScore = data.minimum_score !== undefined ? Number(data.minimum_score) : Number(minScore);
                const activeMaxScore = data.max_score !== undefined ? Number(data.max_score) : Number(maxScoreVal);

                if (sessionStatusBadge) {
                    sessionStatusBadge.className = 'inline-flex items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold ' + (
                        isClosedState
                            ? 'border-slate-300 bg-slate-100 text-slate-700'
                            : (isStartedState ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800')
                    );
                    sessionStatusBadge.textContent = isClosedState
                        ? 'Sesi Ditutup'
                        : (isStartedState ? 'Sesi Sedang Berjalan' : 'Sesi Belum Dimulai');
                }

                if (sessionStatusNote) {
                    if (isClosedState) {
                        sessionStatusNote.textContent = 'Sesi telah ditutup oleh Ketua Penguji. Hasil akhir sudah dikirimkan kepada mahasiswa.';
                    } else if (isStartedState) {
                        sessionStatusNote.textContent = 'Sesi sedang berjalan. Simpan draft agar perkembangan nilai tersimpan, lalu tutup sesi untuk mengirimkan hasil akhir ke mahasiswa.';
                    } else {
                        sessionStatusNote.textContent = 'Sesi penilaian hanya dapat dimulai oleh Ketua Penguji setelah menyentuh waktu mulai jadwal (' + startLabelText + ' WIB).';
                    }
                }

                if (delayNote) {
                    if (viewDelay > 0 && delayPendingState) {
                        delayNote.textContent = 'Pembaruan nilai dari Ketua Penguji sedang menunggu jeda sinkronisasi sistem (±' + delayRemaining + ' detik).';
                    } else if (viewDelay > 0) {
                        delayNote.textContent = 'Penilaian yang disimpan Ketua Penguji akan tampil di sini dengan jeda sinkronisasi sistem ' + viewDelay + ' detik.';
                    } else {
                        delayNote.textContent = 'Klik Segarkan Data untuk melihat pembaruan nilai dan catatan revisi terbaru yang disimpan Ketua Penguji tanpa memuat ulang halaman.';
                    }
                }

                const membersList = Array.isArray(data.members) ? data.members : [];
                membersList.forEach(function (member) {
                    const taId = String(member.tugas_akhir_id || '');
                    if (!taId) return;

                    const scoresMap = (member.scores && typeof member.scores === 'object') ? member.scores : {};
                    const hiddenMap = (member.hidden_score_components && typeof member.hidden_score_components === 'object') ? member.hidden_score_components : {};

                    document.querySelectorAll('[data-score-input][data-member-ta="' + taId + '"]').forEach(function (input) {
                        const compId = input.getAttribute('data-component-id') || '';
                        const bobot = parseFloat(input.getAttribute('data-bobot') || '0');
                        const isHidden = Boolean(hiddenMap[compId]);
                        if (isHidden) {
                            return;
                        }
                        const rawVal = scoresMap[compId] !== undefined ? String(scoresMap[compId]) : '';
                        const parsedScale = rawVal !== '' ? Math.round(parseFloat(rawVal)) : 0;
                        const validScale = parsedScale >= 1 && parsedScale <= 5 ? String(parsedScale) : '';

                        input.value = validScale;
                        const wrap = input.parentElement;
                        const group = wrap ? wrap.querySelector('[role="group"]') : null;
                        applyButtonGroupState(group, validScale);

                        const nilaiEl = document.querySelector('[data-component-nilai="' + taId + ':' + compId + '"]');
                        if (nilaiEl) {
                            if (validScale !== '') {
                                const weighted = Math.round(parsedScale * (isNaN(bobot) ? 0 : bobot) * 100) / 100;
                                nilaiEl.textContent = 'Nilai: ' + formatScoreNumber(weighted);
                            } else {
                                nilaiEl.textContent = 'Nilai: —';
                            }
                        }
                    });

                    const revTextarea = document.querySelector('[data-member-revision="' + taId + '"]');
                    if (revTextarea) {
                        const revHidden = Boolean(member.revision_hidden_by_delay);
                        if (!revHidden) {
                            revTextarea.value = String(member.revision || '');
                            revTextarea.placeholder = 'Tuliskan catatan revisi untuk mahasiswa ini...';
                        }
                    }

                    const hasHiddenComponents = Object.keys(hiddenMap).length > 0;
                    if (!hasHiddenComponents) {
                        const totalEl = document.querySelector('[data-summary-total="' + taId + '"]');
                        if (totalEl) {
                            totalEl.textContent = formatScoreNumber(member.total_score || 0);
                        }

                        const filledEl = document.querySelector('[data-summary-filled="' + taId + '"]');
                        if (filledEl) {
                            filledEl.textContent = Number(member.filled_count || 0) + ' dari ' + Number(member.component_count || 0) + ' komponen tersimpan.';
                        }
                    }

                    const statusContainer = document.querySelector('[data-summary-status="' + taId + '"]');
                    if (statusContainer) {
                        const statusHasil = member.status_hasil ? String(member.status_hasil) : '';
                        if (isClosedState && statusHasil !== '') {
                            if (statusHasil === 'Diterima') {
                                setSummaryStatusText(
                                    statusContainer,
                                    'mt-2 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800',
                                    'Diterima · Lanjut ke Revisi Proposal'
                                );
                            } else {
                                const priorGuidance = Number(member.bimbingan_sebelum || 0);
                                const targetGuidance = Number(member.min_bimbingan_baru || (priorGuidance + 1));
                                setSummaryStatusText(
                                    statusContainer,
                                    'mt-2 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-800',
                                    'Tidak Diterima · Kembali ke Bimbingan Proposal (target ' + targetGuidance + ' kali total; riwayat ' + priorGuidance + ' kali tetap dihitung, cukup +1 bimbingan)'
                                );
                            }
                        } else if (Boolean(member.all_filled) && !delayPendingState) {
                            const meetsMin = Boolean(member.meets_minimum);
                            setSummaryStatusText(
                                statusContainer,
                                'mt-2 text-xs font-semibold ' + (meetsMin ? 'text-emerald-700' : 'text-red-700'),
                                meetsMin
                                    ? 'Pratinjau: Total Nilai ≥ ' + formatScoreNumber(activeMinScore) + ' (Diterima)'
                                    : 'Pratinjau: Nilai Total < ' + formatScoreNumber(activeMinScore) + ' (Ditolak)'
                            );
                        } else if (delayPendingState && !isChairRole) {
                            setSummaryStatusText(
                                statusContainer,
                                'mt-2 text-xs font-medium text-blue-700',
                                'Menunggu jeda sinkronisasi nilai (±' + delayRemaining + ' detik).'
                            );
                        } else {
                            setSummaryStatusText(
                                statusContainer,
                                'mt-2 text-xs text-slate-500',
                                'Status kelulusan ditentukan otomatis saat sesi ditutup.'
                            );
                        }
                    }

                    const headerStatusEl = document.querySelector('[data-member-header-status="' + taId + '"]');
                    if (headerStatusEl) {
                        const statusHasil = member.status_hasil ? String(member.status_hasil) : '';
                        if (statusHasil !== '') {
                            const accepted = statusHasil === 'Diterima';
                            headerStatusEl.className = 'inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold ' + (
                                accepted ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800'
                            );
                            headerStatusEl.textContent = statusHasil + ' (' + formatScoreNumber(member.total_score || 0) + ' / ' + formatScoreNumber(activeMaxScore) + ')';
                        } else {
                            headerStatusEl.className = 'hidden';
                            headerStatusEl.textContent = '';
                        }
                    }

                    const navStatusEl = document.querySelector('[data-member-nav-status="' + taId + '"]');
                    if (navStatusEl) {
                        while (navStatusEl.firstChild) {
                            navStatusEl.removeChild(navStatusEl.firstChild);
                        }
                        const statusHasil = member.status_hasil ? String(member.status_hasil) : '';
                        if (statusHasil !== '') {
                            navStatusEl.appendChild(document.createTextNode(' · '));
                            const strongEl = document.createElement('strong');
                            strongEl.textContent = statusHasil;
                            navStatusEl.appendChild(strongEl);
                        }
                    }
                });

                if (refreshMeta) {
                    refreshMeta.classList.remove('text-red-700');
                    refreshMeta.classList.add('text-blue-700');
                    refreshMeta.textContent = 'Terakhir diperbarui: ' + (data.refreshed_at || '');
                }
            } catch (err) {
                if (refreshMeta) {
                    refreshMeta.classList.remove('text-blue-700');
                    refreshMeta.classList.add('text-red-700');
                    refreshMeta.textContent = err && err.message ? err.message : 'Gagal menyegarkan data.';
                }
            } finally {
                btnRefresh.disabled = false;
                if (iconRefresh) iconRefresh.classList.remove('animate-spin');
                if (labelRefresh) labelRefresh.textContent = 'Segarkan Data';
            }
        });
    }
})();
</script>

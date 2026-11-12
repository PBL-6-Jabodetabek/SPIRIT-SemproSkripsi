<?php
$page = 'hasil-sempro';
$title = 'Hasil Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$result = is_array($result ?? null) ? $result : [];
$scores = is_array($result['scores'] ?? null) ? $result['scores'] : [];
$sessionClosed = (bool) ($sessionClosed ?? false);
$accepted = ($result['status'] ?? '') === 'Diterima';
$statusClass = $accepted
    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
    : 'border-red-200 bg-red-50 text-red-800';
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="rounded-2xl border border-slate-200 bg-gradient-to-r from-primary to-primaryhover p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-white/75">Seminar Proposal · Tahun Akademik <?= $escape($result['academic_year'] ?? '-') ?></p>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-white sm:text-2xl"><?= $escape($result['student'] ?? '-') ?></h1>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-white/80">
                    <span>NIM <?= $escape($result['nim'] ?? '-') ?></span>
                    <span><?= $escape($result['class'] ?? '-') ?></span>
                </div>
                <div class="mt-4 max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/75">Judul Topik</p>
                    <p class="mt-1 text-sm font-medium leading-relaxed text-white"><?= $escape($result['topic'] ?? '-') ?></p>
                </div>
            </div>

            <div class="flex shrink-0 flex-col gap-3 lg:items-end">
                <?php if ($sessionClosed): ?>
                    <span class="inline-flex items-center rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $statusClass ?>" role="status">
                        <?= $escape($result['status'] ?? '-') ?>
                    </span>
                <?php else: ?>
                    <span class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800" role="status">Hasil Belum Diumumkan</span>
                <?php endif; ?>
                <div class="text-sm text-white/85 lg:text-right">
                    <p><span class="font-semibold text-white">Jadwal:</span> <?= $escape($result['date'] ?? '-') ?> · <?= $escape($result['time'] ?? '-') ?></p>
                    <p><span class="font-semibold text-white">Lokasi:</span> <?= $escape($result['location'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    </header>

    <?php if (!$sessionClosed): ?>
        <section class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 shadow-sm" role="status" aria-live="polite">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11a.75.75 0 00-1.5 0v4a.75.75 0 001.5 0V7zm-.75 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"></path></svg>
            <div>
                <h2 class="font-semibold">Hasil seminar belum tersedia</h2>
                <p class="mt-1 leading-relaxed">Nilai dan status kelulusan akan ditampilkan setelah Ketua Penguji menutup sesi penilaian.</p>
            </div>
        </section>
    <?php else: ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="score-heading">
            <div class="flex flex-col gap-2 border-b border-slate-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="score-heading" class="text-base font-bold text-slate-800">Rincian Penilaian</h2>
                    <p class="mt-1 text-sm text-slate-500">Nilai akhir merupakan jumlah nilai dari seluruh komponen.</p>
                </div>
                <p class="text-xs font-medium text-slate-500">Nilai minimum kelulusan: <?= (int) ($result['minimum_score'] ?? 400) ?> / 500</p>
            </div>

            <div class="mt-2 divide-y divide-slate-200">
                <?php foreach ($scores as $score): ?>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-sm font-medium text-slate-700"><?= $escape($score['name'] ?? '-') ?></span>
                        <span class="text-sm font-bold tabular-nums text-slate-800"><?= (int) ($score['score'] ?? 0) ?> <span class="font-normal text-slate-500">/ 100</span></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-1 flex flex-col gap-3 border-t border-slate-300 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-bold text-slate-800">Total Nilai</p>
                    <p class="mt-1 text-xs text-slate-500">Maksimum <?= count($scores) * 100 ?> dari <?= count($scores) ?> komponen</p>
                </div>
                <p class="text-3xl font-bold tabular-nums text-slate-900"><?= (int) ($result['total'] ?? 0) ?><span class="ml-1 text-base font-semibold text-slate-400">/ 500</span></p>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold text-slate-800">Status Kelulusan</p>
                <span class="inline-flex self-start rounded-lg border px-3 py-1.5 text-sm font-semibold <?= $statusClass ?>" role="status"><?= $escape($result['status'] ?? '-') ?></span>
            </div>
        </section>

        <?php if (!empty($result['revision'])): ?>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="revision-heading">
                <div class="border-b border-slate-200 pb-4">
                    <h2 id="revision-heading" class="text-base font-bold text-slate-800">Catatan Revisi</h2>
                    <p class="mt-1 text-sm text-slate-500">Arahan dari Ketua Penguji setelah sesi seminar ditutup.</p>
                </div>
                <article class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary" aria-hidden="true">BW</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-800"><?= $escape($result['reviewer'] ?? '-') ?></p>
                            <p class="text-xs text-slate-500"><?= $escape($result['reviewer_role'] ?? 'Penguji') ?></p>
                        </div>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-slate-700"><?= $escape($result['revision']) ?></p>
                </article>
            </section>
        <?php endif; ?>

        <?php if ($accepted): ?>
            <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <p>Seminar proposal diterima. Silakan lanjutkan ke tahap Revisi Proposal sesuai catatan penguji.</p>
            </div>
        <?php else: ?>
            <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="status">
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-10.293a1 1 0 00-1.414-1.414L10 8.586 7.707 6.293a1 1 0 00-1.414 1.414L8.586 10l-2.293 2.293a1 1 0 101.414 1.414L10 11.414l2.293 2.293a1 1 0 001.414-1.414L11.414 10l2.293-2.293z" clip-rule="evenodd"></path></svg>
                <p>Seminar proposal belum mencapai nilai minimum. Proses kembali ke bimbingan; riwayat bimbingan tetap dihitung dan perlu satu bimbingan tambahan sebelum mengajukan seminar kembali.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

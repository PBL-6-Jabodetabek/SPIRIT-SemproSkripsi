<?php
$page = 'hasil-sempro';
$title = 'Hasil Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatNumber = static fn (float $value): string => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
$result = is_array($result ?? null) ? $result : [];
$scores = is_array($result['scores'] ?? null) && !empty($result['scores']) ? $result['scores'] : [];
$totalScore = (float) ($result['total'] ?? 0);
$maxScore = (float) ($result['max_score'] ?? 0);
$isWaiting = ($result['status'] ?? '') === 'Menunggu' || empty($sessionClosed);
$passed = !$isWaiting && ($result['status'] ?? '') === 'Diterima';
$statusLabel = $isWaiting ? 'Menunggu Penilaian' : ($passed ? 'Lulus dengan Revisi' : 'Tidak Lulus');
$statusClasses = $isWaiting
    ? 'border-amber-200 bg-amber-50 text-amber-800'
    : ($passed ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800');
$revisionNotes = is_array($result['revisions'] ?? null) && !empty($result['revisions'])
    ? $result['revisions']
    : (!empty($result['revision']) ? [[
        'reviewer' => $result['reviewer'] ?? '-',
        'role'     => $result['reviewer_role'] ?? 'Ketua Penguji',
        'note'     => $result['revision'],
    ]] : []);
$studentName = (string) ($result['student'] ?? ($currentUser['nama_lengkap'] ?? 'Mahasiswa'));
$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1)) ?: 'DS';
};
?>

<!-- Struktur: banner hasil, rincian nilai, dan catatan revisi dari penguji. -->
<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php if ($isWaiting): ?>
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm" role="status" aria-live="polite">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                <div class="space-y-1 text-sm">
                    <p class="font-bold text-amber-900">Menunggu Penjadwalan &amp; Penilaian Seminar Proposal</p>
                    <p class="leading-relaxed text-amber-800">
                        Hasil Seminar Proposal Anda belum tersedia. Pastikan proses pendaftaran telah disetujui, menunggu penjadwalan dari Admin, dan sesi seminar telah selesai dinilai oleh dewan penguji.
                    </p>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2.5 border-t border-amber-200/70 pt-4">
                <a href="<?= BASE_URL ?>/mahasiswa/sempro/pendaftaran" class="inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-white px-4 py-2 text-xs font-semibold text-amber-900 shadow-sm transition hover:bg-amber-100/60 focus:outline-none focus:ring-2 focus:ring-amber-300">
                    <span>Cek Status Pendaftaran Sempro</span>
                </a>
                <button type="button" disabled class="inline-flex cursor-not-allowed items-center gap-2 rounded-lg bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-500">
                    <span>Lanjut ke Revisi Proposal (Terkunci)</span>
                </button>
            </div>
        </section>
    <?php endif; ?>

    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 max-w-3xl space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                        Hasil Seminar Proposal
                    </span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800">
                        TA <?= $escape($result['academic_year'] ?? '-') ?>
                    </span>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800 sm:text-3xl"><?= $escape($studentName) ?></h1>
                    <p class="mt-1 text-sm font-semibold text-slate-500">NIM: <span class="text-slate-800"><?= $escape($result['nim'] ?? '-') ?></span></p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Judul Proposal</p>
                    <p class="mt-1 text-sm font-medium leading-relaxed text-slate-800"><?= $escape($result['topic'] ?? '-') ?></p>
                </div>
            </div>
            <div class="flex shrink-0 flex-col gap-3 sm:items-end">
                <span class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold <?= $statusClasses ?>" role="status">
                    <?php if ($isWaiting): ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <?php elseif ($passed): ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                    <?php else: ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                    <?php endif; ?>
                    <?= $statusLabel ?>
                </span>
                <div class="text-xs text-slate-500 sm:text-right space-y-0.5">
                    <p><span class="font-bold text-slate-800">Jadwal:</span> <?= $escape($result['date'] ?? '-') ?> · <?= $escape($result['time'] ?? '-') ?></p>
                    <p><span class="font-bold text-slate-800">Lokasi:</span> <?= $escape($result['location'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    </header>

    <?php if (!$isWaiting && !empty($hasBeritaAcara)): ?>
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm sm:p-6" aria-labelledby="berita-acara-heading">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </span>
                    <div>
                        <h2 id="berita-acara-heading" class="text-base font-bold text-slate-800">Berita Acara Seminar Proposal</h2>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-600">Berita Acara resmi penilaian Seminar Proposal telah diterbitkan dan tersedia dalam format PDF.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="<?= BASE_URL ?>/mahasiswa/sempro/hasil/berita-acara" target="_blank" rel="noopener"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:border-slate-400 hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span>Lihat Berita Acara</span>
                    </a>
                    <a href="<?= BASE_URL ?>/mahasiswa/sempro/hasil/berita-acara?download=1"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Unduh Berita Acara</span>
                    </a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="score-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6"><h2 id="score-heading" class="text-base font-bold text-slate-800">Rincian Nilai</h2><p class="mt-1 text-sm text-slate-500">Nilai setiap komponen penilaian seminar proposal.</p></div>
        <?php if (empty($scores)): ?>
            <div class="px-6 py-12 text-center text-sm italic text-slate-400">
                Rincian nilai akan tampil setelah sesi Seminar Proposal selesai dinilai oleh dewan penguji.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500"><tr><th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Komponen</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 text-left font-semibold">Bobot</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 text-left font-semibold sm:px-6">Nilai</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php $sumWeightedMax = 0.0; ?>
                        <?php foreach ($scores as $scoreIndex => $score): ?>
                            <?php
                            $rawWeight = $score['bobot'] ?? $score['weight'] ?? (100 / max(1, count($scores)));
                            $weightFloat = is_string($rawWeight)
                                ? (float) str_replace(['%', ' '], '', $rawWeight)
                                : (float) $rawWeight;
                            $weightNumeric = ($weightFloat > 0 && $weightFloat <= 1)
                                ? round($weightFloat * 100, 2)
                                : $weightFloat;
                            $weightLabel = $formatNumber($weightNumeric) . '%';
                            $rawScore = (float) ($score['score'] ?? 0);
                            $rawMax = (float) ($score['max_nilai'] ?? 5);
                            if ($rawMax <= 0) {
                                $rawMax = 5.0;
                            }
                            $weightedScore = isset($score['weighted_score'])
                                ? (float) $score['weighted_score']
                                : round($rawScore * $weightNumeric, 2);
                            $weightedMax = isset($score['weighted_max'])
                                ? (float) $score['weighted_max']
                                : round($rawMax * $weightNumeric, 2);
                            $sumWeightedMax += $weightedMax;
                            ?>
                            <tr><td class="px-5 py-4 font-medium text-slate-700 sm:px-6"><?= $escape($score['name'] ?? '-') ?></td><td class="px-5 py-4 text-center text-slate-600"><?= $escape($weightLabel) ?></td><td class="px-5 py-4 text-right font-bold tabular-nums text-slate-800 sm:px-6"><?= $escape($formatNumber($weightedScore)) ?><span class="ml-1 font-normal text-slate-400">/ <?= $escape($formatNumber($weightedMax)) ?></span></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php $displayMaxScore = $maxScore > 0 ? $maxScore : $sumWeightedMax; ?>
            <div class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div><p class="text-sm font-semibold text-slate-700">Total Nilai</p><p class="mt-0.5 text-xs text-slate-500">Nilai minimum kelulusan: <?= $escape($formatNumber((float) ($result['minimum_score'] ?? 0))) ?></p></div>
                <p class="text-3xl font-bold tabular-nums tracking-tight text-slate-900"><?= $escape($formatNumber($totalScore)) ?><span class="ml-1 text-base font-semibold text-slate-400">/ <?= $escape($formatNumber($displayMaxScore)) ?></span></p>
            </div>
        <?php endif; ?>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6"><h2 id="revision-heading" class="text-base font-bold text-slate-800">Catatan Revisi</h2><p class="mt-1 text-sm text-slate-500">Arahan dari dosen penguji setelah sesi seminar ditutup.</p></div>
        <?php if (empty($revisionNotes)): ?>
            <div class="px-6 py-10 text-center text-sm italic text-slate-400">
                <?= $isWaiting ? 'Catatan revisi akan dirilis setelah sesi Seminar Proposal selesai dinilai.' : 'Tidak ada catatan revisi.' ?>
            </div>
        <?php else: ?>
            <ol class="space-y-3 p-5 sm:p-6">
                <?php foreach ($revisionNotes as $note): ?>
                    <?php $reviewer = (string) ($note['reviewer'] ?? '-'); ?>
                    <li class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                        <div class="flex items-start gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary" aria-hidden="true"><?= $escape($initials($reviewer)) ?></span><div class="min-w-0"><p class="text-sm font-semibold text-slate-800"><?= $escape($reviewer) ?></p><p class="mt-0.5 text-xs text-slate-500"><?= $escape($note['role'] ?? 'Penguji') ?></p></div></div>
                        <p class="mt-3 text-sm leading-relaxed text-slate-700"><?= $escape($note['note'] ?? '-') ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <?php if (!$isWaiting): ?>
            <?php if ($passed): ?>
                <div class="border-t border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 sm:px-6">
                    <p class="font-semibold">Seminar proposal lulus dengan revisi.</p>
                    <p class="mt-1">Nilai Anda telah memenuhi batas minimum kelulusan. Silakan masuk ke tahap revisi proposal dan perbaiki proposal berdasarkan catatan dewan penguji.</p>
                    <div class="mt-3">
                        <a href="<?= BASE_URL ?>/mahasiswa/sempro/revisi" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700">
                            <span>Lanjut ke Revisi Proposal</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="border-t border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900 sm:px-6">
                    <p class="font-semibold">Hasil Seminar Proposal: Tidak Diterima</p>
                    <p class="mt-1">Total nilai yang diperoleh (<?= $escape($formatNumber($totalScore)) ?>) belum mencapai ambang batas minimum (<?= $escape($formatNumber((float) ($result['minimum_score'] ?? 0))) ?>). Sesuai ketentuan akademik, Anda wajib mendaftar seminar proposal kembali dari awal. Silakan penuhi bimbingan tambahan (+1 kali), unggah draft proposal terbaru, mintakan persetujuan pembimbing kembali, lalu daftarkan seminar proposal ulang.</p>
                    <div class="mt-3">
                        <a href="<?= BASE_URL ?>/mahasiswa/sempro/pendaftaran" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-red-700">
                            <span>Daftar Sempro Lagi (Kembali ke Pendaftaran Sempro)</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
<?php
$page = 'hasil-sempro';
$title = 'Hasil Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$result = is_array($result ?? null) ? $result : [];
$scores = is_array($result['scores'] ?? null) && !empty($result['scores']) ? $result['scores'] : [
    ['name' => 'Presentasi', 'bobot' => '20%', 'score' => 85],
    ['name' => 'Penguasaan Materi', 'bobot' => '30%', 'score' => 90],
    ['name' => 'Metodologi', 'bobot' => '30%', 'score' => 80],
    ['name' => 'Sistematika', 'bobot' => '20%', 'score' => 85],
];
$totalScore = (int) ($result['total'] ?? array_sum(array_map(static fn ($item) => (float) ($item['score'] ?? 0), $scores)));
$passed = ($result['status'] ?? 'Diterima') === 'Diterima';
$statusLabel = $passed ? 'Lulus dengan Revisi' : 'Tidak Lulus';
$statusClasses = $passed ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800';
$revisionNotes = is_array($result['revisions'] ?? null) ? $result['revisions'] : [[
    'reviewer' => $result['reviewer'] ?? 'Bambang Warsuta, M.T.I.',
    'role' => $result['reviewer_role'] ?? 'Penguji 1 · Ketua',
    'note' => $result['revision'] ?? 'Perjelas latar belakang masalah pada Bab I dan tambahkan sumber primer terbaru untuk mendukung rumusan masalah penelitian.',
]];
$studentName = $result['student'] ?? 'Bagas Wicaksono';
$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
};
?>

<!-- Struktur: banner hasil, rincian nilai, dan catatan revisi dari penguji. -->
<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 max-w-3xl space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                        Hasil Seminar Proposal
                    </span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-neutral-dark">
                        TA <?= $escape($result['academic_year'] ?? '2026/2027') ?>
                    </span>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-dark sm:text-3xl"><?= $escape($studentName) ?></h1>
                    <p class="mt-1 text-sm font-semibold text-neutral-muted">NIM: <span class="text-neutral-dark"><?= $escape($result['nim'] ?? '2307411001') ?></span> · Kelas <?= $escape($result['class'] ?? 'TI - 3A') ?></p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-neutral-muted">Judul Proposal</p>
                    <p class="mt-1 text-sm font-medium leading-relaxed text-neutral-dark"><?= $escape($result['topic'] ?? 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Web') ?></p>
                </div>
            </div>
            <div class="flex shrink-0 flex-col gap-3 sm:items-end">
                <span class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold <?= $statusClasses ?>" role="status">
                    <?php if ($passed): ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                    <?php else: ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                    <?php endif; ?>
                    <?= $statusLabel ?>
                </span>
                <div class="text-xs text-neutral-muted sm:text-right space-y-0.5">
                    <p><span class="font-bold text-neutral-dark">Jadwal:</span> <?= $escape($result['date'] ?? '23 November 2026') ?> · <?= $escape($result['time'] ?? '09.00 WIB') ?></p>
                    <p><span class="font-bold text-neutral-dark">Lokasi:</span> <?= $escape($result['location'] ?? 'Ruang A-303') ?></p>
                </div>
            </div>
        </div>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="score-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6"><h2 id="score-heading" class="text-base font-bold text-slate-800">Rincian Nilai</h2><p class="mt-1 text-sm text-slate-500">Nilai setiap komponen penilaian seminar proposal.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500"><tr><th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Komponen</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 text-center font-semibold">Bobot</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right font-semibold sm:px-6">Nilai</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($scores as $scoreIndex => $score): ?>
                        <?php
                        $weightValue = $score['bobot'] ?? $score['weight'] ?? (100 / max(1, count($scores)));
                        $weightLabel = is_string($weightValue) && str_contains($weightValue, '%')
                            ? $weightValue
                            : rtrim(rtrim(number_format((float) $weightValue * ((float) $weightValue <= 1 ? 100 : 1), 1, '.', ''), '0'), '.') . '%';
                        ?>
                        <tr><td class="px-5 py-4 font-medium text-slate-700 sm:px-6"><?= $escape($score['name'] ?? '-') ?></td><td class="px-5 py-4 text-center text-slate-600"><?= $escape($weightLabel) ?></td><td class="px-5 py-4 text-right font-bold tabular-nums text-slate-800 sm:px-6"><?= $escape($score['score'] ?? '-') ?><span class="ml-1 font-normal text-slate-400">/ 100</span></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div><p class="text-sm font-semibold text-slate-700">Total Nilai</p><p class="mt-0.5 text-xs text-slate-500">Nilai minimum kelulusan: <?= (int) ($result['minimum_score'] ?? 400) ?></p></div>
            <p class="text-3xl font-bold tabular-nums tracking-tight text-slate-900"><?= $totalScore ?><span class="ml-1 text-base font-semibold text-slate-400">/ <?= count($scores) * 100 ?></span></p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6"><h2 id="revision-heading" class="text-base font-bold text-slate-800">Catatan Revisi</h2><p class="mt-1 text-sm text-slate-500">Arahan dari dosen penguji setelah sesi seminar ditutup.</p></div>
        <ol class="space-y-3 p-5 sm:p-6">
            <?php foreach ($revisionNotes as $note): ?>
                <?php $reviewer = (string) ($note['reviewer'] ?? '-'); ?>
                <li class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                    <div class="flex items-start gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary" aria-hidden="true"><?= $escape($initials($reviewer)) ?></span><div class="min-w-0"><p class="text-sm font-semibold text-slate-800"><?= $escape($reviewer) ?></p><p class="mt-0.5 text-xs text-slate-500"><?= $escape($note['role'] ?? 'Penguji') ?></p></div></div>
                    <p class="mt-3 text-sm leading-relaxed text-slate-700"><?= $escape($note['note'] ?? '-') ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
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
                <p class="mt-1">Total nilai yang diperoleh (<?= $totalScore ?>) belum mencapai ambang batas minimum (<?= (int) ($result['minimum_score'] ?? 0) ?>). Sesuai ketentuan akademik, Anda wajib mendaftar seminar proposal kembali dari awal. Silakan penuhi bimbingan tambahan (+1 kali), unggah draft proposal terbaru, mintakan persetujuan pembimbing kembali, lalu daftarkan seminar proposal ulang.</p>
                <div class="mt-3">
                    <a href="<?= BASE_URL ?>/mahasiswa/sempro/pendaftaran" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-red-700">
                        <span>Daftar Sempro Lagi (Kembali ke Pendaftaran Sempro)</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

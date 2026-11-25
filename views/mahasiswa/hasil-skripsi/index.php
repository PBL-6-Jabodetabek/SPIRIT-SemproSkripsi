<?php
$page = 'hasil-skripsi';
$title = 'Hasil Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$result = is_array($result ?? null) ? $result : [];
$scores = is_array($result['scores'] ?? null) && !empty($result['scores']) ? $result['scores'] : [];
$totalScore = (float) ($result['total'] ?? 0);
$passed = ($result['status'] ?? '') === 'Diterima';
$isWaiting = ($result['status'] ?? '') === 'Menunggu';

$statusLabel = $isWaiting ? 'Menunggu Penilaian' : ($passed ? 'Lulus dengan Revisi' : 'Tidak Lulus');
$statusClasses = $isWaiting
    ? 'border-amber-200 bg-amber-50 text-amber-800'
    : ($passed ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800');

$studentName = (string) ($result['student'] ?? 'Bagas Wicaksono');
$reviewer = (string) ($result['reviewer'] ?? '-');
$reviewerRole = (string) ($result['reviewer_role'] ?? 'Ketua Penguji');
$revisionNote = (string) ($result['revision'] ?? '');

$revisionNotes = is_array($result['revisions'] ?? null) && !empty($result['revisions'])
    ? $result['revisions']
    : ($revisionNote !== '' ? [[
        'reviewer' => $reviewer,
        'role' => $reviewerRole,
        'note' => $revisionNote,
    ]] : []);

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1)) ?: 'DS';
};
?>

<!-- Struktur: Banner Hasil Sidang, Rincian Komponen Nilai, Catatan Dewan Penguji, dan Lembar Surat Persetujuan/Tindak Lanjut -->
<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Header Informasi Mahasiswa & Status Sidang -->
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 max-w-3xl space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                        Hasil Sidang Skripsi
                    </span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-neutral-dark">
                        TA <?= $escape($result['academic_year'] ?? '-') ?>
                    </span>
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-dark sm:text-3xl"><?= $escape($studentName) ?></h1>
                    <p class="mt-1 text-sm font-semibold text-neutral-muted">NIM: <span class="text-neutral-dark"><?= $escape($result['nim'] ?? '-') ?></span> · Kelas <?= $escape($result['class'] ?? '-') ?></p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-neutral-muted">Judul Skripsi</p>
                    <p class="mt-1 text-sm font-medium leading-relaxed text-neutral-dark"><?= $escape($result['topic'] ?? '-') ?></p>
                </div>
            </div>
            <div class="flex shrink-0 flex-col gap-3 sm:items-end">
                <span class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold <?= $statusClasses ?>" role="status">
                    <?php if ($passed): ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                    <?php elseif ($isWaiting): ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <?php else: ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                    <?php endif; ?>
                    <?= $statusLabel ?>
                </span>
                <div class="text-xs text-neutral-muted sm:text-right space-y-0.5">
                    <p><span class="font-bold text-neutral-dark">Jadwal:</span> <?= $escape($result['date'] ?? '-') ?> · <?= $escape($result['time'] ?? '-') ?></p>
                    <p><span class="font-bold text-neutral-dark">Lokasi:</span> <?= $escape($result['location'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    </header>

    <!-- Card 1: Rincian Nilai Sidang Skripsi -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="score-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="score-heading" class="text-base font-bold text-slate-800">Rincian Nilai</h2>
            <p class="mt-1 text-sm text-slate-500">Nilai setiap komponen penilaian sidang skripsi dari dewan penguji.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Komponen Penilaian</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-center font-semibold">Bobot</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right font-semibold sm:px-6">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($scores)): ?>
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-slate-400 italic sm:px-6">
                                <?= $isWaiting ? 'Komponen nilai akan ditampilkan setelah sesi sidang skripsi ditutup oleh Ketua Penguji.' : 'Belum ada rincian nilai sidang skripsi.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($scores as $score): ?>
                            <?php
                            $weightValue = $score['bobot'] ?? $score['weight'] ?? 0;
                            $weightLabel = is_string($weightValue) && str_contains($weightValue, '%')
                                ? $weightValue
                                : (floatval($weightValue) > 0 ? rtrim(rtrim(number_format((float) $weightValue * ((float) $weightValue <= 1 ? 100 : 1), 1, '.', ''), '0'), '.') . '%' : '-');
                            ?>
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-700 sm:px-6"><?= $escape($score['name'] ?? '-') ?></td>
                                <td class="px-5 py-4 text-center text-slate-600"><?= $escape($weightLabel) ?></td>
                                <td class="px-5 py-4 text-right font-bold tabular-nums text-slate-800 sm:px-6">
                                    <?= $escape($score['score'] ?? '-') ?>
                                    <span class="ml-1 font-normal text-slate-400">/ <?= (float) ($score['max_score'] ?? 100) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <p class="text-sm font-semibold text-slate-700">Total Nilai Sidang</p>
                <p class="mt-0.5 text-xs text-slate-500">Nilai ambang batas minimum kelulusan: <?= (float) ($result['minimum_score'] ?? 0) ?></p>
            </div>
            <p class="text-3xl font-bold tabular-nums tracking-tight text-slate-900">
                <?= $totalScore ?><span class="ml-1 text-base font-semibold text-slate-400">/ <?= (float) ($result['max_score'] ?? 100) ?></span>
            </p>
        </div>
    </section>

    <!-- Card 2: Catatan Revisi Dewan Penguji -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="revision-heading" class="text-base font-bold text-slate-800">Catatan Revisi</h2>
            <p class="mt-1 text-sm text-slate-500">Arahan dan catatan perbaikan naskah skripsi dari dewan penguji sidang.</p>
        </div>
        <div class="p-5 sm:p-6">
            <?php if (empty($revisionNotes)): ?>
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-slate-400">
                    <p class="text-sm italic">
                        <?= $isWaiting ? 'Catatan revisi akan dirilis bersamaan dengan pengumuman nilai akhir oleh Ketua Penguji.' : 'Tidak ada catatan revisi khusus.' ?>
                    </p>
                </div>
            <?php else: ?>
                <ol class="space-y-3">
                    <?php foreach ($revisionNotes as $note): ?>
                        <?php $noteReviewer = (string) ($note['reviewer'] ?? $reviewer); ?>
                        <li class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary" aria-hidden="true">
                                    <?= $escape($initials($noteReviewer)) ?>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800"><?= $escape($noteReviewer) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= $escape($note['role'] ?? $reviewerRole) ?></p>
                                </div>
                            </div>
                            <p class="mt-3 text-sm leading-relaxed text-slate-700 whitespace-pre-line"><?= $escape($note['note'] ?? '-') ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <!-- Banner Tindak Lanjut & Surat Persetujuan -->
        <?php if ($passed): ?>
            <div class="border-t border-emerald-200 bg-emerald-50 px-5 py-5 text-sm text-emerald-900 sm:px-6 space-y-3">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    </div>
                    <div>
                        <p class="font-bold text-base text-emerald-950">Selamat! Anda dinyatakan Lulus Sidang Skripsi.</p>
                        <p class="mt-1 text-emerald-800 leading-relaxed">
                            Total nilai Anda telah memenuhi syarat kelulusan. Surat persetujuan / konfirmasi hasil sidang telah diterbitkan. Silakan konfirmasi persetujuan hasil sidang dan lanjutkan proses perbaikan naskah pada tahap revisi skripsi.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <!-- Tombol Konfirmasi Surat Persetujuan Hasil Sidang -->
                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil/konfirmasi" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        <span>Surat Persetujuan &amp; Konfirmasi Sidang</span>
                    </a>
                    <!-- Tombol Lanjut ke Revisi Skripsi -->
                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/revisi" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <span>Lanjut ke Revisi Skripsi</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                    </a>
                </div>
            </div>
        <?php elseif (!$isWaiting): ?>
            <div class="border-t border-red-200 bg-red-50 px-5 py-5 text-sm text-red-900 sm:px-6 space-y-3">
                <div class="flex items-start gap-3">
                    <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-red-600 text-white">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                    </div>
                    <div>
                        <p class="font-bold text-base text-red-950">Hasil Sidang Skripsi: Tidak Diterima</p>
                        <p class="mt-1 text-red-800 leading-relaxed">
                            Total nilai yang diperoleh (<?= $totalScore ?>) belum mencapai ambang batas minimum kelulusan skripsi (<?= (float) ($result['minimum_score'] ?? 0) ?>). Sesuai ketentuan akademik, Anda diwajibkan mengulang sesi bimbingan tambahan (+1 kali) dengan dosen pembimbing sebelum dapat mendaftar sidang skripsi kembali.
                        </p>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">
                        <span>Kembali ke Bimbingan Skripsi</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

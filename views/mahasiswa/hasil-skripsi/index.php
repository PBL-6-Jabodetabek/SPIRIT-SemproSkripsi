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

$revisionNote = (string) ($result['revision'] ?? '');
$reviewer = (string) ($result['reviewer'] ?? '-');
$studentName = (string) ($result['student'] ?? 'Mahasiswa');
?>

<main class="mx-auto max-w-5xl space-y-6 font-sans">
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

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="score-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="score-heading" class="text-base font-bold text-slate-800">Rincian Nilai Sidang Skripsi</h2>
            <p class="mt-1 text-sm text-slate-500">Nilai setiap komponen penilaian sidang skripsi.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-semibold sm:px-6">Komponen</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-center font-semibold">Bobot</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right font-semibold sm:px-6">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($scores)): ?>
                        <tr>
                            <td colspan="3" class="px-5 py-6 text-center text-sm text-slate-500">
                                <?= $isWaiting ? 'Nilai belum difinalisasi oleh dewan penguji.' : 'Belum ada rincian nilai.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $hasParamGrouping = false;
                        foreach ($scores as $s) {
                            if (trim((string) ($s['parameter_uji'] ?? '')) !== '') {
                                $hasParamGrouping = true;
                                break;
                            }
                        }
                        $lastParamGroup = null;
                        ?>
                        <?php foreach ($scores as $score): ?>
                            <?php
                            $paramGroup = trim((string) ($score['parameter_uji'] ?? ''));
                            $paramLabel = $paramGroup !== '' ? $paramGroup : 'Tanpa Parameter Uji';
                            if ($hasParamGrouping && $paramLabel !== $lastParamGroup):
                                $lastParamGroup = $paramLabel;
                            ?>
                                <tr class="bg-slate-50/80">
                                    <td colspan="3" class="px-5 py-2 text-xs font-bold uppercase tracking-wider text-primary sm:px-6">
                                        <?= $escape($paramLabel) ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-700 sm:px-6"><?= $escape($score['name'] ?? '-') ?></td>
                                <td class="px-5 py-4 text-center text-slate-600"><?= $escape($score['bobot'] ?? '-') ?></td>
                                <td class="px-5 py-4 text-right font-bold tabular-nums text-slate-800 sm:px-6">
                                    <?= (float) ($score['score'] ?? 0) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <p class="text-sm font-semibold text-slate-700">Total Nilai</p>
                <p class="mt-0.5 text-xs text-slate-500">Nilai minimum kelulusan: <?= (float) ($result['minimum_score'] ?? 0) ?></p>
            </div>
            <p class="text-3xl font-bold tabular-nums tracking-tight text-slate-900">
                <?= $totalScore ?><span class="ml-1 text-base font-semibold text-slate-400">/ <?= (float) ($result['max_score'] ?? 100) ?></span>
            </p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="revision-heading" class="text-base font-bold text-slate-800">Catatan Revisi Sidang Skripsi</h2>
            <p class="mt-1 text-sm text-slate-500">Arahan dan catatan perbaikan dari dewan penguji.</p>
        </div>
        <div class="p-5 sm:p-6">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <span>Dewan Penguji (Ketua): <strong><?= $escape($reviewer) ?></strong></span>
                </div>
                <p class="mt-2 text-sm leading-relaxed text-slate-700">
                    <?= $revisionNote !== '' ? nl2br($escape($revisionNote)) : '<span class="italic text-slate-400">Belum ada catatan revisi.</span>' ?>
                </p>
            </div>
        </div>

        <?php if ($passed): ?>
            <div class="border-t border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900 sm:px-6">
                <p class="font-semibold">Selamat! Anda dinyatakan Lulus Sidang Skripsi.</p>
                <p class="mt-1">Nilai Anda telah memenuhi batas minimum kelulusan skripsi. Silakan lakukan konfirmasi hasil sidang dan lanjutkan ke tahap revisi skripsi.</p>
                <div class="mt-3 flex flex-wrap gap-2.5">
                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil/konfirmasi" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary-light">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span>Konfirmasi Hasil Sidang</span>
                    </a>
                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/revisi" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-neutral-dark transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary-light">
                        <span>Lanjut ke Revisi Skripsi</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                    </a>
                </div>
            </div>
        <?php elseif (!$isWaiting): ?>
            <div class="border-t border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900 sm:px-6">
                <p class="font-semibold">Hasil Sidang Skripsi: Tidak Diterima</p>
                <p class="mt-1">Total nilai yang diperoleh (<?= $totalScore ?>) belum mencapai batas minimum kelulusan (<?= (float) ($result['minimum_score'] ?? 0) ?>). Sesuai ketentuan akademik, Anda wajib mengulang tahap bimbingan skripsi (+1 kali bimbingan tambahan) sebelum mendaftar sidang skripsi kembali.</p>
                <div class="mt-3">
                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan" class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">
                        <span>Kembali ke Bimbingan Skripsi</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

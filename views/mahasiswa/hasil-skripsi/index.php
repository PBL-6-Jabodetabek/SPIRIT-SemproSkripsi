<?php
$page = 'hasil-skripsi';
$title = 'Hasil Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$result = is_array($result ?? null) ? $result : [];
$members = is_array($members ?? null) ? $members : [];
$selectedMemberId = (string) ($selectedMemberId ?? ($result['id'] ?? ''));
$ownMahasiswaId = (string) ($ownMahasiswaId ?? ($result['id'] ?? ''));
$isOwnResult = $ownMahasiswaId !== '' && (string) ($result['id'] ?? '') === $ownMahasiswaId;
$success = $success ?? Auth::pullFlash('success');
$error = $error ?? Auth::pullFlash('error');
$scores = is_array($result['scores'] ?? null) && !empty($result['scores']) ? $result['scores'] : [];
$totalScore = (float) ($result['total'] ?? 0);
$passed = ($result['status'] ?? '') === 'Diterima';
$isWaiting = ($result['status'] ?? '') === 'Menunggu';

$studentName = (string) ($result['student'] ?? '-');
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

$hasRevisions = !empty($revisionNotes);
$explicitDecision = trim((string) ($result['keputusan_final'] ?? ''));
$statusLabel = $isWaiting
    ? 'Menunggu Penilaian'
    : ($explicitDecision !== '' ? $explicitDecision : ($passed ? ($hasRevisions ? 'Lulus dengan Revisi' : 'Lulus') : 'Tidak Lulus'));
$isLulusDenganRevisi = ($statusLabel === 'Lulus dengan Revisi');
$confirmationAction = (string) ($result['confirmation_action'] ?? '');
$isAlreadyConfirmed = !empty($result['student_confirmed']);
$statusClasses = $isWaiting
    ? 'border-amber-200 bg-amber-50 text-amber-800'
    : ($passed ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800');

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1)) ?: 'DS';
};
?>

<!-- Struktur: Banner Hasil Sidang, Rincian Komponen Nilai, Catatan Dewan Penguji, dan Lembar Surat Persetujuan/Tindak Lanjut -->
<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm" role="status">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$isWaiting): ?>
        <?php if ($passed): ?>
            <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm" role="status" aria-live="polite">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <div class="space-y-1 text-sm">
                        <p class="font-bold text-emerald-900">
                            <?php if ($isAlreadyConfirmed): ?>
                                <?= $isLulusDenganRevisi ? 'Hasil Sidang Skripsi: Lulus dengan Revisi' : 'Selamat! Anda dinyatakan Lulus.' ?>
                            <?php else: ?>
                                <?= $isLulusDenganRevisi ? 'Draf Keputusan Sidang Skripsi: Lulus dengan Revisi' : 'Draf Keputusan Sidang Skripsi: Lulus' ?>
                            <?php endif; ?>
                        </p>
                        <p class="leading-relaxed text-emerald-800">
                            <?php if ($isAlreadyConfirmed): ?>
                                <?php if (empty($result['session_closed'])): ?>
                                    Konfirmasi Anda telah dikirim. Menunggu Ketua Penguji menetapkan hasil akhir dan mengirimkan Berita Acara secara otomatis.
                                <?php else: ?>
                                    <?= $isLulusDenganRevisi
                                        ? 'Anda telah menerima hasil sidang. Berita Acara dan Surat Keputusan (SK) telah diterbitkan. Silakan selesaikan Revisi Skripsi sesuai catatan dewan penguji.'
                                        : 'Anda telah menerima hasil sidang dan dinyatakan Lulus tanpa kewajiban Revisi Skripsi. Berita Acara dan Surat Keputusan (SK) telah diterbitkan.' ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= $isLulusDenganRevisi
                                    ? 'Draf status kelulusan (Lulus dengan Revisi), rincian nilai, dan catatan revisi telah dikirimkan kepada Anda. Klik "Terima Hasil Sidang" untuk mengonfirmasi dan meneruskannya ke penetapan akhir Ketua Penguji, atau "Tolak Hasil" jika tidak menyetujui hasil.'
                                    : 'Draf status kelulusan (Lulus), rincian nilai, dan catatan telah dikirimkan kepada Anda. Anda tidak perlu Revisi Skripsi. Klik "Terima Hasil Sidang" untuk mengonfirmasi dan meneruskannya ke penetapan akhir Ketua Penguji, atau "Tolak Hasil" jika tidak menyetujui hasil.' ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <?php if ($isOwnResult): ?>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-emerald-200/70 pt-4">
                        <?php if ($isAlreadyConfirmed): ?>
                            <?php if ($confirmationAction === 'tolak'): ?>
                                <span class="inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-white px-3.5 py-2 text-xs font-semibold text-amber-800">
                                    <svg class="h-4 w-4 text-amber-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                    </svg>
                                    Hasil Ditolak — Menunggu Penjadwalan Ulang (Belum Terjadwal)
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-2 rounded-lg border border-emerald-300 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-800">
                                    <svg class="h-4 w-4 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <?= $isLulusDenganRevisi ? 'Hasil Diterima — Lanjutkan ke Revisi Skripsi' : 'Hasil Diterima — Lulus (Tanpa Revisi Skripsi)' ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <form id="formKonfirmasiHasil" method="POST" action="<?= BASE_URL ?>/mahasiswa/skripsi/hasil/konfirmasi" class="flex flex-wrap items-center gap-2.5">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="ta_id" value="<?= $escape($result['tugas_akhir_id'] ?? '') ?>">
                                <input type="hidden" name="action_type" id="actionTypeInput" value="terima">

                                <button type="submit" id="btnTerimaHasil"
                                    class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-50">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>Terima Hasil Sidang</span>
                                </button>

                                <button type="button" id="btnTolakHasil"
                                    class="inline-flex items-center gap-2 rounded-lg border border-red-300 bg-white px-4 py-2 text-xs font-semibold text-red-700 shadow-sm transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300 disabled:cursor-not-allowed disabled:opacity-50">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="15" y1="9" x2="9" y2="15"></line>
                                        <line x1="9" y1="9" x2="15" y2="15"></line>
                                    </svg>
                                    <span>Tolak Hasil</span>
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($isLulusDenganRevisi && $confirmationAction === 'terima' && !empty($result['session_closed'])): ?>
                            <a href="<?= BASE_URL ?>/mahasiswa/skripsi/revisi" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/20">
                                <span>Lanjut ke Revisi Skripsi</span>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6"></path>
                                </svg>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-sm" role="alert">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                    <div class="space-y-1 text-sm">
                        <p class="font-bold text-red-900">Hasil Sidang Skripsi: Tidak Lulus</p>
                        <p class="leading-relaxed text-red-800">
                            <?php if ($confirmationAction === 'tolak'): ?>
                                Anda menolak draf hasil sidang skripsi sehingga keputusan akhir ditetapkan <strong>Tidak Lulus</strong>. Sesuai ketentuan akademik, Anda wajib kembali ke tahap Bimbingan Skripsi dan menyelesaikan bimbingan tambahan (+1 kali) sebelum mendaftar sidang skripsi kembali.
                            <?php else: ?>
                                Total nilai yang diperoleh (<?= (float) ($result['total_sum_4_assessors'] ?? $totalScore) ?>) belum mencapai ambang batas minimum kelulusan skripsi (<?= (float) ($result['minimum_score'] ?? 0) ?>). Sesuai ketentuan akademik, Anda diwajibkan mengulang sesi bimbingan tambahan (+1 kali) dengan dosen pembimbing sebelum dapat mendaftar sidang skripsi kembali.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <div class="mt-4 border-t border-red-200/70 pt-4">
                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan" class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">
                        <span>Kembali ke Bimbingan Skripsi</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6"></path>
                        </svg>
                    </a>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Header Informasi Mahasiswa & Status Sidang -->
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0 max-w-3xl space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                        Hasil Sidang Skripsi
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
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Judul Skripsi</p>
                    <p class="mt-1 text-sm font-medium leading-relaxed text-slate-800"><?= $escape($result['topic'] ?? '-') ?></p>
                </div>
            </div>
            <div class="flex shrink-0 flex-col gap-3 sm:items-end">
                <span class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold <?= $statusClasses ?>" role="status">
                    <?php if ($passed): ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m5 12 4 4L19 6"></path>
                        </svg>
                    <?php elseif ($isWaiting): ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    <?php else: ?>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m18 6-12 12M6 6l12 12"></path>
                        </svg>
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
        <?php if (!empty($result['assessors']) && is_array($result['assessors'])): ?>
            <div class="border-t border-slate-200 px-5 py-5 space-y-4 sm:px-6">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Rincian Nilai Per Komponen &amp; Per Penilai (4 Dosen)</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Penjabaran nilai setiap komponen dari Ketua Penguji, Penguji 2, Penguji 3, dan Dosen Pembimbing.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <?php foreach ($result['assessors'] as $a): ?>
                        <?php $aScores = is_array($a['scores'] ?? null) ? $a['scores'] : []; ?>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-4 py-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold uppercase tracking-wider text-primary"><?= $escape($a['peran'] ?? '-') ?></p>
                                    <p class="truncate text-sm font-semibold text-slate-800"><?= $escape($a['nama'] ?? '-') ?></p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span class="text-base font-extrabold tabular-nums text-slate-900"><?= $escape($a['total_score'] ?? 0) ?></span>
                                    <span class="text-xs font-normal text-slate-400">/ 100</span>
                                </div>
                            </div>
                            <?php if (!empty($aScores)): ?>
                                <table class="w-full border-collapse text-left text-xs">
                                    <thead class="border-b border-slate-100 bg-slate-50/40 text-slate-500">
                                        <tr>
                                            <th scope="col" class="px-4 py-2 font-semibold">Komponen Penilaian</th>
                                            <th scope="col" class="px-4 py-2 text-right font-semibold">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php foreach ($aScores as $compScore): ?>
                                            <tr>
                                                <td class="px-4 py-2.5 text-slate-700">
                                                    <?php if (!empty($compScore['parameter_uji'])): ?>
                                                        <span class="block text-xs font-semibold uppercase tracking-wide text-slate-400"><?= $escape($compScore['parameter_uji']) ?></span>
                                                    <?php endif; ?>
                                                    <span class="font-medium"><?= $escape($compScore['nama'] ?? '-') ?></span>
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-2.5 text-right font-bold tabular-nums text-slate-800">
                                                    <?= $escape($compScore['skor'] ?? 0) ?>
                                                    <span class="font-normal text-slate-400">/ <?= (float) ($compScore['max_nilai'] ?? 100) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p class="px-4 py-3 text-xs italic text-slate-400">Rincian komponen tidak tersedia.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Total Keseluruhan di Paling Bawah -->
        <?php
        $nrpVal = isset($result['nrp']) && $result['nrp'] !== null ? (float) $result['nrp'] : null;
        $nrbVal = isset($result['nrb']) && $result['nrb'] !== null ? (float) $result['nrb'] : null;
        $nsVal = isset($result['ns']) && $result['ns'] !== null ? (float) $result['ns'] : $totalScore;
        ?>
        <div class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div class="space-y-0.5">
                <p class="text-sm font-bold text-slate-800">Total Keseluruhan Nilai Sidang</p>
                <p class="text-xs text-slate-500">
                    <?php if ($nrpVal !== null && $nrbVal !== null): ?>
                        NS = (NRB + 2 × NRP) / 3 = (<strong class="text-slate-800"><?= $escape($nrbVal) ?></strong> + 2 × <strong class="text-slate-800"><?= $escape($nrpVal) ?></strong>) / 3 = <strong class="text-slate-900"><?= $escape($nsVal) ?> / 100</strong> ·
                    <?php elseif (isset($result['total_sum_4_assessors'])): ?>
                        Total Jumlah 4 Penilai: <strong class="text-slate-800"><?= $escape($result['total_sum_4_assessors']) ?></strong> ÷ 4 = <strong class="text-slate-900"><?= $totalScore ?> / 100</strong>
                    <?php endif; ?>
                </p>
            </div>
            <div class="flex flex-wrap items-baseline gap-4 sm:text-right">
                <?php if ($nrpVal === null && $nrbVal === null && isset($result['total_sum_4_assessors'])): ?>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total (4 Penilai)</p>
                        <p class="text-2xl font-extrabold tabular-nums text-primary"><?= $escape($result['total_sum_4_assessors']) ?></p>
                    </div>
                <?php endif; ?>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nilai Akhir (NS)</p>
                    <p class="text-3xl font-bold tabular-nums tracking-tight text-slate-900">
                        <?= $escape($nsVal) ?><span class="ml-1 text-base font-semibold text-slate-400">/ <?= (float) ($result['max_score'] ?? 100) ?></span>
                    </p>
                </div>
            </div>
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
    </section>
    <!-- Card 3: Berita Acara & Surat Keputusan (SK) Sidang Skripsi -->
    <?php if (!$isWaiting && ($isAlreadyConfirmed || !$passed) && !empty($result['session_closed'])): ?>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="documents-heading">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="documents-heading" class="text-base font-bold text-slate-800">Berita Acara &amp; Surat Keputusan (SK)</h2>
                    <p class="mt-1 text-sm text-slate-500">Dokumen resmi hasil Sidang Skripsi yang diterbitkan otomatis oleh sistem.</p>
                </div>
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 print:hidden">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    <span>Cetak / Unduh PDF (BA &amp; SK)</span>
                </button>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-primary">Berita Acara Sidang Skripsi</span>
                    </div>
                    <p class="text-xs text-slate-600">Mahasiswa: <strong class="text-slate-800"><?= $escape($studentName) ?></strong> (NIM <?= $escape($result['nim'] ?? '-') ?>)</p>
                    <p class="text-xs text-slate-600">Status Kelulusan: <strong class="text-slate-800"><?= $escape($statusLabel) ?></strong></p>
                    <p class="text-xs text-slate-600">Jadwal: <strong class="text-slate-800"><?= $escape(($result['date'] ?? '-') . ' · ' . ($result['time'] ?? '-')) ?></strong></p>
                    <p class="text-xs text-slate-600">Lokasi: <strong class="text-slate-800"><?= $escape($result['location'] ?? '-') ?></strong></p>
                    <?php if (isset($result['ns'])): ?>
                        <p class="text-xs text-slate-600">Nilai Sidang (NS): <strong class="text-slate-800"><?= $escape($result['ns']) ?> / 100</strong><?php if (isset($result['nrp'], $result['nrb'])): ?> (NRB: <?= $escape($result['nrb']) ?> | NRP: <?= $escape($result['nrp']) ?>)<?php endif; ?></p>
                        <p class="text-xs text-slate-600">Huruf &amp; Angka Mutu: <strong class="text-slate-800"><?= $escape($result['huruf_mutu'] ?? '-') ?> (<?= $escape($result['angka_mutu'] ?? '-') ?>)</strong></p>
                    <?php elseif (isset($result['total_sum_4_assessors'])): ?>
                        <p class="text-xs text-slate-600">Rincian Nilai: <strong class="text-slate-800">Jumlah <?= $escape($result['total_sum_4_assessors']) ?> ÷ 4 = <?= $totalScore ?> / 100</strong></p>
                    <?php else: ?>
                        <p class="text-xs text-slate-600">Nilai Akhir: <strong class="text-slate-800"><?= $totalScore ?> / 100</strong></p>
                    <?php endif; ?>
                    <p class="text-xs text-slate-600">Ketua Penguji: <strong class="text-slate-800"><?= $escape($reviewer) ?></strong></p>
                </div>
                <div class="rounded-xl border <?= !empty($sessionClosed) ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/60' ?> p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider <?= !empty($sessionClosed) ? 'text-emerald-800' : 'text-amber-800' ?>">Surat Keputusan (SK) Hasil Sidang</span>
                        <span class="rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= !empty($sessionClosed) ? 'border-emerald-200 bg-emerald-100 text-emerald-800' : 'border-amber-200 bg-amber-100 text-amber-800' ?>">
                            <?= !empty($sessionClosed) ? 'Terbit' : 'Menunggu Penutupan Sesi' ?>
                        </span>
                    </div>
                    <?php if (!empty($sessionClosed)): ?>
                        <p class="text-xs leading-relaxed text-slate-600">Surat Keputusan (SK) resmi Sidang Skripsi tersedia dalam format PDF.</p>
                        <?php if (!empty($result['sk_nomor'])): ?>
                            <p class="text-xs text-slate-600">Nomor SK: <strong class="text-slate-800"><?= $escape($result['sk_nomor']) ?></strong></p>
                        <?php endif; ?>
                        <p class="text-xs text-slate-600">Keputusan: <strong class="text-slate-800"><?= $escape($statusLabel) ?></strong></p>
                        <p class="text-xs text-slate-600">Tahun Akademik: <strong class="text-slate-800"><?= $escape($result['academic_year'] ?? '-') ?></strong></p>
                        <?php if ($isOwnResult): ?>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil/sk" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light">
                                    <span>Lihat SK</span>
                                </a>
                                <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil/sk?download=1"
                                   class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary-light">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                    </svg>
                                    <span>Unduh SK (PDF)</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-xs leading-relaxed text-amber-900">Surat Keputusan (SK) akan diterbitkan otomatis setelah Ketua Penguji menutup sesi sidang.</p>
                        <p class="text-xs text-slate-600">Keputusan: <strong class="text-slate-800"><?= $escape($statusLabel) ?></strong></p>
                        <p class="text-xs text-slate-600">Tahun Akademik: <strong class="text-slate-800"><?= $escape($result['academic_year'] ?? '-') ?></strong></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const btnTolak = document.getElementById('btnTolakHasil');
        const formKonfirmasi = document.getElementById('formKonfirmasiHasil');
        const actionInput = document.getElementById('actionTypeInput');

        if (btnTolak && formKonfirmasi) {
            btnTolak.addEventListener('click', function(e) {
                e.preventDefault();
                var msg = 'Jika Anda menolak hasil sidang, keputusan akhir ditetapkan Tidak Lulus dan Anda wajib kembali ke Bimbingan Skripsi (+1 bimbingan tambahan). Apakah Anda yakin?';
                if (typeof window.showGlobalConfirm === 'function') {
                    window.showGlobalConfirm({
                        message: msg
                    }, function() {
                        if (actionInput) actionInput.value = 'tolak';
                        formKonfirmasi._globalConfirmed = true;
                        formKonfirmasi.submit();
                    });
                } else if (window.confirm(msg)) {
                    if (actionInput) actionInput.value = 'tolak';
                    formKonfirmasi.submit();
                }
            });
        }

        if (formKonfirmasi) {
            formKonfirmasi.addEventListener('submit', function(e) {
                if (formKonfirmasi._globalConfirmed) {
                    delete formKonfirmasi._globalConfirmed;
                    return;
                }
                if (actionInput && actionInput.value === 'terima') {
                    e.preventDefault();
                    var msg = 'Apakah Anda yakin ingin menerima hasil sidang skripsi ini?';
                    if (typeof window.showGlobalConfirm === 'function') {
                        window.showGlobalConfirm({
                            message: msg
                        }, function() {
                            formKonfirmasi._globalConfirmed = true;
                            formKonfirmasi.submit();
                        });
                    } else if (window.confirm(msg)) {
                        formKonfirmasi._globalConfirmed = true;
                        formKonfirmasi.submit();
                    }
                }
            });
        }
    });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
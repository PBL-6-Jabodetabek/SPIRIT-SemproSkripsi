<?php
$page = 'penilaian-sempro-admin';
$assessment = is_array($assessment ?? null) ? $assessment : [];
$id = (string) ($assessment['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/sempro/penilaian'), '/');
$title = 'Detail Penilaian Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatNumber = static function ($value): string {
    $num = (float) $value;
    if (abs($num - round($num)) < 0.0001) {
        return (string) (int) round($num);
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
};

$members = is_array($assessment['members'] ?? null) ? $assessment['members'] : [];
$examiners = is_array($assessment['examiners'] ?? null) ? $assessment['examiners'] : [];
$components = is_array($assessment['components'] ?? null) ? $assessment['components'] : [];
$maxScore = (float) ($assessment['max_score'] ?? 0);
$minimumScore = (float) ($assessment['minimum_score'] ?? 0);
$isClosed = !empty($assessment['is_closed']);
$assessmentKey = (string) ($assessment['assessment_key'] ?? 'belum');
$badgeClass = match ($assessmentKey) {
    'selesai' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'draft'   => 'border-amber-200 bg-amber-50 text-amber-800',
    default   => 'border-slate-200 bg-slate-100 text-slate-600',
};
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <?php
        $backHref = BASE_URL . $baseRoute;
        $backLabel = 'Kembali ke Daftar Penilaian Sempro';
        require __DIR__ . '/../../components/back-button.php';
        ?>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($id) ?>/edit" class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover">
                <?= !empty($assessment['has_assessment_data']) ? 'Edit Penilaian' : 'Input Penilaian' ?>
            </a>
            <?php if (!empty($assessment['can_delete'])): ?>
                <form method="POST" action="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($id) ?>/delete" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data penilaian seminar proposal ini? Tindakan ini tidak dapat dibatalkan.">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-red-300 bg-white px-4 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                        Hapus Penilaian
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="status">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Detail Hasil Seminar Proposal · Tahun Akademik <?= $escape($assessment['tahun_akademik'] ?? '-') ?></p>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl"><?= $escape($assessment['judul'] ?? '-') ?></h1>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-600">
                    <span><strong>Jadwal:</strong> <?= $escape($assessment['tanggal'] ?? '-') ?> · <?= $escape($assessment['waktu_mulai'] ?? '-') ?>–<?= $escape($assessment['waktu_selesai'] ?? '-') ?> WIB</span>
                    <span><strong>Lokasi:</strong> <?= $escape($assessment['lokasi'] ?? '-') ?></span>
                    <span><strong>Pembimbing:</strong> <?= $escape($assessment['pembimbing'] ?? '-') ?></span>
                </div>
                <?php if (!empty($examiners)): ?>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <?php foreach ($examiners as $ex): ?>
                            <span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-medium <?= !empty($ex['is_chair']) ? 'border-primary/30 bg-primary/5 text-primary' : 'border-slate-200 bg-slate-50 text-slate-600' ?>">
                                <strong><?= $escape($ex['peran'] ?? 'Penguji') ?>:</strong>
                                <?= $escape($ex['nama'] ?? '-') ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="flex shrink-0 flex-col items-start gap-2 lg:items-end">
                <span class="inline-flex rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $badgeClass ?>">
                    <?= $escape($assessment['assessment_label'] ?? 'Belum Dinilai') ?>
                </span>
                <p class="text-xs text-slate-500">
                    Rubrik: <strong class="text-slate-700"><?= $escape($assessment['rubrik_nama'] ?? 'Belum tersedia') ?></strong>
                </p>
                <p class="text-xs text-slate-500">
                    Nilai Minimum Kelulusan: <strong class="text-slate-700"><?= $escape($formatNumber($minimumScore)) ?> / <?= $escape($formatNumber($maxScore)) ?></strong>
                </p>
            </div>
        </div>
    </section>

    <?php if (empty($assessment['has_assessment_data'])): ?>
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900 shadow-sm">
            <p class="font-semibold">Penilaian belum tersedia untuk jadwal ini.</p>
            <p class="mt-1">Ketua Penguji belum mengisi penilaian atau admin belum menginput nilai. Klik tombol <strong>Input Penilaian</strong> untuk memasukkan nilai.</p>
        </section>
    <?php endif; ?>

    <div class="space-y-6">
        <?php foreach ($members as $memberIndex => $member): ?>
            <?php
            $scores = is_array($member['scores'] ?? null) ? $member['scores'] : [];
            $total = (float) ($member['total_score'] ?? 0);
            $statusHasil = $member['status_hasil'] ?? null;
            $accepted = $statusHasil === 'Diterima';
            $priorGuidance = (int) ($member['bimbingan_sebelum'] ?? 0);
            $targetGuidance = (int) ($member['min_bimbingan_baru'] ?? ($priorGuidance + 1));
            ?>
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Hasil Penilaian Mahasiswa<?= count($members) > 1 ? ' · ' . ($memberIndex + 1) . ' dari ' . count($members) : '' ?>
                        </p>
                        <h2 class="mt-1 text-lg font-bold text-slate-800"><?= $escape($member['nama'] ?? '-') ?></h2>
                        <p class="mt-0.5 text-sm text-slate-500">
                            NIM <?= $escape($member['nim'] ?? '-') ?> · <?= $escape($member['prodi'] ?? '-') ?>
                        </p>
                    </div>
                    <div class="flex flex-col items-start gap-2 sm:items-end">
                        <?php if ($isClosed && $statusHasil !== null): ?>
                            <span class="inline-flex rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $accepted ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800' ?>">
                                <?= $escape($statusHasil) ?>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">
                                Belum Final
                            </span>
                        <?php endif; ?>
                        <p class="text-xs text-slate-500">Bimbingan sebelum seminar: <strong class="text-slate-700"><?= $priorGuidance ?> kali</strong></p>
                    </div>
                </div>

                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="w-12 py-2.5">No</th>
                                    <th scope="col" class="py-2.5">Komponen Penilaian</th>
                                    <th scope="col" class="py-2.5 text-center">Bobot</th>
                                    <th scope="col" class="py-2.5 text-center">Skor (1–5)</th>
                                    <th scope="col" class="py-2.5 text-right">Nilai (Skor × Bobot)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (empty($components)): ?>
                                    <tr>
                                        <td colspan="5" class="py-4 text-center text-slate-500">Komponen rubrik belum tersedia.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($components as $compIndex => $comp): ?>
                                        <?php
                                        $compId = (string) $comp['id'];
                                        $compBobot = (float) ($comp['effective_bobot'] ?? $comp['bobot'] ?? 0);
                                        $compMax = (int) ($comp['max_nilai'] ?? 5);
                                        $compMaxWeighted = (float) ($comp['max_weighted'] ?? round($compMax * $compBobot, 2));
                                        $scoreVal = $scores[$compId] ?? null;
                                        $hasScore = $scoreVal !== null && $scoreVal !== '';
                                        $weightedVal = $hasScore ? round((float) $scoreVal * $compBobot, 2) : null;
                                        ?>
                                        <tr>
                                            <td class="py-3 text-slate-500"><?= $compIndex + 1 ?></td>
                                            <td class="py-3 font-medium text-slate-700"><?= $escape($comp['nama'] ?? '-') ?></td>
                                            <td class="py-3 text-center tabular-nums text-slate-600"><?= $escape($formatNumber($compBobot)) ?>%</td>
                                            <td class="py-3 text-center font-semibold tabular-nums text-slate-700">
                                                <?= $hasScore ? $escape($formatNumber($scoreVal)) : '-' ?>
                                                <span class="font-normal text-slate-400">/ <?= $compMax ?></span>
                                            </td>
                                            <td class="py-3 text-right font-bold tabular-nums text-slate-800">
                                                <?= $weightedVal !== null ? $escape($formatNumber($weightedVal)) : '-' ?>
                                                <span class="font-normal text-slate-400">/ <?= $escape($formatNumber($compMaxWeighted)) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="border-t-2 border-slate-200">
                                <tr>
                                    <td colspan="4" class="py-4 text-sm font-bold text-slate-800">Total Nilai Akhir</td>
                                    <td class="py-4 text-right text-xl font-bold tabular-nums text-slate-900">
                                        <?= $escape($formatNumber($total)) ?>
                                        <span class="text-sm font-semibold text-slate-400">/ <?= $escape($formatNumber($maxScore)) ?></span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <?php if ($isClosed && $statusHasil !== null): ?>
                        <?php if ($accepted): ?>
                            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                                <strong>Diterima</strong> — Nilai memenuhi ambang minimum (<?= $escape($formatNumber($minimumScore)) ?>). Mahasiswa melanjutkan ke tahap <strong>Revisi Proposal</strong>.
                            </div>
                        <?php else: ?>
                            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                                <strong>Tidak Diterima</strong> — Nilai belum mencapai ambang minimum (<?= $escape($formatNumber($minimumScore)) ?>). Mahasiswa kembali ke <strong>Bimbingan Proposal</strong> dengan target minimum <strong><?= $targetGuidance ?> kali total</strong> (riwayat <?= $priorGuidance ?> kali tetap dihitung, sehingga cukup +1 bimbingan).
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Revisi (Ketua Penguji: <?= $escape($assessment['ketua_penguji'] ?? '-') ?>)</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                            <?= trim((string) ($member['revision'] ?? '')) !== '' ? $escape($member['revision']) : 'Tidak ada catatan revisi.' ?>
                        </p>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

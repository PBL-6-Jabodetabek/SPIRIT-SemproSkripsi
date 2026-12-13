<?php
$page = 'penilaian-skripsi-admin';
$assessment = is_array($assessment ?? null) ? $assessment : [];
$id = (string) ($assessment['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/penilaian'), '/');
$title = 'Detail Penilaian Sidang Skripsi - SPIRIT Academic';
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
        $backLabel = 'Kembali ke Daftar Penilaian Skripsi';
        require __DIR__ . '/../../components/back-button.php';
        ?>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($id) ?>/edit" class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover">
                <?= !empty($assessment['has_assessment_data']) ? 'Edit Penilaian' : 'Input Penilaian' ?>
            </a>
            <?php if (!empty($assessment['can_delete'])): ?>
                <form method="POST" action="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($id) ?>/delete" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data penilaian sidang skripsi ini? Tindakan ini tidak dapat dibatalkan.">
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
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Detail Hasil Sidang Skripsi · Tahun Akademik <?= $escape($assessment['tahun_akademik'] ?? '-') ?></p>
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
        <section class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500 shadow-sm">
            <p class="text-base font-semibold text-slate-700">Belum Ada Nilai Tersimpan</p>
            <p class="mt-1 text-sm text-slate-500">Jadwal sidang skripsi ini belum diisi penilaian oleh Ketua Penguji maupun Admin.</p>
            <a href="<?= BASE_URL . $baseRoute ?>/<?= rawurlencode($id) ?>/edit" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primaryhover">
                Input Penilaian Sekarang
            </a>
        </section>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($members as $idx => $member): ?>
                <?php
                $memberScores = is_array($member['scores'] ?? null) ? $member['scores'] : [];
                $statusHasil = $member['status_hasil'] ?? null;
                $passed = ($statusHasil === 'Diterima');
                $keputusanFinal = trim((string) ($member['keputusan_final'] ?? ''));
                if ($keputusanFinal === '' && $statusHasil !== null) {
                    $keputusanFinal = $passed ? 'Lulus dengan Revisi' : 'Tidak Lulus';
                }
                $statusColor = $passed
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                    : ($statusHasil === 'Tidak Diterima' ? 'border-red-200 bg-red-50 text-red-800' : 'border-slate-200 bg-slate-100 text-slate-600');
                $nsVal = isset($member['ns']) && $member['ns'] !== null ? (float) $member['ns'] : (float) ($member['total_score'] ?? 0);
                $nrpVal = isset($member['nrp']) && $member['nrp'] !== null ? (float) $member['nrp'] : null;
                $nrbVal = isset($member['nrb']) && $member['nrb'] !== null ? (float) $member['nrb'] : null;
                $hurufMutu = trim((string) ($member['huruf_mutu'] ?? ''));
                $angkaMutu = isset($member['angka_mutu']) && $member['angka_mutu'] !== null ? (float) $member['angka_mutu'] : null;
                ?>
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <header class="border-b border-slate-100 bg-slate-50/70 p-5 sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-base font-bold text-slate-800"><?= $escape($member['name'] ?? '-') ?></h2>
                                <p class="text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?> · <?= $escape($member['prodi'] ?? '-') ?></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <?php if ($statusHasil !== null): ?>
                                    <span class="inline-flex rounded-lg border px-3 py-1 text-xs font-semibold <?= $statusColor ?>">
                                        <?= $escape($keputusanFinal) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex rounded-lg border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">
                                        Draft / Belum Final
                                    </span>
                                <?php endif; ?>
                                <?php if ($hurufMutu !== '' && $statusHasil !== null): ?>
                                    <span class="inline-flex rounded-lg border border-primary/20 bg-primary/5 px-2.5 py-1 text-xs font-semibold text-primary">
                                        Mutu: <?= $escape($hurufMutu) ?><?= $angkaMutu !== null ? ' (' . $escape($formatNumber($angkaMutu)) . ')' : '' ?>
                                    </span>
                                <?php endif; ?>
                                <span class="text-lg font-bold tabular-nums text-slate-800">
                                    <?= $escape($formatNumber($nsVal)) ?> <span class="text-xs font-normal text-slate-400">/ <?= $escape($formatNumber($maxScore)) ?></span>
                                </span>
                            </div>
                        </div>
                    </header>

                    <div class="p-5 sm:p-6 space-y-5">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rincian Komponen Nilai</h3>
                            <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                                <table class="w-full border-collapse text-left text-sm">
                                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                                        <tr>
                                            <th scope="col" class="w-12 px-4 py-3 text-center">No</th>
                                            <th scope="col" class="px-5 py-3">Komponen Penilaian</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-center">Bobot</th>
                                            <th scope="col" class="whitespace-nowrap px-5 py-3 text-right">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php
                                        $hasParamGrouping = false;
                                        foreach ($components as $c) {
                                            if (trim((string) ($c['parameter_uji'] ?? '')) !== '') {
                                                $hasParamGrouping = true;
                                                break;
                                            }
                                        }
                                        $lastParamGroup = null;
                                        ?>
                                        <?php foreach ($components as $cIdx => $comp): ?>
                                            <?php
                                            $compId = (string) $comp['id'];
                                            $scoreVal = $memberScores[$compId] ?? '-';
                                            $paramGroup = trim((string) ($comp['parameter_uji'] ?? ''));
                                            $paramLabel = $paramGroup !== '' ? $paramGroup : 'Tanpa Parameter Uji';
                                            if ($hasParamGrouping && $paramLabel !== $lastParamGroup):
                                                $lastParamGroup = $paramLabel;
                                            ?>
                                                <tr class="bg-slate-50/80">
                                                    <td colspan="4" class="px-5 py-2 text-xs font-bold uppercase tracking-wider text-primary">
                                                        <?= $escape($paramLabel) ?>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                            <tr>
                                                <td class="px-4 py-3 text-center text-slate-400"><?= $cIdx + 1 ?></td>
                                                <td class="px-5 py-3 font-medium text-slate-700"><?= $escape($comp['nama'] ?? '-') ?></td>
                                                <td class="whitespace-nowrap px-5 py-3 text-center text-slate-500"><?= $escape($comp['bobot'] ?? '-') ?>%</td>
                                                <td class="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums text-slate-800">
                                                    <?= $scoreVal !== '-' && $scoreVal !== '' ? $escape($formatNumber($scoreVal)) : '-' ?>
                                                    <span class="text-xs font-normal text-slate-400">/ <?= (int) $comp['max_nilai'] ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <?php if (!empty($member['assessors']) && is_array($member['assessors'])): ?>
                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rekap Nilai 4 Dosen Penilai</h3>
                                <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                                    <table class="w-full border-collapse text-left text-sm">
                                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th scope="col" class="px-5 py-3">Peran Penilai</th>
                                                <th scope="col" class="px-5 py-3">Nama Dosen</th>
                                                <th scope="col" class="px-5 py-3 text-right">Nilai</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <?php foreach ($member['assessors'] as $a): ?>
                                                <tr>
                                                    <td class="px-5 py-3 font-semibold text-slate-700"><?= $escape($a['peran'] ?? '-') ?></td>
                                                    <td class="px-5 py-3 text-slate-700"><?= $escape($a['nama'] ?? '-') ?></td>
                                                    <td class="px-5 py-3 text-right font-bold tabular-nums text-slate-800">
                                                        <?php if (!empty($a['all_filled']) || (!array_key_exists('all_filled', $a) && isset($a['total_score']))): ?>
                                                            <?= $escape($formatNumber($a['total_score'] ?? 0)) ?>
                                                            <span class="text-xs font-normal text-slate-400">/ 100</span>
                                                        <?php else: ?>
                                                            <span class="text-xs font-semibold text-amber-700">Belum Mengisi</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot class="border-t border-slate-200 bg-slate-50/70">
                                            <?php if ($nrpVal !== null && $nrbVal !== null): ?>
                                                <tr>
                                                    <td colspan="2" class="px-5 py-2.5 text-xs font-semibold text-slate-600">Nilai Rata-rata Penguji (NRP)</td>
                                                    <td class="px-5 py-2.5 text-right text-sm font-bold tabular-nums text-slate-800">
                                                        <?= $escape($formatNumber($nrpVal)) ?>
                                                        <span class="text-xs font-normal text-slate-400">/ 100</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td colspan="2" class="px-5 py-2.5 text-xs font-semibold text-slate-600">Nilai Rata-rata Pembimbing (NRB)</td>
                                                    <td class="px-5 py-2.5 text-right text-sm font-bold tabular-nums text-slate-800">
                                                        <?= $escape($formatNumber($nrbVal)) ?>
                                                        <span class="text-xs font-normal text-slate-400">/ 100</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td colspan="2" class="px-5 py-2.5 text-xs font-bold text-slate-800">Nilai Sidang (NS = (NRB + 2 × NRP) / 3)</td>
                                                    <td class="px-5 py-2.5 text-right text-base font-extrabold tabular-nums text-primary">
                                                        <?= $escape($formatNumber($nsVal)) ?>
                                                        <span class="text-xs font-normal text-slate-400">/ 100</span>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="2" class="px-5 py-2.5 text-xs font-bold text-slate-800">Nilai Akhir Sidang (NS)</td>
                                                    <td class="px-5 py-2.5 text-right text-base font-extrabold tabular-nums text-primary">
                                                        <?= $escape($formatNumber($nsVal)) ?>
                                                        <span class="text-xs font-normal text-slate-400">/ 100</span>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                            <?php if ($hurufMutu !== ''): ?>
                                                <tr>
                                                    <td colspan="2" class="px-5 py-2.5 text-xs font-semibold text-slate-600">Huruf &amp; Angka Mutu</td>
                                                    <td class="px-5 py-2.5 text-right text-sm font-bold tabular-nums text-slate-800">
                                                        <?= $escape($hurufMutu) ?><?= $angkaMutu !== null ? ' (' . $escape($formatNumber($angkaMutu)) . ')' : '' ?>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Penguji &amp; Pembimbing</h3>
                            <?php if (!empty($member['assessors'])): ?>
                                <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <?php foreach ($member['assessors'] as $assessor): ?>
                                        <?php $note = trim((string) ($assessor['catatan_revisi'] ?? '')); ?>
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">
                                            <p class="text-xs font-semibold text-slate-800">
                                                <?= $escape($assessor['peran'] ?? '-') ?>
                                                <span class="font-normal text-slate-500">(<?= $escape($assessor['nama'] ?? '-') ?>)</span>
                                            </p>
                                            <p class="mt-1.5 text-sm text-slate-700">
                                                <?= $note !== '' ? nl2br($escape($note)) : '<span class="italic text-slate-400">Tidak ada catatan.</span>' ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">
                                    <?= !empty($member['revision']) ? nl2br($escape($member['revision'])) : '<span class="italic text-slate-400">Tidak ada catatan revisi.</span>' ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($statusHasil === 'Tidak Diterima'): ?>
                            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-900">
                                <strong>Konsekuensi Akademik:</strong> Mahasiswa dinyatakan <strong>Tidak Lulus</strong> pada sidang skripsi. Status tugas akhir dikembalikan ke tahap <strong>bimbingan_skripsi</strong> dengan target bimbingan tambahan (+1 kali).
                            </div>
                        <?php elseif ($statusHasil === 'Diterima'): ?>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900">
                                <?php if ($keputusanFinal === 'Lulus'): ?>
                                    <strong>Lulus Sidang Skripsi:</strong> Mahasiswa dinyatakan <strong>Lulus</strong> tanpa revisi. Status tugas akhir dialihkan ke tahap <strong>lulus</strong>.
                                <?php else: ?>
                                    <strong>Lulus dengan Revisi:</strong> Mahasiswa dinyatakan lulus sidang skripsi dengan revisi. Status tugas akhir dialihkan ke tahap <strong>revisi_skripsi</strong>.
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

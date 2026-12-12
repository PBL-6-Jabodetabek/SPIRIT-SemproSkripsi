<?php
$page = 'penilaian-skripsi-admin';
$isEdit = !empty($isEdit);
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/penilaian'), '/');
$title = ($isEdit ? 'Edit Penilaian Sidang Skripsi' : 'Tambah Penilaian Sidang Skripsi') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$formatNumber = static function ($value): string {
    $num = (float) $value;
    if (abs($num - round($num)) < 0.0001) {
        return (string) (int) round($num);
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
};

$scheduleOptions = is_array($scheduleOptions ?? null) ? $scheduleOptions : [];
$selectedJadwalId = (string) ($selectedJadwalId ?? '');
$assessment = is_array($assessment ?? null) ? $assessment : null;
$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

$formAction = $isEdit
    ? BASE_URL . $baseRoute . '/' . rawurlencode($selectedJadwalId) . '/update'
    : BASE_URL . $baseRoute . '/store';
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="flex items-center justify-between gap-4">
        <div>
            <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition-colors hover:text-primary">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
                Kembali ke Daftar Penilaian Skripsi
            </a>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">
                <?= $isEdit ? 'Edit Penilaian Sidang Skripsi' : 'Tambah Penilaian Sidang Skripsi' ?>
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                <?= $isEdit ? 'Perbarui nilai per komponen dan catatan revisi setiap mahasiswa pada jadwal sidang skripsi ini.' : 'Pilih jadwal sidang skripsi terlebih dahulu, lalu isi nilai dan catatan revisi untuk setiap mahasiswa.' ?>
            </p>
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

    <?php if (!$isEdit): ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-800">1. Pilih Jadwal Sidang Skripsi</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih jadwal yang belum memiliki penilaian final untuk memuat daftar mahasiswa dan komponen rubrik.</p>

            <?php if (empty($scheduleOptions)): ?>
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    Semua jadwal sidang skripsi sudah memiliki penilaian final atau belum ada jadwal skripsi aktif.
                </div>
            <?php else: ?>
                <form method="GET" action="<?= BASE_URL . $baseRoute ?>/create" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label for="jadwal_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Jadwal Skripsi <span class="text-red-500">*</span></label>
                        <select id="jadwal_id" name="jadwal_id" required class="<?= $inputClass ?>">
                            <option value="">-- Pilih Jadwal Sidang Skripsi --</option>
                            <?php foreach ($scheduleOptions as $opt): ?>
                                <?php
                                $optNames = implode(', ', array_map(static fn (array $m): string => (string) $m['nama'], $opt['members'] ?? []));
                                $optLabel = ($opt['tanggal'] ?? '-') . ' (' . ($opt['waktu_mulai'] ?? '-') . ') — ' . $optNames . ' — ' . ($opt['judul'] ?? '-');
                                ?>
                                <option value="<?= $escape($opt['id']) ?>" <?= $selectedJadwalId === (string) $opt['id'] ? 'selected' : '' ?>>
                                    <?= $escape($optLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover">
                        Muat Form Penilaian
                    </button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($assessment !== null): ?>
        <?php
        $members = is_array($assessment['members'] ?? null) ? $assessment['members'] : [];
        $components = is_array($assessment['components'] ?? null) ? $assessment['components'] : [];
        $maxScore = (float) ($assessment['max_score'] ?? 0);
        $minimumScore = (float) ($assessment['minimum_score'] ?? 0);
        $isClosed = !empty($assessment['is_closed']);
        ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Informasi Jadwal · Tahun Akademik <?= $escape($assessment['tahun_akademik'] ?? '-') ?></p>
            <h2 class="mt-1 text-lg font-bold text-slate-800"><?= $escape($assessment['judul'] ?? '-') ?></h2>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-600">
                <span><strong>Jadwal:</strong> <?= $escape($assessment['tanggal'] ?? '-') ?> · <?= $escape($assessment['waktu_mulai'] ?? '-') ?>–<?= $escape($assessment['waktu_selesai'] ?? '-') ?> WIB</span>
                <span><strong>Lokasi:</strong> <?= $escape($assessment['lokasi'] ?? '-') ?></span>
                <span><strong>Pembimbing:</strong> <?= $escape($assessment['pembimbing'] ?? '-') ?></span>
            </div>
            <div class="mt-3 flex flex-wrap gap-2 text-xs">
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-slate-600">
                    Rubrik: <strong><?= $escape($assessment['rubrik_nama'] ?? 'Belum ada') ?></strong>
                </span>
                <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-slate-600">
                    Nilai Minimum Kelulusan: <strong><?= $escape($formatNumber($minimumScore)) ?> / <?= $escape($formatNumber($maxScore)) ?></strong>
                </span>
            </div>
        </section>

        <?php if (empty($components)): ?>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Rubrik penilaian sidang skripsi pada tahun akademik jadwal ini belum memiliki komponen penilaian.
            </div>
        <?php else: ?>
            <?php
            $assessmentKey = (string) ($assessment['assessment_key'] ?? 'belum');
            $selectedStatusPenilaian = (string) ($assessment['status_penilaian'] ?? ($isClosed ? 'final' : ($assessmentKey === 'draft' ? 'draft' : 'final')));
            if (!$isClosed && $assessmentKey === 'belum' && ($assessment['status_penilaian'] ?? '') === 'draft' && !$isEdit) {
                $selectedStatusPenilaian = 'final';
            }
            ?>
            <form method="POST" action="<?= $formAction ?>" class="space-y-6">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="jadwal_id" value="<?= $escape($selectedJadwalId) ?>">

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-center">
                        <div>
                            <label for="status_penilaian" class="block text-sm font-bold text-slate-800">Status Penilaian Sesi</label>
                            <p class="mt-0.5 text-xs text-slate-500">Pilih <strong>Sedang Dinilai / Draft</strong> jika penilaian belum final, atau <strong>Selesai Dinilai (Final)</strong> untuk menetapkan keputusan sidang.</p>
                        </div>
                        <div>
                            <select id="status_penilaian" name="status_penilaian" data-searchable="false" class="<?= $inputClass ?>">
                                <option value="final" <?= $selectedStatusPenilaian === 'final' ? 'selected' : '' ?>>Selesai Dinilai (Final)</option>
                                <option value="draft" <?= $selectedStatusPenilaian === 'draft' ? 'selected' : '' ?>>Sedang Dinilai / Draft</option>
                            </select>
                        </div>
                    </div>
                </section>

                <?php foreach ($members as $memberIndex => $member): ?>
                    <?php
                    $memberTaId = (string) ($member['tugas_akhir_id'] ?? '');
                    $memberScores = is_array($member['scores'] ?? null) ? $member['scores'] : [];
                    ?>
                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <header class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                            <h3 class="text-sm font-bold text-slate-800"><?= $memberIndex + 1 ?>. <?= $escape($member['name'] ?? '-') ?></h3>
                            <p class="text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?></p>
                        </header>

                        <div class="divide-y divide-slate-100 p-6 space-y-4">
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
                            <?php foreach ($components as $compIndex => $comp): ?>
                                <?php
                                $compId = (string) $comp['id'];
                                $compMax = (float) $comp['max_nilai'];
                                $val = $memberScores[$compId] ?? '';
                                $paramGroup = trim((string) ($comp['parameter_uji'] ?? ''));
                                $paramLabel = $paramGroup !== '' ? $paramGroup : 'Tanpa Parameter Uji';
                                if ($hasParamGrouping && $paramLabel !== $lastParamGroup):
                                    $lastParamGroup = $paramLabel;
                                ?>
                                    <div class="pt-4 first:pt-0">
                                        <span class="inline-flex items-center rounded-md bg-blue-50 px-2.5 py-1 text-xs font-bold uppercase tracking-wider text-blue-700">
                                            <?= $escape($paramLabel) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <div class="flex flex-col gap-3 pt-4 first:pt-0 sm:flex-row sm:items-center sm:justify-between">
                                    <?php $compMin = (float) ($comp['min_nilai'] ?? 0); ?>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-slate-800"><?= $compIndex + 1 ?>. <?= $escape($comp['nama'] ?? '-') ?></p>
                                        <p class="text-xs text-slate-500">Rentang nilai: <?= $escape($formatNumber($compMin)) ?>–<?= $escape($formatNumber((float) $compMax)) ?></p>
                                    </div>
                                    <div class="w-full sm:w-40">
                                        <label for="score-<?= $memberIndex ?>-<?= $escape($compId) ?>" class="sr-only">Nilai <?= $escape($comp['nama'] ?? '') ?></label>
                                        <input
                                            id="score-<?= $memberIndex ?>-<?= $escape($compId) ?>"
                                            name="scores[<?= $escape($memberTaId) ?>][<?= $escape($compId) ?>]"
                                            type="number"
                                            min="<?= $compMin ?>"
                                            max="<?= $compMax ?>"
                                            step="0.01"
                                            inputmode="decimal"
                                            placeholder="<?= $escape($formatNumber($compMin)) ?>–<?= $escape($formatNumber((float) $compMax)) ?>"
                                            value="<?= $escape($val) ?>"
                                            class="<?= $inputClass ?>"
                                        >
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="border-t border-slate-100 px-6 py-5 space-y-4">
                            <?php if (!empty($member['assessors'])): ?>
                                <div class="space-y-3">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan Penguji &amp; Pembimbing</p>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <?php foreach ($member['assessors'] as $aIdx => $assessor): ?>
                                            <?php
                                            $aDosenId = (string) ($assessor['dosen_id'] ?? '');
                                            $aNote = (string) ($assessor['catatan_revisi'] ?? '');
                                            if ($aNote === '' && !empty($assessor['is_chair'])) {
                                                $aNote = (string) ($member['revision'] ?? '');
                                            }
                                            ?>
                                            <div>
                                                <label for="assessor-rev-<?= $memberIndex ?>-<?= $aIdx ?>" class="mb-1.5 block text-xs font-semibold text-slate-700">
                                                    <?= $escape($assessor['peran'] ?? '-') ?>
                                                    <span class="font-normal text-slate-500">(<?= $escape($assessor['nama'] ?? '-') ?>)</span>
                                                </label>
                                                <textarea
                                                    id="assessor-rev-<?= $memberIndex ?>-<?= $aIdx ?>"
                                                    name="assessor_revisions[<?= $escape($memberTaId) ?>][<?= $escape($aDosenId) ?>]"
                                                    rows="3"
                                                    placeholder="Tuliskan catatan <?= $escape(strtolower((string) ($assessor['peran'] ?? 'penguji'))) ?>..."
                                                    class="<?= $inputClass ?> resize-y"
                                                ><?= $escape($aNote) ?></textarea>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div>
                                    <label for="revision-<?= $memberIndex ?>" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan Revisi</label>
                                    <textarea
                                        id="revision-<?= $memberIndex ?>"
                                        name="revision[<?= $escape($memberTaId) ?>]"
                                        rows="3"
                                        placeholder="Tuliskan catatan revisi untuk mahasiswa ini..."
                                        class="<?= $inputClass ?> resize-y"
                                    ><?= $escape($member['revision'] ?? '') ?></textarea>
                                </div>
                            <?php endif; ?>
                            <?php $memberDecision = trim((string) ($member['keputusan_final'] ?? '')); ?>
                            <div>
                                <label for="decision-<?= $memberIndex ?>" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Keputusan Sidang (Saat Status Final)</label>
                                <select id="decision-<?= $memberIndex ?>" name="keputusan_final[<?= $escape($memberTaId) ?>]" data-searchable="false" class="<?= $inputClass ?>">
                                    <option value="" <?= $memberDecision === '' ? 'selected' : '' ?>>Otomatis berdasarkan nilai minimum (≥ <?= $escape($formatNumber($minimumScore)) ?>)</option>
                                    <option value="Lulus" <?= $memberDecision === 'Lulus' ? 'selected' : '' ?>>Lulus (Status TA: Lulus)</option>
                                    <option value="Lulus dengan Revisi" <?= $memberDecision === 'Lulus dengan Revisi' ? 'selected' : '' ?>>Lulus dengan Revisi (Status TA: Revisi Skripsi)</option>
                                    <option value="Tidak Lulus" <?= $memberDecision === 'Tidak Lulus' ? 'selected' : '' ?>>Tidak Lulus (Status TA: Bimbingan Skripsi)</option>
                                </select>
                                <p class="mt-1 text-xs text-slate-500">Digunakan ketika status penilaian disimpan sebagai <strong>Final</strong>. Jika memilih Draft, status tugas akhir dikembalikan ke <strong>Sidang Skripsi</strong>.</p>
                            </div>
                        </div>
                    </section>
                <?php endforeach; ?>

                <div class="flex flex-wrap items-center justify-end gap-3 pb-4">
                    <a href="<?= BASE_URL . $baseRoute . ($isEdit ? '/' . rawurlencode($selectedJadwalId) : '') ?>" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                        Batal
                    </a>
                    <?php if ($isEdit): ?>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700">
                            Simpan Perubahan Penilaian
                        </button>
                    <?php else: ?>
                        <button type="submit" name="mode" value="draft" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">
                            Simpan sebagai Draft
                        </button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700">
                            Simpan Penilaian
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

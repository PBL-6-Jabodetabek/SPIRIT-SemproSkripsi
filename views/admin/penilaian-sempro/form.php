<?php
$page = 'penilaian-sempro-admin';
$isEdit = !empty($isEdit);
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/sempro/penilaian'), '/');
$title = ($isEdit ? 'Edit Penilaian Seminar Proposal' : 'Tambah Penilaian Seminar Proposal') . ' - SPIRIT Academic';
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
                Kembali ke Daftar Penilaian Sempro
            </a>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">
                <?= $isEdit ? 'Edit Penilaian Seminar Proposal' : 'Tambah Penilaian Seminar Proposal' ?>
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                <?= $isEdit ? 'Perbarui nilai per komponen dan catatan revisi setiap mahasiswa pada jadwal seminar proposal ini.' : 'Pilih jadwal seminar proposal terlebih dahulu, lalu isi nilai dan catatan revisi untuk setiap mahasiswa.' ?>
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
            <h2 class="text-base font-bold text-slate-800">1. Pilih Jadwal Seminar Proposal</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih jadwal yang belum memiliki penilaian final untuk memuat daftar mahasiswa dan komponen rubrik.</p>

            <?php if (empty($scheduleOptions)): ?>
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    Semua jadwal seminar proposal sudah memiliki penilaian final atau belum ada jadwal seminar proposal aktif.
                </div>
            <?php else: ?>
                <form method="GET" action="<?= BASE_URL . $baseRoute ?>/create" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label for="jadwal_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Jadwal Sempro <span class="text-red-500">*</span></label>
                        <select id="jadwal_id" name="jadwal_id" required class="<?= $inputClass ?>">
                            <option value="">-- Pilih Jadwal Seminar Proposal --</option>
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
                <span><strong>Ketua Penguji:</strong> <?= $escape($assessment['ketua_penguji'] ?? '-') ?></span>
                <span><strong>Ketentuan:</strong> Total Nilai &ge; <?= $escape($formatNumber($minimumScore)) ?> (Diterima) ; Nilai Total &lt; <?= $escape($formatNumber($minimumScore)) ?> (Ditolak) · Maks <?= $escape($formatNumber($maxScore)) ?></span>
            </div>
            <p class="mt-2 text-xs text-slate-500">Rumus: <strong>Nilai = Skor &times; Bobot</strong>; <strong>Total Nilai = <?= implode(' + ', array_map(static fn ($i): string => 'N' . ($i + 1), array_keys($components))) ?></strong></p>
        </section>

        <?php if (empty($components)): ?>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                Rubrik penilaian Seminar Proposal belum memiliki komponen. Tambahkan komponen pada menu <strong>Rubrik Penilaian</strong> terlebih dahulu.
            </div>
        <?php elseif (empty($assessment['chair_dosen_id'])): ?>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                Ketua Penguji belum ditetapkan untuk jadwal ini. Tetapkan dosen penguji melalui menu <strong>Penjadwalan Sempro</strong> terlebih dahulu.
            </div>
        <?php else: ?>
            <?php
            $assessmentKey = (string) ($assessment['assessment_key'] ?? 'belum');
            $selectedStatusPenilaian = (string) ($assessment['status_penilaian'] ?? ($isClosed ? 'final' : ($assessmentKey === 'draft' ? 'draft' : 'final')));
            if (!$isClosed && $assessmentKey === 'belum' && ($assessment['status_penilaian'] ?? '') === 'draft' && !$isEdit) {
                $selectedStatusPenilaian = 'final';
            }
            ?>
            <form method="POST" action="<?= $escape($formAction) ?>" class="space-y-6">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="jadwal_id" value="<?= $escape($assessment['id']) ?>">

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-center">
                        <div>
                            <label for="status_penilaian" class="block text-sm font-bold text-slate-800">Status Penilaian Sesi</label>
                            <p class="mt-0.5 text-xs text-slate-500">Pilih <strong>Sedang Dinilai / Draft</strong> jika penilaian belum final, atau <strong>Selesai Dinilai (Final)</strong> untuk menetapkan hasil seminar proposal.</p>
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
                        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-4">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        Mahasiswa<?= count($members) > 1 ? ' · ' . ($memberIndex + 1) . ' dari ' . count($members) : '' ?>
                                    </p>
                                    <h3 class="mt-0.5 text-base font-bold text-slate-800"><?= $escape($member['nama'] ?? '-') ?></h3>
                                    <p class="text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?> · <?= $escape($member['prodi'] ?? '-') ?></p>
                                </div>
                                <span class="inline-flex rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600">
                                    Bimbingan sebelum seminar: <strong class="ml-1 text-slate-800"><?= (int) ($member['bimbingan_sebelum'] ?? 0) ?> kali</strong>
                                </span>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            <?php foreach ($components as $compIndex => $comp): ?>
                                <?php
                                $compId = (string) $comp['id'];
                                $compBobot = (float) ($comp['effective_bobot'] ?? ($comp['bobot'] ?? 0));
                                $val = (string) ($memberScores[$compId] ?? '');
                                $selectedScale = $val !== '' ? (int) round((float) $val) : 0;
                                ?>
                                <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">N<?= $compIndex + 1 ?>. <?= $escape($comp['nama'] ?? '-') ?></p>
                                        <p class="text-xs text-slate-500">Bobot: <?= $escape($formatNumber($compBobot)) ?> · Skala Skor 1–5 (Maks: <?= $escape($formatNumber(5 * $compBobot)) ?>)</p>
                                    </div>
                                    <div class="w-full sm:w-44">
                                        <label for="score-<?= $memberIndex ?>-<?= $escape($compId) ?>" class="sr-only">Skor <?= $escape($comp['nama'] ?? '') ?></label>
                                        <select
                                            id="score-<?= $memberIndex ?>-<?= $escape($compId) ?>"
                                            name="scores[<?= $escape($memberTaId) ?>][<?= $escape($compId) ?>]"
                                            data-searchable="false"
                                            class="<?= $inputClass ?>"
                                        >
                                            <option value="">Pilih skor (1–5)</option>
                                            <?php for ($scale = 1; $scale <= 5; $scale++): ?>
                                                <option value="<?= $scale ?>" <?= $selectedScale === $scale ? 'selected' : '' ?>>
                                                    <?= $scale ?> (Nilai: <?= $escape($formatNumber($scale * $compBobot)) ?>)
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="border-t border-slate-100 px-6 py-5 space-y-4">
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
                            <?php $memberDecision = trim((string) ($member['keputusan_final'] ?? '')); ?>
                            <div>
                                <label for="decision-<?= $memberIndex ?>" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Status Hasil Sempro (Saat Status Final)</label>
                                <select id="decision-<?= $memberIndex ?>" name="keputusan_final[<?= $escape($memberTaId) ?>]" data-searchable="false" class="<?= $inputClass ?>">
                                    <option value="" <?= $memberDecision === '' ? 'selected' : '' ?>>Otomatis (Total Nilai ≥ <?= $escape($formatNumber($minimumScore)) ?> Diterima ; &lt; <?= $escape($formatNumber($minimumScore)) ?> Ditolak)</option>
                                    <option value="Diterima" <?= $memberDecision === 'Diterima' ? 'selected' : '' ?>>Diterima (Status TA: Revisi Proposal)</option>
                                    <option value="Tidak Diterima" <?= $memberDecision === 'Tidak Diterima' ? 'selected' : '' ?>>Tidak Diterima (Status TA: Bimbingan Proposal)</option>
                                </select>
                                <p class="mt-1 text-xs text-slate-500">Digunakan ketika status penilaian disimpan sebagai <strong>Final</strong>. Jika memilih Draft, status tugas akhir dikembalikan ke <strong>Seminar Proposal</strong>.</p>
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

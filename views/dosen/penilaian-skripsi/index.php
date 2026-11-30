<?php
$page = 'penilaian-skripsi';
$title = 'Form Penilaian Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$formatNumber = static function ($value): string {
    $num = (float) $value;
    if (abs($num - round($num)) < 0.0001) {
        return (string) (int) round($num);
    }
    return rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
};

$session = is_array($session ?? null) ? $session : [];
$members = is_array($session['members'] ?? null) ? $session['members'] : [];
$examiners = is_array($session['examiners'] ?? null) ? $session['examiners'] : [];
$components = is_array($components ?? null) ? $components : [];
$isChair = (bool) ($isChair ?? false);
$examinerRoleLabel = (string) ($examinerRoleLabel ?? ($isChair ? 'Ketua Penguji' : 'Anggota Penguji'));
$isClosed = (bool) ($session['is_closed'] ?? ($isClosed ?? false));
$baseActionUrl = (string) ($baseActionUrl ?? (BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode((string) ($session['id'] ?? '')) . '/nilai'));

// SEMUA dosen (Ketua, Anggota Penguji, Pembimbing) dapat mengisi input nilai selama sidang belum ditutup
$canGrade = !$isClosed;

$maxScore = (float) ($session['max_score'] ?? 100);
$minimumScore = (float) ($session['minimum_score'] ?? 70);
$minimumConfigured = (bool) ($session['minimum_configured'] ?? true);

$inputClass = 'block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 placeholder:text-slate-500 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary-light disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500';
$sessionLink = trim((string) ($session['link'] ?? ''));
$sessionLinkScheme = strtolower((string) parse_url($sessionLink, PHP_URL_SCHEME));
$validSessionLink = filter_var($sessionLink, FILTER_VALIDATE_URL) && in_array($sessionLinkScheme, ['http', 'https'], true);

// Data mahasiswa
$defaultStudent = [
    'tugas_akhir_id' => $session['tugas_akhir_id'] ?? '1',
    'name'           => $session['student_name'] ?? ($session['nama_mahasiswa'] ?? 'Mahasiswa Skripsi'),
    'nim'            => $session['student_nim'] ?? ($session['nim'] ?? '12345678'),
    'title'          => $session['title'] ?? ($session['judul'] ?? 'Judul Skripsi Mahasiswa'),
    'scores'         => [],
    'revision'       => '',
    'total_score'    => 0,
    'status_hasil'   => null,
];
$displayMembers = !empty($members) ? $members : [$defaultStudent];
$currentMember = $displayMembers[0];
$memberTaId = (string) ($currentMember['tugas_akhir_id'] ?? '1');
$memberScores = is_array($currentMember['scores'] ?? null) ? $currentMember['scores'] : [];
$memberRevision = (string) ($currentMember['revision'] ?? '');
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Navigasi Kembali -->
    <div>
        <a href="<?= BASE_URL ?>/dosen/skripsi/penjadwalan" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-800 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light rounded-lg">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"></path>
                <path d="M20 12H9"></path>
            </svg>
            Kembali ke Jadwal Menguji Skripsi
        </a>
    </div>

    <!-- Alert Notifikasi -->
    <?php if (!empty($success)): ?>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-700 flex items-start gap-3" role="status">
            <svg class="h-5 w-5 shrink-0 text-emerald-700 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div><?= $escape($success) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700 flex items-start gap-3" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-700 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div><?= $escape($error) ?></div>
        </div>
    <?php endif; ?>

    <!-- 1. HEADER: Info Mahasiswa & Indikator 4 Dosen Penilai -->
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-4 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                        Sidang Skripsi
                    </span>
                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800">
                        TA <?= $escape($session['academic_year'] ?? '2026/2027') ?>
                    </span>
                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $isClosed ? 'border-slate-200 bg-slate-100 text-slate-800' : 'border-emerald-200 bg-emerald-50 text-emerald-700' ?>">
                        <?= $isClosed ? 'Sidang Selesai / Ditutup' : 'Sidang Berlangsung' ?>
                    </span>
                </div>

                <!-- Info Mahasiswa (Nama, NIM, Judul Skripsi) -->
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                        <?= $escape($currentMember['name'] ?? 'Nama Mahasiswa') ?>
                    </h1>
                    <p class="text-sm font-semibold text-slate-500 mt-0.5">
                        NIM: <span class="text-slate-800"><?= $escape($currentMember['nim'] ?? '-') ?></span>
                        <?php if (!empty($currentMember['prodi'])): ?>
                            · Prodi <?= $escape($currentMember['prodi']) ?>
                        <?php endif; ?>
                    </p>
                    <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Skripsi</p>
                        <p class="mt-1 text-sm font-medium text-slate-800 leading-relaxed">
                            <?= $escape($session['title'] ?? ($currentMember['title'] ?? 'Judul Skripsi')) ?>
                        </p>
                    </div>
                </div>

                <!-- Indikator 4 Dosen Penilai (Ketua Penguji, Anggota Penguji, Pembimbing) -->
                <div class="pt-2">
                    <div class="flex items-center gap-2 mb-2">
                        <svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-800">
                            Dewan Penilai (4 Dosen yang Menilai)
                        </span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-800">
                            4 Dosen
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <?php if (!empty($examiners)): ?>
                            <?php foreach ($examiners as $index => $examiner): ?>
                                <div class="flex items-center gap-2.5 rounded-xl border <?= !empty($examiner['is_chair']) ? 'border-primary/30 bg-primary/5' : 'border-slate-200 bg-slate-50/60' ?> p-2.5">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg <?= !empty($examiner['is_chair']) ? 'bg-primary text-white' : 'bg-slate-200 text-slate-800' ?> text-xs font-bold">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-bold <?= !empty($examiner['is_chair']) ? 'text-primary' : 'text-slate-800' ?>">
                                            <?= $escape($examiner['nama'] ?? 'Dosen') ?>
                                        </p>
                                        <p class="truncate text-xs text-slate-500">
                                            <?= $escape($examiner['peran'] ?? (!empty($examiner['is_chair']) ? 'Ketua Penguji' : 'Anggota Penguji')) ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="flex items-center gap-2.5 rounded-xl border border-primary/30 bg-primary/5 p-2.5">
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary text-white text-xs font-bold">1</div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-primary">Ketua Penguji</p>
                                    <p class="truncate text-xs text-slate-500"><?= $isChair ? 'Anda (Ketua)' : 'Dosen Penguji 1' ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 p-2.5">
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-800 text-xs font-bold">2</div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-slate-800">Anggota Penguji 1</p>
                                    <p class="truncate text-xs text-slate-500">Dosen Penguji 2</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 p-2.5">
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-800 text-xs font-bold">3</div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-slate-800">Anggota Penguji 2</p>
                                    <p class="truncate text-xs text-slate-500">Dosen Penguji 3</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/60 p-2.5">
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-800 text-xs font-bold">4</div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-slate-800">Dosen Pembimbing</p>
                                    <p class="truncate text-xs text-slate-500"><?= $escape($session['pembimbing'] ?? 'Pembimbing Skripsi') ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Detail Jadwal & Lokasi -->
            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50/50 p-4 lg:w-72 shrink-0">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Jadwal Sidang</span>
                    <span class="text-xs font-semibold text-slate-800"><?= $escape($session['date'] ?? '-') ?></span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500">Waktu</span>
                    <span class="font-semibold text-slate-800"><?= $escape($session['start'] ?? '-') ?>–<?= $escape($session['end'] ?? '-') ?> WIB</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-500">Ruangan</span>
                    <span class="font-semibold text-slate-800"><?= $escape($session['room'] ?? '-') ?></span>
                </div>
                <?php if ($validSessionLink): ?>
                    <a href="<?= $escape($sessionLink) ?>" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center justify-center gap-2 rounded-xl bg-primary/10 px-3 py-2 text-xs font-semibold text-primary transition-colors hover:bg-primary/20 focus:outline-none focus:ring-2 focus:ring-primary-light">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                        </svg>
                        Buka Tautan Sidang Online
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- FORM PENILAIAN & RINGKASAN AKSI -->
    <form id="formPenilaianSkripsi" method="POST" action="<?= $escape($baseActionUrl . '/simpan') ?>" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <?= Auth::csrfField() ?>

        <!-- 2. FORM PENILAIAN (KIRI: 2 KOLOM) -->
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6" aria-labelledby="heading-penilaian">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 id="heading-penilaian" class="text-base font-bold text-slate-800">
                            Form Penilaian Sidang Skripsi
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Setiap dosen penguji dan pembimbing mengisi nilai secara mandiri (skala 0 - 100).
                        </p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-800">
                        Bobot Total: 100%
                    </span>
                </div>

                <!-- 4 Komponen Utama (Presentasi, Penguasaan, Metodologi, Sistem) -->
                <div class="space-y-4">
                    <?php if (!empty($components)): ?>
                        <?php
                        $totalRawBobot = 0.0;
                        foreach ($components as $c) {
                            $totalRawBobot += (float) ($c['bobot'] ?? 0);
                        }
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
                            $compMax = (float) ($comp['max_nilai'] ?? 100);
                            $rawBobot = (float) ($comp['bobot'] ?? 0);
                            if ($totalRawBobot > 1.000001) {
                                $compBobot = $rawBobot;
                            } elseif ($rawBobot > 0) {
                                $compBobot = $rawBobot * 100;
                            } else {
                                $compBobot = 100 / max(1, count($components));
                            }
                            $val = $memberScores[$compId] ?? '';
                            $paramGroup = trim((string) ($comp['parameter_uji'] ?? ''));
                            $paramLabel = $paramGroup !== '' ? $paramGroup : 'Tanpa Parameter Uji';
                            if ($hasParamGrouping && $paramLabel !== $lastParamGroup):
                                $lastParamGroup = $paramLabel;
                            ?>
                                <div class="pt-2 first:pt-0">
                                    <span class="inline-flex items-center rounded-md bg-primary/10 px-2.5 py-1 text-xs font-bold uppercase tracking-wider text-primary">
                                        <?= $escape($paramLabel) ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <div class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-xs font-bold text-slate-800">
                                                <?= $compIndex + 1 ?>
                                            </span>
                                            <label for="score-comp-<?= $escape($compId) ?>" class="text-sm font-bold text-slate-800">
                                                <?= $escape($comp['nama'] ?? 'Komponen') ?>
                                            </label>
                                        </div>
                                        <p class="text-xs text-slate-500 mt-1 ml-8">
                                            Batas nilai: 0–<?= $compMax ?> · Bobot: <span class="font-semibold text-slate-800"><?= $escape($formatNumber($compBobot)) ?>%</span>
                                        </p>
                                    </div>
                                    <div class="w-full sm:w-48 ml-8 sm:ml-0">
                                        <div class="relative">
                                            <input
                                                type="number"
                                                id="score-comp-<?= $escape($compId) ?>"
                                                name="scores[<?= $escape($memberTaId) ?>][<?= $escape($compId) ?>]"
                                                min="0"
                                                max="<?= $compMax ?>"
                                                step="0.01"
                                                placeholder="0 - 100"
                                                value="<?= $escape($val) ?>"
                                                data-score-input="true"
                                                data-bobot="<?= $escape((string) $compBobot) ?>"
                                                <?= $canGrade ? '' : 'disabled' ?>
                                                class="<?= $inputClass ?> text-right pr-12 font-semibold"
                                            >
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                                <span class="text-xs font-bold text-slate-500">/ <?= (int)$compMax ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Fallback 4 Komponen Utama Sidang Skripsi -->
                        <!-- Komponen 1: Presentasi -->
                        <div class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-xs font-bold text-slate-800">1</span>
                                        <label for="score-presentasi" class="text-sm font-bold text-slate-800">Presentasi</label>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 ml-8">Sistematika penyajian, kejelasan artikulasi, dan manajemen waktu sidang · Bobot: 25%</p>
                                </div>
                                <div class="w-full sm:w-48 ml-8 sm:ml-0">
                                    <div class="relative">
                                        <input
                                            type="number"
                                            id="score-presentasi"
                                            name="scores[<?= $escape($memberTaId) ?>][presentasi]"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0 - 100"
                                            value="<?= $escape($memberScores['presentasi'] ?? '') ?>"
                                            data-score-input="true"
                                            data-bobot="25"
                                            <?= $canGrade ? '' : 'disabled' ?>
                                            class="<?= $inputClass ?> text-right pr-12 font-semibold"
                                        >
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                            <span class="text-xs font-bold text-slate-500">/ 100</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Komponen 2: Penguasaan -->
                        <div class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-xs font-bold text-slate-800">2</span>
                                        <label for="score-penguasaan" class="text-sm font-bold text-slate-800">Penguasaan</label>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 ml-8">Ketajaman argumentasi, pemahaman teori, dan kemampuan menjawab pertanyaan · Bobot: 25%</p>
                                </div>
                                <div class="w-full sm:w-48 ml-8 sm:ml-0">
                                    <div class="relative">
                                        <input
                                            type="number"
                                            id="score-penguasaan"
                                            name="scores[<?= $escape($memberTaId) ?>][penguasaan]"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0 - 100"
                                            value="<?= $escape($memberScores['penguasaan'] ?? '') ?>"
                                            data-score-input="true"
                                            data-bobot="25"
                                            <?= $canGrade ? '' : 'disabled' ?>
                                            class="<?= $inputClass ?> text-right pr-12 font-semibold"
                                        >
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                            <span class="text-xs font-bold text-slate-500">/ 100</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Komponen 3: Metodologi -->
                        <div class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-xs font-bold text-slate-800">3</span>
                                        <label for="score-metodologi" class="text-sm font-bold text-slate-800">Metodologi</label>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 ml-8">Kesesuaian metode penelitian, keabsahan data, dan kedalaman telaah literatur · Bobot: 25%</p>
                                </div>
                                <div class="w-full sm:w-48 ml-8 sm:ml-0">
                                    <div class="relative">
                                        <input
                                            type="number"
                                            id="score-metodologi"
                                            name="scores[<?= $escape($memberTaId) ?>][metodologi]"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0 - 100"
                                            value="<?= $escape($memberScores['metodologi'] ?? '') ?>"
                                            data-score-input="true"
                                            data-bobot="25"
                                            <?= $canGrade ? '' : 'disabled' ?>
                                            class="<?= $inputClass ?> text-right pr-12 font-semibold"
                                        >
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                            <span class="text-xs font-bold text-slate-500">/ 100</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Komponen 4: Sistem -->
                        <div class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-xs font-bold text-slate-800">4</span>
                                        <label for="score-sistem" class="text-sm font-bold text-slate-800">Sistem</label>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 ml-8">Kualitas produk / aplikasi / luaran sistem yang diimplementasikan · Bobot: 25%</p>
                                </div>
                                <div class="w-full sm:w-48 ml-8 sm:ml-0">
                                    <div class="relative">
                                        <input
                                            type="number"
                                            id="score-sistem"
                                            name="scores[<?= $escape($memberTaId) ?>][sistem]"
                                            min="0"
                                            max="100"
                                            step="0.01"
                                            placeholder="0 - 100"
                                            value="<?= $escape($memberScores['sistem'] ?? '') ?>"
                                            data-score-input="true"
                                            data-bobot="25"
                                            <?= $canGrade ? '' : 'disabled' ?>
                                            class="<?= $inputClass ?> text-right pr-12 font-semibold"
                                        >
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                            <span class="text-xs font-bold text-slate-500">/ 100</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Textarea Catatan Revisi -->
                <div class="pt-4 border-t border-slate-100">
                    <label for="revision-note" class="block text-xs font-bold uppercase tracking-wider text-slate-800 mb-2">
                        Catatan Revisi
                    </label>
                    <textarea
                        id="revision-note"
                        name="revision[<?= $escape($memberTaId) ?>]"
                        rows="4"
                        placeholder="Tuliskan catatan revisi, saran perbaikan dokumen, atau perbaikan sistem untuk mahasiswa..."
                        <?= $canGrade ? '' : 'disabled' ?>
                        class="<?= $inputClass ?> resize-y"
                    ><?= $escape($memberRevision) ?></textarea>
                    <p class="text-xs text-slate-500 mt-1.5">
                        Catatan revisi Anda akan tersimpan dan digabungkan sebagai bahan evaluasi perbaikan skripsi mahasiswa.
                    </p>
                </div>
            </section>
        </div>

        <!-- 3. RINGKASAN & AKSI (KANAN: 1 KOLOM) -->
        <aside class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <!-- Ringkasan Nilai Anda -->
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                        Ringkasan Penilaian Anda
                    </h2>
                    <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-5 text-center">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Nilai</p>
                        <div class="mt-2 flex items-baseline justify-center gap-1">
                            <span id="displayTotalScore" class="text-4xl font-extrabold tracking-tight text-slate-800 tabular-nums">0</span>
                            <span class="text-sm font-bold text-slate-500">/ 100</span>
                        </div>
                        <div class="mt-3 flex items-center justify-center gap-2">
                            <span id="badgePredikat" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-500">
                                Belum dinilai
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Info Nilai Minimum & Peran Dosen -->
                <div class="rounded-xl border border-slate-100 bg-white p-3.5 text-xs text-slate-500 space-y-1.5">
                    <div class="flex justify-between font-medium">
                        <span>Nilai Minimum Kelulusan:</span>
                        <span class="font-bold text-slate-800"><?= $escape($formatNumber($minimumScore)) ?></span>
                    </div>
                    <div class="flex justify-between font-medium">
                        <span>Peran Anda:</span>
                        <span class="font-bold <?= $isChair ? 'text-primary' : 'text-slate-800' ?>">
                            <?= $escape($examinerRoleLabel) ?>
                        </span>
                    </div>
                </div>

                <!-- Tombol Simpan Penilaian (Aktif untuk Keempat Dosen: Ketua, Anggota, Pembimbing) -->
                <div>
                    <button
                        type="submit"
                        formaction="<?= $escape($baseActionUrl . '/simpan') ?>"
                        <?= $canGrade ? '' : 'disabled' ?>
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-800 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary-light disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                    >
                        <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        Simpan Penilaian
                    </button>
                </div>

                <!-- DROPDOWN KEPUTUSAN FINAL & TOMBOL KIRIM HASIL (HANYA MUNCUL JIKA KETUA PENGUJI) -->
                <?php if ($isChair): ?>
                    <div class="border-t border-slate-100 pt-5 space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label for="keputusanSidang" class="block text-xs font-bold uppercase tracking-wider text-slate-800">
                                    Keputusan Sidang <span class="text-red-700">*</span>
                                </label>
                                <span class="rounded-md bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary">
                                    Khusus Ketua Penguji
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                Tetapkan hasil akhir musyawarah dewan penguji untuk mahasiswa.
                            </p>
                            <select
                                id="keputusanSidang"
                                name="keputusan_final"
                                <?= $canGrade ? '' : 'disabled' ?>
                                class="<?= $inputClass ?> font-semibold text-slate-800"
                            >
                                <option value="" disabled selected>-- Pilih Keputusan Sidang --</option>
                                <option value="Lulus">Lulus</option>
                                <option value="Lulus dengan Revisi">Lulus dengan Revisi</option>
                                <option value="Tidak Lulus">Tidak Lulus</option>
                            </select>
                            <p id="keputusanNotice" class="text-xs hidden mt-1.5 font-medium"></p>
                        </div>

                        <!-- Tombol Kirim Hasil & Tutup Sidang (bg-emerald-600) -->
                        <button
                            type="submit"
                            formaction="<?= $escape($baseActionUrl . '/tutup') ?>"
                            <?= $canGrade ? '' : 'disabled' ?>
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-primary-light disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500 disabled:shadow-none"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 2 11 13"></path>
                                <path d="m22 2-7 20-4-9-9-4 20-7z"></path>
                            </svg>
                            Kirim Hasil &amp; Tutup Sidang
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ($isClosed): ?>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                        <p class="text-xs font-bold text-emerald-700">Sidang Skripsi Telah Selesai</p>
                        <p class="text-xs text-slate-500 mt-1">Penilaian dan hasil kelulusan sudah difinalisasi.</p>
                    </div>
                <?php endif; ?>
            </section>
        </aside>
    </form>
</main>

<!-- JAVASCRIPT: Kalkulasi Total Nilai Otomatis & Logika Keputusan Sidang -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const scoreInputs = document.querySelectorAll('input[data-score-input="true"]');
    const displayTotalScore = document.getElementById('displayTotalScore');
    const badgePredikat = document.getElementById('badgePredikat');
    const keputusanSelect = document.getElementById('keputusanSidang');
    const keputusanNotice = document.getElementById('keputusanNotice');
    const minScore = <?= json_encode($minimumScore) ?>;

    function calculateTotal() {
        let total = 0;
        let filledCount = 0;
        const totalInputs = scoreInputs.length;

        if (totalInputs === 0) return;

        scoreInputs.forEach(input => {
            const val = parseFloat(input.value);
            const maxVal = parseFloat(input.getAttribute('max')) || 100;
            const rawWeight = parseFloat(input.dataset.bobot);
            const weight = (!isNaN(rawWeight) && rawWeight > 0) ? rawWeight : (100 / totalInputs);

            if (!isNaN(val) && val >= 0) {
                const sanitizedVal = Math.min(Math.max(val, 0), maxVal);
                total += ((sanitizedVal / maxVal) * weight);
                filledCount++;
            }
        });

        // Update angka total nilai
        const finalScore = Math.round(total * 100) / 100;
        if (displayTotalScore) {
            displayTotalScore.textContent = finalScore > 0 ? (Number.isInteger(finalScore) ? finalScore : finalScore.toFixed(2)) : '0';
        }

        // Update badge predikat
        if (badgePredikat) {
            if (filledCount === 0) {
                badgePredikat.textContent = 'Belum dinilai';
                badgePredikat.className = 'inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-500';
            } else if (finalScore >= 80) {
                badgePredikat.textContent = 'Sangat Baik (A)';
                badgePredikat.className = 'inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700';
            } else if (finalScore >= 70) {
                badgePredikat.textContent = 'Baik (B)';
                badgePredikat.className = 'inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700';
            } else if (finalScore >= minScore) {
                badgePredikat.textContent = 'Cukup (C)';
                badgePredikat.className = 'inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800';
            } else {
                badgePredikat.textContent = 'Kurang / Tidak Lulus';
                badgePredikat.className = 'inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700';
            }
        }

        // Sinkronisasi rekomendasi keputusan untuk Ketua Penguji jika belum dipilih manual
        if (keputusanSelect && !keputusanSelect.dataset.userChanged && filledCount === totalInputs) {
            if (finalScore >= minScore) {
                keputusanSelect.value = 'Lulus dengan Revisi';
            } else {
                keputusanSelect.value = 'Tidak Lulus';
            }
            updateKeputusanNotice();
        }
    }

    function updateKeputusanNotice() {
        if (!keputusanSelect || !keputusanNotice) return;
        const val = keputusanSelect.value;
        keputusanNotice.classList.remove('hidden');

        if (val === 'Lulus') {
            keputusanNotice.textContent = 'Status: Mahasiswa dinyatakan Lulus murni.';
            keputusanNotice.className = 'text-xs mt-1.5 font-medium text-emerald-700';
        } else if (val === 'Lulus dengan Revisi') {
            keputusanNotice.textContent = 'Status: Mahasiswa dinyatakan Lulus dengan kewajiban menyelesaikan revisi.';
            keputusanNotice.className = 'text-xs mt-1.5 font-medium text-amber-800';
        } else if (val === 'Tidak Lulus') {
            keputusanNotice.textContent = 'Status: Mahasiswa dinyatakan Tidak Lulus.';
            keputusanNotice.className = 'text-xs mt-1.5 font-medium text-red-700';
        } else {
            keputusanNotice.classList.add('hidden');
        }
    }

    if (keputusanSelect) {
        keputusanSelect.addEventListener('change', function () {
            this.dataset.userChanged = 'true';
            updateKeputusanNotice();
        });
    }

    scoreInputs.forEach(input => {
        input.addEventListener('input', calculateTotal);
        input.addEventListener('change', function () {
            const maxVal = parseFloat(this.getAttribute('max')) || 100;
            let val = parseFloat(this.value);
            if (!isNaN(val)) {
                if (val < 0) this.value = 0;
                if (val > maxVal) this.value = maxVal;
            }
            calculateTotal();
        });
    });

    calculateTotal();
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>


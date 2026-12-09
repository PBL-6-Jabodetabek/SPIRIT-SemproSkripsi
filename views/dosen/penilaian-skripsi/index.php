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
$isStarted = (bool) ($isStarted ?? false);
$canStart = (bool) ($canStart ?? false);
$examinerRoleLabel = (string) ($examinerRoleLabel ?? ($isChair ? 'Ketua Penguji' : 'Anggota Penguji'));
$loggedInDosenId = (string) ($loggedInDosenId ?? '');
$activeAssessorDosenId = (string) ($activeAssessorDosenId ?? $loggedInDosenId);
$activeAssessor = is_array($activeAssessor ?? null) ? $activeAssessor : [];
$isViewingOwn = isset($isViewingOwn) ? (bool) $isViewingOwn : true;
$isClosed = (bool) ($session['is_closed'] ?? ($isClosed ?? false));
$baseActionUrl = (string) ($baseActionUrl ?? (BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode((string) ($session['id'] ?? '')) . '/nilai'));

$hasValidComponents = !empty($components);
$totalRawBobot = 0.0;
$hasParamGrouping = false;
foreach ($components as $c) {
    $totalRawBobot += (float) ($c['bobot'] ?? 0);
    if (trim((string) ($c['parameter_uji'] ?? '')) !== '') {
        $hasParamGrouping = true;
    }
}
$totalBobotPercent = $totalRawBobot > 1.000001 ? $totalRawBobot : ($totalRawBobot * 100);
$isBobotValid = $hasValidComponents && abs($totalBobotPercent - 100.0) <= 0.01;

// SEMUA dosen (Ketua, Anggota Penguji, Pembimbing) dapat mengisi input miliknya sendiri selama sidang belum ditutup dan rubrik tersedia
$canGrade = !$isClosed && $hasValidComponents && $isViewingOwn;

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
    'name'           => $session['student_name'] ?? ($session['nama_mahasiswa'] ?? '-'),
    'nim'            => $session['student_nim'] ?? ($session['nim'] ?? '-'),
    'title'          => $session['title'] ?? ($session['judul'] ?? '-'),
    'scores'         => [],
    'revision'       => '',
    'total_score'    => 0,
    'status_hasil'   => null,
];
$displayMembers = !empty($members) ? $members : [$defaultStudent];
$isGroup = count($displayMembers) > 1;
$currentMember = $displayMembers[0];
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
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

    <?php if (!$hasValidComponents): ?>
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 flex items-start gap-3 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-amber-700 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <div>
                <p class="font-bold">Rubrik Penilaian Skripsi Belum Tersedia / Belum Lengkap</p>
                <p class="mt-0.5 text-xs leading-relaxed">
                    Komponen penilaian untuk sidang skripsi belum diatur<?= !empty($session['rubrik_nama']) ? ' (Rubrik: ' . $escape($session['rubrik_nama']) . ')' : '' ?>.
                    Mohon beritahu <strong>Admin</strong> untuk menambahkan atau memperbaiki rubrik penilaian skripsi terlebih dahulu di menu <strong>Rubrik Penilaian</strong> sebelum penilaian dapat disimpan.
                </p>
            </div>
        </div>
    <?php elseif (!$isBobotValid): ?>
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 flex items-start gap-3 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-amber-700 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <div>
                <p class="font-bold">Perhatian: Total Bobot Rubrik Penilaian Belum 100%</p>
                <p class="mt-0.5 text-xs leading-relaxed">
                    Total bobot komponen pada rubrik <strong><?= $escape($session['rubrik_nama'] ?? 'Sidang Skripsi') ?></strong> saat ini adalah <strong><?= $escape($formatNumber($totalBobotPercent)) ?>%</strong> (seharusnya tepat <strong>100%</strong>).
                    Mohon beritahu <strong>Admin</strong> untuk memperbaiki bobot komponen pada menu <strong>Rubrik Penilaian</strong>.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$isStarted && !$isClosed): ?>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shadow-sm" role="status">
            <div>
                <p class="font-bold">Sesi Penilaian Belum Dimulai</p>
                <p class="mt-0.5 text-xs leading-relaxed">
                    <?= $isChair
                        ? 'Silakan mulai sesi sidang skripsi terlebih dahulu agar Anda, Penguji 2, Penguji 3, dan Dosen Pembimbing dapat menyimpan nilai.'
                        : 'Menunggu Ketua Penguji memulai sesi sidang skripsi sebelum nilai Anda dapat disimpan.' ?>
                </p>
            </div>
            <?php if ($canStart): ?>
                <form method="POST" action="<?= $escape($baseActionUrl . '/mulai') ?>" class="shrink-0">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700">
                        Mulai Sesi Penilaian
                    </button>
                </form>
            <?php endif; ?>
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
                    <?php if ($isGroup): ?>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                                Penilaian Sidang Kelompok
                            </h1>
                            <span class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-bold text-primary">
                                <?= count($displayMembers) ?> Mahasiswa
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <?php foreach ($displayMembers as $mIdx => $mItem): ?>
                                <a href="#member-panel-<?= $mIdx ?>" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs transition-colors hover:border-primary hover:bg-primary/5">
                                    <span class="block font-bold text-slate-800"><?= $escape($mItem['name'] ?? '-') ?></span>
                                    <span class="text-slate-500">
                                        NIM: <?= $escape($mItem['nim'] ?? '-') ?>
                                        <?= !empty($mItem['prodi']) ? ' · ' . $escape($mItem['prodi']) : '' ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                            <?= $escape($currentMember['name'] ?? 'Nama Mahasiswa') ?>
                        </h1>
                        <p class="text-sm font-semibold text-slate-500 mt-0.5">
                            NIM: <span class="text-slate-800"><?= $escape($currentMember['nim'] ?? '-') ?></span>
                            <?php if (!empty($currentMember['prodi'])): ?>
                                · Prodi <?= $escape($currentMember['prodi']) ?>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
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
                            Dewan Penilai
                        </span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-800">
                            <?= !empty($examiners) ? count($examiners) : 4 ?> Dosen
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                        <?php if (!empty($examiners)): ?>
                            <?php foreach ($examiners as $index => $examiner): ?>
                                <?php
                                $exDosenId = (string) ($examiner['dosen_id'] ?? '');
                                $isSelectedAssessor = $exDosenId !== '' && $exDosenId === $activeAssessorDosenId;
                                $isOwnAssessor = $exDosenId !== '' && $exDosenId === $loggedInDosenId;
                                $assessorUrl = $isOwnAssessor
                                    ? $baseActionUrl
                                    : ($baseActionUrl . '?penilai=' . rawurlencode($exDosenId));
                                ?>
                                <a href="<?= $escape($assessorUrl) ?>"
                                   class="flex items-center gap-2.5 rounded-xl border p-2.5 transition-colors focus:outline-none focus:ring-2 focus:ring-primary-light <?= $isSelectedAssessor ? 'border-primary bg-primary/10 ring-2 ring-primary/20' : 'border-slate-200 bg-slate-50/60 hover:border-primary/50 hover:bg-primary/5' ?>"
                                   <?= $isSelectedAssessor ? 'aria-current="page"' : '' ?>>
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg <?= $isSelectedAssessor ? 'bg-primary text-white' : 'bg-slate-200 text-slate-800' ?> text-xs font-bold">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-bold <?= $isSelectedAssessor ? 'text-primary' : 'text-slate-800' ?>">
                                            <?= $escape($examiner['nama'] ?? 'Dosen') ?>
                                        </p>
                                        <p class="truncate text-xs text-slate-500">
                                            <?= $escape($examiner['peran'] ?? (!empty($examiner['is_chair']) ? 'Ketua Penguji' : 'Anggota Penguji')) ?><?= $isOwnAssessor ? ' · Anda' : '' ?>
                                        </p>
                                    </div>
                                </a>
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

    <?php if (!$isViewingOwn): ?>
        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shadow-sm" role="status">
            <div>
                <p class="font-bold">Mode Lihat Penilaian Dosen Lain</p>
                <p class="mt-0.5 text-xs leading-relaxed">
                    Anda sedang melihat hasil penilaian milik <strong><?= $escape($activeAssessor['nama'] ?? 'Dosen') ?></strong> (<?= $escape($activeAssessor['peran'] ?? 'Penilai') ?>). Input bersifat hanya-baca.
                </p>
            </div>
            <a href="<?= $escape($baseActionUrl) ?>" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-primaryhover">
                Kembali ke Penilaian Anda
            </a>
        </div>
    <?php endif; ?>

    <!-- FORM PENILAIAN & RINGKASAN AKSI -->
    <form id="formPenilaianSkripsi" method="POST" action="<?= $escape($baseActionUrl . '/simpan') ?>" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <?= Auth::csrfField() ?>

        <!-- 2. FORM PENILAIAN (KIRI: 2 KOLOM) -->
        <div class="space-y-6 lg:col-span-2">
            <?php foreach ($displayMembers as $memberIndex => $member): ?>
                <?php
                $memberTaId = (string) ($member['tugas_akhir_id'] ?? ($memberIndex + 1));
                $memberScores = is_array($member['scores'] ?? null) ? $member['scores'] : [];
                $memberRevision = (string) ($member['revision'] ?? '');
                $lastParamGroup = null;
                ?>
                <section id="member-panel-<?= $memberIndex ?>" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6" aria-labelledby="heading-penilaian-<?= $memberIndex ?>">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-4">
                        <div>
                            <?php if ($isGroup): ?>
                                <p class="text-xs font-bold uppercase tracking-wider text-primary">
                                    Mahasiswa <?= $memberIndex + 1 ?> dari <?= count($displayMembers) ?>
                                </p>
                                <h2 id="heading-penilaian-<?= $memberIndex ?>" class="text-base font-bold text-slate-800 mt-0.5">
                                    <?= $escape($member['name'] ?? '-') ?>
                                    <span class="text-xs font-semibold text-slate-500">(NIM: <?= $escape($member['nim'] ?? '-') ?>)</span>
                                </h2>
                            <?php else: ?>
                                <h2 id="heading-penilaian-<?= $memberIndex ?>" class="text-base font-bold text-slate-800">
                                    Form Penilaian Sidang Skripsi
                                </h2>
                            <?php endif; ?>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Setiap dosen penguji dan pembimbing mengisi nilai secara mandiri (skala 0 - 100).
                            </p>
                        </div>
                        <span class="inline-flex self-start rounded-full px-3 py-1 text-xs font-bold <?= $isBobotValid ? 'bg-slate-100 text-slate-800' : 'bg-amber-100 text-amber-800' ?>">
                            Bobot Total: <?= $hasValidComponents ? $escape($formatNumber($totalBobotPercent)) . '%' : 'Belum Diatur' ?>
                        </span>
                    </div>

                    <div class="space-y-4">
                        <?php if ($hasValidComponents): ?>
                            <?php foreach ($components as $compIndex => $comp): ?>
                                <?php
                                $compId = (string) $comp['id'];
                                $compMin = (float) ($comp['min_nilai'] ?? 0);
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
                                                <label for="score-<?= $memberIndex ?>-comp-<?= $escape($compId) ?>" class="text-sm font-bold text-slate-800">
                                                    <?= $escape($comp['nama'] ?? 'Komponen') ?>
                                                </label>
                                            </div>
                                            <p class="text-xs text-slate-500 mt-1 ml-8">
                                                Rentang nilai: <?= $escape($formatNumber($compMin)) ?>–<?= $escape($formatNumber($compMax)) ?> · Bobot: <span class="font-semibold text-slate-800"><?= $escape($formatNumber($compBobot)) ?>%</span>
                                            </p>
                                        </div>
                                        <div class="w-full sm:w-48 ml-8 sm:ml-0">
                                            <div class="relative">
                                                <input
                                                    type="number"
                                                    id="score-<?= $memberIndex ?>-comp-<?= $escape($compId) ?>"
                                                    name="scores[<?= $escape($memberTaId) ?>][<?= $escape($compId) ?>]"
                                                    min="<?= $compMin ?>"
                                                    max="<?= $compMax ?>"
                                                    step="0.01"
                                                    placeholder="<?= $escape($formatNumber($compMin)) ?>–<?= $escape($formatNumber($compMax)) ?>"
                                                    value="<?= $escape($val) ?>"
                                                    data-score-input="true"
                                                    data-member-ta="<?= $escape($memberTaId) ?>"
                                                    data-bobot="<?= $escape((string) $compBobot) ?>"
                                                    <?= $canGrade ? '' : 'disabled' ?>
                                                    class="<?= $inputClass ?> text-right pr-16 font-semibold"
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
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-6 text-center text-amber-900">
                                <p class="text-sm font-bold">Komponen Penilaian Belum Tersedia</p>
                                <p class="mt-1 text-xs leading-relaxed">
                                    Form penilaian belum dapat diisi karena Admin belum menyiapkan komponen pada rubrik penilaian sidang skripsi.
                                    Silakan hubungi <strong>Admin</strong> untuk memperbaiki atau melengkapi rubrik penilaian terlebih dahulu.
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Textarea Catatan Revisi -->
                    <div class="pt-4 border-t border-slate-100">
                        <label for="revision-note-<?= $memberIndex ?>" class="block text-xs font-bold uppercase tracking-wider text-slate-800 mb-2">
                            Catatan Revisi <?= $isGroup ? '(' . $escape($member['name'] ?? '-') . ')' : '' ?>
                        </label>
                        <textarea
                            id="revision-note-<?= $memberIndex ?>"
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
            <?php endforeach; ?>
        </div>

        <!-- 3. RINGKASAN & AKSI (KANAN: 1 KOLOM) -->
        <aside class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <!-- Ringkasan Nilai Anda -->
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                        <?= $isViewingOwn ? 'Ringkasan Penilaian Anda' : 'Ringkasan Nilai ' . $escape($activeAssessor['peran'] ?? 'Penilai') ?>
                    </h2>
                    <?php if ($isGroup): ?>
                        <div class="mt-4 space-y-3">
                            <?php foreach ($displayMembers as $mIdx => $mItem): ?>
                                <?php $mTaId = (string) ($mItem['tugas_akhir_id'] ?? ($mIdx + 1)); ?>
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4" data-member-summary="<?= $escape($mTaId) ?>">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold text-slate-800"><?= $escape($mItem['name'] ?? '-') ?></p>
                                            <p class="text-xs text-slate-500">NIM <?= $escape($mItem['nim'] ?? '-') ?></p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span <?= $mIdx === 0 ? 'id="displayTotalScore"' : '' ?> data-member-total="<?= $escape($mTaId) ?>" class="text-xl font-extrabold tracking-tight text-slate-800 tabular-nums">0</span>
                                            <span class="text-xs font-bold text-slate-500">/ 100</span>
                                        </div>
                                    </div>
                                    <div class="mt-2 flex items-center justify-end">
                                        <span <?= $mIdx === 0 ? 'id="badgePredikat"' : '' ?> data-member-badge="<?= $escape($mTaId) ?>" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-0.5 text-xs font-semibold text-slate-500">
                                            Belum dinilai
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <?php $singleTaId = (string) ($currentMember['tugas_akhir_id'] ?? '1'); ?>
                        <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-5 text-center" data-member-summary="<?= $escape($singleTaId) ?>">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Nilai</p>
                            <div class="mt-2 flex items-baseline justify-center gap-1">
                                <span id="displayTotalScore" data-member-total="<?= $escape($singleTaId) ?>" class="text-4xl font-extrabold tracking-tight text-slate-800 tabular-nums">0</span>
                                <span class="text-sm font-bold text-slate-500">/ 100</span>
                            </div>
                            <div class="mt-3 flex items-center justify-center gap-2">
                                <span id="badgePredikat" data-member-badge="<?= $escape($singleTaId) ?>" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-500">
                                    Belum dinilai
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Rekap Penilaian Panel (NRP, NRB, NS & Mutu) -->
                <div class="border-t border-slate-100 pt-5 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Rekap Penilaian Panel (NS)</h3>
                            <p class="mt-0.5 text-xs text-slate-500">NRP = rata-rata Penguji, NRB = Pembimbing, NS = (NRB + 2 × NRP) / 3.</p>
                        </div>
                        <button
                            type="button"
                            id="btnRefreshPanelStatus"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        >
                            <svg id="iconRefreshPanel" class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                                <path d="M3 3v5h5"></path>
                                <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"></path>
                                <path d="M16 16h5v5"></path>
                            </svg>
                            <span id="labelRefreshPanel">Segarkan</span>
                        </button>
                    </div>
                    <p id="panelRefreshMeta" class="text-xs text-slate-500" aria-live="polite">Terakhir diperbarui: <?= $escape(date('H:i:s')) ?></p>
                    <div id="panelStateChangeBanner" class="hidden rounded-xl border border-blue-200 bg-blue-50 p-3 text-xs text-blue-800 space-y-2" role="status" aria-live="polite"></div>
                    <?php foreach ($displayMembers as $mItem): ?>
                        <?php
                        $mPanelTaId = (string) ($mItem['tugas_akhir_id'] ?? '');
                        $memberAssessors = is_array($mItem['assessors'] ?? null) ? $mItem['assessors'] : [];
                        $nrpVal = (float) ($mItem['nrp'] ?? 0);
                        $nrbVal = (float) ($mItem['nrb'] ?? 0);
                        $nsVal = (float) ($mItem['ns'] ?? 0);
                        $angkaMutu = (float) ($mItem['angka_mutu'] ?? 0);
                        $hurufMutu = (string) ($mItem['huruf_mutu'] ?? '-');
                        ?>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2" data-panel-member="<?= $escape($mPanelTaId) ?>">
                            <?php if ($isGroup): ?>
                                <p class="text-xs font-bold text-slate-800"><?= $escape($mItem['name'] ?? '-') ?></p>
                            <?php endif; ?>
                            <?php if (!empty($memberAssessors)): ?>
                                <ul class="space-y-1.5 text-xs" data-panel-assessors="<?= $escape($mPanelTaId) ?>">
                                    <?php foreach ($memberAssessors as $a): ?>
                                        <li class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="font-semibold text-slate-700"><?= $escape($a['peran'] ?? '-') ?></span>
                                                <span class="block truncate text-slate-500"><?= $escape($a['nama'] ?? '-') ?></span>
                                            </div>
                                            <?php if (!empty($a['all_filled'])): ?>
                                                <span class="shrink-0 font-bold tabular-nums text-slate-800"><?= $escape($formatNumber($a['total_score'] ?? 0)) ?></span>
                                            <?php else: ?>
                                                <span class="shrink-0 rounded bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800">Belum</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="border-t border-slate-200 pt-2 space-y-1 text-xs">
                                    <div class="flex items-center justify-between text-slate-600">
                                        <span>NRP (Rata-rata Penguji)</span>
                                        <span class="font-bold tabular-nums text-slate-800" data-panel-nrp="<?= $escape($mPanelTaId) ?>"><?= $escape($formatNumber($nrpVal)) ?></span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-600">
                                        <span>NRB (Pembimbing)</span>
                                        <span class="font-bold tabular-nums text-slate-800" data-panel-nrb="<?= $escape($mPanelTaId) ?>"><?= $escape($formatNumber($nrbVal)) ?></span>
                                    </div>
                                    <div class="flex items-center justify-between font-bold text-slate-900">
                                        <span>Nilai Sidang (NS)</span>
                                        <span class="tabular-nums text-primary" data-panel-ns="<?= $escape($mPanelTaId) ?>"><?= $escape($formatNumber($nsVal)) ?> / 100</span>
                                    </div>
                                    <div class="flex items-center justify-between font-bold text-slate-900">
                                        <span>Mutu</span>
                                        <span class="tabular-nums text-slate-800" data-panel-mutu="<?= $escape($mPanelTaId) ?>"><?= $escape($hurufMutu) ?> (<?= $escape($formatNumber($angkaMutu)) ?>)</span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-xs text-slate-500">Rekap penilai belum tersedia.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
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

                <!-- TOMBOL HALAMAN DRAF AKUMULASI (SETELAH 4 PENILAI MENGISI NILAI) -->
                <?php
                $allMembersAssessorsFilled = !empty($displayMembers);
                foreach ($displayMembers as $mItem) {
                    if (empty($mItem['all_assessors_filled'])) {
                        $allMembersAssessorsFilled = false;
                        break;
                    }
                }
                ?>
                <div class="border-t border-slate-100 pt-5 space-y-3">
                    <p id="draftGateDescription" class="text-xs text-slate-500">
                        <?= $allMembersAssessorsFilled || $isClosed
                            ? 'Keempat penilai telah mengisi seluruh komponen penilaian. Lanjutkan ke Halaman Draf Hasil Sidang untuk melihat akumulasi nilai dan proses penetapan hasil.'
                            : 'Halaman Draf Hasil Sidang akan aktif setelah keempat penilai (Ketua Penguji, Penguji 2, Penguji 3, dan Dosen Pembimbing) menyimpan seluruh komponen penilaiannya.' ?>
                    </p>

                    <div id="draftGateAction">
                        <?php if ($allMembersAssessorsFilled || $isClosed): ?>
                            <a
                                href="<?= $escape($baseActionUrl . '/draf') ?>"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-primary-light"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 2 11 13"></path>
                                    <path d="m22 2-7 20-4-9-9-4 20-7z"></path>
                                </svg>
                                <span><?= $isChair ? ($isClosed ? 'Lihat Rekap Draf &amp; Hasil Akhir' : 'Lanjut ke Halaman Draf Hasil Sidang') : 'Lihat Draf Akumulasi Nilai' ?></span>
                            </a>
                        <?php else: ?>
                            <button
                                type="button"
                                disabled
                                class="inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-slate-200 px-4 py-3 text-sm font-bold text-slate-500"
                            >
                                <span>Menunggu 4 Penilai Lengkap</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($isClosed): ?>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                        <p class="text-xs font-bold text-emerald-700">Sidang Skripsi Telah Selesai</p>
                        <p class="text-xs text-slate-500 mt-1">Penilaian dan hasil kelulusan sudah difinalisasi.</p>
                    </div>
                <?php endif; ?>
            </section>
        </aside>
    </form>
</div>

<!-- JAVASCRIPT: Kalkulasi Total Nilai Otomatis & Logika Keputusan Sidang -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const scoreInputs = document.querySelectorAll('input[data-score-input="true"]');
    const displayTotalScore = document.getElementById('displayTotalScore');
    const badgePredikat = document.getElementById('badgePredikat');
    const keputusanSelects = document.querySelectorAll('[data-keputusan-select="true"]');
    const minScore = <?= json_encode($minimumScore) ?>;
    const activeAssessorDosenId = <?= json_encode((string) ($activeAssessorDosenId ?? '')) ?>;
    const statusEndpointUrl = <?= json_encode($baseActionUrl . '/status') ?>;
    const draftPageUrl = <?= json_encode($baseActionUrl . '/draf') ?>;
    const isChairRole = <?= json_encode($isChair) ?>;
    let currentIsStarted = <?= json_encode($isStarted) ?>;
    let currentIsClosed = <?= json_encode($isClosed) ?>;

    // Nilai Sidang (NS, skala 0-100) mengikuti formula backend:
    // NRP = rata-rata penguji, NRB = rata-rata pembimbing, NS = (NRB + 2 x NRP) / 3.
    function computeNilaiSidang(panel, ownDosenId, ownScore) {
        let sumPenguji = 0, countPenguji = 0, sumPembimbing = 0, countPembimbing = 0;
        let ownApplied = false;

        (Array.isArray(panel) ? panel : []).forEach(function (item) {
            const isOwn = ownDosenId !== '' && item.id === ownDosenId;
            const score = isOwn ? ownScore : (parseFloat(item.score) || 0);
            if (isOwn) ownApplied = true;

            if (item.pembimbing) {
                sumPembimbing += score;
                countPembimbing++;
            } else {
                sumPenguji += score;
                countPenguji++;
            }
        });

        if (!ownApplied) {
            sumPenguji += ownScore;
            countPenguji++;
        }

        const nrp = countPenguji > 0 ? sumPenguji / countPenguji : 0;
        const nrb = countPembimbing > 0 ? sumPembimbing / countPembimbing : 0;

        let ns;
        if (countPenguji > 0 && countPembimbing > 0) {
            ns = (nrb + (2 * nrp)) / 3;
        } else if (countPenguji > 0) {
            ns = nrp;
        } else {
            ns = nrb;
        }

        return Math.round(ns * 100) / 100;
    }

    function applyBadgeState(badgeEl, filledCount, finalScore) {
        if (!badgeEl) return;
        if (filledCount === 0) {
            badgeEl.textContent = 'Belum dinilai';
            badgeEl.className = 'inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-500';
        } else if (finalScore >= 80) {
            badgeEl.textContent = 'Sangat Baik (A)';
            badgeEl.className = 'inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700';
        } else if (finalScore >= 70) {
            badgeEl.textContent = 'Baik (B)';
            badgeEl.className = 'inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700';
        } else if (finalScore >= minScore) {
            badgeEl.textContent = 'Cukup (C)';
            badgeEl.className = 'inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800';
        } else {
            badgeEl.textContent = 'Kurang / Tidak Lulus';
            badgeEl.className = 'inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700';
        }
    }

    function updateKeputusanNotice(selectEl) {
        if (!selectEl) return;
        const taId = selectEl.dataset.memberTa || '';
        const noticeEl = document.querySelector('[data-keputusan-notice="' + taId + '"]');
        if (!noticeEl) return;

        const val = selectEl.value;
        noticeEl.classList.remove('hidden');

        if (val === 'Lulus') {
            noticeEl.textContent = 'Status: Mahasiswa dinyatakan Lulus murni.';
            noticeEl.className = 'text-xs mt-1.5 font-medium text-emerald-700';
        } else if (val === 'Lulus dengan Revisi') {
            noticeEl.textContent = 'Status: Mahasiswa dinyatakan Lulus dengan kewajiban menyelesaikan revisi.';
            noticeEl.className = 'text-xs mt-1.5 font-medium text-amber-800';
        } else if (val === 'Tidak Lulus') {
            noticeEl.textContent = 'Status: Mahasiswa dinyatakan Tidak Lulus.';
            noticeEl.className = 'text-xs mt-1.5 font-medium text-red-700';
        } else {
            noticeEl.classList.add('hidden');
        }
    }

    function calculateTotal() {
        const totalInputs = scoreInputs.length;
        if (totalInputs === 0) return;

        const byMember = new Map();
        scoreInputs.forEach(input => {
            const taId = input.dataset.memberTa || 'default';
            if (!byMember.has(taId)) {
                byMember.set(taId, []);
            }
            byMember.get(taId).push(input);
        });

        byMember.forEach((inputs, taId) => {
            let total = 0;
            let filledCount = 0;
            const memberInputCount = inputs.length;

            inputs.forEach(input => {
                const val = parseFloat(input.value);
                const maxVal = parseFloat(input.getAttribute('max')) || 100;
                const rawWeight = parseFloat(input.dataset.bobot);
                const weight = (!isNaN(rawWeight) && rawWeight > 0) ? rawWeight : (100 / memberInputCount);

                if (!isNaN(val) && val >= 0) {
                    const sanitizedVal = Math.min(Math.max(val, 0), maxVal);
                    total += ((sanitizedVal / maxVal) * weight);
                    filledCount++;
                }
            });

            const finalScore = Math.round(total * 100) / 100;
            const totalEl = document.querySelector(`[data-member-total="${taId}"]`) || (byMember.size === 1 ? displayTotalScore : null);
            const badgeEl = document.querySelector(`[data-member-badge="${taId}"]`) || (byMember.size === 1 ? badgePredikat : null);

            if (totalEl) {
                totalEl.textContent = finalScore > 0 ? (Number.isInteger(finalScore) ? finalScore : finalScore.toFixed(2)) : '0';
            }
            applyBadgeState(badgeEl, filledCount, finalScore);

            const memberSelect = document.querySelector('[data-keputusan-select="true"][data-member-ta="' + taId + '"]');
            if (memberSelect && filledCount === memberInputCount) {
                let panel = [];
                try {
                    panel = JSON.parse(memberSelect.dataset.panel || '[]');
                } catch (e) {
                    panel = [];
                }
                const nilaiSidang = computeNilaiSidang(panel, activeAssessorDosenId, finalScore);

                const optLulus = memberSelect.querySelector('option[value="Lulus"]');
                const optRevisi = memberSelect.querySelector('option[value="Lulus dengan Revisi"]');
                const optTidakLulus = memberSelect.querySelector('option[value="Tidak Lulus"]');

                if (nilaiSidang < minScore) {
                    if (optLulus) optLulus.disabled = true;
                    if (optRevisi) optRevisi.disabled = true;
                    if (optTidakLulus) optTidakLulus.disabled = false;
                    memberSelect.value = 'Tidak Lulus';
                    updateKeputusanNotice(memberSelect);
                } else {
                    if (optLulus) optLulus.disabled = false;
                    if (optRevisi) optRevisi.disabled = false;
                    if (optTidakLulus) optTidakLulus.disabled = true;
                    if (!memberSelect.dataset.userChanged || memberSelect.value === 'Tidak Lulus' || memberSelect.value === '') {
                        memberSelect.value = 'Lulus dengan Revisi';
                    }
                    updateKeputusanNotice(memberSelect);
                }
            }
        });
    }

    keputusanSelects.forEach(selectEl => {
        selectEl.addEventListener('change', function () {
            this.dataset.userChanged = 'true';
            updateKeputusanNotice(this);
        });
        if (selectEl.value !== '') {
            updateKeputusanNotice(selectEl);
        }
    });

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

    const btnRefreshPanel = document.getElementById('btnRefreshPanelStatus');
    const iconRefreshPanel = document.getElementById('iconRefreshPanel');
    const labelRefreshPanel = document.getElementById('labelRefreshPanel');
    const panelRefreshMeta = document.getElementById('panelRefreshMeta');
    const panelStateChangeBanner = document.getElementById('panelStateChangeBanner');
    const draftGateDescription = document.getElementById('draftGateDescription');
    const draftGateAction = document.getElementById('draftGateAction');

    function formatScoreNumber(val) {
        const num = parseFloat(val);
        if (isNaN(num)) return '0';
        if (Math.abs(num - Math.round(num)) < 0.0001) {
            return String(Math.round(num));
        }
        return num.toFixed(2).replace(/\.?0+$/, '');
    }

    function renderDraftGate(canOpenDraft, closedState) {
        if (draftGateDescription) {
            draftGateDescription.textContent = (canOpenDraft || closedState)
                ? 'Keempat penilai telah mengisi seluruh komponen penilaian. Lanjutkan ke Halaman Draf Hasil Sidang untuk melihat akumulasi nilai dan proses penetapan hasil.'
                : 'Halaman Draf Hasil Sidang akan aktif setelah keempat penilai (Ketua Penguji, Penguji 2, Penguji 3, dan Dosen Pembimbing) menyimpan seluruh komponen penilaiannya.';
        }

        if (!draftGateAction) return;
        while (draftGateAction.firstChild) {
            draftGateAction.removeChild(draftGateAction.firstChild);
        }

        if (canOpenDraft || closedState) {
            const linkEl = document.createElement('a');
            linkEl.href = draftPageUrl;
            linkEl.className = 'inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-primary-light';

            const svgNs = 'http://www.w3.org/2000/svg';
            const svgEl = document.createElementNS(svgNs, 'svg');
            svgEl.setAttribute('class', 'h-4 w-4');
            svgEl.setAttribute('viewBox', '0 0 24 24');
            svgEl.setAttribute('fill', 'none');
            svgEl.setAttribute('stroke', 'currentColor');
            svgEl.setAttribute('stroke-width', '2');
            svgEl.setAttribute('stroke-linecap', 'round');
            svgEl.setAttribute('stroke-linejoin', 'round');
            svgEl.setAttribute('aria-hidden', 'true');

            const path1 = document.createElementNS(svgNs, 'path');
            path1.setAttribute('d', 'M22 2 11 13');
            const path2 = document.createElementNS(svgNs, 'path');
            path2.setAttribute('d', 'm22 2-7 20-4-9-9-4 20-7z');
            svgEl.appendChild(path1);
            svgEl.appendChild(path2);

            const textSpan = document.createElement('span');
            if (isChairRole) {
                textSpan.textContent = closedState ? 'Lihat Rekap Draf & Hasil Akhir' : 'Lanjut ke Halaman Draf Hasil Sidang';
            } else {
                textSpan.textContent = 'Lihat Draf Akumulasi Nilai';
            }

            linkEl.appendChild(svgEl);
            linkEl.appendChild(textSpan);
            draftGateAction.appendChild(linkEl);
        } else {
            const btnEl = document.createElement('button');
            btnEl.type = 'button';
            btnEl.disabled = true;
            btnEl.className = 'inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-slate-200 px-4 py-3 text-sm font-bold text-slate-500';
            const textSpan = document.createElement('span');
            textSpan.textContent = 'Menunggu 4 Penilai Lengkap';
            btnEl.appendChild(textSpan);
            draftGateAction.appendChild(btnEl);
        }
    }

    function showStateChangeBanner(message) {
        if (!panelStateChangeBanner) return;
        while (panelStateChangeBanner.firstChild) {
            panelStateChangeBanner.removeChild(panelStateChangeBanner.firstChild);
        }

        const msgEl = document.createElement('p');
        msgEl.className = 'font-semibold';
        msgEl.textContent = message;

        const reloadBtn = document.createElement('button');
        reloadBtn.type = 'button';
        reloadBtn.className = 'inline-flex items-center rounded-lg border border-blue-300 bg-white px-3 py-1.5 text-xs font-bold text-blue-800 transition-colors hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-primary-light';
        reloadBtn.textContent = 'Muat Ulang Halaman';
        reloadBtn.addEventListener('click', function () {
            window.location.reload();
        });

        panelStateChangeBanner.appendChild(msgEl);
        panelStateChangeBanner.appendChild(reloadBtn);
        panelStateChangeBanner.classList.remove('hidden');
    }

    if (btnRefreshPanel) {
        btnRefreshPanel.addEventListener('click', async function () {
            btnRefreshPanel.disabled = true;
            if (iconRefreshPanel) iconRefreshPanel.classList.add('animate-spin');
            if (labelRefreshPanel) labelRefreshPanel.textContent = 'Menyegarkan...';

            try {
                const response = await fetch(statusEndpointUrl, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store'
                });
                const data = await response.json();
                if (!response.ok || !data || !data.ok) {
                    throw new Error((data && data.message) ? data.message : 'Gagal menyegarkan data panel.');
                }

                const membersList = Array.isArray(data.members) ? data.members : [];
                membersList.forEach(function (member) {
                    const taId = String(member.tugas_akhir_id || '');
                    if (!taId) return;

                    const assessorsList = document.querySelector('[data-panel-assessors="' + taId + '"]');
                    if (assessorsList) {
                        while (assessorsList.firstChild) {
                            assessorsList.removeChild(assessorsList.firstChild);
                        }
                        const assessors = Array.isArray(member.assessors) ? member.assessors : [];
                        assessors.forEach(function (a) {
                            const li = document.createElement('li');
                            li.className = 'flex items-center justify-between gap-2';

                            const leftDiv = document.createElement('div');
                            leftDiv.className = 'min-w-0';

                            const roleSpan = document.createElement('span');
                            roleSpan.className = 'font-semibold text-slate-700';
                            roleSpan.textContent = String(a.peran || '-');

                            const nameSpan = document.createElement('span');
                            nameSpan.className = 'block truncate text-slate-500';
                            nameSpan.textContent = String(a.nama || '-');

                            leftDiv.appendChild(roleSpan);
                            leftDiv.appendChild(nameSpan);
                            li.appendChild(leftDiv);

                            const statusSpan = document.createElement('span');
                            if (a.all_filled) {
                                statusSpan.className = 'shrink-0 font-bold tabular-nums text-slate-800';
                                statusSpan.textContent = formatScoreNumber(a.total_score);
                            } else {
                                statusSpan.className = 'shrink-0 rounded bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800';
                                statusSpan.textContent = 'Belum';
                            }
                            li.appendChild(statusSpan);
                            assessorsList.appendChild(li);
                        });
                    }

                    const nrpEl = document.querySelector('[data-panel-nrp="' + taId + '"]');
                    if (nrpEl) nrpEl.textContent = formatScoreNumber(member.nrp);

                    const nrbEl = document.querySelector('[data-panel-nrb="' + taId + '"]');
                    if (nrbEl) nrbEl.textContent = formatScoreNumber(member.nrb);

                    const nsEl = document.querySelector('[data-panel-ns="' + taId + '"]');
                    if (nsEl) nsEl.textContent = formatScoreNumber(member.ns) + ' / 100';

                    const mutuEl = document.querySelector('[data-panel-mutu="' + taId + '"]');
                    if (mutuEl) {
                        mutuEl.textContent = String(member.huruf_mutu || '-') + ' (' + formatScoreNumber(member.angka_mutu) + ')';
                    }

                    const memberSelect = document.querySelector('[data-keputusan-select="true"][data-member-ta="' + taId + '"]');
                    if (memberSelect) {
                        const panelPayload = (Array.isArray(member.assessors) ? member.assessors : []).map(function (a) {
                            return {
                                id: String(a.dosen_id || ''),
                                score: Number(a.total_score || 0),
                                pembimbing: Boolean(a.is_pembimbing)
                            };
                        });
                        memberSelect.dataset.panel = JSON.stringify(panelPayload);
                    }
                });

                calculateTotal();
                renderDraftGate(Boolean(data.all_members_assessors_filled), Boolean(data.is_closed));

                if (!currentIsClosed && Boolean(data.is_closed)) {
                    showStateChangeBanner('Sesi sidang baru saja ditutup oleh Ketua Penguji. Muat ulang halaman untuk melihat status final.');
                } else if (!currentIsStarted && Boolean(data.is_started)) {
                    showStateChangeBanner('Sesi sidang telah dimulai oleh Ketua Penguji. Muat ulang halaman untuk memperbarui status sesi.');
                }
                currentIsStarted = Boolean(data.is_started);
                currentIsClosed = Boolean(data.is_closed);

                if (panelRefreshMeta) {
                    panelRefreshMeta.className = 'text-xs text-slate-500';
                    panelRefreshMeta.textContent = 'Terakhir diperbarui: ' + String(data.refreshed_at || '-');
                }
            } catch (err) {
                if (panelRefreshMeta) {
                    panelRefreshMeta.className = 'text-xs text-semantic-danger';
                    panelRefreshMeta.textContent = (err && err.message) ? err.message : 'Gagal menyegarkan data panel.';
                }
            } finally {
                btnRefreshPanel.disabled = false;
                if (iconRefreshPanel) iconRefreshPanel.classList.remove('animate-spin');
                if (labelRefreshPanel) labelRefreshPanel.textContent = 'Segarkan';
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>


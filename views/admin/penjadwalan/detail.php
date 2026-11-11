<?php
$page = 'penjadwalan';
$schedule = $schedule ?? [];
$title = 'Detail Jadwal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$isDone = ($schedule['status'] ?? '') === 'Terlaksana';
$isOnline = ($schedule['tipe'] ?? '') === 'Seminar Proposal';
?>

<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL ?>/admin/penjadwalan" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
            Kembali ke Daftar Jadwal
        </a>
        <span class="inline-flex self-start rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $isDone ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' ?> sm:self-auto"><?= $escape($schedule['status'] ?? null) ?></span>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?= $escape($schedule['id'] ?? null) ?></p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($schedule['tipe'] ?? null) ?></h1>
                <p class="mt-1 text-sm text-slate-500"><?= $escape($schedule['tanggal'] ?? null) ?> · <?= $escape($schedule['mulai'] ?? null) ?>–<?= $escape($schedule['selesai'] ?? null) ?></p>
            </div>
            <span class="inline-flex rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">Tahun Akademik <?= $escape($schedule['tahun_akademik'] ?? null) ?></span>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="student-detail-heading">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 id="student-detail-heading" class="text-base font-bold text-slate-800">Informasi Mahasiswa</h2></div>
            <dl class="space-y-4">
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Lengkap</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($schedule['nama'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">NIM</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['nim'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Program Studi / Kelas</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['prodi'] ?? null) ?> · <?= $escape($schedule['kelas'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Tugas Akhir</dt><dd class="mt-1 text-sm font-medium leading-relaxed text-slate-800"><?= $escape($schedule['judul'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['pembimbing'] ?? null) ?></dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="schedule-detail-heading">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 id="schedule-detail-heading" class="text-base font-bold text-slate-800">Informasi Penjadwalan</h2></div>
            <dl class="space-y-4">
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($schedule['tanggal'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($schedule['mulai'] ?? null) ?>–<?= $escape($schedule['selesai'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?= $isOnline ? 'Link Seminar' : 'Ruangan Sidang' ?></dt><dd class="mt-1 break-words text-sm font-medium text-slate-800">
                    <?php if ($isOnline): ?>
                        <a href="<?= htmlspecialchars((string) ($schedule['lokasi'] ?? '#'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="text-primary underline underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30"><?= $escape($schedule['lokasi'] ?? null) ?></a>
                    <?php else: ?>
                        <?= $escape($schedule['lokasi'] ?? null) ?>
                    <?php endif; ?>
                </dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2" aria-labelledby="examiners-heading">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 id="examiners-heading" class="text-base font-bold text-slate-800">Dosen Penguji</h2><p class="mt-1 text-sm text-slate-500">Urutan pertama merupakan ketua penguji.</p></div>
            <ol class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <?php foreach (($schedule['penguji'] ?? []) as $index => $penguji): ?>
                    <li class="rounded-xl border border-slate-200 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Penguji <?= $index + 1 ?><?= $index === 0 ? ' · Ketua' : '' ?></p>
                        <p class="mt-2 text-sm font-semibold text-slate-800"><?= $escape($penguji) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2" aria-labelledby="members-heading">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 id="members-heading" class="text-base font-bold text-slate-800">Mahasiswa yang Maju pada Sesi Ini</h2><p class="mt-1 text-sm text-slate-500">Anggota kelompok yang dijadwalkan pada sesi yang sama.</p></div>
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <?php foreach (($schedule['anggota'] ?? []) as $member): ?>
                    <li class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-800"><?= $escape($member) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

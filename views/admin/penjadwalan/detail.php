<?php
$page = 'penjadwalan';
$schedule = $schedule ?? [];
$baseRoute = $baseRoute ?? '/admin/penjadwalan';
$success = $success ?? null;
$error = $error ?? null;
$title = 'Detail Jadwal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$statusText = (string) ($schedule['status'] ?? '-');
$isDone = $statusText === 'Terlaksana';
$isInactive = $statusText === 'Nonaktif';
$statusBadgeClass = $isDone
    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
    : ($isInactive
        ? 'border-slate-200 bg-slate-100 text-slate-600'
        : 'border-amber-200 bg-amber-50 text-amber-800');

$isDaring = ($schedule['jenis_pelaksanaan'] ?? '') === 'daring';
$lokasiLink = trim((string) ($schedule['lokasi_link'] ?? ''));
$lokasiNama = (string) ($schedule['lokasi_nama'] ?? ($schedule['lokasi'] ?? '-'));
$scheduleId = (string) ($schedule['id'] ?? '');
?>

<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 shadow-sm transition-colors hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Kembali ke penjadwalan">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
            </a>
            <div>
                <p class="text-xs text-slate-500">Kembali ke Penjadwalan</p>
                <h1 class="mt-0.5 text-lg font-bold tracking-tight text-slate-800 sm:text-xl">Detail Penjadwalan Mahasiswa</h1>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($scheduleId) ?>/edit" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                Edit
            </a>
            <form method="POST" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode($scheduleId) ?>/delete" class="inline">
                <?= Auth::csrfField() ?>
                <button id="delete-schedule" type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-300 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"></path></svg>
                    Hapus
                </button>
            </form>
        </div>
    </header>

    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="schedule-info-title">
        <div class="mb-6 border-b border-slate-100 pb-4">
            <h2 id="schedule-info-title" class="text-base font-bold text-slate-800">Informasi Jadwal</h2>
            <p class="mt-1 text-sm text-slate-500">ID jadwal: <?= $escape($schedule['short_id'] ?? $scheduleId) ?> (<?= $escape($scheduleId) ?>)</p>
        </div>
        <dl class="grid grid-cols-1 gap-x-10 gap-y-5 sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Hari / Tanggal</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['tanggal_formatted'] ?? ($schedule['tanggal'] ?? null)) ?></dd></div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Lokasi<?= $isDaring ? ' (Daring)' : ' (Luring)' ?></dt>
                <dd class="mt-1 break-words text-sm font-medium text-slate-800">
                    <?= $escape($lokasiNama) ?>
                    <?php if ($isDaring && $lokasiLink !== ''): ?>
                        <div class="mt-1">
                            <a href="<?= htmlspecialchars($lokasiLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="text-primary underline underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30"><?= $escape($lokasiLink) ?></a>
                        </div>
                    <?php endif; ?>
                </dd>
            </div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['mulai'] ?? null) ?>–<?= $escape($schedule['selesai'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tipe Penjadwalan</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['tipe'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Akademik</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['tahun_akademik'] ?? '-') ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status</dt><dd class="mt-1"><span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $statusBadgeClass ?>"><?= $escape($statusText) ?></span></dd></div>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="student-info-title">
        <div class="mb-6 border-b border-slate-100 pb-4"><h2 id="student-info-title" class="text-base font-bold text-slate-800">Informasi Mahasiswa</h2></div>
        <dl class="grid grid-cols-1 gap-x-10 gap-y-5 sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Email</dt><dd class="mt-1 break-words text-sm font-medium text-slate-800"><?= $escape($schedule['email'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Lengkap</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['nama'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">NIM</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['nim'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kelas</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['kelas'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Angkatan</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['angkatan'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Program Studi</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['prodi'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Tugas Akhir</dt><dd class="mt-1 text-sm font-medium leading-relaxed text-slate-800"><?= $escape($schedule['judul'] ?? null) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['pembimbing'] ?? null) ?></dd></div>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="examiners-heading">
        <div class="mb-5 border-b border-slate-100 pb-4"><h2 id="examiners-heading" class="text-base font-bold text-slate-800">Dosen Penguji</h2><p class="mt-1 text-sm text-slate-500">Daftar dosen penguji yang ditugaskan.</p></div>
        <?php if (empty($schedule['penguji'])): ?>
            <p class="text-sm text-slate-500">Belum ada dosen penguji yang ditetapkan.</p>
        <?php else: ?>
            <ol class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <?php foreach ($schedule['penguji'] as $index => $penguji): ?>
                    <?php
                    $namaPenguji = is_array($penguji) ? ($penguji['nama'] ?? '-') : $penguji;
                    $peranPenguji = is_array($penguji) ? ($penguji['peran'] ?? ('Penguji ' . ($index + 1))) : ('Penguji ' . ($index + 1));
                    ?>
                    <li class="rounded-xl border border-slate-200 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?= $escape($peranPenguji) ?></p>
                        <p class="mt-2 text-sm font-semibold text-slate-800"><?= $escape($namaPenguji) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="members-heading">
        <div class="mb-5 border-b border-slate-100 pb-4"><h2 id="members-heading" class="text-base font-bold text-slate-800">Mahasiswa yang Maju pada Sesi Ini</h2><p class="mt-1 text-sm text-slate-500">Anggota kelompok atau mahasiswa yang terdaftar pada tugas akhir ini.</p></div>
        <?php if (empty($schedule['anggota'])): ?>
            <p class="text-sm text-slate-500">Belum ada data mahasiswa.</p>
        <?php else: ?>
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <?php foreach ($schedule['anggota'] as $member): ?>
                    <li class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-800"><?= $escape($member) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'penjadwalan';
$title = 'Jadwal Menguji - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$schedules = is_array($schedules ?? null) ? $schedules : [];
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Penguji</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-800">Jadwal Menguji</h1>
            <p class="mt-1 text-sm text-slate-500">Jadwal seminar proposal dan sidang yang ditugaskan kepada Anda.</p>
        </div>
        <span class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600">Total <?= count($schedules) ?> jadwal</span>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="schedule-list-heading">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="schedule-list-heading" class="text-base font-bold text-slate-800">Daftar Jadwal Penguji</h2>
            <p class="mt-1 text-sm text-slate-500">Buka sesi penilaian dari jadwal ketika waktu seminar telah dimulai.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5">Waktu</th>
                        <th scope="col" class="px-5 py-3.5">Mahasiswa</th>
                        <th scope="col" class="px-5 py-3.5">Topik & Lokasi</th>
                        <th scope="col" class="px-5 py-3.5">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($schedules as $schedule): ?>
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                <p class="font-semibold"><?= $escape($schedule['date'] ?? '-') ?></p>
                                <p class="mt-1 text-xs text-slate-500"><?= $escape($schedule['start'] ?? '-') ?>–<?= $escape($schedule['end'] ?? '-') ?> WIB</p>
                            </td>
                            <td class="px-5 py-4">
                                <?php foreach (($schedule['members'] ?? []) as $member): ?>
                                    <p class="font-medium text-slate-800"><?= $escape($member) ?></p>
                                <?php endforeach; ?>
                                <p class="mt-1 text-xs text-slate-500">Satu penilaian terpisah untuk setiap mahasiswa.</p>
                            </td>
                            <td class="min-w-64 px-5 py-4">
                                <p class="font-medium leading-relaxed text-slate-800"><?= $escape($schedule['title'] ?? '-') ?></p>
                                <p class="mt-1 text-xs text-slate-500"><?= $escape($schedule['room'] ?? '-') ?></p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="inline-flex rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800"><?= $escape($schedule['status'] ?? 'Terjadwal') ?></span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <a href="<?= BASE_URL ?>/penilaian-sempro" class="inline-flex items-center justify-center rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">Buka Penilaian</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$schedules): ?>
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500">Belum ada jadwal menguji.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500 sm:px-6">Data jadwal pada halaman ini masih berupa preview statis.</div>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

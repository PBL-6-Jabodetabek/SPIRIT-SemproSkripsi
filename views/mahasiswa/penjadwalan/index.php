<?php
$page = 'penjadwalan';
$title = 'Jadwal Seminar & Sidang - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$student = is_array($student ?? null) ? $student : [];
$schedules = is_array($schedules ?? null) ? $schedules : [];
$timezone = new DateTimeZone('Asia/Jakarta');
$today = new DateTimeImmutable('now', $timezone);
$dayNames = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$monthNames = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$upcomingSchedules = [];
$pastSchedules = [];

foreach ($schedules as &$schedule):
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($schedule['tanggal'] ?? ''), $timezone);
    $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i', (string) ($schedule['tanggal'] ?? '') . ' ' . (string) ($schedule['waktu_selesai'] ?? '00:00'), $timezone);
    $schedule['_date_label'] = $date
        ? $dayNames[(int) $date->format('N')] . ', ' . (int) $date->format('j') . ' ' . $monthNames[(int) $date->format('n')] . ' ' . $date->format('Y')
        : '-';
    $schedule['_time_label'] = str_replace(':', '.', (string) ($schedule['waktu_mulai'] ?? '-')) . '–' . str_replace(':', '.', (string) ($schedule['waktu_selesai'] ?? '-')) . ' WIB';
    $activeValue = strtolower((string) ($schedule['jadwal_aktif'] ?? ''));
    $schedule['_cancelled'] = !(
        in_array($schedule['jadwal_aktif'] ?? null, [true, 1, '1'], true)
        || in_array($activeValue, ['t', 'true'], true)
    );
    $schedule['_is_upcoming'] = !$schedule['_cancelled'] && $dateTime instanceof DateTimeImmutable && $dateTime >= $today;
    $schedule['_status_label'] = $schedule['_cancelled'] ? 'Dibatalkan' : ($schedule['_is_upcoming'] ? 'Akan datang' : 'Selesai');
    $schedule['_status_class'] = $schedule['_cancelled']
        ? 'border-red-200 bg-red-50 text-red-800'
        : ($schedule['_is_upcoming'] ? 'border-primary/20 bg-primary/5 text-primary' : 'border-slate-200 bg-slate-100 text-slate-700');

    if ($schedule['_is_upcoming']) {
        $upcomingSchedules[] = $schedule;
    } else {
        $pastSchedules[] = $schedule;
    }
endforeach;
unset($schedule);

usort($upcomingSchedules, static fn ($a, $b) => [$a['tanggal'], $a['waktu_mulai']] <=> [$b['tanggal'], $b['waktu_mulai']]);
usort($pastSchedules, static fn ($a, $b) => [$b['tanggal'], $b['waktu_mulai']] <=> [$a['tanggal'], $a['waktu_mulai']]);
$nearestSchedule = $upcomingSchedules ? array_shift($upcomingSchedules) : null;

$renderScheduleCard = static function (array $schedule) use ($escape): string {
    ob_start();
    ?>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700"><?= $escape($schedule['tipe_label'] ?? 'Jadwal Seminar/Sidang') ?></span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $escape($schedule['_status_class']) ?>">
                        <?php if ($schedule['_cancelled']): ?>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM7.7 7.7a1 1 0 0 1 1.4 0L10 8.6l.9-.9a1 1 0 1 1 1.4 1.4l-.9.9.9.9a1 1 0 0 1-1.4 1.4l-.9-.9-.9.9a1 1 0 0 1-1.4-1.4l.9-.9-.9-.9a1 1 0 0 1 0-1.4Z" clip-rule="evenodd"></path></svg>
                        <?php elseif ($schedule['_is_upcoming']): ?>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3a1 1 0 0 0-1.4-1.4L9 10.6 7.7 9.3a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd"></path></svg>
                        <?php else: ?>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3a1 1 0 0 0-1.4-1.4L9 10.6 7.7 9.3a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd"></path></svg>
                        <?php endif; ?>
                        <?= $escape($schedule['_status_label']) ?>
                    </span>
                    <?php if (!empty($schedule['is_group_schedule'])): ?>
                        <span class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600">Jadwal kelompok</span>
                    <?php endif; ?>
                </div>
                <h3 class="mt-3 text-base font-bold leading-relaxed text-slate-900 sm:text-lg"><?= $escape($schedule['judul'] ?? 'Topik tugas akhir') ?></h3>
            </div>
            <div class="shrink-0 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:min-w-48">
                <p class="text-sm font-semibold text-slate-800"><?= $escape($schedule['_date_label']) ?></p>
                <p class="mt-1 text-sm tabular-nums text-slate-600"><?= $escape($schedule['_time_label']) ?></p>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-5 border-t border-slate-100 pt-5 md:grid-cols-2">
            <section aria-label="Dosen penguji">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Dosen Penguji</h4>
                <?php if (!empty($schedule['penguji'])): ?>
                    <ol class="mt-2 space-y-2">
                        <?php foreach ($schedule['penguji'] as $index => $examiner): ?>
                            <li class="flex items-start gap-3 text-sm text-slate-700">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600"><?= $index + 1 ?></span>
                                <span><span class="font-semibold"><?= $escape($examiner['nama'] ?? '-') ?></span><span class="mt-0.5 block text-xs text-slate-500"><?= $escape($examiner['peran'] ?? 'Penguji') ?></span></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p class="mt-2 text-sm text-slate-500"><span class="font-semibold text-slate-700">Tim Penguji:</span> -</p>
                <?php endif; ?>
            </section>

            <section aria-label="Lokasi pelaksanaan">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Lokasi / Link</h4>
                <?php
                $locationType = strtolower((string) ($schedule['jenis_pelaksanaan'] ?? ''));
                $locationLink = trim((string) ($schedule['lokasi_link'] ?? ''));
                $locationScheme = strtolower((string) parse_url($locationLink, PHP_URL_SCHEME));
                $safeLocationLink = filter_var($locationLink, FILTER_VALIDATE_URL)
                    && in_array($locationScheme, ['http', 'https'], true);
                ?>
                <?php if ($locationType === 'daring' && $safeLocationLink): ?>
                    <a href="<?= $escape($locationLink) ?>" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center gap-2 break-all text-sm font-semibold text-primary underline decoration-primary/40 underline-offset-4 transition-colors hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                        <?= $escape($locationLink) ?>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7"></path><path d="M10 14 21 3"></path><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"></path></svg>
                        <span class="sr-only">(buka di tab baru)</span>
                    </a>
                <?php elseif ($locationType === 'daring'): ?>
                    <p class="mt-2 text-sm text-slate-600"><span class="font-semibold text-slate-700">Link:</span> -</p>
                <?php elseif (!empty($schedule['lokasi_label'])): ?>
                    <p class="mt-2 text-sm font-semibold text-slate-800"><?= $escape($schedule['lokasi_label']) ?></p>
                <?php else: ?>
                    <p class="mt-2 text-sm text-slate-500"><span class="font-semibold text-slate-700">Lokasi:</span> -</p>
                <?php endif; ?>
            </section>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
};
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Akademik</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Jadwal Seminar &amp; Sidang</h1>
            <p class="mt-1 text-sm text-slate-500">Informasi waktu, dosen penguji, dan lokasi untuk jadwal tugas akhir Anda.</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:text-right">
            <p class="font-semibold text-slate-800"><?= $escape($student['nama_lengkap'] ?? 'Mahasiswa') ?></p>
            <p class="mt-1 text-sm text-slate-500">NIM <?= $escape($student['nim'] ?? '-') ?><?= !empty($student['prodi']) ? ' · ' . $escape($student['prodi']) : '' ?></p>
        </div>
    </header>

    <?php if (!$schedules): ?>
        <section class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm sm:px-8" aria-labelledby="empty-schedule-heading">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>
            </div>
            <h2 id="empty-schedule-heading" class="mt-4 text-base font-bold text-slate-800">Belum ada jadwal seminar atau sidang</h2>
            <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-slate-500">Jadwal akan tampil di sini setelah admin menetapkan waktu dan lokasi untuk tugas akhir Anda.</p>
        </section>
    <?php else: ?>
        <?php if ($nearestSchedule !== null): ?>
            <section class="space-y-3" aria-labelledby="nearest-schedule-heading">
                <div>
                    <h2 id="nearest-schedule-heading" class="text-base font-bold text-slate-800">Jadwal Terdekat</h2>
                    <p class="mt-1 text-sm text-slate-500">Pastikan Anda mencatat waktu dan lokasi pelaksanaan.</p>
                </div>
                <?= $renderScheduleCard($nearestSchedule) ?>
            </section>
        <?php endif; ?>

        <?php if ($upcomingSchedules): ?>
            <section class="space-y-3" aria-labelledby="other-schedules-heading">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="other-schedules-heading" class="text-base font-bold text-slate-800">Jadwal Mendatang</h2>
                    <span class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600"><?= count($upcomingSchedules) ?> jadwal</span>
                </div>
                <div class="space-y-4">
                    <?php foreach ($upcomingSchedules as $schedule): ?>
                        <?= $renderScheduleCard($schedule) ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($pastSchedules): ?>
            <section class="space-y-3" aria-labelledby="past-schedules-heading">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 id="past-schedules-heading" class="text-base font-bold text-slate-800">Riwayat Jadwal</h2>
                        <p class="mt-1 text-sm text-slate-500">Jadwal terdahulu dan jadwal yang dibatalkan.</p>
                    </div>
                    <span class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600"><?= count($pastSchedules) ?> jadwal</span>
                </div>
                <div class="space-y-4">
                    <?php foreach ($pastSchedules as $schedule): ?>
                        <?= $renderScheduleCard($schedule) ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

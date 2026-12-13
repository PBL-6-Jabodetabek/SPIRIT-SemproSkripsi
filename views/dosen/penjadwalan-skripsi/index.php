<?php
$page = 'penjadwalan-skripsi';
$title = 'Jadwal Menguji Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$schedules = is_array($schedules ?? null) ? $schedules : [];
$timezone = new DateTimeZone('Asia/Jakarta');
$now = new DateTimeImmutable('now', $timezone);
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Penguji</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-800">Jadwal Menguji Sidang Skripsi</h1>
            <p class="mt-1 text-sm text-slate-500">Jadwal, peserta, topik, dan lokasi Sidang Skripsi yang ditugaskan kepada Anda.</p>
        </div>
        <span class="inline-flex w-fit items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600"><?= count($schedules) ?> jadwal</span>
    </header>

    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!$schedules): ?>
        <section class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm sm:px-8">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>
            </div>
            <h2 class="mt-4 text-base font-bold text-slate-800">Belum ada jadwal menguji Sidang Skripsi</h2>
            <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-slate-500">Jadwal akan tampil setelah admin menetapkan Anda sebagai dosen penguji sidang skripsi.</p>
        </section>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($schedules as $schedule): ?>
                <?php
                $dateTime = DateTimeImmutable::createFromFormat(
                    '!Y-m-d H:i',
                    (string) ($schedule['tanggal'] ?? '') . ' ' . (string) ($schedule['waktu_mulai'] ?? '00:00'),
                    $timezone
                );
                $isPast = isset($schedule['time_reached'])
                    ? (bool) $schedule['time_reached']
                    : ($dateTime instanceof DateTimeImmutable && $dateTime <= $now);
                $isActive = in_array($schedule['jadwal_aktif'] ?? null, [true, 1, '1', 't', 'true', 'TRUE'], true);
                $sessionStatus = (string) ($schedule['session_status'] ?? 'belum_dimulai');
                $isChair = !empty($schedule['is_chair']);
                $canStart = !empty($schedule['can_start']);

                if ($sessionStatus === 'ditutup') {
                    $statusLabel = 'Sesi Ditutup';
                    $statusClass = 'border-slate-300 bg-slate-100 text-slate-700';
                } elseif ($sessionStatus === 'berlangsung') {
                    $statusLabel = 'Sesi Sedang Berjalan';
                    $statusClass = 'border-emerald-200 bg-emerald-50 text-emerald-800';
                } elseif (!$isActive) {
                    $statusLabel = 'Dibatalkan';
                    $statusClass = 'border-red-200 bg-red-50 text-red-800';
                } elseif ($isPast) {
                    $statusLabel = 'Siap Dimulai';
                    $statusClass = 'border-emerald-200 bg-emerald-50 text-emerald-800';
                } else {
                    $statusLabel = 'Terjadwal';
                    $statusClass = 'border-amber-200 bg-amber-50 text-amber-800';
                }

                $nilaiUrl = BASE_URL . '/dosen/skripsi/penjadwalan/' . rawurlencode((string) ($schedule['jadwal_id'] ?? '')) . '/nilai';
                $startUrl = $nilaiUrl . '/mulai';
                $link = trim((string) ($schedule['link'] ?? ''));
                $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
                $validLink = filter_var($link, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true);
                ?>
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700">Sidang Skripsi</span>
                                <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $statusClass ?>"><?= $escape($statusLabel) ?></span>
                                <?php if (!empty($schedule['kelompok_id'])): ?>
                                    <span class="inline-flex rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600">Jadwal kelompok</span>
                                <?php endif; ?>
                            </div>
                            <h2 class="mt-3 text-base font-bold leading-relaxed text-slate-900 sm:text-lg"><?= $escape($schedule['judul'] ?? '-') ?></h2>
                        </div>
                        <div class="shrink-0 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:min-w-52">
                            <p class="text-sm font-semibold text-slate-800"><?= $escape($schedule['tanggal'] ?? '-') ?></p>
                            <p class="mt-1 text-sm tabular-nums text-slate-600"><?= $escape($schedule['waktu_mulai'] ?? '-') ?>–<?= $escape($schedule['waktu_selesai'] ?? '-') ?> WIB</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 px-5 py-5 sm:px-6 lg:grid-cols-2">
                        <section aria-label="Mahasiswa yang dijadwalkan">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Mahasiswa yang maju</h3>
                            <div class="mt-3 space-y-3">
                                <?php foreach (($schedule['mahasiswa'] ?? []) as $member): ?>
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                        <p class="font-semibold text-slate-800"><?= $escape($member['nama'] ?? '-') ?></p>
                                        <dl class="mt-2 grid grid-cols-1 gap-x-4 gap-y-1 text-xs text-slate-600 sm:grid-cols-2">
                                            <div><dt class="inline font-semibold">NIM: </dt><dd class="inline"><?= $escape($member['nim'] ?? '-') ?></dd></div>
                                            <div><dt class="inline font-semibold">Program studi: </dt><dd class="inline"><?= $escape($member['prodi'] ?? '-') ?></dd></div>
                                            <div><dt class="inline font-semibold">Email: </dt><dd class="inline break-all"><?= $escape($member['email'] ?? '-') ?></dd></div>
                                        </dl>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (empty($schedule['mahasiswa'])): ?>
                                    <p class="text-sm text-slate-500">Data mahasiswa belum tersedia.</p>
                                <?php endif; ?>
                            </div>
                            <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dosen pembimbing</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['pembimbing'] ?? '-') ?></dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Peran penguji</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800"><?= $escape($schedule['peran_label'] ?? $schedule['peran_penguji'] ?? 'Penguji') ?></dd>
                                </div>
                            </dl>
                        </section>

                        <section class="space-y-4" aria-label="Informasi lokasi jadwal">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Ruangan (Luring) / Lokasi</h3>
                                <?php if (strtolower((string) ($schedule['jenis_pelaksanaan'] ?? '')) === 'daring'): ?>
                                    <?php if ($validLink): ?>
                                        <a href="<?= $escape($link) ?>" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center gap-2 break-all text-sm font-semibold text-primary underline decoration-primary/40 underline-offset-4 transition-colors hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                                            <?= $escape($link) ?>
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7"></path><path d="M10 14 21 3"></path><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"></path></svg>
                                            <span class="sr-only">(buka di tab baru)</span>
                                        </a>
                                    <?php else: ?>
                                        <p class="mt-2 text-sm text-slate-500">Link: -</p>
                                    <?php endif; ?>
                                <?php elseif (!empty($schedule['lokasi_label'])): ?>
                                    <p class="mt-2 text-sm font-semibold text-slate-800"><?= $escape($schedule['lokasi_label']) ?></p>
                                <?php else: ?>
                                    <p class="mt-2 text-sm text-slate-500">Lokasi: -</p>
                                <?php endif; ?>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jenis jadwal</p>
                                <p class="mt-1 text-sm font-semibold text-slate-800">Sidang Skripsi</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if ($canStart): ?>
                                    <form method="POST" action="<?= $escape($startUrl) ?>">
                                        <?= Auth::csrfField() ?>
                                        <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:ring-offset-2">Mulai Sesi Penilaian</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($sessionStatus === 'belum_dimulai' || $sessionStatus === 'dibatalkan'): ?>
                                    <button type="button" disabled class="inline-flex min-h-10 cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-400" title="Sesi penilaian belum dimulai">
                                        Buka Penilaian
                                    </button>
                                <?php elseif ($sessionStatus === 'ditutup'): ?>
                                    <a href="<?= $escape($nilaiUrl) ?>" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:border-slate-400 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/50 focus:ring-offset-2">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        Lihat Hasil Penilaian
                                    </a>
                                <?php else: ?>
                                    <a href="<?= $escape($nilaiUrl) ?>" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 focus:ring-offset-2">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5z"></path></svg>
                                        Lanjutkan Penilaian
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if ($isChair && $sessionStatus === 'belum_dimulai' && !$isPast && $isActive): ?>
                                <p class="text-xs text-slate-500">Sesi sidang baru dapat dimulai pada <?= $escape($schedule['tanggal'] ?? '-') ?> pukul <?= $escape($schedule['waktu_mulai'] ?? '-') ?> WIB.</p>
                            <?php endif; ?>
                        </section>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

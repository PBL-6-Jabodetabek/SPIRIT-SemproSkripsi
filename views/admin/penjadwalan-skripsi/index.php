<?php
$page  = 'penjadwalan-skripsi';
$title = 'Penjadwalan Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$baseRoute           = $baseRoute ?? '/admin/skripsi/penjadwalan';
$activeTahunAkademik = $activeTahunAkademik ?? null;
$scheduleRows        = $scheduleRows ?? [];
$studentOptions      = $studentOptions ?? [];
$lokasiOptions       = $lokasiOptions ?? [];
$examinerOptions     = is_array($examinerOptions ?? null) ? $examinerOptions : [];
$editingSchedule     = $editingSchedule ?? null;
$preselectTaId       = $preselectTaId ?? '';
$search              = $search ?? '';
$old                 = $old ?? [];
$errors              = $errors ?? [];
$selectedExaminerIds = is_array($old['penguji_ids'] ?? null)
    ? array_values(array_map('strval', $old['penguji_ids']))
    : array_values(array_map(static fn ($examiner) => (string) ($examiner['id'] ?? ''), $editingSchedule['penguji'] ?? []));
$success             = $success ?? null;
$error               = $error ?? null;

$isEditing   = is_array($editingSchedule) && !empty($editingSchedule['id']);
$storeAction = BASE_URL . $baseRoute . '/store';
$formAction  = $isEditing
    ? BASE_URL . $baseRoute . '/' . rawurlencode((string) $editingSchedule['id']) . '/update'
    : $storeAction;

$inputClass    = 'block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$readonlyClass = 'block w-full cursor-not-allowed rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600 shadow-sm';

$selectedTaId = (string) ($old['tugas_akhir_id'] ?? ($editingSchedule['tugas_akhir_id'] ?? $preselectTaId));
$selectedStudent = ['nim' => '', 'prodi' => '', 'judul' => '', 'pembimbing' => ''];
$selectedTaInOptions = false;
foreach ($studentOptions as $option) {
    if ((string) ($option['tugas_akhir_id'] ?? '') === $selectedTaId && $selectedTaId !== '') {
        $selectedStudent = [
            'nim'        => (string) ($option['nim'] ?? ''),
            'prodi'      => (string) ($option['prodi'] ?? ''),
            'judul'      => (string) ($option['judul'] ?? ''),
            'pembimbing' => (string) ($option['pembimbing'] ?? ''),
        ];
        $selectedTaInOptions = true;
        break;
    }
}
if (!$selectedTaInOptions && $isEditing) {
    $selectedStudent = [
        'nim'        => (string) ($editingSchedule['nim'] ?? ''),
        'prodi'      => (string) ($editingSchedule['prodi'] ?? ''),
        'judul'      => (string) ($editingSchedule['judul'] ?? ''),
        'pembimbing' => (string) ($editingSchedule['pembimbing'] ?? ''),
    ];
}

$today          = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
$selectedDate   = (string) ($old['tanggal'] ?? ($editingSchedule['tanggal'] ?? $today->format('Y-m-d')));
$calendarAnchor = DateTimeImmutable::createFromFormat('Y-m-d', $selectedDate, new DateTimeZone('Asia/Jakarta')) ?: $today;
$monthStart     = $calendarAnchor->modify('first day of this month');
$monthLength    = (int) $monthStart->format('t');
$monthOffset    = (int) $monthStart->format('N') - 1;
$months   = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

$calendarMonth = (int) $calendarAnchor->format('n');
$calendarYear  = (int) $calendarAnchor->format('Y');

$selectedStart = (string) ($old['waktu_mulai'] ?? ($editingSchedule['mulai'] ?? ''));
$selectedEnd   = '';
if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $selectedStart)) {
    [$h, $m]  = array_map('intval', explode(':', $selectedStart));
    $totalEnd = ($h * 60) + $m + 90;
    if ($totalEnd <= (23 * 60 + 59)) {
        $selectedEnd = sprintf('%02d:%02d', intdiv($totalEnd, 60), $totalEnd % 60);
    }
} elseif ($isEditing && empty($old)) {
    $selectedEnd = (string) ($editingSchedule['selesai'] ?? '');
}

$selectedLokasiId = (int) ($old['lokasi_id'] ?? ($editingSchedule['lokasi_id'] ?? 0));

$semesterLabel = '-';
if (is_array($activeTahunAkademik) && !empty($activeTahunAkademik['tahun'])) {
    $semesterLabel = 'Semester ' . ucfirst((string) ($activeTahunAkademik['semester'] ?? '')) . ' ' . (string) $activeTahunAkademik['tahun'];
}

$totalSchedules = count($scheduleRows);
$doneSchedules  = count(array_filter($scheduleRows, static fn ($item) => ($item['status'] ?? '') === 'Terlaksana'));
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penjadwalan Sidang Skripsi</h1>
            <p class="mt-1 text-sm text-slate-500">Atur jadwal sidang skripsi mahasiswa.</p>
        </div>
        <p class="text-sm font-medium text-slate-500"><?= $escape($semesterLabel) ?></p>
    </header>

    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><?= $escape($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert"><?= $escape($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <p class="font-semibold">Periksa kembali input Anda:</p>
            <ul class="mt-1 list-disc pl-5">
                <?php foreach ($errors as $err): ?><li><?= $escape($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Form jadwal -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="form-heading">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 id="form-heading" class="text-base font-bold text-slate-800">
                <?= $isEditing ? 'Edit Jadwal ' . $escape($editingSchedule['short_id'] ?? '') : 'Tambah Jadwal Sidang Skripsi' ?>
            </h2>
            <p class="mt-1 text-sm text-slate-500">Pilih mahasiswa, tanggal, waktu, dan ruangan sidang skripsi.</p>
        </div>

        <form id="schedule-form" method="POST" action="<?= $escape($formAction) ?>"
              data-store-action="<?= $escape($storeAction) ?>"
              data-update-template="<?= $escape(BASE_URL . $baseRoute . '/__ID__/update') ?>"
              data-base-route="<?= $escape(BASE_URL . $baseRoute) ?>"
              data-server-edit="<?= $isEditing ? '1' : '0' ?>">
            <?= Auth::csrfField() ?>
            <div class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-3 lg:p-6">
                <!-- Informasi mahasiswa -->
                <section class="space-y-4" aria-labelledby="student-heading">
                    <h3 id="student-heading" class="text-sm font-bold text-slate-800">Informasi Mahasiswa</h3>
                    <div class="space-y-3">
                        <div>
                            <label for="student-name" class="mb-1 block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                            <select id="student-name" name="tugas_akhir_id" required class="<?= $inputClass ?>">
                                <option value="">-- Pilih Mahasiswa --</option>
                                <?php foreach ($studentOptions as $opt): ?>
                                    <?php $taId = (string) ($opt['tugas_akhir_id'] ?? ''); ?>
                                    <option value="<?= $escape($taId) ?>"
                                        data-nim="<?= $escape($opt['nim'] ?? '') ?>"
                                        data-prodi="<?= $escape($opt['prodi'] ?? '') ?>"
                                        data-judul="<?= $escape($opt['judul'] ?? '') ?>"
                                        data-pembimbing="<?= $escape($opt['pembimbing'] ?? '') ?>"
                                        data-penguji-ids="<?= htmlspecialchars(json_encode($opt['penguji_ids'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $taId === $selectedTaId ? 'selected' : '' ?>>
                                        <?= $escape(($opt['nama'] ?? '') . ' (' . ($opt['nim'] ?? '-') . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if ($isEditing && !$selectedTaInOptions && $selectedTaId !== ''): ?>
                                    <option value="<?= $escape($selectedTaId) ?>"
                                        data-nim="<?= $escape($editingSchedule['nim'] ?? '') ?>"
                                        data-prodi="<?= $escape($editingSchedule['prodi'] ?? '') ?>"
                                        data-judul="<?= $escape($editingSchedule['judul'] ?? '') ?>"
                                        data-pembimbing="<?= $escape($editingSchedule['pembimbing'] ?? '') ?>"
                                        data-penguji-ids="<?= htmlspecialchars(json_encode($editingSchedule['penguji_ids'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                        selected>
                                        <?= $escape(($editingSchedule['nama'] ?? '') . ' (' . ($editingSchedule['nim'] ?? '-') . ')') ?>
                                    </option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label for="student-nim" class="mb-1 block text-xs font-semibold text-slate-600">NIM</label>
                            <input id="student-nim" type="text" value="<?= $escape($selectedStudent['nim']) ?>" placeholder="Terisi otomatis" readonly aria-readonly="true" class="<?= $readonlyClass ?>">
                        </div>
                        <div>
                            <label for="student-prodi" class="mb-1 block text-xs font-semibold text-slate-600">Program Studi</label>
                            <input id="student-prodi" type="text" value="<?= $escape($selectedStudent['prodi']) ?>" placeholder="Terisi otomatis" readonly aria-readonly="true" class="<?= $readonlyClass ?>">
                        </div>
                        <div>
                            <label for="student-title" class="mb-1 block text-xs font-semibold text-slate-600">Judul Tugas Akhir</label>
                            <textarea id="student-title" rows="2" placeholder="Terisi otomatis" readonly aria-readonly="true" class="<?= $readonlyClass ?> resize-none"><?= $escape($selectedStudent['judul']) ?></textarea>
                        </div>
                        <div>
                            <label for="student-advisor" class="mb-1 block text-xs font-semibold text-slate-600">Dosen Pembimbing</label>
                            <input id="student-advisor" type="text" value="<?= $escape($selectedStudent['pembimbing']) ?>" placeholder="Terisi otomatis" readonly aria-readonly="true" class="<?= $readonlyClass ?>">
                        </div>
                    </div>
                </section>

                <!-- Kalender mini -->
                <section aria-labelledby="calendar-heading">
                    <div class="mb-3">
                        <h3 id="calendar-heading" class="text-sm font-bold text-slate-800">Pilih Tanggal</h3>
                        <p class="mt-1 text-xs text-slate-500">Pilih tanggal sidang skripsi.</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 sm:p-4">
                        <div class="relative mb-3 flex items-center justify-center">
                            <button type="button" id="calendar-prev" aria-label="Bulan sebelumnya" class="absolute left-0 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                            </button>
                            <div class="relative">
                                <button type="button" id="calendar-label" aria-haspopup="true" aria-expanded="false" class="rounded-lg px-3 py-1.5 text-sm font-bold text-slate-800 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    <span id="calendar-label-text"><?= $months[$calendarMonth] ?> <?= $calendarYear ?></span>
                                </button>
                                <div id="calendar-picker" role="dialog" aria-label="Pilih bulan dan tahun" class="absolute left-1/2 top-full z-20 mt-2 hidden w-64 -translate-x-1/2 rounded-xl border border-slate-200 bg-white p-3 shadow-lg">
                                    <div class="mb-2 flex items-center justify-between gap-1">
                                        <button type="button" id="picker-prev-year" aria-label="Tahun sebelumnya" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                                        </button>
                                        <span id="picker-year-label" class="text-sm font-semibold text-slate-700"><?= $calendarYear ?></span>
                                        <button type="button" id="picker-next-year" aria-label="Tahun berikutnya" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                                        </button>
                                    </div>
                                    <div id="picker-months" class="grid grid-cols-3 gap-1">
                                        <?php foreach ($months as $monthNumber => $monthName): ?>
                                            <button type="button" data-picker-month="<?= $monthNumber ?>" aria-pressed="<?= $monthNumber === $calendarMonth ? 'true' : 'false' ?>" class="rounded-lg px-1 py-1.5 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-primary/30 <?= $monthNumber === $calendarMonth ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-800' ?>"><?= $monthName ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <button type="button" id="calendar-next" aria-label="Bulan berikutnya" class="absolute right-0 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                            </button>
                        </div>
                        <div class="grid grid-cols-7 gap-1 text-center">
                            <?php foreach ($weekdays as $weekday): ?>
                                <span class="py-2 text-xs font-semibold text-slate-500"><?= $weekday ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div id="calendar-grid" class="grid grid-cols-7 gap-1 text-center">
                            <?php for ($cell = 0; $cell < 42; $cell++): ?>
                                <?php $day = $cell - $monthOffset + 1; ?>
                                <?php if ($day < 1 || $day > $monthLength): ?>
                                    <span class="h-9"></span>
                                <?php else: ?>
                                    <?php $dateValue = $monthStart->setDate((int) $calendarAnchor->format('Y'), (int) $calendarAnchor->format('n'), $day)->format('Y-m-d'); ?>
                                    <?php $isSelectedDay = $dateValue === $selectedDate; ?>
                                    <button type="button" data-calendar-date="<?= $dateValue ?>" aria-pressed="<?= $isSelectedDay ? 'true' : 'false' ?>" class="calendar-day mx-auto flex h-9 w-9 items-center justify-center rounded-full text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 <?= $isSelectedDay ? 'bg-primary font-bold text-white' : 'text-slate-700 hover:bg-slate-100' ?>">
                                        <?= $day ?>
                                    </button>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                </section>

                <!-- Input jadwal -->
                <section aria-labelledby="schedule-heading">
                    <h3 id="schedule-heading" class="mb-3 text-sm font-bold text-slate-800">Informasi Penjadwalan</h3>
                    <div class="space-y-3">
                        <div>
                            <label for="schedule-date" class="mb-1 block text-xs font-semibold text-slate-600">Hari/Tanggal</label>
                            <input id="schedule-date" name="tanggal" type="date" value="<?= $escape($selectedDate) ?>" required class="<?= $inputClass ?>">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="schedule-start" class="mb-1 block text-xs font-semibold text-slate-600">Waktu Mulai</label>
                                <input id="schedule-start" name="waktu_mulai" type="time" max="22:29" value="<?= $escape($selectedStart) ?>" required class="<?= $inputClass ?>">
                            </div>
                            <div>
                                <label for="schedule-end" class="mb-1 block text-xs font-semibold text-slate-600">Selesai</label>
                                <input id="schedule-end" type="time" value="<?= $escape($selectedEnd) ?>" readonly aria-readonly="true" class="<?= $readonlyClass ?>">
                            </div>
                        </div>
                        <div>
                            <label for="input-lokasi" class="mb-1 block text-xs font-semibold text-slate-600">Ruangan (Luring)</label>
                            <select id="input-lokasi" name="lokasi_id" required class="<?= $inputClass ?>">
                                <option value="">-- Pilih Ruangan --</option>
                                <?php foreach ($lokasiOptions as $lokasi): ?>
                                    <?php $lokasiId = (int) ($lokasi['id'] ?? 0); ?>
                                    <option value="<?= $lokasiId ?>" <?= $lokasiId === $selectedLokasiId ? 'selected' : '' ?>>
                                        <?= $escape($lokasi['label'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button id="schedule-submit" type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                            <?php if ($isEditing): ?>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                                Simpan Perubahan
                            <?php else: ?>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                                Tambah Jadwal Sidang
                            <?php endif; ?>
                        </button>
                        <?php if ($isEditing): ?>
                            <a id="cancel-edit" href="<?= BASE_URL . $baseRoute ?>" class="flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal Edit</a>
                        <?php else: ?>
                            <button id="cancel-edit" type="button" class="hidden w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal Edit</button>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <section class="border-t border-slate-100 px-5 py-5 sm:px-6" aria-labelledby="examiner-heading">
                <div class="mb-4">
                    <h3 id="examiner-heading" class="text-sm font-bold text-slate-800">Dosen Penguji</h3>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <?php foreach (['Penguji 1 (Ketua)', 'Penguji 2', 'Penguji 3'] as $index => $label): ?>
                        <div>
                            <label for="examiner-<?= $index + 1 ?>" class="mb-1 block text-xs font-semibold text-slate-600"><?= $label ?></label>
                            <select id="examiner-<?= $index + 1 ?>" name="penguji_ids[]" data-examiner-select required class="<?= $inputClass ?>">
                                <option value="">-- Pilih Dosen Penguji --</option>
                                <?php foreach ($examinerOptions as $examiner): ?>
                                    <?php $examinerId = (string) ($examiner['id'] ?? ''); ?>
                                    <option value="<?= $escape($examinerId) ?>" <?= ($selectedExaminerIds[$index] ?? '') === $examinerId ? 'selected' : '' ?>><?= $escape($examiner['nama'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </form>
    </section>

    <!-- Daftar jadwal -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="table-heading">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 id="table-heading" class="text-base font-bold text-slate-800">Daftar Jadwal Sidang Skripsi</h2>
                <p class="mt-1 text-sm text-slate-500">Jadwal sidang skripsi yang telah dibuat.</p>
            </div>
            <form method="GET" action="<?= BASE_URL . $baseRoute ?>" class="w-full sm:max-w-sm">
                <label class="relative block w-full">
                    <span class="sr-only">Cari mahasiswa</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
                    <input id="schedule-search" name="q" type="search" value="<?= $escape($search) ?>" placeholder="Cari NIM / Nama Mahasiswa" class="<?= $inputClass ?> pl-10">
                </label>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-semibold">ID &amp; Jadwal</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Nama Mahasiswa</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">NIM</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Program Studi</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Dosen Pembimbing</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status &amp; Ruangan</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody id="schedule-rows" class="divide-y divide-slate-100">
                    <?php if (empty($scheduleRows)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm font-medium text-slate-500">
                                <?= $search !== '' ? 'Tidak ada jadwal yang cocok.' : 'Belum ada jadwal Sidang Skripsi.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($scheduleRows as $row): ?>
                            <?php
                            $rowStatus  = (string) ($row['status'] ?? '');
                            $badgeClass = $rowStatus === 'Terlaksana'
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                : ($rowStatus === 'Nonaktif'
                                    ? 'border-slate-200 bg-slate-100 text-slate-600'
                                    : 'border-amber-200 bg-amber-50 text-amber-800');
                            ?>
                            <tr data-schedule-row
                                data-id="<?= $escape($row['id']) ?>"
                                data-short-id="<?= $escape($row['short_id']) ?>"
                                data-ta-id="<?= $escape($row['tugas_akhir_id']) ?>"
                                data-search="<?= $escape(strtolower(($row['nama'] ?? '') . ' ' . ($row['nim'] ?? ''))) ?>"
                                data-tanggal="<?= $escape($row['tanggal']) ?>"
                                data-mulai="<?= $escape($row['mulai']) ?>"
                                data-type="skripsi"
                                data-lokasi-id="<?= (int) ($row['lokasi_id'] ?? 0) ?>"
                                data-penguji-ids="<?= $escape(json_encode($row['penguji_ids'] ?? [])) ?>"
                                class="transition-colors hover:bg-slate-50/60">
                                <td class="whitespace-nowrap px-4 py-4">
                                    <p class="font-semibold text-slate-700"><?= $escape($row['short_id']) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= $escape($row['tanggal_formatted'] . ' · ' . $row['mulai'] . '–' . $row['selesai']) ?></p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($row['nama']) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= $escape($row['email']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700"><?= $escape($row['nim']) ?></td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-700"><?= $escape($row['prodi']) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= $escape($row['kelas']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700"><?= $escape($row['pembimbing']) ?></td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $badgeClass ?>"><?= $escape($rowStatus) ?></span>
                                    <p class="mt-1 text-xs text-slate-500"><?= $escape($row['lokasi_nama']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode((string) $row['id']) ?>" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30" title="Lihat detail" aria-label="Detail jadwal <?= $escape($row['nama']) ?>">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </a>
                                        <button type="button" data-edit-schedule class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit jadwal" aria-label="Edit <?= $escape($row['nama']) ?>">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                                        </button>
                                        <form method="POST" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode((string) $row['id']) ?>/delete" class="inline">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-300" title="Hapus jadwal" aria-label="Hapus <?= $escape($row['nama']) ?>">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="schedule-empty" class="hidden"><td colspan="7" class="px-6 py-12 text-center text-sm font-medium text-slate-500">Tidak ada jadwal yang cocok.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="flex flex-col gap-4 border-t border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p id="schedule-count" class="text-xs text-slate-500">
                Menampilkan <span class="font-semibold text-slate-700"><?= $totalSchedules ?></span> jadwal
                <span class="mx-1 text-slate-300">·</span>
                Terlaksana: <span class="font-semibold text-slate-700"><?= $doneSchedules ?></span>
            </p>
        </footer>
    </section>
</main>

<script>
  (function () {
    var studentSelect  = document.getElementById('student-name');
    var nimInput       = document.getElementById('student-nim');
    var prodiInput     = document.getElementById('student-prodi');
    var titleInput     = document.getElementById('student-title');
    var advisorInput   = document.getElementById('student-advisor');
    var examinerSelects = Array.from(document.querySelectorAll('[data-examiner-select]'));
    var startInput     = document.getElementById('schedule-start');
    var endInput       = document.getElementById('schedule-end');
    var locationSelect = document.getElementById('input-lokasi');
    var dateInput      = document.getElementById('schedule-date');
    var calendarGrid      = document.getElementById('calendar-grid');
    var calendarLabel     = document.getElementById('calendar-label');
    var calendarLabelText = document.getElementById('calendar-label-text');
    var calendarPrev      = document.getElementById('calendar-prev');
    var calendarNext      = document.getElementById('calendar-next');
    var calendarPicker    = document.getElementById('calendar-picker');
    var pickerYearLabel   = document.getElementById('picker-year-label');
    var pickerPrevYear    = document.getElementById('picker-prev-year');
    var pickerNextYear    = document.getElementById('picker-next-year');
    var pickerMonths      = document.getElementById('picker-months');
    var monthNames        = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var viewYear          = 0;
    var viewMonth         = 0;
    var pickerYear        = 0;
    var searchInput    = document.getElementById('schedule-search');
    var scheduleForm   = document.getElementById('schedule-form');
    var rows           = Array.from(document.querySelectorAll('[data-schedule-row]'));
    var emptyRow       = document.getElementById('schedule-empty');
    var countLabel     = document.getElementById('schedule-count');
    var formHeading    = document.getElementById('form-heading');
    var submitButton   = document.getElementById('schedule-submit');
    var cancelEditBtn  = document.getElementById('cancel-edit');
    var initialDate    = dateInput ? dateInput.value : '';

    function normalizedName(value) {
      return String(value || '').replace(/\s+/g, ' ').trim().toLocaleLowerCase('id');
    }

    function updateUniqueExaminerChoices() {
      if (!examinerSelects.length) return;
      var selectedIds = examinerSelects.map(function (s) { return s.value; }).filter(Boolean);
      examinerSelects.forEach(function (select) {
        Array.from(select.options).forEach(function (option) {
          if (!option.value) return;
          var isAlreadySelectedInOther = selectedIds.includes(option.value) && option.value !== select.value;
          if (isAlreadySelectedInOther) {
            option.disabled = true;
          }
        });
      });
    }

    function excludeAdvisorFromExaminerOptions() {
      if (!studentSelect || !examinerSelects.length) return;
      var selectedStudent = studentSelect.options[studentSelect.selectedIndex];
      var advisorName = normalizedName(selectedStudent ? (selectedStudent.dataset.pembimbing || advisorInput.value) : advisorInput.value);
      var advisorId = selectedStudent ? selectedStudent.dataset.pembimbingId || '' : '';

      examinerSelects.forEach(function (select) {
        Array.from(select.options).forEach(function (option) {
          if (!option.value) return;
          var optionName = normalizedName(option.textContent);
          var isAdvisor = advisorId
            ? option.value === advisorId
            : advisorName !== '' && optionName === advisorName;
          option.disabled = isAdvisor;
          if (isAdvisor && select.value === option.value) select.value = '';
        });
      });

      updateUniqueExaminerChoices();
    }

    function syncStudentFields(isManualChange) {
      if (!studentSelect) return;
      var opt = studentSelect.options[studentSelect.selectedIndex];
      if (!opt || !opt.value) {
        nimInput.value = ''; prodiInput.value = ''; titleInput.value = ''; advisorInput.value = '';
        excludeAdvisorFromExaminerOptions();
        return;
      }
      nimInput.value     = opt.dataset.nim || '';
      prodiInput.value   = opt.dataset.prodi || '';
      titleInput.value   = opt.dataset.judul || '';
      advisorInput.value = opt.dataset.pembimbing || '';
      excludeAdvisorFromExaminerOptions();

      // Auto-fill dosen penguji skripsi mengikuti penguji sempro
      if (opt.dataset.pengujiIds) {
        try {
          var pengujiIds = JSON.parse(opt.dataset.pengujiIds);
          if (Array.isArray(pengujiIds) && pengujiIds.length > 0) {
            var allEmpty = examinerSelects.every(function (s) { return !s.value; });
            if (allEmpty || isManualChange) {
              examinerSelects.forEach(function (select, idx) {
                if (pengujiIds[idx]) {
                  select.value = pengujiIds[idx];
                  select.dispatchEvent(new Event('change', { bubbles: true }));
                }
              });
              updateUniqueExaminerChoices();
            }
          }
        } catch (e) {}
      }
    }

    function updateEndTime() {
      if (!startInput || !endInput || !startInput.value) { if (endInput) endInput.value = ''; return; }
      var parts = startInput.value.split(':');
      var total = (Number(parts[0]) * 60) + Number(parts[1]) + 90;
      if (total > 1439) { endInput.value = ''; return; }
      endInput.value = String(Math.floor(total / 60)).padStart(2, '0') + ':' + String(total % 60).padStart(2, '0');
    }

    function pad2(value) {
      return String(value).padStart(2, '0');
    }

    function renderCalendarGrid(year, month, selectedDate) {
      if (!calendarGrid) return;

      calendarGrid.innerHTML = '';

      var firstDay  = new Date(year, month - 1, 1);
      var offset    = (firstDay.getDay() + 6) % 7; // Senin = 0
      var totalDays = new Date(year, month, 0).getDate();

      for (var cell = 0; cell < 42; cell++) {
        var day = cell - offset + 1;

        if (day < 1 || day > totalDays) {
          var blank = document.createElement('span');
          blank.className = 'h-9';
          calendarGrid.appendChild(blank);
          continue;
        }

        var dateValue = year + '-' + pad2(month) + '-' + pad2(day);
        var isSelected = dateValue === selectedDate;
        var button = document.createElement('button');

        button.type = 'button';
        button.dataset.calendarDate = dateValue;
        button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        button.className = 'calendar-day mx-auto flex h-9 w-9 items-center justify-center rounded-full text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 '
          + (isSelected ? 'bg-primary font-bold text-white' : 'text-slate-700 hover:bg-slate-100');
        button.textContent = String(day);

        calendarGrid.appendChild(button);
      }
    }

    function updateCalendar() {
      if (!dateInput) return;

      var value = dateInput.value || initialDate;
      var parts = String(value).split('-');
      var year  = parseInt(parts[0], 10);
      var month = parseInt(parts[1], 10);

      if (!year || !month) {
        var now = new Date();
        year  = now.getFullYear();
        month = now.getMonth() + 1;
      }

      viewYear  = year;
      viewMonth = month;

      if (calendarLabelText) calendarLabelText.textContent = monthNames[month - 1] + ' ' + year;

      renderCalendarGrid(year, month, value);
    }

    function highlightPickerMonth() {
      if (!pickerMonths) return;

      Array.prototype.forEach.call(pickerMonths.querySelectorAll('[data-picker-month]'), function (button) {
        var month  = parseInt(button.dataset.pickerMonth, 10);
        var active = pickerYear === viewYear && month === viewMonth;

        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        button.className = 'rounded-lg px-1 py-1.5 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-primary/30 '
          + (active ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-800');
      });
    }

    function setPickerOpen(open) {
      if (!calendarPicker || !calendarLabel) return;

      calendarPicker.classList.toggle('hidden', !open);
      calendarLabel.setAttribute('aria-expanded', open ? 'true' : 'false');

      if (open) {
        pickerYear = viewYear;
        if (pickerYearLabel) pickerYearLabel.textContent = String(pickerYear);
        highlightPickerMonth();
      }
    }

    function setCalendarView(year, month) {
      if (!dateInput) return;

      var parts  = String(dateInput.value || initialDate || '').split('-');
      var day    = parseInt(parts[2], 10) || 1;
      var maxDay = new Date(year, month, 0).getDate();

      day = Math.min(Math.max(day, 1), maxDay);
      dateInput.value = year + '-' + pad2(month) + '-' + pad2(day);

      updateCalendar();
    }

    function filterRows() {
      if (!searchInput || !rows.length) return;
      var q = searchInput.value.trim().toLocaleLowerCase('id');
      var n = 0;
      rows.forEach(function (r) { var v = (r.dataset.search || '').includes(q); r.classList.toggle('hidden', !v); if (v) n++; });
      if (emptyRow) emptyRow.classList.toggle('hidden', n > 0);
      if (countLabel && countLabel.querySelector('span')) countLabel.querySelector('span').textContent = n;
    }

    function fillForm(row) {
      if (!row || !scheduleForm) return;
      var id = row.dataset.id || '', shortId = row.dataset.shortId || id;
      scheduleForm.action = (scheduleForm.dataset.updateTemplate || '').replace('__ID__', encodeURIComponent(id));
      studentSelect.value = row.dataset.taId || '';
      syncStudentFields();
      var examinerIds = [];
      try { examinerIds = JSON.parse(row.dataset.pengujiIds || '[]'); } catch (error) {}
      examinerSelects.forEach(function (select, index) { select.value = examinerIds[index] || ''; });
      dateInput.value      = row.dataset.tanggal || initialDate;
      startInput.value     = row.dataset.mulai || '';
      locationSelect.value = row.dataset.lokasiId || '';
      formHeading.textContent = 'Edit Jadwal ' + shortId;
      submitButton.innerHTML  = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>Simpan Perubahan';
      if (cancelEditBtn) { cancelEditBtn.classList.remove('hidden'); cancelEditBtn.classList.add('flex'); }
      updateEndTime(); updateCalendar();
      formHeading.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function resetForm() {
      if (!scheduleForm) return;
      if (scheduleForm.dataset.serverEdit === '1' && scheduleForm.dataset.baseRoute) { window.location.href = scheduleForm.dataset.baseRoute; return; }
      scheduleForm.action = scheduleForm.dataset.storeAction || '';
      studentSelect.value = ''; syncStudentFields();
      dateInput.value = initialDate; startInput.value = ''; locationSelect.value = '';
      formHeading.textContent = 'Tambah Jadwal Sidang Skripsi';
      submitButton.innerHTML  = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>Tambah Jadwal Sidang';
      if (cancelEditBtn) { cancelEditBtn.classList.add('hidden'); cancelEditBtn.classList.remove('flex'); }
      updateEndTime(); updateCalendar();
    }

    if (studentSelect) {
      studentSelect.addEventListener('change', function () {
        syncStudentFields(true);
      });
    }
    examinerSelects.forEach(function (select) {
      select.addEventListener('change', excludeAdvisorFromExaminerOptions);
    });
    if (startInput) startInput.addEventListener('input', updateEndTime);
    if (dateInput) dateInput.addEventListener('change', updateCalendar);
    if (calendarPrev) calendarPrev.addEventListener('click', function () {
      var month = viewMonth - 1;
      var year  = viewYear;

      if (month < 1) { month = 12; year -= 1; }
      setCalendarView(year, month);
    });
    if (calendarNext) calendarNext.addEventListener('click', function () {
      var month = viewMonth + 1;
      var year  = viewYear;

      if (month > 12) { month = 1; year += 1; }
      setCalendarView(year, month);
    });
    if (calendarLabel) {
      calendarLabel.addEventListener('click', function () {
        setPickerOpen(calendarPicker ? calendarPicker.classList.contains('hidden') : false);
      });
    }
    if (pickerMonths) {
      pickerMonths.addEventListener('click', function (event) {
        var button = event.target.closest('[data-picker-month]');
        if (!button) return;
        setCalendarView(pickerYear, parseInt(button.dataset.pickerMonth, 10));
        setPickerOpen(false);
      });
    }
    if (pickerPrevYear) pickerPrevYear.addEventListener('click', function () {
      pickerYear -= 1;
      if (pickerYearLabel) pickerYearLabel.textContent = String(pickerYear);
      highlightPickerMonth();
    });
    if (pickerNextYear) pickerNextYear.addEventListener('click', function () {
      pickerYear += 1;
      if (pickerYearLabel) pickerYearLabel.textContent = String(pickerYear);
      highlightPickerMonth();
    });
    document.addEventListener('click', function (event) {
      if (!calendarPicker || calendarPicker.classList.contains('hidden')) return;
      if (calendarPicker.contains(event.target)) return;
      if (calendarLabel && calendarLabel.contains(event.target)) return;
      setPickerOpen(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || !calendarPicker || calendarPicker.classList.contains('hidden')) return;
      setPickerOpen(false);
      if (calendarLabel) calendarLabel.focus();
    });
    if (searchInput) searchInput.addEventListener('input', filterRows);

    if (calendarGrid) {
      calendarGrid.addEventListener('click', function (event) {
        var button = event.target.closest('[data-calendar-date]');
        if (!button || !dateInput) return;
        dateInput.value = button.dataset.calendarDate;
        updateCalendar();
      });
    }
    document.querySelectorAll('[data-edit-schedule]').forEach(function (btn) {
      btn.addEventListener('click', function () { fillForm(btn.closest('[data-schedule-row]')); });
    });
    if (cancelEditBtn && cancelEditBtn.tagName === 'BUTTON') cancelEditBtn.addEventListener('click', resetForm);

    syncStudentFields(); updateEndTime(); updateCalendar();
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

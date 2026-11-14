<?php
$page = 'penjadwalan';
$title = 'Penjadwalan Seminar & Sidang - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$baseRoute = $baseRoute ?? '/admin/penjadwalan';
$activeTahunAkademik = $activeTahunAkademik ?? null;
$scheduleRows = $scheduleRows ?? [];
$studentOptions = $studentOptions ?? [];
$lokasiOptions = $lokasiOptions ?? [];
$examinerOptions = $examinerOptions ?? [];
$editingSchedule = $editingSchedule ?? null;
$preselectTaId = $preselectTaId ?? '';
$search = $search ?? '';
$old = $old ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$error = $error ?? null;

$isEditing = is_array($editingSchedule) && !empty($editingSchedule['id']);
$storeAction = BASE_URL . $baseRoute . '/store';
$formAction = $isEditing
    ? BASE_URL . $baseRoute . '/' . rawurlencode((string) $editingSchedule['id']) . '/update'
    : $storeAction;

$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$readonlyClass = 'block w-full cursor-not-allowed rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600 shadow-sm';

$selectedTaId = (string) ($old['tugas_akhir_id'] ?? ($editingSchedule['tugas_akhir_id'] ?? $preselectTaId));
$selectedStudent = [
    'nim' => '',
    'prodi' => '',
    'judul' => '',
    'pembimbing' => '',
];
$selectedTaInOptions = false;
foreach ($studentOptions as $option) {
    if ((string) ($option['tugas_akhir_id'] ?? '') === $selectedTaId && $selectedTaId !== '') {
        $selectedStudent = [
            'nim' => (string) ($option['nim'] ?? ''),
            'prodi' => (string) ($option['prodi'] ?? ''),
            'judul' => (string) ($option['judul'] ?? ''),
            'pembimbing' => (string) ($option['pembimbing'] ?? ''),
        ];
        $selectedTaInOptions = true;
        break;
    }
}
if (!$selectedTaInOptions && $isEditing && (string) ($editingSchedule['tugas_akhir_id'] ?? '') === $selectedTaId) {
    $selectedStudent = [
        'nim' => (string) ($editingSchedule['nim'] ?? ''),
        'prodi' => (string) ($editingSchedule['prodi'] ?? ''),
        'judul' => (string) ($editingSchedule['judul'] ?? ''),
        'pembimbing' => (string) ($editingSchedule['pembimbing'] ?? ''),
    ];
}

$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
$selectedDate = (string) ($old['tanggal'] ?? ($editingSchedule['tanggal'] ?? $today->format('Y-m-d')));
$calendarAnchor = DateTimeImmutable::createFromFormat('Y-m-d', $selectedDate, new DateTimeZone('Asia/Jakarta')) ?: $today;
$months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

$selectedStart = (string) ($old['waktu_mulai'] ?? ($editingSchedule['mulai'] ?? ''));
$selectedEnd = '';
if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $selectedStart)) {
    [$h, $m] = array_map('intval', explode(':', $selectedStart));
    $totalEnd = ($h * 60) + $m + 90;
    if ($totalEnd <= (23 * 60 + 59)) {
        $selectedEnd = sprintf('%02d:%02d', intdiv($totalEnd, 60), $totalEnd % 60);
    }
} elseif ($isEditing && empty($old)) {
    $selectedEnd = (string) ($editingSchedule['selesai'] ?? '');
}

$selectedType = strtolower((string) ($old['type'] ?? $old['tipe'] ?? ($editingSchedule['type'] ?? 'sempro')));
if ($selectedType === 'seminar') {
    $selectedType = 'sempro';
}
if (!in_array($selectedType, ['sempro', 'skripsi'], true)) {
    $selectedType = 'sempro';
}

$selectedLokasiId = (int) ($old['ruangan'] ?? $old['lokasi_id'] ?? ($editingSchedule['lokasi_id'] ?? 0));
$selectedLokasiLink = (string) ($old['link'] ?? $old['lokasi_link'] ?? ($editingSchedule['lokasi_link'] ?? ''));
$roomOptions = array_values(array_filter($lokasiOptions, static fn ($lokasi) => strtolower((string) ($lokasi['jenis_pelaksanaan'] ?? '')) === 'luring'));
$selectedExaminerIds = [
    (string) ($old['penguji_1'] ?? ($editingSchedule['penguji'][0]['id'] ?? '')),
    (string) ($old['penguji_2'] ?? ($editingSchedule['penguji'][1]['id'] ?? '')),
    (string) ($old['penguji_3'] ?? ($editingSchedule['penguji'][2]['id'] ?? '')),
];

$semesterLabel = '-';
if (is_array($activeTahunAkademik) && !empty($activeTahunAkademik['tahun'])) {
    $semesterLabel = 'Semester ' . ucfirst((string) ($activeTahunAkademik['semester'] ?? '')) . ' ' . (string) $activeTahunAkademik['tahun'];
}

$totalSchedules = count($scheduleRows);
$doneSchedules = count(array_filter($scheduleRows, static fn ($item) => ($item['status'] ?? '') === 'Terlaksana'));
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penjadwalan Seminar & Sidang</h1>
            <p class="mt-1 text-sm text-slate-500">Atur jadwal seminar proposal dan sidang skripsi mahasiswa.</p>
        </div>
        <p class="text-sm font-medium text-slate-500"><?= $escape($semesterLabel) ?></p>
    </header>

    <?php if (!empty($success)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <?= $escape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">
            <?= $escape($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <p class="font-semibold">Periksa kembali input Anda:</p>
            <ul class="mt-1 list-disc pl-5">
                <?php foreach ($errors as $err): ?>
                    <li><?= $escape($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Form jadwal: informasi mahasiswa, kalender, dan pengaturan jadwal. -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="form-heading">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 id="form-heading" class="text-base font-bold text-slate-800">
                <?= $isEditing ? 'Edit Jadwal ' . $escape($editingSchedule['short_id'] ?? '') : 'Tambah Jadwal' ?>
            </h2>
            <p class="mt-1 text-sm text-slate-500">Pilih mahasiswa, tanggal, waktu, tipe penjadwalan, serta lokasi seminar atau sidang.</p>
        </div>

        <form id="schedule-form" method="POST" action="<?= $escape($formAction) ?>" data-store-action="<?= $escape($storeAction) ?>" data-update-template="<?= $escape(BASE_URL . $baseRoute . '/__ID__/update') ?>" data-base-route="<?= $escape(BASE_URL . $baseRoute) ?>" data-server-edit="<?= $isEditing ? '1' : '0' ?>">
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
                                <?php foreach ($studentOptions as $option): ?>
                                    <?php $taId = (string) ($option['tugas_akhir_id'] ?? ''); ?>
                                    <option
                                        value="<?= $escape($taId) ?>"
                                        data-nim="<?= $escape($option['nim'] ?? '') ?>"
                                        data-prodi="<?= $escape($option['prodi'] ?? '') ?>"
                                        data-judul="<?= $escape($option['judul'] ?? '') ?>"
                                        data-pembimbing="<?= $escape($option['pembimbing'] ?? '') ?>"
                                        data-suggested-type="<?= $escape($option['suggested_type'] ?? 'sempro') ?>"
                                    data-penguji-1="<?= $escape($option['penguji_ids'][0] ?? '') ?>"
                                    data-penguji-2="<?= $escape($option['penguji_ids'][1] ?? '') ?>"
                                    data-penguji-3="<?= $escape($option['penguji_ids'][2] ?? '') ?>"
                                        <?= $taId === $selectedTaId ? 'selected' : '' ?>
                                    >
                                        <?= $escape(($option['nama'] ?? '') . ' (' . ($option['nim'] ?? '-') . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if ($isEditing && !$selectedTaInOptions && $selectedTaId !== ''): ?>
                                    <option
                                        value="<?= $escape($selectedTaId) ?>"
                                        data-nim="<?= $escape($editingSchedule['nim'] ?? '') ?>"
                                        data-prodi="<?= $escape($editingSchedule['prodi'] ?? '') ?>"
                                        data-judul="<?= $escape($editingSchedule['judul'] ?? '') ?>"
                                        data-pembimbing="<?= $escape($editingSchedule['pembimbing'] ?? '') ?>"
                                        data-suggested-type="<?= $escape($editingSchedule['type'] ?? 'sempro') ?>"
                                        data-penguji-1="<?= $escape($editingSchedule['penguji'][0]['id'] ?? '') ?>"
                                        data-penguji-2="<?= $escape($editingSchedule['penguji'][1]['id'] ?? '') ?>"
                                        data-penguji-3="<?= $escape($editingSchedule['penguji'][2]['id'] ?? '') ?>"
                                        selected
                                    >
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

                <!-- Kalender mini untuk memilih tanggal -->
                <section aria-labelledby="calendar-heading">
                    <div class="mb-3">
                        <h3 id="calendar-heading" class="text-sm font-bold text-slate-800">Pilih Tanggal</h3>
                        <p class="mt-1 text-xs text-slate-500">Pilih tanggal yang akan dijadwalkan.</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 sm:p-4">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <button id="calendar-prev" type="button" aria-label="Bulan sebelumnya" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                            </button>
                            <button id="calendar-month-title" type="button" aria-label="Pilih bulan dan tahun" aria-expanded="false" aria-controls="calendar-month-picker" class="rounded-md px-2 py-1 text-sm font-bold text-slate-800 transition-colors hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/30"><?= $months[(int) $calendarAnchor->format('n')] ?> <?= $calendarAnchor->format('Y') ?></button>
                            <button id="calendar-next" type="button" aria-label="Bulan berikutnya" class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                            </button>
                        </div>
                        <div id="calendar-month-picker" class="mb-3 hidden grid-cols-2 gap-2">
                            <label class="sr-only" for="calendar-month-select">Pilih bulan</label>
                            <select id="calendar-month-select" class="<?= $inputClass ?> py-2">
                                <?php foreach ($months as $monthNumber => $monthName): ?>
                                    <option value="<?= $monthNumber - 1 ?>" <?= (int) $calendarAnchor->format('n') === $monthNumber ? 'selected' : '' ?>><?= $monthName ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label class="sr-only" for="calendar-year-input">Pilih tahun</label>
                            <input id="calendar-year-input" type="number" min="1900" max="2100" value="<?= $calendarAnchor->format('Y') ?>" class="<?= $inputClass ?> py-2">
                        </div>
                        <div class="grid grid-cols-7 gap-1 text-center" aria-hidden="true">
                            <?php foreach ($weekdays as $weekday): ?>
                                <span class="py-2 text-xs font-semibold text-slate-500"><?= $weekday ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div id="calendar-days" class="mt-1 grid grid-cols-7 gap-1 text-center" aria-label="Tanggal dalam bulan">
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
                                <input id="schedule-end" name="waktu_selesai" type="time" value="<?= $escape($selectedEnd) ?>" readonly aria-readonly="true" class="<?= $readonlyClass ?>">
                            </div>
                        </div>
                        <div>
                            <label for="schedule-type" class="mb-1 block text-xs font-semibold text-slate-600">Tipe Penjadwalan</label>
                            <select id="schedule-type" name="type" required class="<?= $inputClass ?>">
                                <option value="sempro" <?= $selectedType === 'sempro' ? 'selected' : '' ?>>Seminar Proposal</option>
                                <option value="skripsi" <?= $selectedType === 'skripsi' ? 'selected' : '' ?>>Sidang Skripsi</option>
                            </select>
                        </div>
                        <div>
                            <label id="location-label" for="input-lokasi-link" class="mb-1 block text-xs font-semibold text-slate-600">Link Zoom/Meet</label>
                            <input
                                id="input-lokasi-link"
                                name="link"
                                type="text"
                                value="<?= $escape($selectedLokasiLink) ?>"
                                placeholder="Masukkan Link Zoom/Meet"
                                autocomplete="url"
                                required
                                class="<?= $inputClass ?>"
                            >
                            <select id="input-lokasi" name="ruangan" required class="<?= $inputClass ?> hidden" disabled>
                                <option value="">-- Pilih Ruangan Sidang --</option>
                                <?php foreach ($roomOptions as $lokasi): ?>
                                    <option value="<?= (int) $lokasi['id'] ?>" <?= (int) $lokasi['id'] === $selectedLokasiId ? 'selected' : '' ?>><?= $escape($lokasi['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p id="location-help" class="mt-1 text-xs text-slate-500">Masukkan tautan rapat untuk seminar proposal.</p>
                        </div>
                        <button id="schedule-submit" type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                            <?php if ($isEditing): ?>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                                Simpan Perubahan
                            <?php else: ?>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                                Tambah Jadwal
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
            <section class="border-t border-slate-100 px-5 py-5 sm:px-6" aria-labelledby="examiners-heading">
                <div class="mb-4">
                    <h3 id="examiners-heading" class="text-sm font-bold text-slate-800">Dosen Penguji</h3>
                    <p class="mt-1 text-xs text-slate-500">Penguji 1 bertugas sebagai ketua penguji.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <?php
                    $examinerFields = [
                        ['id' => 'examiner-1', 'label' => 'Penguji 1 (Ketua)', 'name' => 'penguji_1'],
                        ['id' => 'examiner-2', 'label' => 'Penguji 2', 'name' => 'penguji_2'],
                        ['id' => 'examiner-3', 'label' => 'Penguji 3', 'name' => 'penguji_3'],
                    ];
                    foreach ($examinerFields as $field):
                    ?>
                        <div>
                            <label for="<?= $field['id'] ?>" class="mb-1 block text-xs font-semibold text-slate-600"><?= $field['label'] ?></label>
                            <select id="<?= $field['id'] ?>" name="<?= $field['name'] ?>" required aria-describedby="examiner-error" aria-invalid="false" class="<?= $inputClass ?>">
                                <option value="">-- Pilih Dosen Penguji --</option>
                                <?php foreach ($examinerOptions as $examiner): ?>
                                    <option value="<?= $escape($examiner['id']) ?>" <?= $examiner['id'] === $selectedExaminerIds[(int) substr($field['id'], -1) - 1] ? 'selected' : '' ?>><?= $escape($examiner['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p id="examiner-error" class="mt-3 hidden text-sm font-medium text-red-700" role="alert">Setiap dosen penguji harus berbeda. Pilih dosen lain untuk posisi yang sama.</p>
            </section>
        </form>
    </section>

    <!-- Daftar jadwal -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="table-heading">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 id="table-heading" class="text-base font-bold text-slate-800">Daftar Jadwal</h2>
                <p class="mt-1 text-sm text-slate-500">Jadwal seminar dan sidang yang telah dibuat.</p>
            </div>
            <form method="GET" action="<?= BASE_URL . $baseRoute ?>" class="w-full sm:max-w-sm">
                <label class="relative block w-full">
                    <span class="sr-only">Cari dengan NIM atau nama mahasiswa</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
                    <input id="schedule-search" name="q" type="search" value="<?= $escape($search) ?>" placeholder="Cari dengan NIM/Nama Mahasiswa" class="<?= $inputClass ?> pl-10">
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
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status &amp; Lokasi</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody id="schedule-rows" class="divide-y divide-slate-100">
                    <?php if (empty($scheduleRows)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm font-medium text-slate-500">
                                <?= $search !== '' ? 'Tidak ada jadwal yang cocok dengan pencarian.' : 'Belum ada data jadwal.' ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($scheduleRows as $row): ?>
                            <?php
                            $rowStatus = (string) ($row['status'] ?? '');
                            $badgeClass = $rowStatus === 'Terlaksana'
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                                : ($rowStatus === 'Nonaktif'
                                    ? 'border-slate-200 bg-slate-100 text-slate-600'
                                    : 'border-amber-200 bg-amber-50 text-amber-800');
                            ?>
                            <tr
                                data-schedule-row
                                data-id="<?= $escape($row['id']) ?>"
                                data-short-id="<?= $escape($row['short_id']) ?>"
                                data-ta-id="<?= $escape($row['tugas_akhir_id']) ?>"
                                data-search="<?= $escape(strtolower(($row['nama'] ?? '') . ' ' . ($row['nim'] ?? '') . ' ' . ($row['judul'] ?? '') . ' ' . ($row['prodi'] ?? ''))) ?>"
                                data-tanggal="<?= $escape($row['tanggal']) ?>"
                                data-mulai="<?= $escape($row['mulai']) ?>"
                                data-type="<?= $escape($row['type']) ?>"
                                data-lokasi-id="<?= (int) ($row['lokasi_id'] ?? 0) ?>"
                                data-lokasi-link="<?= $escape($row['lokasi_link'] ?? '') ?>"
                                class="transition-colors hover:bg-slate-50/60"
                            >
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
                                    <p class="mt-1 text-xs text-slate-500"><?= $escape($row['tipe']) ?> · <?= $escape($row['lokasi_nama']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode((string) $row['id']) ?>" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30" title="Lihat detail" aria-label="Lihat jadwal <?= $escape($row['nama']) ?>">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </a>
                                        <button type="button" data-edit-schedule class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit jadwal" aria-label="Edit jadwal <?= $escape($row['nama']) ?>">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                                        </button>
                                        <form method="POST" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode((string) $row['id']) ?>/delete" class="inline">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-300" title="Hapus jadwal" aria-label="Hapus jadwal <?= $escape($row['nama']) ?>">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="schedule-empty" class="hidden"><td colspan="7" class="px-6 py-12 text-center text-sm font-medium text-slate-500">Tidak ada jadwal yang cocok dengan pencarian.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="flex flex-col gap-4 border-t border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p id="schedule-count" class="text-xs text-slate-500">
                Menampilkan <span class="font-semibold text-slate-700"><?= $totalSchedules ?></span> jadwal
                <span class="mx-1 text-slate-300">·</span>
                Total Jadwal: <span class="font-semibold text-slate-700"><?= $totalSchedules ?></span>
                <span class="mx-1 text-slate-300">·</span>
                Terlaksana: <span class="font-semibold text-slate-700"><?= $doneSchedules ?></span>
            </p>
        </footer>
    </section>
</main>

<script>
  (function () {
    var studentSelect = document.getElementById('student-name');
    var nimInput = document.getElementById('student-nim');
    var prodiInput = document.getElementById('student-prodi');
    var titleInput = document.getElementById('student-title');
    var advisorInput = document.getElementById('student-advisor');
    var startInput = document.getElementById('schedule-start');
    var endInput = document.getElementById('schedule-end');
    var typeSelect = document.getElementById('schedule-type');
    var locationSelect = document.getElementById('input-lokasi');
    var locationLinkInput = document.getElementById('input-lokasi-link');
    var locationLabel = document.getElementById('location-label');
    var locationHelp = document.getElementById('location-help');
    var dateInput = document.getElementById('schedule-date');
    var calendarTitle = document.getElementById('calendar-month-title');
    var calendarMonthPicker = document.getElementById('calendar-month-picker');
    var calendarMonthSelect = document.getElementById('calendar-month-select');
    var calendarYearInput = document.getElementById('calendar-year-input');
    var calendarDays = document.getElementById('calendar-days');
    var calendarPrev = document.getElementById('calendar-prev');
    var calendarNext = document.getElementById('calendar-next');
    var searchInput = document.getElementById('schedule-search');
    var scheduleForm = document.getElementById('schedule-form');
    var rows = Array.from(document.querySelectorAll('[data-schedule-row]'));
    var emptyRow = document.getElementById('schedule-empty');
    var countLabel = document.getElementById('schedule-count');
    var formHeading = document.getElementById('form-heading');
    var submitButton = document.getElementById('schedule-submit');
    var cancelEditButton = document.getElementById('cancel-edit');
    var examinerSelects = ['examiner-1', 'examiner-2', 'examiner-3'].map(function (id) {
      return document.getElementById(id);
    }).filter(Boolean);
    var examinerError = document.getElementById('examiner-error');
    var initialDate = dateInput ? dateInput.value : '';
    var calendarMonthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var calendarViewDate = initialDate ? new Date(Number(initialDate.slice(0, 4)), Number(initialDate.slice(5, 7)) - 1, 1) : new Date();

    function syncStudentFields(syncExaminers) {
      if (!studentSelect) return;
      var selectedOption = studentSelect.options[studentSelect.selectedIndex];
      if (!selectedOption || !selectedOption.value) {
        nimInput.value = '';
        prodiInput.value = '';
        titleInput.value = '';
        advisorInput.value = '';
        if (syncExaminers) {
          examinerSelects.forEach(function (select) { select.value = ''; });
          validateExaminers();
        }
        return;
      }
      nimInput.value = selectedOption.dataset.nim || '';
      prodiInput.value = selectedOption.dataset.prodi || '';
      titleInput.value = selectedOption.dataset.judul || '';
      advisorInput.value = selectedOption.dataset.pembimbing || '';
      if (syncExaminers) {
        examinerSelects.forEach(function (select, index) {
          select.value = selectedOption.dataset['penguji' + (index + 1)] || '';
        });
        validateExaminers();
      }
    }

    function updateEndTime() {
      if (!startInput || !endInput) return;
      if (!startInput.value) {
        endInput.value = '';
        return;
      }
      var parts = startInput.value.split(':');
      var totalMinutes = (Number(parts[0]) * 60) + Number(parts[1]) + 90;
      if (totalMinutes > (23 * 60 + 59)) {
        endInput.value = '';
        return;
      }
      var hours = Math.floor(totalMinutes / 60);
      var minutes = totalMinutes % 60;
      endInput.value = String(hours).padStart(2, '0') + ':' + String(minutes).padStart(2, '0');
    }

    function syncLocationInput() {
      if (!typeSelect || !locationSelect || !locationLinkInput) return;
      var isThesisDefense = typeSelect.value === 'skripsi';
      locationLinkInput.name = isThesisDefense ? '' : 'link';
      locationSelect.name = isThesisDefense ? 'ruangan' : '';
      locationSelect.classList.toggle('hidden', !isThesisDefense);
      locationSelect.disabled = !isThesisDefense;
      locationLinkInput.classList.toggle('hidden', isThesisDefense);
      locationLinkInput.disabled = isThesisDefense;
      locationLinkInput.required = !isThesisDefense;
      locationSelect.required = isThesisDefense;
      if (locationLabel) {
        locationLabel.htmlFor = isThesisDefense ? 'input-lokasi' : 'input-lokasi-link';
        locationLabel.textContent = isThesisDefense ? 'Ruangan Sidang' : 'Link Zoom/Meet';
      }
      if (locationHelp) {
        locationHelp.textContent = isThesisDefense
          ? 'Pilih ruangan untuk pelaksanaan sidang skripsi.'
          : 'Masukkan tautan rapat untuk seminar proposal.';
      }
    }

    function renderCalendar() {
      if (!calendarDays || !calendarTitle) return;
      var year = calendarViewDate.getFullYear();
      var month = calendarViewDate.getMonth();
      var firstDayOffset = (new Date(year, month, 1).getDay() + 6) % 7;
      var daysInMonth = new Date(year, month + 1, 0).getDate();
      calendarTitle.textContent = calendarMonthNames[month] + ' ' + year;
      if (calendarMonthSelect) calendarMonthSelect.value = String(month);
      if (calendarYearInput) calendarYearInput.value = String(year);
      calendarDays.innerHTML = '';

      for (var cell = 0; cell < 42; cell++) {
        var day = cell - firstDayOffset + 1;
        if (day < 1 || day > daysInMonth) {
          var emptyCell = document.createElement('span');
          emptyCell.className = 'h-9';
          emptyCell.setAttribute('aria-hidden', 'true');
          calendarDays.appendChild(emptyCell);
          continue;
        }

        var dateValue = year + '-' + String(month + 1).padStart(2, '0') + '-' + String(day).padStart(2, '0');
        var dayButton = document.createElement('button');
        var isSelected = dateInput && dateValue === dateInput.value;
        dayButton.type = 'button';
        dayButton.dataset.calendarDate = dateValue;
        dayButton.setAttribute('aria-label', day + ' ' + calendarMonthNames[month] + ' ' + year);
        dayButton.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        dayButton.className = 'calendar-day mx-auto flex h-9 w-9 items-center justify-center rounded-full text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 ' + (isSelected ? 'bg-primary font-bold text-white' : 'text-slate-700 hover:bg-slate-100');
        dayButton.textContent = String(day);
        dayButton.addEventListener('click', function (event) {
          dateInput.value = event.currentTarget.dataset.calendarDate;
          renderCalendar();
        });
        calendarDays.appendChild(dayButton);
      }
    }

    function showDateMonth() {
      if (!dateInput || !dateInput.value) return;
      var parts = dateInput.value.split('-').map(Number);
      calendarViewDate = new Date(parts[0], parts[1] - 1, 1);
      renderCalendar();
    }

    function moveCalendarMonth(offset) {
      calendarViewDate = new Date(calendarViewDate.getFullYear(), calendarViewDate.getMonth() + offset, 1);
      renderCalendar();
    }

    function applyCalendarMonthPicker() {
      if (!calendarMonthSelect || !calendarYearInput) return;
      var year = Number(calendarYearInput.value);
      if (!Number.isInteger(year) || year < 1900 || year > 2100) {
        calendarYearInput.value = String(calendarViewDate.getFullYear());
        return;
      }
      calendarViewDate = new Date(year, Number(calendarMonthSelect.value), 1);
      renderCalendar();
    }

    function validateExaminers() {
      var selectedValues = examinerSelects.map(function (select) { return select.value; }).filter(Boolean);
      var hasDuplicates = selectedValues.some(function (value, index) {
        return selectedValues.indexOf(value) !== index;
      });
      examinerSelects.forEach(function (select) {
        var isDuplicate = select.value !== '' && examinerSelects.some(function (otherSelect) {
          return otherSelect !== select && otherSelect.value === select.value;
        });
        select.setAttribute('aria-invalid', isDuplicate ? 'true' : 'false');
        select.classList.toggle('border-red-400', isDuplicate);
      });
      if (examinerError) examinerError.classList.toggle('hidden', !hasDuplicates);
      return !hasDuplicates;
    }

    function filterRows() {
      if (!searchInput || !rows.length) return;
      var query = searchInput.value.trim().toLocaleLowerCase('id');
      var visibleCount = 0;
      rows.forEach(function (row) {
        var visible = (row.dataset.search || '').includes(query);
        row.classList.toggle('hidden', !visible);
        if (visible) visibleCount++;
      });
      if (emptyRow) {
        emptyRow.classList.toggle('hidden', visibleCount > 0);
      }
      if (countLabel && countLabel.querySelector('span')) {
        countLabel.querySelector('span').textContent = visibleCount;
      }
    }

    function fillScheduleForm(row) {
      if (!row || !scheduleForm) return;
      var scheduleId = row.dataset.id || '';
      var shortId = row.dataset.shortId || scheduleId;
      var updateTemplate = scheduleForm.dataset.updateTemplate || '';
      scheduleForm.action = updateTemplate.replace('__ID__', encodeURIComponent(scheduleId));

      studentSelect.value = row.dataset.taId || '';
      syncStudentFields(true);

      dateInput.value = row.dataset.tanggal || initialDate;
      showDateMonth();
      startInput.value = row.dataset.mulai || '';
      typeSelect.value = row.dataset.type || 'sempro';
      locationSelect.value = row.dataset.lokasiId || '';
      locationLinkInput.value = row.dataset.lokasiLink || '';
      syncLocationInput();

      formHeading.textContent = 'Edit Jadwal ' + shortId;
      submitButton.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>Simpan Perubahan';

      if (cancelEditButton) {
        cancelEditButton.classList.remove('hidden');
        cancelEditButton.classList.add('flex');
      }

      updateEndTime();
      renderCalendar();
      formHeading.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function resetScheduleForm() {
      if (!scheduleForm) return;
      if (scheduleForm.dataset.serverEdit === '1' && scheduleForm.dataset.baseRoute) {
        window.location.href = scheduleForm.dataset.baseRoute;
        return;
      }
      scheduleForm.action = scheduleForm.dataset.storeAction || '';
      studentSelect.value = '';
      syncStudentFields(true);
      dateInput.value = initialDate;
      showDateMonth();
      startInput.value = '';
      typeSelect.value = 'sempro';
      locationSelect.value = '';
      locationLinkInput.value = '';
      syncLocationInput();
      formHeading.textContent = 'Tambah Jadwal';
      submitButton.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>Tambah Jadwal';
      if (cancelEditButton) {
        cancelEditButton.classList.add('hidden');
        cancelEditButton.classList.remove('flex');
      }
      updateEndTime();
      renderCalendar();
    }

    if (studentSelect) {
      studentSelect.addEventListener('change', function () { syncStudentFields(true); });
    }
    if (startInput) {
      startInput.addEventListener('input', updateEndTime);
    }
    if (dateInput) {
      dateInput.addEventListener('change', showDateMonth);
    }
    if (calendarPrev) calendarPrev.addEventListener('click', function () { moveCalendarMonth(-1); });
    if (calendarNext) calendarNext.addEventListener('click', function () { moveCalendarMonth(1); });
    if (calendarTitle && calendarMonthPicker) {
      calendarTitle.addEventListener('click', function () {
        var isExpanded = calendarTitle.getAttribute('aria-expanded') === 'true';
        calendarTitle.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
        calendarMonthPicker.classList.toggle('hidden', isExpanded);
        calendarMonthPicker.classList.toggle('grid', !isExpanded);
      });
    }
    if (calendarMonthSelect) calendarMonthSelect.addEventListener('change', applyCalendarMonthPicker);
    if (calendarYearInput) calendarYearInput.addEventListener('change', applyCalendarMonthPicker);
    if (typeSelect) {
      typeSelect.addEventListener('change', syncLocationInput);
    }
    examinerSelects.forEach(function (select) {
      select.addEventListener('change', validateExaminers);
    });
    if (scheduleForm) {
      scheduleForm.addEventListener('submit', function (event) {
        if (!validateExaminers()) {
          event.preventDefault();
          var duplicateSelect = examinerSelects.find(function (select) {
            return select.value !== '' && examinerSelects.some(function (otherSelect) {
              return otherSelect !== select && otherSelect.value === select.value;
            });
          });
          if (duplicateSelect) duplicateSelect.focus();
        }
      });
    }
    if (searchInput) {
      searchInput.addEventListener('input', filterRows);
    }

    document.querySelectorAll('[data-edit-schedule]').forEach(function (button) {
      button.addEventListener('click', function () {
        fillScheduleForm(button.closest('[data-schedule-row]'));
      });
    });

    if (cancelEditButton && cancelEditButton.tagName === 'BUTTON') {
      cancelEditButton.addEventListener('click', resetScheduleForm);
    }

    syncStudentFields(false);
    syncLocationInput();
    updateEndTime();
    renderCalendar();
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'penjadwalan';
$title = 'Penjadwalan Seminar & Sidang - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
$monthStart = $today->modify('first day of this month');
$monthLength = (int) $monthStart->format('t');
$monthOffset = (int) $monthStart->format('N') - 1;
$months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
$student = [
    'nama' => 'Muhammad Kaffah',
    'nim' => '2507411004',
    'prodi' => 'Teknik Informatika',
    'judul' => 'Sistem Informasi Monitoring Kinerja Akademik',
    'pembimbing' => 'Risna Sari, S.Kom., M.T.I.',
];
$scheduleRows = [
    ['id' => 'JDL-4121', 'nama' => 'Muhammad Kaffah', 'nim' => '2507411004', 'prodi' => 'Teknik Informatika', 'kelas' => 'TI Reguler A', 'pembimbing' => 'Risna Sari, S.Kom., M.T.I.', 'judul' => 'Sistem Informasi Monitoring Kinerja Akademik', 'tanggal' => $today->format('Y-m-d'), 'mulai' => '08:00', 'tipe' => 'seminar', 'lokasi' => 'https://meet.google.com/abc-defg-hij', 'status' => 'Belum Terlaksana'],
    ['id' => 'JDL-4122', 'nama' => 'Nadia Putri', 'nim' => '2507411019', 'prodi' => 'Teknik Informatika', 'kelas' => 'TI Reguler A', 'pembimbing' => 'Risna Sari, S.Kom., M.T.I.', 'judul' => 'Pengembangan Aplikasi Pendukung Layanan Akademik', 'tanggal' => $today->modify('+1 day')->format('Y-m-d'), 'mulai' => '10:00', 'tipe' => 'skripsi', 'lokasi' => 'Ruang Sidang TIK', 'status' => 'Terlaksana'],
    ['id' => 'JDL-4123', 'nama' => 'Rafi Akbar', 'nim' => '2507411088', 'prodi' => 'Teknik Informatika', 'kelas' => 'TI Reguler B', 'pembimbing' => 'Dedi Saputra, M.T.', 'judul' => 'Sistem Rekomendasi Materi Pembelajaran', 'tanggal' => $today->modify('+2 days')->format('Y-m-d'), 'mulai' => '13:00', 'tipe' => 'seminar', 'lokasi' => 'Ruang A-303', 'status' => 'Belum Terlaksana'],
    ['id' => 'JDL-4124', 'nama' => 'Salsa Aulia', 'nim' => '2507411112', 'prodi' => 'Manajemen Informatika', 'kelas' => 'MI Reguler A', 'pembimbing' => 'Nina Kurnia, M.Cs.', 'judul' => 'Evaluasi Pengalaman Pengguna Portal Akademik', 'tanggal' => $today->modify('+3 days')->format('Y-m-d'), 'mulai' => '09:00', 'tipe' => 'skripsi', 'lokasi' => 'Ruang B-205', 'status' => 'Belum Terlaksana'],
];
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penjadwalan Seminar & Sidang</h1>
            <p class="mt-1 text-sm text-slate-500">Atur jadwal seminar proposal dan sidang skripsi mahasiswa.</p>
        </div>
        <p class="text-sm font-medium text-slate-500">Semester Ganjil 2025/2026</p>
    </header>

    <!-- Form jadwal: informasi mahasiswa, kalender, dan pengaturan jadwal. -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="form-heading">
        <div class="border-b border-slate-100 px-6 py-4">
            <h2 id="form-heading" class="text-base font-bold text-slate-800">Tambah Jadwal</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih tanggal, waktu, serta tipe seminar atau sidang.</p>
        </div>
        <div class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-3 lg:p-6">
            <!-- Informasi mahasiswa (read-only) -->
            <section class="space-y-4" aria-labelledby="student-heading">
                <h3 id="student-heading" class="text-sm font-bold text-slate-800">Informasi Mahasiswa</h3>
                <div class="space-y-3">
                    <div>
                        <label for="student-name" class="mb-1 block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                        <input id="student-name" type="text" value="<?= htmlspecialchars($student['nama'], ENT_QUOTES, 'UTF-8') ?>" readonly class="<?= $inputClass ?> bg-slate-50 text-slate-600">
                    </div>
                    <div>
                        <label for="student-nim" class="mb-1 block text-xs font-semibold text-slate-600">NIM</label>
                        <input id="student-nim" type="text" value="<?= htmlspecialchars($student['nim'], ENT_QUOTES, 'UTF-8') ?>" readonly class="<?= $inputClass ?> bg-slate-50 text-slate-600">
                    </div>
                    <div>
                        <label for="student-prodi" class="mb-1 block text-xs font-semibold text-slate-600">Program Studi</label>
                        <input id="student-prodi" type="text" value="<?= htmlspecialchars($student['prodi'], ENT_QUOTES, 'UTF-8') ?>" readonly class="<?= $inputClass ?> bg-slate-50 text-slate-600">
                    </div>
                    <div>
                        <label for="student-title" class="mb-1 block text-xs font-semibold text-slate-600">Judul Skripsi</label>
                        <textarea id="student-title" rows="2" readonly class="<?= $inputClass ?> resize-none bg-slate-50 text-slate-600"><?= htmlspecialchars($student['judul'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div>
                        <label for="student-advisor" class="mb-1 block text-xs font-semibold text-slate-600">Dosen Pembimbing</label>
                        <input id="student-advisor" type="text" value="<?= htmlspecialchars($student['pembimbing'], ENT_QUOTES, 'UTF-8') ?>" readonly class="<?= $inputClass ?> bg-slate-50 text-slate-600">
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
                    <div class="mb-3 flex items-center justify-center">
                        <p class="text-sm font-bold text-slate-800"><?= $months[(int) $today->format('n')] ?> <?= $today->format('Y') ?></p>
                    </div>
                    <div class="grid grid-cols-7 gap-1 text-center">
                        <?php foreach ($weekdays as $weekday): ?>
                            <span class="py-2 text-xs font-semibold text-slate-500"><?= $weekday ?></span>
                        <?php endforeach; ?>
                        <?php for ($cell = 0; $cell < 42; $cell++): ?>
                            <?php $day = $cell - $monthOffset + 1; ?>
                            <?php if ($day < 1 || $day > $monthLength): ?>
                                <span class="h-9"></span>
                            <?php else: ?>
                                <?php $dateValue = $monthStart->setDate((int) $today->format('Y'), (int) $today->format('n'), $day)->format('Y-m-d'); ?>
                                <button type="button" data-calendar-date="<?= $dateValue ?>" aria-pressed="<?= $day === (int) $today->format('j') ? 'true' : 'false' ?>" class="calendar-day mx-auto flex h-9 w-9 items-center justify-center rounded-full text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 <?= $day === (int) $today->format('j') ? 'bg-primary font-bold text-white' : 'text-slate-700 hover:bg-slate-100' ?>">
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
                <form id="schedule-form" class="space-y-3">
                    <div>
                        <label for="schedule-date" class="mb-1 block text-xs font-semibold text-slate-600">Hari/Tanggal</label>
                        <input id="schedule-date" name="tanggal" type="date" value="<?= $today->format('Y-m-d') ?>" class="<?= $inputClass ?>">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="schedule-start" class="mb-1 block text-xs font-semibold text-slate-600">Waktu Mulai</label>
                            <input id="schedule-start" name="waktu_mulai" type="time" max="22:29" class="<?= $inputClass ?>">
                        </div>
                        <div>
                            <label for="schedule-end" class="mb-1 block text-xs font-semibold text-slate-600">Selesai</label>
                            <input id="schedule-end" name="waktu_selesai" type="time" readonly aria-readonly="true" class="<?= $inputClass ?> cursor-not-allowed bg-slate-50 text-slate-600">
                        </div>
                    </div>
                    <div>
                        <label for="schedule-type" class="mb-1 block text-xs font-semibold text-slate-600">Tipe Penjadwalan</label>
                        <select id="schedule-type" name="tipe" class="<?= $inputClass ?>">
                            <option value="seminar">Seminar Proposal</option>
                            <option value="skripsi">Sidang Skripsi</option>
                        </select>
                    </div>
                    <div>
                        <label for="input-lokasi" class="mb-1 block text-xs font-semibold text-slate-600">Link / Ruangan</label>
                        <input id="input-lokasi" name="lokasi" type="text" placeholder="Masukkan link Zoom/Google Meet" class="<?= $inputClass ?>">
                    </div>
                        <button id="schedule-submit" type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                        Tambah Jadwal
                    </button>
                        <button id="cancel-edit" type="button" class="hidden w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal Edit</button>
                    <p id="schedule-feedback" class="hidden text-xs font-medium text-emerald-700" role="status">Mockup: jadwal belum disimpan ke sistem.</p>
                </form>
            </section>
        </div>
    </section>

    <!-- Daftar jadwal -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="table-heading">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 id="table-heading" class="text-base font-bold text-slate-800">Daftar Jadwal</h2>
                <p class="mt-1 text-sm text-slate-500">Jadwal seminar dan sidang yang telah dibuat.</p>
            </div>
            <label class="relative block w-full sm:max-w-sm">
                <span class="sr-only">Cari dengan NIM atau nama mahasiswa</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
                <input id="schedule-search" type="search" placeholder="Cari dengan NIM/Nama Mahasiswa" class="<?= $inputClass ?> pl-10">
            </label>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-semibold">ID</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Nama Mahasiswa</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">NIM</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Program Studi</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Dosen Pembimbing</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody id="schedule-rows" class="divide-y divide-slate-100">
                    <?php foreach ($scheduleRows as $row): ?>
                        <?php $isDone = $row['status'] === 'Terlaksana'; ?>
                        <tr data-schedule-row data-id="<?= htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') ?>" data-search="<?= htmlspecialchars(strtolower($row['nama'] . ' ' . $row['nim']), ENT_QUOTES, 'UTF-8') ?>" data-nama="<?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?>" data-nim="<?= htmlspecialchars($row['nim'], ENT_QUOTES, 'UTF-8') ?>" data-prodi="<?= htmlspecialchars($row['prodi'], ENT_QUOTES, 'UTF-8') ?>" data-judul="<?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8') ?>" data-pembimbing="<?= htmlspecialchars($row['pembimbing'], ENT_QUOTES, 'UTF-8') ?>" data-tanggal="<?= htmlspecialchars($row['tanggal'], ENT_QUOTES, 'UTF-8') ?>" data-mulai="<?= htmlspecialchars($row['mulai'], ENT_QUOTES, 'UTF-8') ?>" data-tipe="<?= htmlspecialchars($row['tipe'], ENT_QUOTES, 'UTF-8') ?>" data-lokasi="<?= htmlspecialchars($row['lokasi'], ENT_QUOTES, 'UTF-8') ?>" class="transition-colors hover:bg-slate-50/60">
                            <td class="whitespace-nowrap px-4 py-4 font-medium text-slate-600"><?= htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-5 py-4"><p class="font-semibold text-slate-800"><?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?></p><p class="mt-0.5 text-xs text-slate-500"><?= htmlspecialchars($row['nim'] . '@student.spirit.ac.id', ENT_QUOTES, 'UTF-8') ?></p></td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-700"><?= htmlspecialchars($row['nim'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-5 py-4"><p class="font-medium text-slate-700"><?= htmlspecialchars($row['prodi'], ENT_QUOTES, 'UTF-8') ?></p><p class="mt-0.5 text-xs text-slate-500"><?= htmlspecialchars($row['kelas'], ENT_QUOTES, 'UTF-8') ?></p></td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-700"><?= htmlspecialchars($row['pembimbing'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="whitespace-nowrap px-5 py-4"><span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $isDone ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="<?= BASE_URL ?>/admin/penjadwalan/<?= rawurlencode($row['id']) ?>" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30" title="Lihat detail" aria-label="Lihat jadwal <?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </a>
                                    <button type="button" data-edit-schedule class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit jadwal" aria-label="Edit jadwal <?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                                    </button>
                                    <button type="button" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-300" title="Hapus jadwal" aria-label="Hapus jadwal <?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"></path></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="schedule-empty" class="hidden"><td colspan="7" class="px-6 py-12 text-center text-sm font-medium text-slate-500">Tidak ada jadwal yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>

        <footer class="flex flex-col gap-4 border-t border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p id="schedule-count" class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700"><?= count($scheduleRows) ?></span> jadwal <span class="mx-1 text-slate-300">·</span> Total Jadwal: <span class="font-semibold text-slate-700"><?= count($scheduleRows) ?></span> <span class="mx-1 text-slate-300">·</span> Terlaksana: <span class="font-semibold text-slate-700"><?= count(array_filter($scheduleRows, static fn ($item) => $item['status'] === 'Terlaksana')) ?></span></p>
            <nav class="inline-flex items-center justify-end gap-1" aria-label="Pagination">
                <button type="button" disabled class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-300" aria-label="Halaman sebelumnya"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg></button>
                <button type="button" aria-current="page" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-xs font-bold text-white">1</button>
                <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30">2</button>
                <span class="px-1 text-slate-400" aria-hidden="true">…</span>
                <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30" aria-label="Halaman selanjutnya"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></button>
            </nav>
        </footer>
    </section>
</main>

<script>
  (function () {
    var startInput = document.getElementById('schedule-start');
    var endInput = document.getElementById('schedule-end');
    var typeSelect = document.getElementById('schedule-type');
    var locationInput = document.getElementById('input-lokasi');
    var dateInput = document.getElementById('schedule-date');
    var searchInput = document.getElementById('schedule-search');
    var scheduleForm = document.getElementById('schedule-form');
    var feedback = document.getElementById('schedule-feedback');
    var rows = Array.from(document.querySelectorAll('[data-schedule-row]'));
    var emptyRow = document.getElementById('schedule-empty');
    var countLabel = document.getElementById('schedule-count');
    var formHeading = document.getElementById('form-heading');
    var submitButton = document.getElementById('schedule-submit');
    var cancelEditButton = document.getElementById('cancel-edit');
    var editingScheduleId = null;
    var initialStudent = {
      name: document.getElementById('student-name').value,
      nim: document.getElementById('student-nim').value,
      prodi: document.getElementById('student-prodi').value,
      title: document.getElementById('student-title').value,
      advisor: document.getElementById('student-advisor').value,
      date: dateInput.value
    };

    function updateEndTime() {
      if (!startInput.value) {
        endInput.value = '';
        return;
      }
      var parts = startInput.value.split(':');
      var totalMinutes = (Number(parts[0]) * 60) + Number(parts[1]) + 90;
      var hours = Math.floor(totalMinutes / 60);
      var minutes = totalMinutes % 60;
      endInput.value = String(hours).padStart(2, '0') + ':' + String(minutes).padStart(2, '0');
    }

    function updateLocationPlaceholder() {
      locationInput.placeholder = typeSelect.value === 'seminar'
        ? 'Masukkan link Zoom/Google Meet'
        : 'Masukkan Nama Ruangan';
    }

    function updateCalendarSelection() {
      document.querySelectorAll('[data-calendar-date]').forEach(function (button) {
        var selected = button.dataset.calendarDate === dateInput.value;
        button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        button.classList.toggle('bg-primary', selected);
        button.classList.toggle('font-bold', selected);
        button.classList.toggle('text-white', selected);
        button.classList.toggle('text-slate-700', !selected);
        button.classList.toggle('hover:bg-slate-100', !selected);
      });
    }

    function filterRows() {
      var query = searchInput.value.trim().toLocaleLowerCase('id');
      var visibleCount = 0;
      rows.forEach(function (row) {
        var visible = row.dataset.search.includes(query);
        row.classList.toggle('hidden', !visible);
        if (visible) visibleCount++;
      });
      emptyRow.classList.toggle('hidden', visibleCount > 0);
      countLabel.querySelector('span').textContent = visibleCount;
    }

    function fillScheduleForm(row) {
      editingScheduleId = row.dataset.id;
      document.getElementById('student-name').value = row.dataset.nama;
      document.getElementById('student-nim').value = row.dataset.nim;
      document.getElementById('student-prodi').value = row.dataset.prodi;
      document.getElementById('student-title').value = row.dataset.judul;
      document.getElementById('student-advisor').value = row.dataset.pembimbing;
      dateInput.value = row.dataset.tanggal;
      startInput.value = row.dataset.mulai;
      typeSelect.value = row.dataset.tipe;
      locationInput.value = row.dataset.lokasi;
      formHeading.textContent = 'Edit Jadwal ' + editingScheduleId;
      submitButton.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>Simpan Perubahan';
      cancelEditButton.classList.remove('hidden');
      cancelEditButton.classList.add('flex');
      feedback.classList.add('hidden');
      updateEndTime();
      updateLocationPlaceholder();
      updateCalendarSelection();
      document.getElementById('form-heading').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function resetScheduleForm() {
      editingScheduleId = null;
      document.getElementById('student-name').value = initialStudent.name;
      document.getElementById('student-nim').value = initialStudent.nim;
      document.getElementById('student-prodi').value = initialStudent.prodi;
      document.getElementById('student-title').value = initialStudent.title;
      document.getElementById('student-advisor').value = initialStudent.advisor;
      dateInput.value = initialStudent.date;
      startInput.value = '';
      typeSelect.value = 'seminar';
      locationInput.value = '';
      formHeading.textContent = 'Tambah Jadwal';
      submitButton.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>Tambah Jadwal';
      cancelEditButton.classList.add('hidden');
      cancelEditButton.classList.remove('flex');
      feedback.classList.add('hidden');
      updateEndTime();
      updateLocationPlaceholder();
      updateCalendarSelection();
    }

    startInput.addEventListener('input', updateEndTime);
    typeSelect.addEventListener('change', updateLocationPlaceholder);
    dateInput.addEventListener('change', updateCalendarSelection);
    searchInput.addEventListener('input', filterRows);

    document.querySelectorAll('[data-calendar-date]').forEach(function (button) {
      button.addEventListener('click', function () {
        dateInput.value = button.dataset.calendarDate;
        updateCalendarSelection();
      });
    });

    document.querySelectorAll('[data-edit-schedule]').forEach(function (button) {
      button.addEventListener('click', function () {
        fillScheduleForm(button.closest('[data-schedule-row]'));
      });
    });
    cancelEditButton.addEventListener('click', resetScheduleForm);

    scheduleForm.addEventListener('submit', function (event) {
      event.preventDefault();
      feedback.textContent = editingScheduleId
        ? 'Mockup: perubahan jadwal belum disimpan ke sistem.'
        : 'Mockup: jadwal belum disimpan ke sistem.';
      feedback.classList.remove('hidden');
    });

    updateEndTime();
    updateLocationPlaceholder();
    updateCalendarSelection();
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'mahasiswa-bimbingan';
$title = 'Mahasiswa Bimbingan - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/dosen/mahasiswa-bimbingan'), '/');
require_once __DIR__ . '/../../layout/header.php';

$students = is_array($students ?? null) ? $students : [];
$filters = is_array($filters ?? null) ? $filters : ['q' => '', 'status' => ''];
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? '-'), ENT_QUOTES, 'UTF-8');

$stageConfig = [
    'pengajuan_judul'    => ['label' => 'Pengajuan Judul',    'progress' => 10,  'badge' => 'border-slate-200 bg-slate-100 text-slate-700'],
    'bimbingan_proposal' => ['label' => 'Bimbingan Proposal', 'progress' => 25,  'badge' => 'border-blue-200 bg-blue-50 text-blue-700'],
    'seminar_proposal'   => ['label' => 'Seminar Proposal',   'progress' => 40,  'badge' => 'border-violet-200 bg-violet-50 text-violet-700'],
    'revisi_proposal'    => ['label' => 'Revisi Proposal',    'progress' => 50,  'badge' => 'border-amber-200 bg-amber-50 text-amber-800'],
    'bimbingan_skripsi'  => ['label' => 'Bimbingan Skripsi',  'progress' => 65,  'badge' => 'border-indigo-200 bg-indigo-50 text-indigo-700'],
    'sidang_skripsi'     => ['label' => 'Sidang Skripsi',     'progress' => 80,  'badge' => 'border-purple-200 bg-purple-50 text-purple-700'],
    'revisi_skripsi'     => ['label' => 'Revisi Skripsi',     'progress' => 90,  'badge' => 'border-amber-200 bg-amber-50 text-amber-800'],
    'lulus'              => ['label' => 'Lulus',              'progress' => 100, 'badge' => 'border-emerald-200 bg-emerald-50 text-emerald-700'],
    'tidak_lulus'        => ['label' => 'Tidak Lulus',        'progress' => 0,   'badge' => 'border-red-200 bg-red-50 text-red-700'],
];

$totalStudents = count($students);
$semproCount = 0;
$skripsiCount = 0;
$lulusCount = 0;
foreach ($students as $s) {
    $st = (string) ($s['status_ta'] ?? '');
    if (in_array($st, ['pengajuan_judul', 'bimbingan_proposal', 'seminar_proposal', 'revisi_proposal'], true)) {
        $semproCount++;
    } elseif (in_array($st, ['bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi'], true)) {
        $skripsiCount++;
    } elseif ($st === 'lulus') {
        $lulusCount++;
    }
}
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Header -->
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Daftar Mahasiswa Bimbingan</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau judul tugas akhir, jumlah sesi bimbingan, dan progres tahapan seluruh mahasiswa bimbingan Anda.</p>
        </div>
        <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm sm:self-auto">
            Total mahasiswa: <span class="font-bold text-slate-800"><?= $totalStudents ?></span>
        </div>
    </header>

    <!-- Summary Cards -->
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Ringkasan mahasiswa bimbingan">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Bimbingan</p>
            <p class="mt-2 text-2xl font-bold text-slate-800"><?= $totalStudents ?></p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahap Proposal</p>
            <p class="mt-2 text-2xl font-bold text-blue-700"><?= $semproCount ?></p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahap Skripsi</p>
            <p class="mt-2 text-2xl font-bold text-primary"><?= $skripsiCount ?></p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Lulus</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700"><?= $lulusCount ?></p>
        </div>
    </section>

    <!-- Filter dan Pencarian -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <form method="GET" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa atau judul</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input id="filter-q" name="q" type="search" value="<?= $escape($filters['q'] ?? '') ?>" placeholder="Cari nama mahasiswa, NIM, atau judul tugas akhir..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <div class="w-full sm:w-56 sm:shrink-0">
                <select id="filter-status" name="status" aria-label="Filter tahap tugas akhir" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua Tahapan</option>
                    <?php foreach ($stageConfig as $slug => $cfg): ?>
                        <option value="<?= $escape($slug) ?>" <?= ($filters['status'] ?? '') === $slug ? 'selected' : '' ?>><?= $escape($cfg['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-2 sm:shrink-0">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 sm:flex-none">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    Filter
                </button>
                <?php if (($filters['q'] ?? '') !== '' || ($filters['status'] ?? '') !== ''): ?>
                    <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Mahasiswa Bimbingan -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar mahasiswa bimbingan">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Mahasiswa</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Judul &amp; Jenis Topik</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Bimbingan ACC</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Tahap &amp; Progres</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center">
                                <svg class="mx-auto mb-3 h-12 w-12 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                <p class="text-sm font-semibold text-slate-600">Belum ada mahasiswa bimbingan.</p>
                                <p class="mt-1 text-xs text-slate-400">Mahasiswa yang telah Anda setujui sebagai pembimbing akan muncul di sini.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $index => $row): ?>
                            <?php
                            $statusTa = (string) ($row['status_ta'] ?? 'pengajuan_judul');
                            $cfg = $stageConfig[$statusTa] ?? ['label' => ucwords(str_replace('_', ' ', $statusTa)), 'progress' => 10, 'badge' => 'border-slate-200 bg-slate-100 text-slate-700'];
                            $isTopikDosen = in_array((string) ($row['topik_type'] ?? ''), ['topik_dosen', 'judul_dosen'], true);
                            $semproAcc = (int) ($row['sempro_bimbingan_count'] ?? 0);
                            $minSempro = max(1, (int) ($row['min_sempro_bimbingan'] ?? 8));
                            $skripsiAcc = (int) ($row['skripsi_bimbingan_count'] ?? 0);
                            $tahunStr = !empty($row['tahun_akademik'])
                                ? $row['tahun_akademik'] . (!empty($row['tahun_semester']) ? ' / ' . ucfirst((string) $row['tahun_semester']) : '')
                                : '-';
                            ?>
                            <tr class="transition-colors hover:bg-slate-50/50">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($row['nama_lengkap'] ?? '-') ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($row['nim'] ?? '-') ?></p>
                                    <p class="mt-0.5 text-xs text-slate-400"><?= $escape($row['nama_prodi'] ?? '-') ?><?= !empty($row['kelas']) ? ' (' . $escape($row['kelas']) . ')' : '' ?></p>
                                </td>
                                <td class="max-w-md px-5 py-4">
                                    <p class="font-medium leading-relaxed text-slate-800"><?= $escape($row['judul'] ?? '-') ?></p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                                        <span class="inline-flex rounded-md border px-2 py-0.5 font-semibold <?= $isTopikDosen ? 'border-purple-200 bg-purple-50 text-purple-700' : 'border-slate-200 bg-slate-50 text-slate-600' ?>">
                                            <?= $isTopikDosen ? 'Topik Dosen' : 'Judul Sendiri' ?>
                                        </span>
                                        <span class="text-slate-400">TA: <?= $escape($tahunStr) ?></span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs">
                                    <div class="space-y-1">
                                        <p class="text-slate-600">
                                            Proposal: <span class="font-bold <?= $semproAcc >= $minSempro ? 'text-emerald-700' : 'text-slate-800' ?>"><?= $semproAcc ?>/<?= $minSempro ?></span>
                                        </p>
                                        <p class="text-slate-600">
                                            Skripsi: <span class="font-bold <?= $skripsiAcc >= 10 ? 'text-emerald-700' : 'text-slate-800' ?>"><?= $skripsiAcc ?>/10</span>
                                        </p>
                                    </div>
                                </td>
                                <td class="min-w-48 px-5 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $cfg['badge'] ?>">
                                        <?= $escape($cfg['label']) ?>
                                    </span>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full <?= $statusTa === 'tidak_lulus' ? 'bg-red-500' : ($statusTa === 'lulus' ? 'bg-emerald-500' : 'bg-primary') ?>" style="width: <?= (int) $cfg['progress'] ?>%"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-slate-500"><?= (int) $cfg['progress'] ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

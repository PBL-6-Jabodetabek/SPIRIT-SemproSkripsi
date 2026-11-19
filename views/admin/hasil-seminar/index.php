<?php
$page = 'hasil-seminar';
$title = 'Rekap Hasil Seminar - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$results = [
    ['nama' => 'Bagas Wicaksono', 'nim' => '2307411001', 'judul' => 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Web', 'jadwal' => '23 Nov 2026 · 09.00 WIB', 'nilai' => 425, 'status' => 'Lulus dengan Revisi', 'tahun' => '2026/2027', 'catatan' => 'Perjelas rumusan masalah pada Bab I dan lengkapi sumber primer.'],
    ['nama' => 'Nadia Putri', 'nim' => '2307411008', 'judul' => 'Analisis Sentimen Ulasan Layanan Akademik', 'jadwal' => '21 Nov 2026 · 13.00 WIB', 'nilai' => 380, 'status' => 'Tidak Lulus', 'tahun' => '2026/2027', 'catatan' => 'Perkuat landasan teori dan sesuaikan metode pengujian dengan tujuan penelitian.'],
    ['nama' => 'Rizky Pratama', 'nim' => '2207411012', 'judul' => 'Aplikasi Monitoring Bimbingan Tugas Akhir', 'jadwal' => '18 Nov 2026 · 10.00 WIB', 'nilai' => 445, 'status' => 'Lulus dengan Revisi', 'tahun' => '2026/2027', 'catatan' => 'Tambahkan penjelasan batasan sistem dan dokumentasi alur utama.'],
    ['nama' => 'Siti Rahmawati', 'nim' => '2207411020', 'judul' => 'Klasifikasi Dokumen Akademik Menggunakan NLP', 'jadwal' => '12 Okt 2026 · 09.00 WIB', 'nilai' => 410, 'status' => 'Lulus dengan Revisi', 'tahun' => '2025/2026', 'catatan' => 'Jelaskan proses prapemrosesan data dan alasan pemilihan model.'],
];
$statusClass = static fn (string $status): string => $status === 'Lulus dengan Revisi' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800';
$academicYears = array_values(array_unique(array_column($results, 'tahun')));
?>

<!-- Struktur: judul dan filter tahun akademik, tabel rekap hasil, lalu modal detail hasil. -->
<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div><p class="text-xs font-semibold uppercase tracking-wider text-primary">Administrasi Akademik</p><h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Rekap Hasil Seminar</h1><p class="mt-1 text-sm text-slate-500">Pantau hasil Seminar Proposal lintas tahun akademik.</p></div>
        <span class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm"><svg class="h-4 w-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg><?= count($results) ?> hasil seminar</span>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Filter hasil seminar">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div><h2 class="text-sm font-bold text-slate-800">Filter Data</h2><p class="mt-1 text-xs text-slate-500">Pilih tahun akademik untuk membatasi daftar hasil.</p></div>
            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-end">
                <div class="w-full sm:w-64"><label for="filter-academic-year" class="mb-1 block text-xs font-semibold text-slate-600">Tahun Akademik</label><select id="filter-academic-year" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><option value="">Semua Tahun Akademik</option><?php foreach ($academicYears as $year): ?><option value="<?= $escape($year) ?>"><?= $escape($year) ?></option><?php endforeach; ?></select></div>
                <button id="reset-year-filter" type="button" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/40">Reset</button>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="admin-results-heading">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"><div><h2 id="admin-results-heading" class="text-base font-bold text-slate-800">Daftar Hasil Seminar Proposal</h2><p class="mt-1 text-sm text-slate-500">Nilai akhir dan status mahasiswa per sesi seminar.</p></div><p class="text-xs text-slate-500">Menampilkan <strong id="result-count" class="text-slate-700"><?= count($results) ?></strong> data</p></div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500"><tr><th scope="col" class="w-14 px-4 py-3.5 text-center font-semibold">No</th><th scope="col" class="min-w-48 px-5 py-3.5 font-semibold">Nama Mahasiswa</th><th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul Skripsi</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Jadwal</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Tahun Akademik</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right font-semibold">Nilai Akhir</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Status</th><th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th></tr></thead>
                <tbody id="admin-results-body" class="divide-y divide-slate-100">
                    <?php foreach ($results as $index => $row): ?>
                        <tr data-admin-result data-year="<?= $escape($row['tahun']) ?>" data-search="<?= $escape(mb_strtolower($row['nama'] . ' ' . $row['nim'] . ' ' . $row['judul'])) ?>" class="transition-colors hover:bg-slate-50/70">
                            <td class="px-4 py-4 text-center text-slate-500"><?= $index + 1 ?></td><td class="px-5 py-4"><p class="font-semibold text-slate-800"><?= $escape($row['nama']) ?></p><p class="mt-0.5 text-xs text-slate-500"><?= $escape($row['nim']) ?></p></td><td class="max-w-sm px-5 py-4 font-medium leading-relaxed text-slate-700"><?= $escape($row['judul']) ?></td><td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $escape($row['jadwal']) ?></td><td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $escape($row['tahun']) ?></td><td class="whitespace-nowrap px-5 py-4 text-right font-bold tabular-nums text-slate-800"><?= (int) $row['nilai'] ?> <span class="font-normal text-slate-400">/ 500</span></td><td class="px-5 py-4"><span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $statusClass($row['status']) ?>"><?= $escape($row['status']) ?></span></td>
                            <td class="whitespace-nowrap px-5 py-4 text-right"><button type="button" data-admin-detail data-name="<?= $escape($row['nama']) ?>" data-nim="<?= $escape($row['nim']) ?>" data-title="<?= $escape($row['judul']) ?>" data-schedule="<?= $escape($row['jadwal']) ?>" data-score="<?= (int) $row['nilai'] ?>" data-status="<?= $escape($row['status']) ?>" data-year="<?= $escape($row['tahun']) ?>" data-note="<?= $escape($row['catatan']) ?>" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>Lihat Detail</button></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="admin-results-empty" class="hidden"><td colspan="8" class="px-6 py-12 text-center text-sm text-slate-500">Tidak ada hasil pada tahun akademik yang dipilih.</td></tr>
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-200 px-5 py-4 text-xs text-slate-500 sm:px-6">Data pada halaman ini merupakan contoh untuk pratinjau UI.</footer>
    </section>
</main>

<div id="admin-result-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="admin-result-modal-title" aria-hidden="true">
    <button type="button" data-close-admin-modal class="absolute inset-0 cursor-default bg-slate-900/50" aria-label="Tutup detail hasil"></button>
    <section class="relative z-10 max-h-screen w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-xl">
        <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6"><div><p class="text-xs font-semibold uppercase tracking-wider text-primary">Detail Hasil Seminar</p><h2 id="admin-result-modal-title" class="mt-1 text-lg font-bold text-slate-800">Hasil Mahasiswa</h2></div><button type="button" data-close-admin-modal class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/40" aria-label="Tutup"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg></button></header>
        <div class="space-y-5 p-5 sm:p-6"><dl class="grid grid-cols-1 gap-4 sm:grid-cols-2"><div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Mahasiswa</dt><dd id="admin-modal-name" class="mt-1 text-sm font-semibold text-slate-800"></dd></div><div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">NIM</dt><dd id="admin-modal-nim" class="mt-1 text-sm font-semibold text-slate-800"></dd></div><div class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul</dt><dd id="admin-modal-title" class="mt-1 text-sm leading-relaxed text-slate-700"></dd></div><div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jadwal Seminar</dt><dd id="admin-modal-schedule" class="mt-1 text-sm text-slate-700"></dd></div><div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Akademik</dt><dd id="admin-modal-year" class="mt-1 text-sm text-slate-700"></dd></div><div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nilai Akhir</dt><dd id="admin-modal-score" class="mt-1 text-sm font-bold tabular-nums text-slate-800"></dd></div><div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status</dt><dd id="admin-modal-status" class="mt-1 text-sm font-semibold text-slate-800"></dd></div></dl><div><h3 class="text-sm font-bold text-slate-800">Catatan Revisi</h3><p id="admin-modal-note" class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-700"></p></div></div>
    </section>
</div>

<script>
    (() => {
        const modal = document.getElementById('admin-result-modal');
        let previousFocus = null;
        document.querySelectorAll('[data-admin-detail]').forEach((button) => button.addEventListener('click', () => {
            previousFocus = button;
            const data = button.dataset;
            document.getElementById('admin-modal-name').textContent = data.name;
            document.getElementById('admin-modal-nim').textContent = data.nim;
            document.getElementById('admin-modal-title').textContent = data.title;
            document.getElementById('admin-modal-schedule').textContent = data.schedule;
            document.getElementById('admin-modal-year').textContent = data.year;
            document.getElementById('admin-modal-score').textContent = `${data.score} / 500`;
            document.getElementById('admin-modal-status').textContent = data.status;
            document.getElementById('admin-modal-note').textContent = data.note;
            modal.classList.remove('hidden'); modal.classList.add('flex'); modal.setAttribute('aria-hidden', 'false'); document.body.classList.add('overflow-hidden');
            modal.querySelector('button[aria-label="Tutup"]')?.focus();
        }));
        const closeModal = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); modal.setAttribute('aria-hidden', 'true'); document.body.classList.remove('overflow-hidden'); previousFocus?.focus(); };
        modal.querySelectorAll('[data-close-admin-modal]').forEach((button) => button.addEventListener('click', closeModal));
        modal.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeModal(); });

        const yearFilter = document.getElementById('filter-academic-year');
        const rows = Array.from(document.querySelectorAll('[data-admin-result]'));
        const emptyRow = document.getElementById('admin-results-empty');
        const count = document.getElementById('result-count');
        const applyFilter = () => {
            let visible = 0;
            rows.forEach((row) => { const match = !yearFilter.value || row.dataset.year === yearFilter.value; row.classList.toggle('hidden', !match); if (match) visible++; });
            emptyRow.classList.toggle('hidden', visible > 0);
            count.textContent = String(visible);
        };
        yearFilter.addEventListener('change', applyFilter);
        document.getElementById('reset-year-filter').addEventListener('click', () => { yearFilter.value = ''; applyFilter(); });
    })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

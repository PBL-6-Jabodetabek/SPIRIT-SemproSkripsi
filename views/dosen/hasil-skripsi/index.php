<?php
$page = 'hasil-skripsi';
$title = 'Rekapitulasi Hasil Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$results = is_array($results ?? null) ? $results : [];
$statusClass = static fn (string $status): string => $status === 'Lulus dengan Revisi'
    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
    : ($status === 'Tidak Lulus' ? 'border-red-200 bg-red-50 text-red-800' : 'border-slate-200 bg-slate-100 text-slate-600');
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Sidang Skripsi</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Hasil Sidang Skripsi Mahasiswa</h1>
            <p class="mt-1 text-sm text-slate-500">Lihat rekapitulasi hasil penilaian dan catatan revisi mahasiswa yang Anda uji.</p>
        </div>
        <span class="inline-flex w-fit items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm">
            Total hasil: <strong class="ml-1 text-slate-800"><?= count($results) ?></strong>
        </span>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="result-table-heading">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 id="result-table-heading" class="text-base font-bold text-slate-800">Rekapitulasi Hasil Sidang</h2>
                <p class="mt-1 text-sm text-slate-500">Hasil ditampilkan setelah Ketua Penguji menutup sesi sidang.</p>
            </div>
            <form method="GET" action="<?= BASE_URL ?>/dosen/skripsi/hasil" class="w-full sm:max-w-xs">
                <label class="relative block w-full">
                    <span class="sr-only">Cari mahasiswa atau judul skripsi</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
                    <input id="q" name="q" type="search" value="<?= $escape($search ?? '') ?>" placeholder="Cari nama atau judul..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </label>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="min-w-48 px-5 py-3.5 font-semibold">Nama Mahasiswa</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul Skripsi</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Jadwal</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right font-semibold">Nilai Akhir</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="min-w-48 px-5 py-3.5 font-semibold">Catatan Revisi</th>
                        <th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($results)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-sm text-slate-500">
                                Tidak ada data hasil sidang skripsi yang ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($results as $index => $row): ?>
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-4 py-4 text-center text-slate-500"><?= $index + 1 ?></td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($row['nama']) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= $escape($row['nim']) ?></p>
                                </td>
                                <td class="max-w-sm px-5 py-4 font-medium leading-relaxed text-slate-700"><?= $escape($row['judul']) ?></td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $escape($row['jadwal']) ?></td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-bold tabular-nums text-slate-800">
                                    <?= (float) $row['nilai'] ?>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $statusClass($row['status']) ?>">
                                        <?= $escape($row['status']) ?>
                                    </span>
                                </td>
                                <td class="max-w-xs px-5 py-4 text-xs text-slate-600">
                                    <?= !empty($row['catatan']) && $row['catatan'] !== '-' ? $escape($row['catatan']) : '<span class="italic text-slate-400">Tidak ada catatan</span>' ?>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="<?= BASE_URL ?>/dosen/skripsi/penjadwalan/<?= rawurlencode($row['jadwal_id']) ?>/nilai" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        Detail Nilai
                                    </a>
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

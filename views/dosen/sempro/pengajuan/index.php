<?php
$page = 'pengajuan-sempro';
$title = 'Pengajuan Maju Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../../layout/header.php';

$requests = $requests ?? [];
$escape = static fn ($value): string => htmlspecialchars((string)    ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pengajuan Maju Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau kesiapan mahasiswa bimbingan sebelum menyetujui pengajuan seminar.</p>
        </div>
        <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm sm:self-auto">Total pengajuan: <span class="font-bold text-slate-800"><?= count($requests) ?></span></div>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="info-title">
        <h2 id="info-title" class="text-sm font-bold text-slate-800">Tinjauan Pembimbing</h2>
        <p class="mt-1 text-sm leading-relaxed text-slate-600">Persetujuan ini merupakan tahap awal. Setelah disetujui dan seluruh verifikasi sistem selesai, mahasiswa dapat melanjutkan ke pendaftaran jadwal seminar. Jika ditolak, tindak lanjut dilakukan mahasiswa dan pembimbing di luar sistem.</p>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar pengajuan mahasiswa">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Mahasiswa</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Judul Proposal</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Tanggal Pengajuan</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="w-32 px-6 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="6" class="px-6 py-14 text-center">
                            <svg class="mx-auto mb-3 h-12 w-12 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path></svg>
                            <p class="text-sm font-semibold text-slate-600">Belum ada pengajuan seminar proposal.</p>
                            <p class="mt-1 text-xs text-slate-400">Pengajuan mahasiswa akan ditampilkan di sini.</p>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $index => $request): ?>
                            <tr class="transition-colors hover:bg-slate-50/50">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                <td class="px-6 py-4"><p class="font-semibold text-slate-800"><?= $escape($request['nama']) ?></p><p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($request['nim']) ?></p></td>
                                <td class="max-w-sm px-6 py-4 text-slate-700"><?= $escape($request['judul']) ?></td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600"><?= $escape($request['tanggal']) ?></td>
                                <?php $statusClass = ($request['status'] ?? '') === 'Disetujui' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800'; ?>
                                <td class="px-6 py-4"><span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $statusClass ?>"><?= $escape($request['status']) ?></span></td>
                                <td class="whitespace-nowrap px-6 py-4 text-right"><a href="<?= BASE_URL ?>/dosen/sempro/pengajuan/<?= urlencode((string) $request['id']) ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">Tinjau</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../../../layout/footer.php'; ?>

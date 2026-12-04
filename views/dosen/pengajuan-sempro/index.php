<?php
$page = 'pengajuan-sempro';
$title = 'Pengajuan Maju Seminar Proposal - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/dosen/sempro/pengajuan'), '/');
require_once __DIR__ . '/../../layout/header.php';

$requests = is_array($requests ?? null) ? $requests : [];
$filters = is_array($filters ?? null) ? $filters : ['nama' => '', 'status' => ''];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

$statusBadgeClass = static function (string $statusKey): string {
    return match ($statusKey) {
        'disetujui', 'terdaftar' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'ditolak'                => 'border-red-200 bg-red-50 text-red-800',
        'ulang'                  => 'border-orange-200 bg-orange-50 text-orange-800',
        'menunggu'               => 'border-amber-200 bg-amber-50 text-amber-800',
        default                  => 'border-slate-200 bg-slate-100 text-slate-700',
    };
};
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <p><?= $escape($success) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <p><?= $escape($error) ?></p>
        </div>
    <?php endif; ?>

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pengajuan Maju Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau kesiapan mahasiswa bimbingan sebelum menyetujui pengajuan seminar proposal.</p>
        </div>
        <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm sm:self-auto">
            Total pengajuan: <span class="font-bold text-slate-800"><?= count($requests) ?></span>
        </div>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="info-title">
        <h2 id="info-title" class="text-sm font-bold text-slate-800">Tinjauan Pembimbing</h2>
        <p class="mt-1 text-sm leading-relaxed text-slate-600">Persetujuan ini merupakan tahap persetujuan pembimbing. Setelah disetujui dan seluruh verifikasi sistem selesai, mahasiswa dapat melanjutkan ke pendaftaran seminar proposal. Jika ditolak, tindak lanjut proses dilakukan mahasiswa dan pembimbing di luar sistem. Apabila hasil seminar proposal sebelumnya ditolak penguji, mahasiswa wajib mengulang seluruh proses (bimbingan n + 1, unggah draft proposal terbaru, dan pengajuan ulang ke pembimbing).</p>
    </section>

    <!-- Filter dan Pencarian -->
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="get" action="<?= BASE_URL . $baseRoute ?>" class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari mahasiswa atau judul</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input id="filter-nama" name="nama" type="search" value="<?= $escape($filters['nama'] ?? '') ?>" placeholder="Cari nama mahasiswa, NIM, atau judul proposal..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <select id="filter-status" name="status" aria-label="Filter status" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-56 sm:shrink-0">
                <option value="">Semua Status</option>
                <option value="menunggu" <?= ($filters['status'] ?? '') === 'menunggu' ? 'selected' : '' ?>>Menunggu Tinjauan</option>
                <option value="disetujui" <?= ($filters['status'] ?? '') === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="terdaftar" <?= ($filters['status'] ?? '') === 'terdaftar' ? 'selected' : '' ?>>Sudah Daftar Seminar</option>
                <option value="ditolak" <?= ($filters['status'] ?? '') === 'ditolak' ? 'selected' : '' ?>>Ditolak Pembimbing</option>
                <option value="ulang" <?= ($filters['status'] ?? '') === 'ulang' ? 'selected' : '' ?>>Perlu Pengajuan Ulang</option>
            </select>
            <div class="flex justify-end gap-2 sm:shrink-0">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 sm:flex-none">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    Filter
                </button>
                <?php if (($filters['nama'] ?? '') !== '' || ($filters['status'] ?? '') !== ''): ?>
                    <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar pengajuan mahasiswa">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Mahasiswa</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Judul Proposal</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Bimbingan</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Tanggal Pengajuan</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="w-32 px-6 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <svg class="mx-auto mb-3 h-12 w-12 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path></svg>
                                <p class="text-sm font-semibold text-slate-600">Belum ada pengajuan seminar proposal.</p>
                                <p class="mt-1 text-xs text-slate-400">Pengajuan mahasiswa bimbingan akan ditampilkan di sini.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $index => $request): ?>
                            <?php $statusKey = (string) ($request['status_key'] ?? 'menunggu'); ?>
                            <tr class="transition-colors hover:bg-slate-50/50">
                                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-800"><?= $escape($request['nama']) ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($request['nim']) ?></p>
                                    <?php if (!empty($request['pernah_ditolak'])): ?>
                                        <span class="mt-1 inline-flex rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                            Pengajuan Ulang (<?= (int) $request['jumlah_penolakan'] ?>x Ditolak)
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="max-w-sm px-6 py-4 text-slate-700"><?= $escape($request['judul']) ?></td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs font-semibold <?= !empty($request['bimbingan_cukup']) ? 'text-emerald-700' : 'text-amber-700' ?>">
                                    <?= (int) $request['jumlah_bimbingan'] ?> / <?= (int) $request['min_bimbingan'] ?> kali
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600"><?= $escape($request['tanggal']) ?></td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $statusBadgeClass($statusKey) ?>">
                                        <?= $escape($request['status']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode((string) $request['id']) ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <span>Tinjau</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>


<?php
$page = 'lokasi';
$lokasi = $lokasi ?? [];
$namaLokasi = (string) ($lokasi['nama'] ?? 'Lokasi');
$title = 'Detail Lokasi - ' . htmlspecialchars($namaLokasi);
require_once __DIR__ . '/../../layout/header.php';
$display = static function ($value): string {
    return $value === null || $value === '' ? '-' : htmlspecialchars((string) $value);
};
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Navigasi dan aksi halaman -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL ?>/admin/lokasi" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Daftar Lokasi</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/lokasi/<?= urlencode((string) ($lokasi['id'] ?? '')) ?>/edit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
            Edit Lokasi
        </a>
    </header>

    <!-- Ringkasan lokasi -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:items-start sm:text-left">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-primary/20 bg-primary/10 text-xl font-bold text-primary" aria-hidden="true">LO</div>
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-bold tracking-tight text-slate-800"><?= $display($namaLokasi) ?></h1>
                <p class="mt-1.5 text-sm text-slate-500">Lokasi <?= $display($lokasi['tipe'] ?? null) ?> untuk seminar atau sidang</p>
            </div>
        </div>
    </section>

    <!-- Informasi detail -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 class="text-base font-bold text-slate-800">Identitas Lokasi</h2></div>
            <dl class="space-y-4">
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nama Lokasi</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($namaLokasi) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tipe Lokasi</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($lokasi['tipe'] ?? null) ?></dd></div>
            </dl>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 class="text-base font-bold text-slate-800">Link / Keterangan</h2></div>
            <dl>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Informasi Tambahan</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">
                        <?php if (($lokasi['tipe'] ?? '') === 'Online' && !empty($lokasi['keterangan'])): ?>
                            <a href="<?= htmlspecialchars($lokasi['keterangan'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-primary underline decoration-primary/40 underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-sm">
                                <?= $display($lokasi['keterangan']) ?> <span aria-hidden="true">↗</span><span class="sr-only">(terbuka di tab baru)</span>
                            </a>
                        <?php else: ?>
                            <?= $display($lokasi['keterangan'] ?? null) ?>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'lokasi';
$lokasi = $lokasi ?? [];
$id = (int)($id ?? ($lokasi['id'] ?? 0));
$gedung = (string)($lokasi['gedung'] ?? '-');
$ruangan = (string)($lokasi['ruangan'] ?? '-');
$jenisPelaksanaan = strtolower((string)($lokasi['jenis_pelaksanaan'] ?? 'daring'));
$link = $lokasi['link'] ?? null;
$title = 'Detail Lokasi - ' . htmlspecialchars($gedung . ' ' . $ruangan);
require_once __DIR__ . '/../../layout/header.php';

$display = static function ($value): string {
    return $value === null || $value === '' ? '-' : htmlspecialchars((string) $value);
};

$displayDate = static function ($value): string {
    if ($value === null || $value === '') {
        return '-';
    }
    $ts = strtotime((string) $value);
    if ($ts === false) {
        return htmlspecialchars((string) $value);
    }
    return htmlspecialchars(date('d M Y H:i', $ts));
};
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Navigasi dan aksi halaman -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL ?>/admin/lokasi" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Daftar Lokasi</span>
        </a>

        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL ?>/admin/lokasi/<?= $id ?>/edit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                <span>Edit Lokasi</span>
            </a>

            <?php if (empty($isReferenced)): ?>
                <form action="<?= BASE_URL ?>/admin/lokasi/<?= $id ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus lokasi ini?')" class="inline">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-300 bg-white px-4 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                        <span>Hapus</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <!-- Flash Notifications -->
    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2 shadow-sm">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2 shadow-sm">
            <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Ringkasan lokasi -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:items-start sm:text-left">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-primary/20 bg-primary/10 text-xl font-bold text-primary" aria-hidden="true">
                <?= htmlspecialchars(strtoupper(substr($gedung, 0, 2))) ?>
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-bold tracking-tight text-slate-800"><?= $display($gedung . ' - ' . $ruangan) ?></h1>
                <p class="mt-1.5 text-sm text-slate-500">
                    Pelaksanaan: <span class="font-semibold text-slate-700"><?= $jenisPelaksanaan === 'daring' ? 'Daring (Online)' : 'Luring (Tatap Muka)' ?></span> untuk seminar atau sidang
                </p>
            </div>
        </div>
    </section>

    <!-- Informasi detail -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-800">Identitas Lokasi</h2>
            </div>
            <dl class="space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Gedung</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($gedung) ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Ruangan</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($ruangan) ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jenis Pelaksanaan</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-800">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $jenisPelaksanaan === 'daring' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $jenisPelaksanaan === 'daring' ? 'bg-blue-500' : 'bg-emerald-500' ?>"></span>
                            <?= $jenisPelaksanaan === 'daring' ? 'Daring' : 'Luring' ?>
                        </span>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-800">Tautan & Waktu</h2>
            </div>
            <dl class="space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Link Rapat / Keterangan</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">
                        <?php if (!empty($link)): ?>
                            <?php $linkScheme = strtolower((string) parse_url((string) $link, PHP_URL_SCHEME)); ?>
                            <?php if (in_array($linkScheme, ['http', 'https'], true)): ?>
                                <a href="<?= htmlspecialchars((string)$link, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-primary underline decoration-primary/40 underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-sm">
                                    <?= $display($link) ?> <span aria-hidden="true">↗</span>
                                </a>
                            <?php else: ?>
                                <span><?= htmlspecialchars((string)$link, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-slate-400">-</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dibuat</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-800"><?= $displayDate($lokasi['created_at'] ?? null) ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Diperbarui</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-800"><?= $displayDate($lokasi['updated_at'] ?? null) ?></dd>
                </div>
            </dl>
            <?php if (!empty($isReferenced)): ?>
                <p class="mt-5 text-xs text-amber-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200">
                    Lokasi ini sedang digunakan dalam jadwal seminar/sidang aktif dan tidak dapat dihapus.
                </p>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

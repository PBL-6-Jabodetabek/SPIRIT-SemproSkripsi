<?php
$page = 'topik';
$topik = is_array($topik ?? null) ? $topik : [];
$namaDosen = trim((!empty($topik['gelar_depan']) ? $topik['gelar_depan'] . ' ' : '') . ($topik['nama_lengkap'] ?? '') . (!empty($topik['gelar_belakang']) ? ', ' . $topik['gelar_belakang'] : ''));
$tahun = isset($topik['tahun_akademik']) ? (string) $topik['tahun_akademik'] : '-';
$tahunAkademik = $tahun . '/' . (isset($topik['tahun_akademik']) ? ((int) $topik['tahun_akademik'] + 1) : '-') . ' · ' . ucfirst((string) ($topik['semester_akademik'] ?? '-'));
$topikId = (string) ($topik['id'] ?? '');
$topikTitle = (string) ($topik['judul'] ?? 'Topik Dosen');
$title = 'Detail Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$formatDate = static function ($value): string {
    if (empty($value)) return '-';
    try {
        return (new DateTimeImmutable((string) $value))->format('d M Y, H:i');
    } catch (Throwable $e) {
        return (string) $value;
    }
};
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <div class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL ?>/admin/dosen/topik" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition-colors hover:text-primary">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
            <span>Kembali ke Daftar Topik Dosen</span>
        </a>
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL ?>/admin/dosen/topik/<?= rawurlencode($topikId) ?>/edit" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                Edit Topik
            </a>
            <form action="<?= BASE_URL ?>/admin/dosen/topik/<?= rawurlencode($topikId) ?>/delete" method="POST" data-confirm="Hapus topik <?= htmlspecialchars($topikTitle, ENT_QUOTES, 'UTF-8') ?>?">
                <?= Auth::csrfField() ?>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-red-300 bg-white px-4 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                    Hapus Topik
                </button>
            </form>
        </div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:items-start sm:text-left">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-xl font-bold text-primary">TD</div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Detail Topik Dosen</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-800"><?= htmlspecialchars($topikTitle) ?></h1>
                <div class="mt-2 flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm text-slate-500 sm:justify-start">
                    <span>Dosen: <strong class="font-semibold text-slate-700"><?= htmlspecialchars($namaDosen !== '' ? $namaDosen : '-') ?></strong></span>
                    <span class="hidden text-slate-300 sm:inline">•</span>
                    <span>Tahun Akademik: <strong class="font-semibold text-slate-700"><?= htmlspecialchars($tahunAkademik) ?></strong></span>
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 class="text-base font-bold text-slate-800">Identitas Topik</h2></div>
            <dl class="space-y-3">
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Topik</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars($topikTitle) ?></dd></div>
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars($namaDosen !== '' ? $namaDosen : '-') ?></dd></div>
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">NIP</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars((string) ($topik['nip'] ?? '-')) ?></dd></div>
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">NIDN</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars((string) ($topik['nidn'] ?? '-')) ?></dd></div>
                <div><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Program Studi</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars((string) ($topik['nama_prodi'] ?? '-')) ?></dd></div>
            </dl>
        </section>

        <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 class="text-base font-bold text-slate-800">Informasi Akademik &amp; Kuota</h2></div>
            <dl class="space-y-3">
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Akademik</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars($tahunAkademik) ?><?php if (array_key_exists('ta_is_active', $topik)): ?><span class="ml-2 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold <?= !empty($topik['ta_is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>"><?= !empty($topik['ta_is_active']) ? 'Aktif' : 'Nonaktif' ?></span><?php endif; ?></dd></div>
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Minimum</dt><dd class="text-sm font-medium text-slate-800"><?= isset($topik['kuota_min']) ? (int) $topik['kuota_min'] . ' mahasiswa' : '-' ?></dd></div>
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Maksimum</dt><dd class="text-sm font-medium text-slate-800"><?= isset($topik['kuota_max']) ? (int) $topik['kuota_max'] . ' mahasiswa' : '-' ?></dd></div>
                <div class="border-b border-slate-100 pb-3"><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Dibuat</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars($formatDate($topik['created_at'] ?? null)) ?></dd></div>
                <div><dt class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Diperbarui</dt><dd class="text-sm font-medium text-slate-800"><?= htmlspecialchars($formatDate($topik['updated_at'] ?? null)) ?></dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:col-span-2">
            <div class="mb-4 border-b border-slate-100 pb-4"><h2 class="text-base font-bold text-slate-800">Uraian Topik</h2></div>
            <p class="whitespace-pre-line text-sm leading-6 text-slate-700"><?= htmlspecialchars((string) ($topik['uraian'] ?? '-')) ?></p>
        </section>
    </div>
</div>

<script>
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'mahasiswa-topik-dosen';
$title = 'Detail Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$topic = is_array($topic ?? null) ? $topic : [];
$hasSubmitted = !empty($hasSubmitted);
$lecturer = trim((!empty($topic['gelar_depan']) ? $topic['gelar_depan'] . ' ' : '') . (string) ($topic['nama_lengkap'] ?? '') . (!empty($topic['gelar_belakang']) ? ', ' . $topic['gelar_belakang'] : ''));
$academicYear = (string) ($topic['tahun'] ?? '-') . ' / ' . ucfirst((string) ($topic['semester'] ?? '-'));
$quotaMin = isset($topic['kuota_min']) ? (int) $topic['kuota_min'] : null;
$quotaMax = isset($topic['kuota_max']) ? (int) $topic['kuota_max'] : null;
$quotaUsed = isset($topic['kuota_terisi']) ? (int) $topic['kuota_terisi'] : null;
?>

<main class="mx-auto max-w-6xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL ?>/mahasiswa/dosen/topik" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="Kembali ke daftar topik">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            </a>
            <div><h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Detail Topik</h1><p class="mt-1 text-sm text-slate-500">Informasi topik penelitian yang ditawarkan dosen.</p></div>
        </div>
        <?php if (!$hasSubmitted): ?>
            <a href="<?= BASE_URL ?>/mahasiswa/pengajuan-judul?topik_dosen_id=<?= rawurlencode((string) ($topic['id'] ?? '')) ?>" class="inline-flex items-center justify-center gap-2 self-start rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 sm:self-auto"><span aria-hidden="true">+</span>Pilih Topik</a>
        <?php else: ?>
            <span class="inline-flex items-center self-start rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-500 sm:self-auto">Topik tidak dapat dipilih setelah pengajuan dikirim</span>
        <?php endif; ?>
    </header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2" aria-labelledby="topic-info-heading">
            <div class="border-b border-slate-100 pb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Informasi Topik</p>
                <h2 id="topic-info-heading" class="mt-2 text-xl font-bold leading-snug text-slate-800"><?= htmlspecialchars((string) ($topic['judul'] ?? 'Topik Dosen')) ?></h2>
                <p class="mt-2 text-sm text-slate-500">Tahun Akademik <span class="font-semibold text-slate-700"><?= htmlspecialchars($academicYear) ?></span></p>
            </div>
            <div class="mt-5">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Uraian Topik</h3>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600"><?= htmlspecialchars((string) ($topic['uraian'] ?? '-')) ?></p>
            </div>
        </section>

        <aside class="space-y-6 lg:col-span-1">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="lecturer-heading">
                <div class="border-b border-slate-100 pb-4"><h2 id="lecturer-heading" class="text-base font-bold text-slate-800">Dosen Pengampu</h2></div>
                <dl class="mt-4 space-y-4">
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Dosen</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= htmlspecialchars($lecturer !== '' ? $lecturer : '-') ?></dd></div>
                    <div class="border-t border-slate-100 pt-4"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Program Studi</dt><dd class="mt-1 text-sm font-medium text-slate-700"><?= htmlspecialchars((string) ($topic['nama_prodi'] ?? '-')) ?></dd></div>
                    <div class="border-t border-slate-100 pt-4"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">NIP / NIDN</dt><dd class="mt-1 text-sm font-medium text-slate-700"><?= htmlspecialchars((string) ($topic['nip'] ?: '-')) ?> / <?= htmlspecialchars((string) ($topic['nidn'] ?: '-')) ?></dd></div>
                </dl>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="quota-heading">
                <div class="border-b border-slate-100 pb-4"><h2 id="quota-heading" class="text-base font-bold text-slate-800">Kuota Topik</h2></div>
                <dl class="mt-4 space-y-4">
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Minimum</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $quotaMin !== null ? $quotaMin . ' mahasiswa' : '-' ?></dd></div>
                    <div class="border-t border-slate-100 pt-4"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Maksimum</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $quotaMax !== null ? $quotaMax . ' mahasiswa' : '-' ?></dd></div>
                    <div class="border-t border-slate-100 pt-4"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Terisi</dt><dd class="mt-1 text-sm font-medium text-slate-800"><?= $quotaUsed !== null ? $quotaUsed . ($quotaMax !== null ? ' / ' . $quotaMax : '') . ' mahasiswa' : '-' ?></dd></div>
                </dl>
            </section>
        </aside>
    </div>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

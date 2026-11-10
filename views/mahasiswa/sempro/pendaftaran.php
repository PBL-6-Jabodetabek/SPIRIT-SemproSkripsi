<?php
$page = 'sempro';
$title = 'Pendaftaran Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

// Mockup UI: status dan informasi berikut belum terhubung ke backend.
$persyaratan = [
    ['label' => 'Jumlah bimbingan histori (min 3x)', 'terpenuhi' => true],
    ['label' => 'Draft Proposal (di-upload)', 'terpenuhi' => false],
    ['label' => 'Pernyataan kesediaan dosen pembimbing', 'terpenuhi' => true],
];
$checklistLengkap = count(array_filter($persyaratan, static fn ($item) => $item['terpenuhi'])) === count($persyaratan);
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Header dan topik proposal -->
    <header class="space-y-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Periksa persyaratan sebelum mengajukan jadwal seminar proposal.</p>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="topik-title">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p id="topik-title" class="text-xs font-semibold uppercase tracking-wider text-slate-500">Topik / Judul Proposal</p>
                    <h2 class="mt-2 text-base font-bold leading-relaxed text-slate-800 sm:text-lg">Sistem Informasi Monitoring dan Evaluasi Kinerja Akademik Mahasiswa</h2>
                    <p class="mt-2 text-sm text-slate-500">Topik: Sistem Informasi Akademik</p>
                </div>
                <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">
                    <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                    Persiapan pendaftaran
                </span>
            </div>
        </section>
    </header>

    <!-- Layout utama: checklist persyaratan dan panel aksi -->
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2" aria-labelledby="checklist-title">
            <div class="border-b border-slate-100 pb-4">
                <h2 id="checklist-title" class="text-base font-bold text-slate-800">Checklist Persyaratan</h2>
                <p class="mt-1 text-sm text-slate-500">Pastikan semua persyaratan terpenuhi untuk melanjutkan pengajuan.</p>
            </div>

            <ul class="space-y-3">
                <?php foreach ($persyaratan as $item): ?>
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <?php if ($item['terpenuhi']): ?>
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700" aria-label="Terpenuhi">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.42l-7.2 7.2a1 1 0 01-1.42 0l-3.6-3.6a1 1 0 011.42-1.42l2.89 2.89 6.49-6.49a1 1 0 011.42 0z" clip-rule="evenodd"/></svg>
                            </span>
                        <?php else: ?>
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-700" aria-label="Belum terpenuhi">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                            </span>
                        <?php endif; ?>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($item['label']) ?></p>
                            <p class="mt-1 text-xs font-medium <?= $item['terpenuhi'] ? 'text-emerald-700' : 'text-red-700' ?>">
                                <?= $item['terpenuhi'] ? 'Persyaratan terpenuhi' : 'Belum terpenuhi' ?>
                            </p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="space-y-3 border-t border-slate-100 pt-5">
                <label for="draft-proposal" class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:border-slate-400 hover:bg-slate-50 focus-within:outline-none focus-within:ring-2 focus-within:ring-primary/30">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                    Upload Draft Proposal
                    <input id="draft-proposal" type="file" accept=".pdf" class="sr-only" aria-label="Pilih file draft proposal PDF">
                </label>
                <p class="text-xs text-slate-500">Format file PDF. Unggahan ini hanya mockup dan belum disimpan.</p>
            </div>

            <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" role="note">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                <p>Jika dosen penguji pertama tidak menerima, ajukan ulang.</p>
            </div>
        </section>

        <aside class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="aksi-title">
            <div class="border-b border-slate-100 pb-4">
                <h2 id="aksi-title" class="text-base font-bold text-slate-800">Aksi Pendaftaran</h2>
                <p class="mt-1 text-sm text-slate-500">Tinjau status persyaratan sebelum mengajukan.</p>
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-slate-500">Persyaratan terpenuhi</span>
                    <span class="font-bold text-slate-800"><?= count(array_filter($persyaratan, static fn ($item) => $item['terpenuhi'])) ?>/<?= count($persyaratan) ?></span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres persyaratan" aria-valuemin="0" aria-valuemax="<?= count($persyaratan) ?>" aria-valuenow="<?= count(array_filter($persyaratan, static fn ($item) => $item['terpenuhi'])) ?>">
                    <div class="h-full rounded-full bg-primary transition-all" style="width: <?= (int) round(count(array_filter($persyaratan, static fn ($item) => $item['terpenuhi'])) / count($persyaratan) * 100) ?>%"></div>
                </div>
            </div>

            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition-colors hover:bg-slate-50 focus-within:ring-2 focus-within:ring-primary/30">
                <input type="checkbox" name="anggota_kelompok[]" value="maju" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/30">
                <span>
                    <span class="block text-sm font-semibold text-slate-800">Anggota Kelompok yang maju</span>
                    <span class="mt-1 block text-xs text-slate-500">Saya akan maju seminar bersama anggota kelompok.</span>
                </span>
            </label>

            <button type="button" <?= $checklistLengkap ? '' : 'disabled' ?> class="inline-flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $checklistLengkap ? 'bg-primary text-white hover:bg-primaryhover' : 'cursor-not-allowed bg-slate-200 text-slate-500' ?>">
                Ajukan Maju Seminar
            </button>

            <?php if (!$checklistLengkap): ?>
                <p class="flex items-start gap-2 text-xs font-medium text-amber-800" role="status">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.486 0l6.518 11.59C19.02 16.04 18.045 18 16.518 18H3.482c-1.527 0-2.502-1.96-1.743-3.311l6.518-11.59zM11 14a1 1 0 11-2 0 1 1 0 012 0zm-1-2a1 1 0 01-1-1V8a1 1 0 112 0v3a1 1 0 01-1 1z" clip-rule="evenodd"/></svg>
                    <span>Lengkapi semua persyaratan, termasuk mengunggah draft proposal, untuk mengaktifkan pengajuan.</span>
                </p>
            <?php endif; ?>

            <p class="border-t border-slate-100 pt-4 text-xs leading-relaxed text-slate-500">Status pada halaman ini merupakan contoh tampilan dan belum terhubung ke proses pendaftaran.</p>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'revisi-skripsi';
$title = 'Review Revisi Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$rev = is_array($revisi ?? null) ? $revisi : [];
$isAccepted = (bool) ($rev['revisi_status'] ?? false);
?>

<main class="mx-auto max-w-4xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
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

    <header class="space-y-4">
        <a href="<?= BASE_URL ?>/dosen/skripsi/revisi" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
            Kembali ke Daftar Revisi
        </a>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">Review Hasil Revisi Skripsi</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl"><?= $escape($rev['nama_mahasiswa'] ?? 'Mahasiswa') ?></h1>
                <p class="mt-0.5 text-xs text-slate-500">NIM: <?= $escape($rev['nim'] ?? '-') ?> · Prodi: <?= $escape($rev['nama_prodi'] ?? '-') ?> · Kelas: <?= $escape($rev['kelas'] ?? '-') ?></p>
            </div>
            <span class="inline-flex self-start rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $rev['status_badge'] ?? 'border-slate-200 bg-slate-50' ?> sm:self-center">
                <?= $escape($rev['status_label'] ?? 'Status') ?>
            </span>
        </div>
    </header>

    <!-- Informasi Skripsi & Catatan Penguji -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="detail-info-heading">
        <h2 id="detail-info-heading" class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Skripsi</h2>
        <p class="mt-2 text-base font-bold leading-relaxed text-slate-800"><?= $escape($rev['judul_skripsi'] ?? '-') ?></p>

        <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Dewan Penguji Saat Sidang Skripsi:</p>
            <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= $escape($rev['catatan_penguji'] ?? '-') ?></p>
        </div>
    </section>

    <!-- Dokumen Hasil Revisi & Catatan Perubahan Mahasiswa -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="dokumen-revisi-heading">
        <div class="border-b border-slate-100 pb-4">
            <h2 id="dokumen-revisi-heading" class="text-base font-bold text-slate-800">Dokumen Hasil Revisi</h2>
            <p class="mt-0.5 text-xs text-slate-500">Diajukan pada: <?= $escape($rev['tanggal_format'] ?? '-') ?></p>
        </div>

        <div class="mt-4 space-y-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Perubahan (Dari Mahasiswa):</p>
                <div class="mt-1.5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="whitespace-pre-line text-sm leading-relaxed text-slate-800"><?= $escape($rev['catatan_mahasiswa'] ?? '-') ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Keputusan Dosen Pembimbing -->
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="keputusan-heading">
        <div class="border-b border-slate-100 pb-4">
            <h2 id="keputusan-heading" class="text-base font-bold text-slate-800">Keputusan Dosen Pembimbing</h2>
            <p class="mt-0.5 text-xs text-slate-500">Persetujuan hasil revisi akan menyatakan mahasiswa resmi Lulus.</p>
        </div>

        <?php if ($isAccepted): ?>
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
                <p class="font-bold text-sm">Pengajuan revisi skripsi ini telah disetujui.</p>
                <p class="mt-1 text-xs">Status tugas akhir mahasiswa telah resmi dinyatakan <strong>LULUS</strong>.</p>
            </div>
        <?php else: ?>
            <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Form Terima Revisi -->
                <form method="POST" action="<?= BASE_URL ?>/dosen/skripsi/revisi/<?= $escape($rev['revisi_id'] ?? '') ?>/terima" class="space-y-4 rounded-xl border border-emerald-200 bg-emerald-50/50 p-5">
                    <?= Auth::csrfField() ?>
                    <div>
                        <h3 class="text-sm font-bold text-emerald-900">Terima Hasil Revisi</h3>
                        <p class="mt-0.5 text-xs text-emerald-700">Mahasiswa akan resmi dinyatakan <strong>LULUS</strong>.</p>
                    </div>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>
                        <span>Terima Revisi & Nyatakan Lulus</span>
                    </button>
                </form>

                <!-- Form Tolak Revisi -->
                <form method="POST" action="<?= BASE_URL ?>/dosen/skripsi/revisi/<?= $escape($rev['revisi_id'] ?? '') ?>/tolak" class="space-y-4 rounded-xl border border-red-200 bg-red-50/50 p-5">
                    <?= Auth::csrfField() ?>
                    <div>
                        <h3 class="text-sm font-bold text-red-900">Tolak & Minta Perbaikan</h3>
                        <p class="mt-0.5 text-xs text-red-700">Mahasiswa harus melanjutkan perbaikan revisi skripsi secara offline.</p>
                    </div>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                        <span>Tolak Revisi</span>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

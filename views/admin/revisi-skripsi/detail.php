<?php
$page = 'revisi-skripsi';
$title = 'Detail Revisi Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$rev = is_array($revisi ?? null) ? $revisi : [];
$isAccepted = !empty($rev['is_accepted']);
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

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL ?>/admin/skripsi/revisi" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
            Kembali ke Daftar Revisi
        </a>
        <div class="flex items-center gap-2">
            <a href="<?= BASE_URL ?>/admin/skripsi/revisi/<?= $escape($rev['id'] ?? '') ?>/edit" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primaryhover">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                <span>Edit Data</span>
            </a>
        </div>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="admin-rev-detail">
        <div class="border-b border-slate-100 pb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Detail Revisi Skripsi</p>
                <h1 id="admin-rev-detail" class="mt-1 text-lg font-bold text-slate-800"><?= $escape($rev['nama_mahasiswa'] ?? 'Mahasiswa') ?></h1>
                <p class="text-xs text-slate-500">NIM: <?= $escape($rev['nim'] ?? '-') ?> · Prodi: <?= $escape($rev['nama_prodi'] ?? '-') ?> · Kelas: <?= $escape($rev['kelas'] ?? '-') ?></p>
            </div>
            <span class="inline-flex rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $isAccepted ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : (!empty($rev['catatan_dosen']) ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-800') ?>">
                <?= $isAccepted ? 'Diterima (Lulus)' : (!empty($rev['catatan_dosen']) ? 'Perlu Perbaikan' : 'Menunggu Review') ?>
            </span>
        </div>

        <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2 rounded-xl border border-slate-100 bg-slate-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Skripsi</dt>
                <dd class="mt-1 text-sm font-bold text-slate-800"><?= $escape($rev['judul_skripsi'] ?? '-') ?></dd>
            </div>
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($rev['dosen_lengkap'] ?? '-') ?></dd>
            </div>
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Tugas Akhir Saat Ini</dt>
                <dd class="mt-1 text-sm font-semibold text-primary uppercase"><?= $escape($rev['status_ta'] ?? '-') ?></dd>
            </div>
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Diajukan</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800"><?= !empty($rev['created_at']) ? date('d F Y H:i', strtotime((string)$rev['created_at'])) : '-' ?></dd>
            </div>
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Batas Waktu (Deadline)</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800"><?= !empty($rev['deadline']) ? date('d F Y H:i', strtotime((string)$rev['deadline'])) : '-' ?></dd>
            </div>
        </dl>

        <div class="mt-5 space-y-4 border-t border-slate-100 pt-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dokumen File Draft Revisi:</p>
                <?php if (!empty($rev['file_url'])): ?>
                    <a href="<?= $escape($rev['file_url']) ?>" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center gap-2 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primaryhover">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h8"></path></svg>
                        <span>Unduh / Buka Dokumen Revisi (PDF)</span>
                    </a>
                <?php else: ?>
                    <p class="mt-1 text-xs text-slate-400">File dokumen tidak tersedia.</p>
                <?php endif; ?>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Perubahan Mahasiswa:</p>
                <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-800"><?= $escape($rev['catatan'] ?? '-') ?></p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan / Feedback Dosen Pembimbing:</p>
                <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-800"><?= $escape($rev['catatan_dosen'] ?? '-') ?></p>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'revisi-sempro';
$title = 'Revisi Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$result = is_array($result ?? null) ? $result : [];
$isPassed = isset($isPassed) ? (bool) $isPassed : (($result['status'] ?? '') === 'Diterima');

$revisiNotes = [];
if (!empty($result['revision'])) {
    $revisiNotes[] = [
        'penguji' => $result['reviewer'] ?? 'Ketua Penguji',
        'peran'   => $result['reviewer_role'] ?? 'Ketua Penguji',
        'tanggal' => $result['date'] ?? date('d F Y'),
        'catatan' => $result['revision'],
    ];
} else {
    $revisiNotes = [
        ['penguji' => 'Ketua Penguji', 'peran' => 'Ketua Penguji', 'tanggal' => date('d F Y'), 'catatan' => 'Perbaiki proposal sesuai catatan saat presentasi seminar proposal.'],
    ];
}
?>

<!-- Struktur: navigasi kembali, ringkasan revisi dari penguji, dan formulir unggah proposal terbaru. -->
<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="space-y-4">
        <a href="<?= BASE_URL ?>/hasil-sempro" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
            Kembali ke Hasil Sempro
        </a>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Seminar Proposal</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Revisi Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau catatan penguji, lalu kirim proposal yang sudah diperbaiki.</p>
        </div>
    </header>

    <?php if (!$isPassed): ?>
        <section class="rounded-2xl border border-red-200 bg-red-50 p-6 text-red-900 shadow-sm" role="alert">
            <h2 class="text-base font-bold">Hasil Seminar Proposal: Tidak Diterima</h2>
            <p class="mt-2 text-sm leading-relaxed">
                Total nilai seminar proposal Anda belum mencapai ambang batas minimum kelulusan. Sesuai ketentuan akademik, Anda tidak dapat melanjutkan ke tahap revisi proposal dan diwajibkan untuk <strong>mendaftar seminar proposal kembali dari awal</strong>.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="<?= BASE_URL ?>/mahasiswa/sempro/pendaftaran" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-primaryhover">
                    <span>Daftar Sempro Lagi (Kembali ke Pendaftaran)</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"></path></svg>
                </a>
                <a href="<?= BASE_URL ?>/hasil-sempro" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Lihat Rincian Nilai Sempro
                </a>
            </div>
        </section>
    <?php else: ?>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="review-notes-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="review-notes-heading" class="text-base font-bold text-slate-800">Catatan Dosen Penguji</h2>
                <p class="mt-1 text-sm text-slate-500">Gunakan catatan berikut sebagai panduan perbaikan proposal.</p>
            </div>
            <ol class="space-y-3 p-5 sm:p-6">
                <?php foreach ($revisiNotes as $index => $note): ?>
                    <li class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-sm font-bold text-primary" aria-hidden="true"><?= $index + 1 ?></span>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-slate-800"><?= $escape($note['penguji']) ?></h3>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= $escape($note['peran']) ?></p>
                                </div>
                            </div>
                            <time class="shrink-0 text-xs text-slate-500"><?= $escape($note['tanggal']) ?></time>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-slate-700"><?= $escape($note['catatan']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="submit-revision-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="submit-revision-heading" class="text-base font-bold text-slate-800">Kirim Proposal Revisi</h2>
                <p class="mt-1 text-sm text-slate-500">Unggah satu file proposal terbaru dalam format PDF.</p>
            </div>
            <form action="#" method="POST" enctype="multipart/form-data" class="space-y-5 p-5 sm:p-6">
                <div>
                    <label for="proposal-file" class="mb-1.5 block text-sm font-semibold text-slate-700">File Proposal</label>
                    <input id="proposal-file" name="proposal" type="file" accept="application/pdf,.pdf" required aria-describedby="proposal-file-help" class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-4 file:border-0 file:border-r file:border-slate-200 file:bg-slate-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <p id="proposal-file-help" class="mt-2 text-xs text-slate-500">Format PDF, maksimal 10 MB.</p>
                </div>
                <div>
                    <label for="change-notes" class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan Perubahan <span class="font-normal text-slate-500">(opsional)</span></label>
                    <textarea id="change-notes" name="catatan_perubahan" rows="5" placeholder="Jelaskan apa saja yang sudah Anda ubah..." class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                </div>
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs leading-relaxed text-slate-500">Pastikan file yang diunggah sudah mencakup seluruh catatan revisi.</p>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-300">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"></path><path d="M20 16.5v2A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-2"></path></svg>
                        Ajukan Revisi
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

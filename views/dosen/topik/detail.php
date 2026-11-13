<?php
$page = 'dosen-topik';
$title = 'Detail Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$topic = is_array($topic ?? null) ? $topic : [];
$topicId = (string) ($topic['id'] ?? '');
$topicTitle = (string) ($topic['judul'] ?? 'Topik Dosen');
$academicYear = (string) ($topic['tahun'] ?? '-') . ' / ' . ucfirst((string) ($topic['semester'] ?? '-'));
$quotaMin = isset($topic['kuota_min']) ? (int) $topic['kuota_min'] : null;
$quotaMax = isset($topic['kuota_max']) ? (int) $topic['kuota_max'] : null;
$quotaUsed = isset($topic['kuota_terisi']) ? (int) $topic['kuota_terisi'] : null;
// Records returned by getByIdForDosen are not soft-deleted; use is_active if a controller later provides it.
$isActive = array_key_exists('is_active', $topic) ? filter_var($topic['is_active'], FILTER_VALIDATE_BOOLEAN) : true;
$statusLabel = $isActive ? 'Aktif' : 'Nonaktif';
$statusClass = $isActive ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/10';
?>

<main class="mx-auto max-w-6xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL ?>/dosen/topik" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="Kembali ke daftar topik">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Detail Topik</h1>
                <p class="mt-1 text-sm text-slate-500">Informasi topik penelitian dan kapasitas mahasiswa.</p>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topicId) ?>/edit" class="inline-flex items-center justify-center gap-2 self-start rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 sm:self-auto">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L8 18l-4 1 1-4Z"/></svg>
            Edit Topik
        </a>
    </header>

    <?php if (!empty($success)): ?>
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm"><div class="flex items-center gap-2"><svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg><span><?= htmlspecialchars((string) $success) ?></span></div></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm"><div class="flex items-center gap-2"><svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v4a1 1 0 102 0V7zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 15z" clip-rule="evenodd"/></svg><span><?= htmlspecialchars((string) $error) ?></span></div></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2" aria-labelledby="topic-information-heading">
            <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Informasi Topik</p>
                    <h2 id="topic-information-heading" class="mt-2 text-xl font-bold leading-snug text-slate-800"><?= htmlspecialchars($topicTitle) ?></h2>
                </div>
                <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
            </div>

            <div class="mt-5">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Uraian Topik</h3>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600"><?= htmlspecialchars((string) ($topic['uraian'] ?? '-')) ?></p>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Akademik</p>
                <p class="mt-1.5 text-sm font-semibold text-slate-800"><?= htmlspecialchars($academicYear) ?></p>
            </div>
        </section>

        <aside class="space-y-6 lg:col-span-1">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm" aria-labelledby="quota-heading">
                <div class="border-b border-slate-100 pb-4">
                    <h2 id="quota-heading" class="text-base font-bold text-slate-800">Status &amp; Kuota</h2>
                    <p class="mt-1 text-xs text-slate-500">Ketersediaan mahasiswa pada topik ini.</p>
                </div>
                <dl class="mt-5 space-y-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status</dt>
                        <dd class="mt-2"><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span></dd>
                    </div>
                    <div class="border-t border-slate-100 pt-4">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Minimum</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800"><?= $quotaMin !== null ? $quotaMin . ' mahasiswa' : '-' ?></dd>
                    </div>
                    <div class="border-t border-slate-100 pt-4">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Maksimum</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800"><?= $quotaMax !== null ? $quotaMax . ' mahasiswa' : '-' ?></dd>
                    </div>
                    <div class="border-t border-slate-100 pt-4">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kuota Terisi</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800"><?= $quotaUsed !== null ? $quotaUsed . ($quotaMax !== null ? ' / ' . $quotaMax : '') . ' mahasiswa' : '-' ?></dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'dosen-topik';
$title = 'Topik Dosen Saya - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$topics = is_array($topics ?? null) ? $topics : [];
$topicCount = count($topics);
$rowsPerPage = max(1, (int) ($rowsPerPage ?? 10));
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Topik Dosen Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola topik penelitian milik Anda.</p>
        </div>
        <a href="<?= BASE_URL ?>/dosen/topik/create" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Topik
        </a>
    </header>

    <?php if (!empty($success)): ?>
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span><?= htmlspecialchars((string) $success) ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v4a1 1 0 102 0V7zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 15z" clip-rule="evenodd"/></svg>
                <span><?= htmlspecialchars((string) $error) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <section class="space-y-4" aria-label="Daftar topik dosen">
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <label class="relative block min-w-0 flex-1">
                <span class="sr-only">Cari judul topik</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <input id="topic-search" type="search" autocomplete="off" placeholder="Cari judul topik..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <div class="flex shrink-0 gap-2">
                <button type="button" onclick="document.getElementById('topic-search').dispatchEvent(new Event('input', { bubbles: true }))" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
                <button type="button" onclick="const field = document.getElementById('topic-search'); field.value = ''; field.dispatchEvent(new Event('input', { bubbles: true })); field.focus()" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</button>
            </div>
            <p class="text-xs font-medium text-slate-500"><span id="topic-count"><?= $topicCount ?></span> topik</p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="w-16 px-4 py-3.5 text-center">No</th>
                            <th scope="col" class="px-6 py-3.5">Judul Topik</th>
                            <th scope="col" class="whitespace-nowrap px-6 py-3.5">Tahun Akademik</th>
                            <th scope="col" class="px-6 py-3.5">Kuota</th>
                            <th scope="col" class="w-36 px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="topic-table-body" class="divide-y divide-slate-100">
                        <?php foreach ($topics as $index => $topic): ?>
                            <?php
                            $topicId = (string) ($topic['id'] ?? '');
                            $topicTitle = (string) ($topic['judul'] ?? 'Tanpa judul');
                            $topicYear = (string) ($topic['tahun'] ?? '-') . ' / ' . ucfirst((string) ($topic['semester'] ?? '-'));
                            $quotaMin = (int) ($topic['kuota_min'] ?? 0);
                            $quotaMax = (int) ($topic['kuota_max'] ?? 0);
                            $quotaUsed = (int) ($topic['kuota_terisi'] ?? 0);
                            $searchText = mb_strtolower($topicTitle . ' ' . $topicYear);
                            ?>
                            <tr data-topic-row data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>" class="transition-colors hover:bg-slate-50/70">
                                <td data-row-number class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                <td class="min-w-64 px-6 py-4">
                                    <a href="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topicId) ?>" class="font-semibold text-slate-800 transition hover:text-primary focus:outline-none focus:underline"><?= htmlspecialchars($topicTitle) ?></a>
                                    <?php if (!empty($topic['uraian'])): ?><p class="mt-1 line-clamp-1 max-w-xl text-xs text-slate-500"><?= htmlspecialchars((string) $topic['uraian']) ?></p><?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-600"><?= htmlspecialchars($topicYear) ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700"><?= $quotaMin ?>–<?= $quotaMax ?> mahasiswa</span>
                                        <span class="text-xs text-slate-500">Terisi <strong class="font-semibold text-slate-700"><?= $quotaUsed ?>/<?= $quotaMax ?></strong></span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topicId) ?>" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20" title="Lihat detail" aria-label="Lihat detail <?= htmlspecialchars($topicTitle, ENT_QUOTES, 'UTF-8') ?>">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                        <a href="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topicId) ?>/edit" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20" title="Edit topik" aria-label="Edit <?= htmlspecialchars($topicTitle, ENT_QUOTES, 'UTF-8') ?>">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L8 18l-4 1 1-4Z"/></svg>
                                        </a>
                                        <form action="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topicId) ?>/delete" method="post" class="inline" data-confirm="Hapus topik <?= htmlspecialchars($topicTitle, ENT_QUOTES, 'UTF-8') ?>?">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-200" title="Hapus topik" aria-label="Hapus <?= htmlspecialchars($topicTitle, ENT_QUOTES, 'UTF-8') ?>">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$topics): ?>
                            <tr id="topic-empty-state"><td colspan="5" class="px-6 py-14 text-center">
                                <div class="mx-auto flex max-w-md flex-col items-center">
                                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><path d="M8 12h8M8 16h5"/></svg></span>
                                    <p class="mt-4 text-sm font-semibold text-slate-700">Anda belum memiliki topik dosen.</p>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">Buat topik penelitian agar mahasiswa dapat melihat dan memilih topik yang Anda tawarkan.</p>
                                    <a href="<?= BASE_URL ?>/dosen/topik/create" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><span aria-hidden="true">+</span> Tambah Topik</a>
                                </div>
                            </td></tr>
                        <?php endif; ?>
                        <tr id="topic-no-results" class="hidden"><td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">Tidak ada topik yang cocok dengan pencarian.</td></tr>
                    </tbody>
                </table>
            </div>

            <div id="topic-pagination" class="flex flex-col gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p id="topic-page-summary" class="text-xs text-slate-500"></p>
                <nav class="inline-flex items-center justify-end gap-2" aria-label="Navigasi halaman topik">
                    <button id="topic-prev" type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300">Sebelumnya</button>
                    <span id="topic-page-number" class="min-w-20 text-center text-xs font-medium text-slate-600"></span>
                    <button id="topic-next" type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300">Selanjutnya</button>
                </nav>
            </div>
        </div>
    </section>
</div>

<script>
(() => {
    const body = document.getElementById('topic-table-body');
    const search = document.getElementById('topic-search');
    const rows = [...body.querySelectorAll('[data-topic-row]')];
    const emptyState = document.getElementById('topic-empty-state');
    const noResults = document.getElementById('topic-no-results');
    const pagination = document.getElementById('topic-pagination');
    const summary = document.getElementById('topic-page-summary');
    const pageNumber = document.getElementById('topic-page-number');
    const previous = document.getElementById('topic-prev');
    const next = document.getElementById('topic-next');
    const count = document.getElementById('topic-count');
    const pageSize = <?= $rowsPerPage ?>;
    let currentPage = 1;

    const render = () => {
        const query = search.value.trim().toLocaleLowerCase('id');
        const filtered = rows.filter((row) => row.dataset.search.includes(query));
        const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * pageSize;
        const visible = new Set(filtered.slice(start, start + pageSize));

        rows.forEach((row) => {
            row.classList.toggle('hidden', !visible.has(row));
            if (visible.has(row)) row.querySelector('[data-row-number]').textContent = filtered.indexOf(row) + 1;
        });
        noResults.classList.toggle('hidden', rows.length === 0 || filtered.length > 0);
        if (emptyState) emptyState.classList.toggle('hidden', rows.length > 0);
        count.textContent = filtered.length;
        summary.textContent = filtered.length
            ? `Menampilkan ${start + 1}–${Math.min(start + pageSize, filtered.length)} dari ${filtered.length} topik`
            : (rows.length ? 'Tidak ada hasil pencarian' : 'Belum ada topik');
        pageNumber.textContent = `Halaman ${currentPage} dari ${pageCount}`;
        previous.disabled = currentPage <= 1;
        next.disabled = currentPage >= pageCount;
        pagination.classList.toggle('hidden', rows.length === 0 || filtered.length <= pageSize);
    };

    search.addEventListener('input', () => { currentPage = 1; render(); });
    previous.addEventListener('click', () => { if (currentPage > 1) { currentPage--; render(); } });
    next.addEventListener('click', () => { currentPage++; render(); });
    document.querySelectorAll('form[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    }));
    render();
})();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

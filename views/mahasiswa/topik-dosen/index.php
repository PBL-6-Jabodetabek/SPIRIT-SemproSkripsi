<?php
$page = 'mahasiswa-topik-dosen';
$title = 'Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$topics = is_array($topics ?? null) ? $topics : [];
$academicYear = is_array($academicYear ?? null) ? $academicYear : null;
$hasSubmitted = !empty($hasSubmitted);
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Tugas Akhir</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Topik Dosen</h1>
            <p class="mt-1 text-sm text-slate-500">Jelajahi topik penelitian yang ditawarkan dosen.</p>
        </div>
        <?php if ($academicYear): ?>
            <span class="inline-flex items-center self-start rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 shadow-sm sm:self-auto">Tahun Akademik&nbsp;<strong class="ml-1 text-slate-800"><?= htmlspecialchars($academicYear['tahun'] . ' / ' . ucfirst((string) $academicYear['semester'])) ?></strong></span>
        <?php endif; ?>
    </header>

    <?php if ($hasSubmitted): ?>
        <div role="status" class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-800 shadow-sm">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-sky-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 00-1 1v3a1 1 0 102 0V7a1 1 0 00-1-1zm0 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z" clip-rule="evenodd"/></svg>
            <p>Anda sudah mengajukan judul. Topik tetap dapat dilihat, tetapi tidak dapat dipilih kembali.</p>
        </div>
    <?php endif; ?>

    <?php if (!$academicYear): ?>
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800 shadow-sm" role="alert">
            <h2 class="font-semibold">Tahun akademik aktif belum tersedia</h2>
            <p class="mt-1">Daftar topik dosen akan tersedia setelah tahun akademik diaktifkan.</p>
        </section>
    <?php else: ?>
        <section class="space-y-4" aria-label="Daftar topik dosen">
            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                <label class="relative block min-w-0 flex-1">
                    <span class="sr-only">Cari judul atau nama dosen</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input id="student-topic-search" type="search" autocomplete="off" placeholder="Cari judul atau nama dosen..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </label>
                <div class="flex shrink-0 gap-2">
                    <button type="button" onclick="document.getElementById('student-topic-search').dispatchEvent(new Event('input', { bubbles: true }))" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
                    <button type="button" onclick="const field = document.getElementById('student-topic-search'); field.value = ''; field.dispatchEvent(new Event('input', { bubbles: true })); field.focus()" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</button>
                </div>
                <p class="text-xs font-medium text-slate-500"><span id="student-topic-count"><?= count($topics) ?></span> topik tersedia</p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <tr><th scope="col" class="w-16 px-4 py-3.5 text-center">No</th><th scope="col" class="px-6 py-3.5">Judul Topik</th><th scope="col" class="px-6 py-3.5">Dosen</th><th scope="col" class="px-6 py-3.5">Kuota</th><th scope="col" class="w-44 px-6 py-3.5 text-right">Aksi</th></tr>
                        </thead>
                        <tbody id="student-topic-body" class="divide-y divide-slate-100">
                            <?php foreach ($topics as $index => $topic): ?>
                                <?php
                                $lecturer = trim((!empty($topic['gelar_depan']) ? $topic['gelar_depan'] . ' ' : '') . ($topic['dosen_nama'] ?? '') . (!empty($topic['gelar_belakang']) ? ', ' . $topic['gelar_belakang'] : ''));
                                $quotaMin = (int) ($topic['kuota_min'] ?? 0);
                                $quotaMax = (int) ($topic['kuota_max'] ?? 0);
                                $quotaUsed = (int) ($topic['kuota_terpakai'] ?? 0);
                                $searchText = mb_strtolower((string) ($topic['judul'] ?? '') . ' ' . $lecturer);
                                ?>
                                <tr data-student-topic data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>" class="transition-colors hover:bg-slate-50/70">
                                    <td data-topic-number class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                                    <td class="min-w-64 px-6 py-4"><a href="<?= BASE_URL ?>/mahasiswa/dosen/topik/<?= rawurlencode((string) $topic['id']) ?>" class="font-semibold text-slate-800 transition hover:text-primary focus:outline-none focus:underline"><?= htmlspecialchars((string) ($topic['judul'] ?? '-')) ?></a></td>
                                    <td class="min-w-56 px-6 py-4 text-slate-700"><?= htmlspecialchars($lecturer !== '' ? $lecturer : '-') ?></td>
                                    <td class="px-6 py-4"><div class="flex flex-wrap items-center gap-2"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700"><?= $quotaMin ?>–<?= $quotaMax ?> mahasiswa</span><span class="text-xs text-slate-500">Terisi <strong class="font-semibold text-slate-700"><?= $quotaUsed ?>/<?= $quotaMax ?></strong></span></div></td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a href="<?= BASE_URL ?>/mahasiswa/dosen/topik/<?= rawurlencode((string) $topic['id']) ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"/><circle cx="12" cy="12" r="3"/></svg>Detail</a>
                                            <?php if (!$hasSubmitted): ?><a href="<?= BASE_URL ?>/mahasiswa/pengajuan-judul?topik_dosen_id=<?= rawurlencode((string) $topic['id']) ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-white transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30"><span aria-hidden="true">+</span>Pilih</a><?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$topics): ?><tr id="student-topic-empty"><td colspan="5" class="px-6 py-14 text-center"><div class="mx-auto max-w-md"><p class="text-sm font-semibold text-slate-700">Belum ada topik dosen untuk tahun akademik ini.</p><p class="mt-1 text-xs text-slate-500">Silakan cek kembali nanti atau hubungi dosen pembimbing.</p></div></td></tr><?php endif; ?>
                            <tr id="student-topic-no-results" class="hidden"><td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">Tidak ada topik yang cocok dengan pencarian.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="student-topic-summary" class="border-t border-slate-200 px-6 py-4 text-xs text-slate-500"></div>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
(() => {
    const input = document.getElementById('student-topic-search');
    const body = document.getElementById('student-topic-body');
    if (!input || !body) return;
    const rows = [...body.querySelectorAll('[data-student-topic]')];
    const empty = document.getElementById('student-topic-empty');
    const noResults = document.getElementById('student-topic-no-results');
    const count = document.getElementById('student-topic-count');
    const summary = document.getElementById('student-topic-summary');
    const update = () => {
        const query = input.value.trim().toLocaleLowerCase('id');
        const filtered = rows.filter((row) => row.dataset.search.includes(query));
        rows.forEach((row) => {
            const visible = filtered.includes(row);
            row.classList.toggle('hidden', !visible);
            if (visible) row.querySelector('[data-topic-number]').textContent = filtered.indexOf(row) + 1;
        });
        if (empty) empty.classList.toggle('hidden', rows.length > 0);
        noResults.classList.toggle('hidden', rows.length === 0 || filtered.length > 0);
        count.textContent = filtered.length;
        summary.textContent = `Menampilkan ${filtered.length} dari ${rows.length} topik`;
    };
    input.addEventListener('input', update);
    update();
})();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

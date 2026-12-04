<?php
$page = 'pengajuan-judul';
$title = 'Daftar Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$requests = is_array($requests ?? null) ? $requests : [];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <header>
        <h1 class="text-xl font-bold tracking-tight text-slate-800">Daftar Pengajuan Judul</h1>
        <p class="mt-1 text-sm text-slate-500">Tinjau pengajuan judul mahasiswa yang menunggu keputusan Anda sebagai dosen pembimbing.</p>
    </header>

    <?php if (!empty($success)): ?>
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <span><?= $escape($success) ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <label class="relative block min-w-0 flex-1">
            <span class="sr-only">Cari pengajuan</span>
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            <input id="request-search" type="search" placeholder="Cari nama mahasiswa atau judul..." class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </label>
        <div class="flex shrink-0 gap-2">
            <button type="button" onclick="document.getElementById('request-search').dispatchEvent(new Event('input', { bubbles: true }))" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <button type="button" onclick="const field = document.getElementById('request-search'); field.value = ''; field.dispatchEvent(new Event('input', { bubbles: true })); field.focus()" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</button>
        </div>
        <p class="text-sm text-slate-500"><span id="request-count" class="font-semibold text-slate-700"><?= count($requests) ?></span> pengajuan</p>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Tabel pengajuan judul">
        <div class="overflow-x-auto">
            <table class="w-full min-w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 text-center">No</th>
                        <th scope="col" class="px-5 py-3.5">Nama Mahasiswa &amp; NIM</th>
                        <th scope="col" class="px-5 py-3.5">Judul &amp; Topik</th>
                        <th scope="col" class="px-5 py-3.5">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="request-rows" class="divide-y divide-slate-100">
                    <?php foreach ($requests as $index => $item): ?>
                        <?php
                        $members = !empty($item['anggota_kelompok']) && is_array($item['anggota_kelompok'])
                            ? $item['anggota_kelompok']
                            : [[
                                'mahasiswa_nama' => $item['mahasiswa_nama'] ?? '',
                                'nim' => $item['nim'] ?? '',
                            ]];
                        $isGroup = !empty($item['kelompok_id']) && count($members) > 1;
                        $status = strtolower((string) ($item['status'] ?? 'pending'));
                        $statusLabel = match ($status) {
                            'diterima', 'accepted' => 'Diterima',
                            'ditolak', 'rejected' => 'Ditolak',
                            default => 'Menunggu',
                        };
                        $statusClass = match ($statusLabel) {
                            'Diterima' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                            'Ditolak' => 'bg-red-50 text-red-700 ring-red-600/20',
                            default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                        };
                        $topic = !empty($item['topik_dosen_judul'])
                            ? $item['topik_dosen_judul']
                            : (($item['type'] ?? '') === 'topik_dosen' ? 'Topik dosen' : 'Judul sendiri');
                        $searchParts = [$item['judul'] ?? '', $topic, $isGroup ? 'kelompok' : 'individu'];
                        foreach ($members as $member) {
                            $searchParts[] = $member['mahasiswa_nama'] ?? '';
                            $searchParts[] = $member['nim'] ?? '';
                        }
                        $searchText = strtolower(implode(' ', array_map('strval', $searchParts)));
                        $requestUrl = BASE_URL . '/dosen/pengajuan-judul/' . rawurlencode((string) ($item['id'] ?? ''));
                        ?>
                        <tr class="request-row transition-colors hover:bg-slate-50/70" data-search="<?= $escape($searchText) ?>">
                            <td class="request-number px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                            <td class="px-5 py-4">
                                <div class="space-y-2">
                                    <?php foreach ($members as $member): ?>
                                        <div>
                                            <p class="font-semibold text-slate-800"><?= $escape($member['mahasiswa_nama'] ?? '-') ?></p>
                                            <p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?><?php if (!empty($member['nama_prodi'])): ?> <span class="text-slate-300">·</span> <?= $escape($member['nama_prodi']) ?><?php endif; ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if ($isGroup): ?><span class="inline-flex rounded-md bg-violet-50 px-2 py-1 text-xs font-semibold text-violet-700">Kelompok · <?= count($members) ?> mahasiswa</span><?php endif; ?>
                                </div>
                            </td>
                            <td class="max-w-sm px-5 py-4">
                                <p class="font-semibold leading-5 text-slate-800"><?= $escape($item['judul'] ?? '-') ?></p>
                                <?php if (!empty($item['sub_judul'])): ?><p class="mt-1 text-xs text-slate-500"><?= $escape($item['sub_judul']) ?></p><?php endif; ?>
                                <p class="mt-2 text-xs font-medium text-slate-600"><?= $escape($topic) ?></p>
                                <p class="mt-0.5 text-xs text-slate-400"><?= ($item['type'] ?? '') === 'topik_dosen' ? 'Topik dosen' : 'Usulan mandiri' ?></p>
                            </td>
                            <td class="px-5 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                                    <a href="<?= $requestUrl ?>" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-primary" aria-label="Lihat detail pengajuan" title="Lihat detail">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <?php if ($statusLabel === 'Menunggu'): ?>
                                        <form action="<?= $requestUrl ?>/terima" method="post" onsubmit="return confirm('Terima pengajuan ini sebagai dosen pembimbing?')">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-emerald-50 hover:text-emerald-600" aria-label="Terima pengajuan" title="Terima pengajuan">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                            </button>
                                        </form>
                                        <form action="<?= $requestUrl ?>/tolak" method="post" onsubmit="return confirm('Tolak pengajuan ini? Pengajuan akan diteruskan ke dosen prioritas berikutnya.')">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-600" aria-label="Tolak pengajuan" title="Tolak pengajuan">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="empty-row"<?= $requests ? ' class="hidden"' : '' ?>>
                        <td colspan="5" class="px-6 py-14 text-center">
                            <p class="text-sm font-semibold text-slate-700"><?= $requests ? 'Tidak ada pengajuan yang cocok.' : 'Belum ada pengajuan judul.' ?></p>
                            <p class="mt-1 text-xs text-slate-500"><?= $requests ? 'Coba kata kunci pencarian lain.' : 'Pengajuan akan muncul di sini saat giliran Anda menjadi prioritas pembimbing.' ?></p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <footer id="pagination" class="flex flex-col gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p id="pagination-info" class="text-xs text-slate-500"></p>
            <nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
                <button id="page-prev" type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300">Sebelumnya</button>
                <span id="page-current" class="min-w-16 px-2 text-center text-xs font-medium text-slate-600"></span>
                <button id="page-next" type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300">Berikutnya</button>
            </nav>
        </footer>
    </section>
</div>

<script>
(() => {
    const rows = Array.from(document.querySelectorAll('.request-row'));
    const search = document.getElementById('request-search');
    const perPage = 10;
    let currentPage = 1;
    const visibleRows = () => {
        const term = (search.value || '').trim().toLocaleLowerCase('id');
        return rows.filter(row => (row.dataset.search || '').toLocaleLowerCase('id').includes(term));
    };
    const render = () => {
        const filtered = visibleRows();
        const pageCount = Math.max(1, Math.ceil(filtered.length / perPage));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * perPage;
        rows.forEach(row => { row.hidden = true; });
        filtered.slice(start, start + perPage).forEach((row, index) => {
            row.hidden = false;
            row.querySelector('.request-number').textContent = String(start + index + 1);
        });
        document.getElementById('request-count').textContent = String(filtered.length);
        document.getElementById('empty-row').classList.toggle('hidden', filtered.length > 0);
        document.getElementById('pagination-info').textContent = filtered.length
            ? `Menampilkan ${start + 1}–${Math.min(start + perPage, filtered.length)} dari ${filtered.length} pengajuan`
            : 'Tidak ada pengajuan untuk ditampilkan';
        document.getElementById('page-current').textContent = `Halaman ${currentPage} / ${pageCount}`;
        document.getElementById('page-prev').disabled = currentPage <= 1;
        document.getElementById('page-next').disabled = currentPage >= pageCount;
        document.getElementById('pagination').classList.toggle('hidden', filtered.length <= perPage);
    };
    search.addEventListener('input', () => { currentPage = 1; render(); });
    document.getElementById('page-prev').addEventListener('click', () => { currentPage--; render(); });
    document.getElementById('page-next').addEventListener('click', () => { currentPage++; render(); });
    render();
})();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>


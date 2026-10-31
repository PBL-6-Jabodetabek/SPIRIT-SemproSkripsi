<?php
$title = 'Verifikasi Berkas - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$pengajuanList = $pengajuanList ?? [];
$search = $search ?? '';
$currentPage = max(1, (int) ($currentPage ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue = max(0, (int) ($totalData ?? count($pengajuanList)));
$startIndex = ($currentPage - 1) * $perPageValue;
$baseUrl = BASE_URL . '/admin/verifikasi';

$e = static fn($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$formatTanggal = static function ($value): string {
    if (empty($value)) return '-';
    try {
        $date = new DateTimeImmutable((string) $value);
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $date->format('d') . ' ' . $bulan[(int) $date->format('n')] . ' ' . $date->format('Y');
    } catch (Throwable $exception) {
        return (string) $value;
    }
};
$buildPageUrl = static function (int $targetPage) use ($search, $perPageValue, $baseUrl): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) $params['q'] = $search;
    if ($perPageValue !== 10) $params['per_page'] = $perPageValue;
    return $baseUrl . '?' . http_build_query($params);
};
?>

<div class="space-y-6 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Verifikasi Berkas</h1>
            <span class="text-sm text-slate-400 pl-3.5 border-l border-slate-200 font-medium hidden sm:inline-block">Pengajuan mahasiswa</span>
        </div>
        <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
            Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> Pengajuan
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div role="status" class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-sm"><?= $e($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div role="alert" class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium shadow-sm"><?= $e($error) ?></div>
    <?php endif; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="relative w-full sm:w-80">
            <label class="sr-only" for="pengajuan-search">Cari pengajuan</label>
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </div>
            <input id="pengajuan-search" type="search" value="<?= $e($search ?? '') ?>" placeholder="Cari nama atau NIM mahasiswa..." class="block w-full pl-10 pr-10 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm">
            <button id="clear-search" type="button" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600" title="Hapus pencarian" aria-label="Hapus pencarian">
                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 0L7.293 8.707 8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" /></svg>
            </button>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Nama</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">NIM</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Jenis Pengajuan</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Tanggal</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Status</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold text-right w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody id="pengajuan-table-body" class="divide-y divide-slate-100">
                    <?php if (empty($pengajuanList)): ?>
                        <tr id="empty-row">
                            <td colspan="7" class="py-12 px-6 text-center text-slate-400">
                                <p class="text-sm font-medium text-slate-600">Tidak ada pengajuan berkas ditemukan.</p>
                                <p class="text-xs text-slate-400 mt-1">Pengajuan mahasiswa akan tampil di sini.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pengajuanList as $index => $pengajuan): ?>
                            <?php
                            $nama = $pengajuan['nama_lengkap'] ?? $pengajuan['nama_mahasiswa'] ?? $pengajuan['nama'] ?? '-';
                            $nim = $pengajuan['nim'] ?? '-';
                            $jenisRaw = strtolower((string) ($pengajuan['jenis_pengajuan'] ?? $pengajuan['type'] ?? ''));
                            $jenis = match ($jenisRaw) {
                                'sempro', 'seminar proposal' => 'Seminar Proposal',
                                'skripsi' => 'Skripsi',
                                default => $pengajuan['jenis_pengajuan'] ?? $pengajuan['type'] ?? '-',
                            };
                            $tanggal = $pengajuan['created_at'] ?? $pengajuan['tanggal_pengajuan'] ?? null;
                            $statusRaw = strtolower((string) ($pengajuan['status'] ?? 'menunggu'));
                            $statusLabel = match ($statusRaw) {
                                'pending', 'menunggu', 'menunggu_verifikasi', 'submitted' => 'Menunggu Verifikasi',
                                'approved', 'disetujui', 'diterima' => 'Disetujui',
                                'rejected', 'ditolak' => 'Ditolak',
                                default => ucfirst(str_replace('_', ' ', $statusRaw)),
                            };
                            $statusColor = match ($statusRaw) {
                                'approved', 'disetujui', 'diterima' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'rejected', 'ditolak' => 'bg-red-50 text-red-700 border-red-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                            $fileUrl = $pengajuan['file_url'] ?? $pengajuan['file_path'] ?? $pengajuan['berkas_url'] ?? '';
                            $rowSearch = strtolower($nama . ' ' . $nim . ' ' . $jenis . ' ' . ($pengajuan['judul'] ?? '') . ' ' . ($pengajuan['nama_dosen'] ?? ''));
                            ?>
                            <tr data-search="<?= $e($rowSearch) ?>" class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $startIndex + $index + 1 ?></td>
                                <td class="py-4 px-6"><div class="font-semibold text-slate-800"><?= $e($nama) ?></div></td>
                                <td class="py-4 px-6 text-slate-700 font-mono text-xs"><?= $e($nim) ?></td>
                                <td class="py-4 px-6 text-slate-700"><?= $e($jenis) ?></td>
                                <td class="py-4 px-6 whitespace-nowrap text-slate-700"><?= $e($formatTanggal($tanggal)) ?></td>
                                <td class="py-4 px-6"><span class="inline-flex px-2.5 py-1 rounded-full border text-xs font-semibold <?= $statusColor ?>"><?= $e($statusLabel) ?></span></td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <button type="button" data-review="1" data-id="<?= $e($pengajuan['id'] ?? '') ?>" data-nama="<?= $e($nama) ?>" data-nim="<?= $e($nim) ?>" data-jenis="<?= $e($jenis) ?>" data-tanggal="<?= $e($formatTanggal($tanggal)) ?>" data-judul="<?= $e($pengajuan['judul'] ?? '-') ?>" data-dosen="<?= $e($pengajuan['nama_dosen'] ?? $pengajuan['dosen_pilihan'] ?? '-') ?>" data-file="<?= $e($fileUrl) ?>" class="inline-flex items-center justify-center bg-primary hover:bg-primaryhover text-white text-xs font-semibold rounded-lg px-4 py-2 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">Review</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="search-empty-row" class="hidden"><td colspan="7" class="py-8 px-6 text-center text-sm text-slate-500">Tidak ada pengajuan yang cocok dengan pencarian.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPagesValue > 1 || $totalDataValue > 0): ?>
            <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-500">Menampilkan <span class="font-semibold text-slate-700"><?= !empty($pengajuanList) ? $startIndex + 1 : 0 ?></span> - <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span> dari <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span> pengajuan</p>
                <?php if ($totalPagesValue > 1): ?>
                    <nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
                        <?php if ($currentPage > 1): ?><a href="<?= $e($buildPageUrl($currentPage - 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">Sebelumnya</a><?php else: ?><span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">Sebelumnya</span><?php endif; ?>
                        <?php $startPage = max(1, $currentPage - 2); $endPage = min($totalPagesValue, $currentPage + 2); ?>
                        <?php if ($startPage > 1): ?><a href="<?= $e($buildPageUrl(1)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">1</a><?php if ($startPage > 2): ?><span class="px-1 text-slate-400 text-xs">&hellip;</span><?php endif; ?><?php endif; ?>
                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <?php if ($i === $currentPage): ?><span aria-current="page" class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold shadow-sm"><?= $i ?></span><?php else: ?><a href="<?= $e($buildPageUrl($i)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"><?= $i ?></a><?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($endPage < $totalPagesValue): ?><?php if ($endPage < $totalPagesValue - 1): ?><span class="px-1 text-slate-400 text-xs">&hellip;</span><?php endif; ?><a href="<?= $e($buildPageUrl($totalPagesValue)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $totalPagesValue ?></a><?php endif; ?>
                        <?php if ($currentPage < $totalPagesValue): ?><a href="<?= $e($buildPageUrl($currentPage + 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">Selanjutnya</a><?php else: ?><span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">Selanjutnya</span><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="review-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="review-modal-title" aria-hidden="true">
    <div class="w-full max-w-6xl max-h-full overflow-y-auto rounded-2xl bg-white shadow-xl">
        <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-6">
            <div>
                <h2 id="review-modal-title" class="text-lg font-bold text-slate-800">Review Pengajuan</h2>
                <p class="mt-1 text-sm text-slate-500">Tinjau berkas dan detail sebelum memberikan keputusan.</p>
            </div>
            <button id="review-modal-close" type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800" aria-label="Tutup modal review">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"></path></svg>
            </button>
        </div>

        <form id="review-form" method="POST" action="">
            <input type="hidden" id="review-submission-id" name="pengajuan_id" value="">
            <div class="grid grid-cols-1 lg:grid-cols-2">
                <section class="border-b border-slate-200 bg-slate-50 p-5 sm:p-6 lg:border-b-0 lg:border-r" aria-label="Preview berkas">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-800">Preview Berkas</h3>
                        <a id="review-file-open" href="#" target="_blank" rel="noopener" class="hidden text-xs font-semibold text-primary hover:text-primaryhover">Buka file</a>
                    </div>
                    <div id="review-file-placeholder" class="flex min-h-80 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white px-6 text-center">
                        <svg class="mb-3 h-12 w-12 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                        <p id="review-file-placeholder-title" class="text-sm font-semibold text-slate-600">Preview belum tersedia</p>
                        <p class="mt-1 text-xs text-slate-400">File pengajuan akan ditampilkan di sini.</p>
                    </div>
                    <img id="review-image" class="hidden max-h-96 w-full rounded-xl border border-slate-200 bg-white object-contain" alt="Preview berkas pengajuan">
                    <iframe id="review-pdf" class="hidden h-96 w-full rounded-xl border border-slate-200 bg-white" title="Preview PDF pengajuan"></iframe>
                </section>

                <section class="p-5 sm:p-6">
                    <h3 class="mb-4 text-sm font-bold text-slate-800">Detail Pengajuan</h3>
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Mahasiswa</dt><dd id="review-name" class="mt-1 text-sm font-semibold text-slate-800">-</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">NIM</dt><dd id="review-nim" class="mt-1 text-sm font-medium text-slate-700">-</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jenis Pengajuan</dt><dd id="review-type" class="mt-1 text-sm font-medium text-slate-700">-</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal</dt><dd id="review-date" class="mt-1 text-sm font-medium text-slate-700">-</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul</dt><dd id="review-title" class="mt-1 text-sm font-medium leading-6 text-slate-700">-</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen yang Dipilih</dt><dd id="review-advisor" class="mt-1 text-sm font-medium text-slate-700">-</dd></div>
                    </dl>
                    <div class="mt-6">
                        <label for="review-note" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-700">Catatan Admin</label>
                        <textarea id="review-note" name="catatan_admin" rows="5" placeholder="Tulis catatan untuk mahasiswa..." class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                    </div>
                </section>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button type="submit" name="keputusan" value="tolak" class="inline-flex items-center justify-center rounded-lg bg-semantic-danger px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">Tolak</button>
                <button type="submit" name="keputusan" value="setujui" class="inline-flex items-center justify-center rounded-lg bg-semantic-success px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">Setujui</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const modal = document.getElementById('review-modal');
    const closeButton = document.getElementById('review-modal-close');
    const reviewForm = document.getElementById('review-form');
    const imagePreview = document.getElementById('review-image');
    const pdfPreview = document.getElementById('review-pdf');
    const filePlaceholder = document.getElementById('review-file-placeholder');
    const filePlaceholderTitle = document.getElementById('review-file-placeholder-title');
    const fileOpen = document.getElementById('review-file-open');
    let previousFocus = null;

    const setText = (id, value) => {
        document.getElementById(id).textContent = value || '-';
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        imagePreview.removeAttribute('src');
        pdfPreview.removeAttribute('src');
        if (previousFocus) previousFocus.focus();
    };

    document.querySelectorAll('[data-review]').forEach((button) => {
        button.addEventListener('click', () => {
            previousFocus = button;
            document.getElementById('review-submission-id').value = button.dataset.id || '';
            reviewForm.action = `<?= $e($baseUrl) ?>/${encodeURIComponent(button.dataset.id || '')}/review`;
            setText('review-name', button.dataset.nama);
            setText('review-nim', button.dataset.nim);
            setText('review-type', button.dataset.jenis);
            setText('review-date', button.dataset.tanggal);
            setText('review-title', button.dataset.judul);
            setText('review-advisor', button.dataset.dosen);
            document.getElementById('review-note').value = '';

            const fileUrl = button.dataset.file || '';
            const extension = fileUrl.split('?')[0].split('.').pop().toLowerCase();
            const imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            filePlaceholderTitle.textContent = 'Preview belum tersedia';
            filePlaceholder.classList.toggle('hidden', Boolean(fileUrl));
            imagePreview.classList.add('hidden');
            pdfPreview.classList.add('hidden');
            fileOpen.classList.add('hidden');

            if (fileUrl && imageExtensions.includes(extension)) {
                imagePreview.src = fileUrl;
                imagePreview.classList.remove('hidden');
            } else if (fileUrl && extension === 'pdf') {
                pdfPreview.src = fileUrl;
                pdfPreview.classList.remove('hidden');
            } else if (fileUrl) {
                filePlaceholder.classList.remove('hidden');
                filePlaceholderTitle.textContent = 'Format preview tidak didukung';
            }

            if (fileUrl) {
                fileOpen.href = fileUrl;
                fileOpen.classList.remove('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            closeButton.focus();
        });
    });

    closeButton.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    const searchInput = document.getElementById('pengajuan-search');
    const clearSearch = document.getElementById('clear-search');
    const rows = Array.from(document.querySelectorAll('#pengajuan-table-body tr[data-search]'));
    const searchEmptyRow = document.getElementById('search-empty-row');
    const applySearch = () => {
        const query = searchInput.value.trim().toLocaleLowerCase('id-ID');
        let visibleCount = 0;
        rows.forEach((row) => {
            const matches = row.dataset.search.includes(query);
            row.classList.toggle('hidden', !matches);
            if (matches) visibleCount++;
        });
        if (searchEmptyRow) searchEmptyRow.classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
        clearSearch.classList.toggle('hidden', !query);
    };
    searchInput.addEventListener('input', applySearch);
    clearSearch.addEventListener('click', () => {
        searchInput.value = '';
        applySearch();
        searchInput.focus();
    });
    applySearch();
})();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

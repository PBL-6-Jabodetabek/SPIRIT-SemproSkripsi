<?php
$title = 'Jejak Audit - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$currentPage = max(1, (int) ($currentPage ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue = max(0, (int) ($totalData ?? 0));
$startIndex = ($currentPage - 1) * $perPageValue;
$baseUrl = BASE_URL . '/admin/jejak-audit';

$buildPageUrl = static function (int $targetPage) use ($search, $perPageValue, $baseUrl): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) {
        $params['q'] = $search;
    }
    if ($perPageValue !== 10) {
        $params['per_page'] = $perPageValue;
    }
    return $baseUrl . '?' . http_build_query($params);
};

$formatWaktu = static function ($timestamp): string {
    try {
        $date = new DateTimeImmutable((string) $timestamp);
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $date->format('d') . ' ' . $bulan[(int) $date->format('n')] . ' ' . $date->format('Y, H:i:s');
    } catch (Throwable $e) {
        return (string) $timestamp;
    }
};
?>

<div class="space-y-6 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Jejak Audit</h1>
            <span class="text-sm text-slate-400 pl-3.5 border-l border-slate-200 font-medium hidden sm:inline-block">Riwayat aktivitas sistem</span>
        </div>
        <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
            Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> catatan
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form action="<?= $baseUrl ?>" method="GET" class="flex w-full min-w-0 items-center gap-2">
            <?php if ($perPageValue !== 10): ?>
                <input type="hidden" name="per_page" value="<?= $perPageValue ?>">
            <?php endif; ?>
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
            </div>
            <input type="search" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari pengguna atau modul..." class="block w-full pl-3.5 pr-10 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm">

        <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <a href="<?= $baseUrl ?>" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Waktu</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Pengguna</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Aksi</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold">Modul</th>
                        <th scope="col" class="py-3.5 px-6 font-semibold text-right w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($auditList)): ?>
                        <tr>
                            <td colspan="6" class="py-12 px-6 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <p class="text-sm font-medium text-slate-600">Tidak ada data Jejak Audit yang ditemukan.</p>
                                <p class="text-xs text-slate-400 mt-1">Coba ubah kata kunci pencarian.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($auditList as $index => $entry): ?>
                            <?php
                            $actionCode = strtoupper((string) ($entry['action'] ?? ''));
                            [$actionLabel, $actionColor] = match ($actionCode) {
                                'INSERT' => ['Tambah', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'UPDATE' => ['Ubah', 'bg-blue-50 text-blue-700 border-blue-200'],
                                'DELETE' => ['Hapus', 'bg-red-50 text-red-700 border-red-200'],
                                default => [ucfirst(strtolower($actionCode ?: 'Lainnya')), 'bg-slate-100 text-slate-600 border-slate-200'],
                            };
                            $pengguna = $entry['actor_name'] ?? 'Sistem';
                            ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $startIndex + $index + 1 ?></td>
                                <td class="py-4 px-6 whitespace-nowrap text-slate-700"><?= htmlspecialchars($formatWaktu($entry['created_at'] ?? '')) ?></td>
                                <td class="py-4 px-6">
                                    <div class="font-semibold text-slate-800"><?= htmlspecialchars($pengguna) ?></div>
                                    <div class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($entry['user_email'] ?? '-') ?></div>
                                </td>
                                <td class="py-4 px-6"><span class="inline-flex px-2.5 py-1 rounded-full border text-xs font-semibold <?= $actionColor ?>"><?= htmlspecialchars($actionLabel) ?></span></td>
                                <td class="py-4 px-6"><code class="text-xs font-medium text-slate-700"><?= htmlspecialchars($entry['table_name'] ?? '-') ?></code></td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <button type="button" data-jejak-url="<?= $baseUrl ?>/<?= urlencode((string) $entry['id']) ?>/detail" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition-colors">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        Lihat Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPagesValue > 1 || $totalDataValue > 0): ?>
            <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold text-slate-700"><?= !empty($auditList) ? $startIndex + 1 : 0 ?></span> - <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span> dari <span class="font-semibold text-slate-700"><?= number_format($totalDataValue) ?></span> catatan Jejak Audit
                </p>
                <?php if ($totalPagesValue > 1): ?>
                    <nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
                        <?php if ($currentPage > 1): ?>
                            <a href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">Sebelumnya</a>
                        <?php else: ?>
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">Sebelumnya</span>
                        <?php endif; ?>
                        <?php $startPage = max(1, $currentPage - 2); $endPage = min($totalPagesValue, $currentPage + 2); ?>
                        <?php if ($startPage > 1): ?>
                            <a href="<?= htmlspecialchars($buildPageUrl(1)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">1</a>
                            <?php if ($startPage > 2): ?><span class="px-1 text-slate-400 text-xs">&hellip;</span><?php endif; ?>
                        <?php endif; ?>
                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <?php if ($i === $currentPage): ?>
                                <span aria-current="page" class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold shadow-sm"><?= $i ?></span>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($buildPageUrl($i)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($endPage < $totalPagesValue): ?>
                            <?php if ($endPage < $totalPagesValue - 1): ?><span class="px-1 text-slate-400 text-xs">&hellip;</span><?php endif; ?>
                            <a href="<?= htmlspecialchars($buildPageUrl($totalPagesValue)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $totalPagesValue ?></a>
                        <?php endif; ?>
                        <?php if ($currentPage < $totalPagesValue): ?>
                            <a href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">Selanjutnya</a>
                        <?php else: ?>
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">Selanjutnya</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="jejak-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="jejak-modal-title" aria-hidden="true">
    <div class="w-full max-w-5xl max-h-full overflow-y-auto rounded-2xl bg-white shadow-xl">
        <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-slate-200 bg-white p-5 sm:p-6">
            <div>
                <h2 id="jejak-modal-title" class="text-lg font-bold text-slate-800">Detail Jejak Audit</h2>
                <div class="mt-3 grid grid-cols-1 gap-2 text-sm text-slate-600 sm:grid-cols-3">
                    <p><span class="font-semibold text-slate-800">Waktu:</span> <span id="jejak-modal-waktu">-</span></p>
                    <p><span class="font-semibold text-slate-800">Pengguna:</span> <span id="jejak-modal-pengguna">-</span></p>
                    <p><span class="font-semibold text-slate-800">Aksi:</span> <span id="jejak-modal-aksi">-</span></p>
                </div>
            </div>
            <button type="button" id="jejak-modal-tutup" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800" aria-label="Tutup detail Jejak Audit">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="p-5 sm:p-6">
            <p id="jejak-modal-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert"></p>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <section class="overflow-hidden rounded-xl border border-red-200 bg-red-50/50">
                    <h3 class="border-b border-red-200 px-4 py-3 text-sm font-bold text-red-800">Data Sebelumnya</h3>
                    <pre id="jejak-modal-lama" class="max-h-96 overflow-auto p-4 text-xs leading-5 text-slate-700 whitespace-pre-wrap break-words">Memuat...</pre>
                </section>
                <section class="overflow-hidden rounded-xl border border-emerald-200 bg-emerald-50/50">
                    <h3 class="border-b border-emerald-200 px-4 py-3 text-sm font-bold text-emerald-800">Data Baru</h3>
                    <pre id="jejak-modal-baru" class="max-h-96 overflow-auto p-4 text-xs leading-5 text-slate-700 whitespace-pre-wrap break-words">Memuat...</pre>
                </section>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const modal = document.getElementById('jejak-modal');
    const tombolTutup = document.getElementById('jejak-modal-tutup');
    const waktuNode = document.getElementById('jejak-modal-waktu');
    const penggunaNode = document.getElementById('jejak-modal-pengguna');
    const aksiNode = document.getElementById('jejak-modal-aksi');
    const dataLamaNode = document.getElementById('jejak-modal-lama');
    const dataBaruNode = document.getElementById('jejak-modal-baru');
    const errorNode = document.getElementById('jejak-modal-error');
    let elemenSebelumnya = null;

    const formatData = (value) => {
        if (value === null || value === undefined || value === '') return 'Tidak ada data';
        if (typeof value === 'object') return JSON.stringify(value, null, 2);
        try {
            return JSON.stringify(JSON.parse(value), null, 2);
        } catch (error) {
            return String(value);
        }
    };

    const bukaModal = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        tombolTutup.focus();
    };

    const tutupModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        if (elemenSebelumnya) elemenSebelumnya.focus();
    };

    document.querySelectorAll('[data-jejak-url]').forEach((tombol) => {
        tombol.addEventListener('click', async () => {
            elemenSebelumnya = tombol;
            waktuNode.textContent = '-';
            penggunaNode.textContent = '-';
            aksiNode.textContent = '-';
            dataLamaNode.textContent = 'Memuat...';
            dataBaruNode.textContent = 'Memuat...';
            errorNode.textContent = '';
            errorNode.classList.add('hidden');
            bukaModal();

            try {
                const response = await fetch(tombol.dataset.jejakUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const result = await response.json();
                if (!response.ok || result.status !== 'success') {
                    throw new Error(result.message || 'Detail Jejak Audit tidak dapat dimuat.');
                }

                const data = result.data;
                const waktu = data.created_at ? new Date(String(data.created_at).replace(' ', 'T')) : null;
                const namaAksi = { INSERT: 'Tambah', UPDATE: 'Ubah', DELETE: 'Hapus' };
                const kodeAksi = String(data.action || '').toUpperCase();
                waktuNode.textContent = waktu && !Number.isNaN(waktu.getTime()) ? waktu.toLocaleString('id-ID') : (data.created_at || '-');
                penggunaNode.textContent = [data.actor_name || 'Sistem', data.user_email || ''].filter(Boolean).join(' / ');
                aksiNode.textContent = namaAksi[kodeAksi] || data.action || '-';
                dataLamaNode.textContent = formatData(data.old_data);
                dataBaruNode.textContent = formatData(data.new_data);
            } catch (error) {
                dataLamaNode.textContent = 'Data tidak tersedia.';
                dataBaruNode.textContent = 'Data tidak tersedia.';
                errorNode.textContent = error.message || 'Terjadi kesalahan saat memuat detail Jejak Audit.';
                errorNode.classList.remove('hidden');
            }
        });
    });

    tombolTutup.addEventListener('click', tutupModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) tutupModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) tutupModal();
    });
})();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

<?php
$page = 'bimbingan';
$title = 'Manajemen Bimbingan - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

// Data dummy untuk preview UI. Halaman ini belum terhubung ke controller/model.
$bimbinganList = [
    [
        'mahasiswa' => 'Aditya Pratama',
        'nim' => '2207411001',
        'dosen' => 'Dr. Budi Santoso, M.Kom.',
        'tahap' => 'Sempro',
        'status' => 'Pending',
    ],
    [
        'mahasiswa' => 'Annisa Putri Maharani',
        'nim' => '2207411002',
        'dosen' => 'Dr. Siti Rahmawati, S.Kom., M.T.',
        'tahap' => 'Skripsi',
        'status' => 'Disetujui',
    ],
    [
        'mahasiswa' => 'Bagas Wicaksono',
        'nim' => '2207411003',
        'dosen' => 'Andi Prasetyo, M.Kom.',
        'tahap' => 'Sempro',
        'status' => 'Ditolak',
    ],
];

$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusClasses = [
    'Pending' => 'bg-amber-50 text-amber-700 border-amber-200',
    'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Ditolak' => 'bg-red-50 text-red-700 border-red-200',
];
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Header halaman -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <h1 class="text-xl font-bold tracking-tight text-slate-800">Manajemen Bimbingan</h1>
            <span class="hidden border-l border-slate-200 pl-3.5 text-sm font-medium text-slate-400 sm:inline-block">Data bimbingan mahasiswa</span>
        </div>
        <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 shadow-sm sm:self-auto">
            Total Data: <span id="total-data" class="font-bold text-slate-800"><?= count($bimbinganList) ?></span> Bimbingan
        </div>
    </div>

    <!-- Toolbar pencarian -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <label class="relative block w-full sm:w-80">
            <span class="sr-only">Cari mahasiswa atau dosen</span>
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </span>
            <input id="bimbingan-search" type="search" placeholder="Cari mahasiswa atau dosen..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </label>
    </div>

    <!-- Card tabel -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Daftar bimbingan mahasiswa">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Mahasiswa</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Dosen Pembimbing</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Tahap</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="w-36 px-6 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody id="bimbingan-rows" class="divide-y divide-slate-100">
                    <?php foreach ($bimbinganList as $index => $row): ?>
                        <?php $searchText = strtolower(implode(' ', [$row['mahasiswa'], $row['nim'], $row['dosen'], $row['tahap'], $row['status']])); ?>
                        <tr class="bimbingan-row transition-colors hover:bg-slate-50/50" data-search="<?= $escape($searchText) ?>">
                            <td class="row-number px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-800"><?= $escape($row['mahasiswa']) ?></p>
                                <p class="mt-1 text-xs text-slate-500">NIM <?= $escape($row['nim']) ?></p>
                            </td>
                            <td class="px-6 py-4 font-medium text-slate-700"><?= $escape($row['dosen']) ?></td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-md border px-2.5 py-1 text-xs font-semibold <?= $row['tahap'] === 'Skripsi' ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-violet-200 bg-violet-50 text-violet-700' ?>"><?= $escape($row['tahap']) ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold <?= $statusClasses[$row['status']] ?>"><?= $escape($row['status']) ?></span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <button type="button" data-mock-action="Detail" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary" title="Lihat Detail" aria-label="Lihat detail bimbingan">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </button>
                                    <button type="button" data-mock-action="Edit" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary" title="Edit Bimbingan" aria-label="Edit bimbingan">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    </button>
                                    <button type="button" data-delete-row class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600" title="Hapus Bimbingan" aria-label="Hapus bimbingan">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="empty-row" class="hidden">
                        <td colspan="6" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-slate-600">Tidak ada data bimbingan yang ditemukan.</p>
                            <p class="mt-1 text-xs text-slate-400">Coba gunakan kata kunci pencarian lain.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination di bawah card tabel -->
        <footer class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 bg-white px-6 py-4 sm:flex-row">
            <p id="pagination-info" class="text-xs text-slate-500"></p>
            <nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
                <button id="page-prev" type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300">Sebelumnya</button>
                <span id="page-number" class="flex h-8 min-w-14 items-center justify-center rounded-lg bg-primary px-2 text-xs font-bold text-white shadow-sm">1 / 2</span>
                <button id="page-next" type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300">Selanjutnya</button>
            </nav>
        </footer>
    </section>
</div>

<div id="mock-toast" class="pointer-events-none fixed bottom-5 right-5 z-50 translate-y-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 opacity-0 shadow-lg transition duration-200" role="status" aria-live="polite"></div>

<script>
(() => {
    const rowsContainer = document.getElementById('bimbingan-rows');
    const searchInput = document.getElementById('bimbingan-search');
    const emptyRow = document.getElementById('empty-row');
    const totalData = document.getElementById('total-data');
    const paginationInfo = document.getElementById('pagination-info');
    const pageNumber = document.getElementById('page-number');
    const previousButton = document.getElementById('page-prev');
    const nextButton = document.getElementById('page-next');
    const toast = document.getElementById('mock-toast');
    const perPage = 2;
    let currentPage = 1;
    let toastTimer;

    const allRows = () => Array.from(rowsContainer.querySelectorAll('.bimbingan-row'));
    const filteredRows = () => {
        const query = searchInput.value.trim().toLocaleLowerCase('id');
        return allRows().filter((row) => (row.dataset.search || '').toLocaleLowerCase('id').includes(query));
    };
    const showToast = (message) => {
        toast.textContent = message;
        toast.classList.remove('translate-y-3', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => {
            toast.classList.add('translate-y-3', 'opacity-0');
            toast.classList.remove('translate-y-0', 'opacity-100');
        }, 2500);
    };
    const render = () => {
        const matches = filteredRows();
        const pages = Math.max(1, Math.ceil(matches.length / perPage));
        currentPage = Math.min(currentPage, pages);
        const first = (currentPage - 1) * perPage;
        const visibleSet = new Set(matches.slice(first, first + perPage));

        allRows().forEach((row) => { row.classList.toggle('hidden', !visibleSet.has(row)); });
        emptyRow.classList.toggle('hidden', matches.length > 0);
        matches.forEach((row, index) => {
            row.querySelector('.row-number').textContent = String(first + index + 1);
        });
        totalData.textContent = String(allRows().length);
        paginationInfo.textContent = matches.length
            ? `Menampilkan ${first + 1}–${Math.min(first + perPage, matches.length)} dari ${matches.length} data bimbingan`
            : 'Menampilkan 0 data bimbingan';
        pageNumber.textContent = `${currentPage} / ${pages}`;
        previousButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= pages;
    };

    searchInput.addEventListener('input', () => { currentPage = 1; render(); });
    previousButton.addEventListener('click', () => { if (currentPage > 1) currentPage--; render(); });
    nextButton.addEventListener('click', () => { currentPage++; render(); });
    rowsContainer.addEventListener('click', (event) => {
        const action = event.target.closest('[data-mock-action]');
        if (action) {
            showToast(`${action.dataset.mockAction} hanya tersedia sebagai tampilan mockup.`);
            return;
        }
        const deleteButton = event.target.closest('[data-delete-row]');
        if (deleteButton && window.confirm('Hapus baris dummy ini dari tampilan mockup?')) {
            deleteButton.closest('.bimbingan-row').remove();
            render();
        }
    });

    render();
})();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

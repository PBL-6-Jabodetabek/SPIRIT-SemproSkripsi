<?php
$page = 'tahun-akademik';
$title = 'Tahun Akademik - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$currentPage = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue = max(0, (int) ($totalData ?? 0));
$startIndex = ($currentPage - 1) * $perPageValue;
$url = BASE_URL . '/admin/tahun-akademik';

$pageUrl = fn (int $number) => $url . '?' . http_build_query(array_filter([
    'page' => $number,
    'q' => $search ?? null,
    'per_page' => $perPageValue !== 10 ? $perPageValue : null,
]));

$displayDate = static function ($value): string {
    if ($value === null || $value === '') {
        return '-';
    }

    $timestamp = strtotime((string) $value);
    if ($timestamp === false) {
        return htmlspecialchars((string) $value);
    }

    if (date('H:i:s', $timestamp) !== '00:00:00') {
        return htmlspecialchars(date('d M Y H:i', $timestamp));
    }

    return htmlspecialchars(date('d M Y', $timestamp));
};
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
  <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center gap-3">
      <h1 class="text-xl font-bold tracking-tight text-slate-800">Tahun Akademik</h1>
      <span class="hidden border-l border-slate-200 pl-3.5 text-sm font-medium text-slate-400 sm:inline-block">
        Periode akademik dan registrasi
      </span>
    </div>

    <div class="self-start rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 shadow-sm sm:self-auto">
      Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> Tahun Akademik
    </div>
  </header>

  <?php if (!empty($success)): ?>
    <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="status">
      <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
      </svg>
      <span><?= htmlspecialchars($success) ?></span>
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
      <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11a.75.75 0 00-1.5 0v4a.75.75 0 001.5 0V7zm-.75 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
      </svg>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
  <?php endif; ?>

  <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
    <form action="<?= $url ?>" method="GET" class="flex w-full min-w-0 flex-1 items-center gap-2">
      <?php if ($perPageValue !== 10): ?>
        <input type="hidden" name="per_page" value="<?= $perPageValue ?>">
      <?php endif; ?>

      <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </div>

      <input
        type="text"
        name="q"
        value="<?= htmlspecialchars($search ?? '') ?>"
        placeholder="Cari tahun atau semester..."
        class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">


    <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <a href="<?= $url ?>" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
        </form>

    <a href="<?= $url ?>/create" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
      <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Tambah Tahun Akademik</span>
    </a>
  </div>

  <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
          <tr>
            <th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th>
            <th scope="col" class="px-6 py-3.5 font-semibold">Tahun Akademik</th>
            <th scope="col" class="px-6 py-3.5 font-semibold">Semester</th>
            <th scope="col" class="px-6 py-3.5 font-semibold">Regis Sempro</th>
            <th scope="col" class="px-6 py-3.5 font-semibold">Regis Skripsi</th>
            <th scope="col" class="px-6 py-3.5 font-semibold">Ambang Nilai</th>
            <th scope="col" class="px-6 py-3.5 font-semibold">Status Aktif</th>
            <th scope="col" class="w-36 px-6 py-3.5 text-right font-semibold">Aksi</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
          <?php if (empty($tahunAkademikList)): ?>
            <tr>
              <td colspan="8" class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-slate-600">Tidak ada data tahun akademik.</p>
                <p class="mt-1 text-xs text-slate-400">Coba ubah kata kunci atau tambahkan tahun akademik baru.</p>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($tahunAkademikList as $i => $ta): ?>
              <tr class="transition-colors hover:bg-slate-50/50">
                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $startIndex + $i + 1 ?></td>

                <td class="px-6 py-4 font-semibold text-slate-800">
                  <?= htmlspecialchars((string) $ta['tahun']) ?>/<?= htmlspecialchars((string) ((int) $ta['tahun'] + 1)) ?>
                </td>

                <td class="px-6 py-4 text-slate-700"><?= htmlspecialchars(ucfirst((string) $ta['semester'])) ?></td>

                <td class="px-6 py-4">
                  <div class="space-y-1 text-xs">
                    <p class="font-semibold text-slate-700">Buka: <?= $displayDate($ta['open_sempro'] ?? $ta['tanggal_buka_regis_sempro'] ?? null) ?></p>
                    <p class="text-slate-500">Tutup: <?= $displayDate($ta['close_sempro'] ?? $ta['tanggal_tutup_regis_sempro'] ?? null) ?></p>
                  </div>
                </td>

                <td class="px-6 py-4">
                  <div class="space-y-1 text-xs">
                    <p class="font-semibold text-slate-700">Buka: <?= $displayDate($ta['open_skripsi'] ?? $ta['tanggal_buka_regis_skripsi'] ?? null) ?></p>
                    <p class="text-slate-500">Tutup: <?= $displayDate($ta['close_skripsi'] ?? $ta['tanggal_tutup_regis_skripsi'] ?? null) ?></p>
                  </div>
                </td>

                <td class="px-6 py-4">
                  <div class="space-y-1 text-xs">
                    <p class="font-semibold text-slate-700">Sempro: <?= htmlspecialchars((string) ($ta['min_sempro'] ?? $ta['nilai_minimum_sempro'] ?? '-')) ?></p>
                    <p class="text-slate-500">Skripsi: <?= htmlspecialchars((string) ($ta['min_skripsi'] ?? $ta['nilai_minimum_skripsi'] ?? '-')) ?></p>
                  </div>
                </td>

                <td class="px-6 py-4">
                  <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= !empty($ta['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                    <?= !empty($ta['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                  </span>
                </td>

                <td class="whitespace-nowrap px-6 py-4 text-right">
                  <div class="inline-flex items-center justify-end gap-3">
                    <a href="<?= $url ?>/<?= urlencode($ta['id']) ?>/detail"
                       class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-slate-300"
                       title="Lihat Detail"
                       aria-label="Lihat Detail">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    </a>

                    <a href="<?= $url ?>/<?= urlencode($ta['id']) ?>/edit"
                       class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-slate-300"
                       title="Edit Tahun Akademik"
                       aria-label="Edit Tahun Akademik">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                      </svg>
                    </a>

                    <?php if (empty($ta['is_active'])): ?>
                      <form action="<?= $url ?>/<?= urlencode($ta['id']) ?>/delete" method="POST" onsubmit="return confirm('Yakin ingin menghapus data ini?')" class="inline">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-200" title="Hapus Tahun Akademik" aria-label="Hapus Tahun Akademik">
                          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            <line x1="10" y1="11" x2="10" y2="17"></line>
                            <line x1="14" y1="11" x2="14" y2="17"></line>
                          </svg>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 px-6 py-4 sm:flex-row">
      <p class="text-xs text-slate-500">
        Menampilkan <?= !empty($tahunAkademikList) ? $startIndex + 1 : 0 ?>
        - <?= min($startIndex + $perPageValue, $totalDataValue) ?>
        dari <?= $totalDataValue ?> data
      </p>

      <?php if ($totalPagesValue > 1): ?>
        <nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
          <?php
          $previousPage = max(1, $currentPage - 1);
          $nextPage = min($totalPagesValue, $currentPage + 1);
          ?>
          <a href="<?= htmlspecialchars($pageUrl($previousPage)) ?>"
             class="flex h-8 items-center justify-center rounded-lg border border-slate-300 px-2 text-xs text-slate-600 transition hover:bg-slate-50 <?= $currentPage === 1 ? 'pointer-events-none opacity-40' : '' ?>"
             aria-label="Halaman sebelumnya">
            Sebelumnya
          </a>
          <?php for ($i = 1; $i <= $totalPagesValue; $i++): ?>
            <?= $i === $currentPage
                ? '<span aria-current="page" class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-xs font-bold text-white">' . $i . '</span>'
                : '<a class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 text-xs text-slate-600 transition hover:bg-slate-50" href="' . htmlspecialchars($pageUrl($i)) . '">' . $i . '</a>' ?>
          <?php endfor; ?>
          <a href="<?= htmlspecialchars($pageUrl($nextPage)) ?>"
             class="flex h-8 items-center justify-center rounded-lg border border-slate-300 px-2 text-xs text-slate-600 transition hover:bg-slate-50 <?= $currentPage === $totalPagesValue ? 'pointer-events-none opacity-40' : '' ?>"
             aria-label="Halaman berikutnya">
            Berikutnya
          </a>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
